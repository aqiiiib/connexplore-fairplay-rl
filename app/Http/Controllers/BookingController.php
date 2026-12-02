<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Booking;
use App\Models\sport;
use App\Models\Equipment;
use App\Models\Location;
use App\Models\Gameplay;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use App\Notifications\BookingNotification;
use Illuminate\Support\Facades\Notification;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class BookingController extends Controller
{
    use AuthorizesRequests;
    
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $bookings = Booking::with(['user', 'sport', 'equipment', 'location'])->get();
        return view('bookings.index', compact('bookings'));
        
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        // Fetch only equipment that is not marked as 'damaged'
        $sports = sport::all(); // Assuming you also need a list of sports
        $locations = Location::all(); // Assuming you also need a list of locations

        return view('bookings.create', [
            'sports' => $sports,
            'locations' => $locations
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
{
    $request->validate([
        'cbnumber' => ['required', 'string', 'regex:/^E\d{5,7}$/i'],
        'sport_id' => 'required|exists:sports,id',
        'location_id' => 'required|exists:locations,id',
        'date' => [
            'required',
            'date',
            'after_or_equal:today',
            'before_or_equal:' . now()->addDays(2)->format('Y-m-d')],
        'time_slot' => 'required|string',
        'set_number' => 'required|integer', // Add validation for set number
        'booking_mode' => 'required|in:regular,gameplay',
        'max_players' => 'required_if:booking_mode,gameplay|integer|min:2'
   ], ['cbnumber.regex' => 'Enter your ESOFT student ID, for example E303402.']);

      // Get sport to validate max players
      $sport = sport::find($request->sport_id);

          // Validate max players doesn't exceed sport's limit
    if ($request->booking_mode === 'gameplay' && $request->max_players > $sport->max_players) {
        return back()->withErrors([
            'max_players' => "Maximum players for {$sport->name} is {$sport->max_players}"
        ])->withInput();
    }

    // Check if booking is for today and time slot is in the past
    $bookingDate = Carbon::parse($request->date);
    if ($bookingDate->isToday()) {
        $currentHour = now()->hour;
        $selectedSlot = explode('-', $request->time_slot);
        $selectedStartHour = (int)str_replace(':', '', $selectedSlot[0]);
        
        if ($selectedStartHour <= $currentHour) {
            return back()->withErrors([
                'time_slot' => 'You cannot book past time slots for today.'
            ])->withInput();
        }
    }

 

    $user = Auth::user();
    $sport = sport::find($request->sport_id);
    $location = Location::find($request->location_id);

    // NEW: Block if *any* set is booked for same slot
    $isSetAvailable = Equipment::where('sport_id', $request->sport_id)
    ->where('location_id', $request->location_id)
    ->where('set', $request->set_number)
    ->whereDoesntHave('reservations', function($query) use ($request) {
        $query->where('date', $request->date)
              ->where('time_slot', $request->time_slot);
    })
->exists();

if (!$isSetAvailable) {
    return back()->with('error', 'A set is already booked for the selected time slot. Please choose another slot.')->withInput();
    }

    // FairPlay-RL: ask the reinforcement learning agent whether to confirm now or waitlist.
    // If the AI service is not running, $ai is null and the booking is confirmed as before.
    $ai = \App\Services\FairPlayAI::allocate($user->id, $sport->id, $location->id, $request->date, $request->time_slot);
    $waitlisted = $ai && ($ai['decision'] ?? null) === 'waitlist';

   $booking= Booking::create([
        'user_id' => $user->id,
        'user_name' => $user->name ?? $user->email,
        'cbnumber' => $request->cbnumber,
        'sport_id' => $sport->id,
        'sport_name' => $sport->name,
        'location_id' => $location->id,
        'location_name' => $location->branch,
        'date' => $request->date,
        'time_slot' => $request->time_slot,
        'set_number' => $request->set_number, // Store the set number with booking
        'status' => $waitlisted ? 'waitlisted' : 'confirmed',
        'ai_decision' => $ai['decision'] ?? null,
        'ai_reason' => $ai['reason'] ?? null,
    ]);

    if ($waitlisted) {
        // No equipment is reserved yet: `php artisan fairplay:resolve-waitlist` confirms the
        // booking 1 hour before the session if a set is still free.
        return redirect()->route('users.sports-page')->with('success',
            'You are on the waitlist for this slot. ' . $ai['reason']);
    }

     // Reserve the equipment
    $booking->reserveSetEquipment($request->date, $request->time_slot);
 // Create gameplay if selected
 if ($request->booking_mode === 'gameplay') {
    $gameplay = Gameplay::create([
        'booking_id' => $booking->id,
        'creator_id' => $user->id,
        'max_players' => $request->max_players,
        'current_players'=>1,


    ]);

    // Add creator as first participant
    $gameplay->participants()->attach($user->id);
}
$booking->user->notify(new BookingNotification($booking, 'created'));
$booking->user->notify((new \App\Notifications\BookingNotification($booking, 'created'))->onConnection('sync'));
    return redirect()->route('users.sports-page')->with('success', 
    $request->booking_mode === 'gameplay' 
        ? 'Gameplay created successfully!' 
        : 'Booking created successfully.'
);
}
/** * Generate time slots (helper method)
     */
    private function generateTimeSlots()
    {
        return [
            '08:00-10:00',
            '10:00-12:00',
            '12:00-14:00',
            '14:00-16:00',
            '16:00-17:00',
            '18:00-20:00'
        ];
    } 
 /**
     * Get available time slots for a sport/location/date
     */
    public function getAvailableSlots(Request $request)
    {
        $request->validate([
            'sport_id' => 'required|exists:sports,id',
            'location_id' => 'required|exists:locations,id',
            'date' => [
            'required',
            'date',
            'after_or_equal:today',
            'before_or_equal:' . now()->addDays(2)->format('Y-m-d')
        ],
        ]);
    
        // Get all sets for this sport/location
        $allSets = Equipment::where('sport_id', $request->sport_id)
            ->where('location_id', $request->location_id)
            ->select('set')
            ->distinct()
            ->pluck('set')
            ->sort()
            ->values();
    
            $allSlots = $this->generateTimeSlots(); // however you're generating time slots

        
            $availableSlots = [];
            $availableSets = [];

            $currentHour = now()->hour;
            $isToday = Carbon::parse($request->date)->isToday();

            foreach ($allSlots as $slot) {
                $slotAvailable = false;
                $slotStartHour = (int)str_replace(':', '', explode('-', $slot)[0]);
        
        // Skip past time slots for today
        if ($isToday && $slotStartHour <= $currentHour) {
            continue;
        }
                
                foreach ($allSets as $set) {
                    // Check if ALL equipment in this set is available
                    $setAvailable = true;
                    $equipmentInSet = Equipment::where('sport_id', $request->sport_id)
                        ->where('location_id', $request->location_id)
                        ->where('set', $set)
                        ->get();
        
                    foreach ($equipmentInSet as $equipment) {
                        if (!$equipment->isAvailableFor($request->date, $slot)) {
                            $setAvailable = false;
                            break;
                        }
                    }
        
                    if ($setAvailable) {
                        $slotAvailable = true;
                        // Only add to availableSets if we're checking a specific time slot
                        if ($request->has('time_slot') && $slot === $request->time_slot && !in_array($set, $availableSets)) {
                            $availableSets[] = $set;
                        }
                    }
                }
        
                if ($slotAvailable) {
                    $availableSlots[] = $slot;
                }
            }
    
            // If checking for a specific time slot, sort available sets
            if ($request->has('time_slot')) {
                sort($availableSets); // This will ensure sets are in order (1, 2, 3...)
            }
        
            return response()->json([
                'available_slots' => $availableSlots,
                'available_sets' => $availableSets
            ]);
        }
    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $booking = Booking::findOrFail($id);
        return view('bookings.show', compact('booking'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        $booking = Booking::findOrFail($id);
        
        // Authorization check
        if ($booking->user_id !== Auth::id()) {
            abort(403, 'Unauthorized action.');
        }
      
        $sports = sport::all();
        $equipment = Equipment::all();
        $locations = Location::all();
        
        // Get all booked slots (excluding current booking)
        $bookedSlots = Booking::where('date', $booking->date)
            ->where('id', '!=', $booking->id)
            ->pluck('time_slot')
            ->toArray();
        
        $slots = [
            '08:00-10:00',
            '10:00-12:00',
            '12:00-14:00',
            '14:00-16:00',
            '16:00-18:00',
            '18:00-20:00'
        ];
        
        // Get available sets for the current booking's sport and location
        $availableSets = Equipment::where('sport_id', $booking->sport_id)
            ->where('location_id', $booking->location_id)
            ->pluck('set')
            ->unique()
            ->sort()
            ->values()
            ->all();

            $bookingDateTime = Carbon::parse($booking->date . ' ' . $booking->time);
            if ($bookingDateTime->isPast()) {
                abort(403, 'Cannot edit past bookings.');
            }
            else {
        return view('bookings.edit', compact(
            'booking', 
            'sports', 
            'equipment', 
            'locations',
            'slots',
            'bookedSlots',
            'availableSets'
        ));
    }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
{
    $request->validate([
        'cbnumber' => ['required', 'string', 'regex:/^E\d{5,7}$/i'],
        'sport_id' => 'required|exists:sports,id',
        'location_id' => 'required|exists:locations,id',
        'date' => 'required|date',
        'time_slot' => 'required|string',
        'set_number' => 'required|integer'
    ], ['cbnumber.regex' => 'Enter your ESOFT student ID, for example E303402.']);

    $booking = Booking::findOrFail($id);
    
    // Authorization check
    if ($booking->user_id !== Auth::id()) {
        abort(403, 'Unauthorized action.');
    }

    // Check if the selected time slot is already booked (excluding current booking)
    $isSlotBooked = Booking::where('date', $request->date)
        ->where('time_slot', $request->time_slot)
        ->where('id', '!=', $booking->id)
        ->exists();

    if ($isSlotBooked) {
        return back()->with('error', 'The selected time slot is already booked!')->withInput();
    }

    $sport = sport::find($request->sport_id);
    $location = Location::find($request->location_id);
   

    $isAnySetBooked = Booking::where('sport_id', $request->sport_id)
    ->where('location_id', $request->location_id)
    ->where('date', $request->date)
    ->where('time_slot', $request->time_slot)
    ->where('id', '!=', $booking->id)
    ->exists();

if ($isAnySetBooked) {
    return back()->with('error', 'Another set is already booked for this time slot.')->withInput();
}


    // Update booking
    $booking->update([
        'cbnumber' => $request->cbnumber,
        'sport_id' => $sport->id,
        'sport_name' => $sport->name,
        'location_id' => $location->id,
        'location_name' => $location->branch,
        'date' => $request->date,
        'time_slot' => $request->time_slot,
        'set_number' => $request->set_number
    ]);

    // Update reserved equipment
    $booking->reservedEquipment()->delete();
    $booking->reserveSetEquipment($request->date, $request->time_slot);
    $booking->user->notify(new BookingNotification($booking, 'updated'));
    $booking->user->notify((new \App\Notifications\BookingNotification($booking, 'updated'))->onConnection('sync'));
    return redirect('/my-bookings')->with('success', 'Booking updated successfully.');
}
    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $booking = Booking::findOrFail($id);
    
    // Authorization - user can only cancel their own bookings
    if ($booking->user_id !== Auth::id()) {
        abort(403, 'Unauthorized action.');
    }

    // Prevent cancellation of past bookings
    $bookingDateTime = Carbon::parse($booking->date . ' ' . $booking->time);
    if ($bookingDateTime->isPast()) {
        abort(403, 'Cannot cancel past bookings.');
    }

    // Delete associated reserved equipment first
    $booking->reservedEquipment()->delete();


    // Then delete the booking
    $booking->user->notify(new BookingNotification($booking, 'cancelled'));
    $booking->user->notify((new \App\Notifications\BookingNotification($booking, 'cancelled'))->onConnection('sync'));
        $booking->delete();
        return redirect('/my-bookings')->with('success', 'Booking cancelled successfully.');
}

    public function myBookings()
{
    $userId = Auth::id();

    $bookings = Booking::where('user_id', $userId)->get();

    return view('bookings.my-bookings', compact('bookings'));

    $bookings = Booking::with('feedback')
        ->where('user_id', auth()->id())
        ->orderBy('date', 'desc')
        ->get();

    return view('my-bookings', compact('bookings'));
}

public function getAvailableSets(Request $request)
{
    $request->validate([
        'sport_id' => 'required|exists:sports,id',
        'location_id' => 'required|exists:locations,id',
        'date' => 'required|date',
        'time_slot' => 'required|string',
        'current_booking_id' => 'nullable|exists:bookings,id'
    ]);

    $availableSets = Equipment::where('sport_id', $request->sport_id)
        ->where('location_id', $request->location_id)
        ->whereDoesntHave('reservations', function($query) use ($request) {
            $query->where('date', $request->date)
                  ->where('time_slot', $request->time_slot)
                  ->when($request->current_booking_id, function($q) use ($request) {
                      $q->where('booking_id', '!=', $request->current_booking_id);
                  });
        })
        ->pluck('set')
        ->unique()
        ->sort()
        ->values()
        ->all();

    return response()->json($availableSets);
}
public function show1(Booking $booking)
{
    $this->authorize('view', $booking);
    
    // Load relationships
    $booking->load(['sport', 'location', 'user', 'gameplay.participants']);
    
    return view('bookings.show', compact('booking'));
}


}
