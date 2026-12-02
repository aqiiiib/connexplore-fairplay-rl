<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Equipment;
use App\Models\EquipmentDamageReport;
use App\Models\Booking; 
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class EquipmentDamageReportController extends Controller
{
    /**
     * Display a listing of all damage reports.
     */
    public function index()
    {
        $reports = EquipmentDamageReport::with(['user', 'equipment', 'booking'])
        ->orderBy('created_at', 'desc')
        ->paginate(10);
        return view('user_equipment_reports.create', compact('reports'));

        


    }
    public function index1()
{
    // Get reports for the authenticated user with related data
    $reports = EquipmentDamageReport::with(['user', 'equipment.sport', 'booking'])
        ->where('user_id', auth()->id())
        ->orderBy('created_at', 'desc')
        ->paginate(10);
    
    return view('user_equipment_reports.index', compact('reports'));
}

    /**
     * Show the form for creating a new damage report.
     */
    public function create()
    {
        $equipment = Equipment::all();
        $lastBooking = auth()->user()->bookings()
        ->with(['equipment' => function($query) {
            $query->select([
                'equipment.id as equipment_id',
                'equipment.name',
                'equipment.set',
                'equipment.sport_id',
                'reserved_equipment.booking_id',
                'reserved_equipment.equipment_id'
            ])
            ->with(['sport:id,name'])
            ->join('sports', 'sports.id', '=', 'equipment.sport_id');
        }])
        // only bookings that actually have equipment reserved (waitlisted ones don't yet)
        ->whereHas('equipment')
        ->latest()
        ->first();

        if (!$lastBooking) {
            return redirect()->route('equipment_damage_reports.index')->with('error',
                'You can only report damage for equipment from one of your confirmed bookings. Make a booking first, then report any damage from here.');
        }

        $sportid = $lastBooking->equipment->first()->sport->id;
        $sportName = $lastBooking->equipment->first()->sport->name;
    return view('equipment_damage_reports.create', compact('equipment'), [
        'lastBooking' => $lastBooking,
        'equipmentSet' => $lastBooking->equipment,
        'sportName' => $sportName,
        'sportid' => $sportid

    ]);
       
       
    }

    /**
     * Store a newly created damage report in the database.
     */
    public function store(Request $request)
{
    $validated = $request->validate([
        'booking_id' => 'required|exists:bookings,id',
        'sport_id' => 'required|integer',
        'set_number' => 'required|integer',
        'description' => 'required|string|min:10',
        'image' => 'nullable|image|max:2048'
    ]);

    $booking = Booking::findOrFail($validated['booking_id']);

    // Verify user owns this booking
    if ($booking->user_id !== auth()->id()) {
        abort(403);
    }

    // Handle file upload (single consistent check)
    $imagePath = $request->hasFile('image') 
        ? $request->file('image')->store('equipment-reports', 'public') 
        : null;

    $equipmentSet = $booking->equipment()
        ->select([
            'equipment.id as equipment_id',
            'equipment.name',
            'equipment.set',
            'equipment.sport_id',
            'sports.name as sport_name',
            'reserved_equipment.booking_id',
            'reserved_equipment.equipment_id'
        ])
        ->with(['sport:id,name'])
        ->join('sports', 'sports.id', '=', 'equipment.sport_id')
        ->get();

    DB::transaction(function () use ($equipmentSet, $validated, $imagePath, $booking) {
        foreach ($equipmentSet as $equipment) {
            EquipmentDamageReport::create([
                'user_id' => auth()->id(),
                'booking_id' => $booking->id,
                'equipment_id' => $equipment->equipment_id,
                'set_number' => $validated['set_number'],
                'booking_date' => $booking->date,
                'booking_time_slot' => $booking->time_slot,
                'type' => 'damaged',
                'description' => $validated['description'],
                'image_path' => $imagePath,
                'status' => 'approved'
            ]);
            // Mark equipment as damaged
            Equipment::where('id', $equipment->equipment_id)
                ->update(['availability_status' => 'damaged']);
        
        }
    });

    return redirect()->route('equipment_damage_reports.index')
        ->with('success', 'Damage reported for Set '.$validated['set_number']);
}



    // /**
    //  * Update the status of a specific damage report.
    //  */
    // public function updateStatus(Request $request, $id)
    // {
    //     $request->validate([
    //         'status' => 'required|string'
    //     ]);

    //     $report = EquipmentDamageReport::findOrFail($id);
    //     $report->update([
    //         'status' => $request->status
    //     ]);

    //     return redirect()->back()->with('success', 'Status updated successfully.');
    // }
    // public function approve(EquipmentDamageReport $report)
    // {
    //     DB::transaction(function () use ($report) {
    //         // Approve all reports from this booking for this set
            
    //         EquipmentDamageReport::where('booking_id', $report->booking_id)
    //             ->where('set_number', $report->set_number)
    //             ->update(['status' => 'approved']);
              
    //         // Mark all equipment in set as damaged
    //         Equipment::where('set', $report->set_number)
    //             ->whereIn('id', function($query) use ($report) {
    //                 $query->select('id')
    //                     ->from('equipment')
    //                     ->where('id', $report->equipment_id)
    //                     ->where('set', $report->set_number)
    //                     ->update(['availability_status' => 'damaged']);
    //             });           
    //     });

    //     return back()->with('success', 
    //         "Set {$report->set_number} from Booking #{$report->booking_id} approved and marked damaged");
    // }

    // public function reject( EquipmentDamageReport $report)
    // {
    //     DB::transaction(function () use ($report) {
    //         // Approve all reports from this booking for this set
            
    //         EquipmentDamageReport::where('booking_id', $report->booking_id)
    //             ->where('set_number', $report->set_number)
    //             ->update(['status' => 'rejected']);
              
    //         // Mark all equipment in set as damaged
    //         Equipment::where('set', $report->set_number)
    //             ->whereIn('id', function($query) use ($report) {
    //                 $query->select('id')
    //                     ->from('equipment')
    //                     ->where('id', $report->equipment_id)
    //                     ->where('set', $report->set_number);
    //             })
    //             ->update(['availability_status' => 'damaged']);
            
    //     });
        
    //   return back()->with('success', 'Report rejected');
    // }


    public function show(EquipmentDamageReport $report)
{
    // Ensure the user can only view their own reports
    if ($report->user_id !== auth()->id()) {
        abort(403);
    }

    // Load related data
    $report->load(['equipment.sport', 'booking']);

    return view('user_equipment_reports.show', compact('report'));
}

    
}


