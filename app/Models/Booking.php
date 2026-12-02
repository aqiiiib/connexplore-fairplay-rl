<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB; 
use Illuminate\Notifications\Notifiable; // Add this line
use Carbon\Carbon;

class Booking extends Model
{
    use HasFactory, Notifiable; 

    protected $fillable = [
        'user_id',
        'user_name',
        'cbnumber',
        'sport_id',
        'sport_name',
        'location_id',
        'location_name',
        'date',
        'time_slot',
        'set_number',
        'status',
        'ai_decision',
        'ai_reason',
    ];

    // app/Models/Booking.php
protected $casts = [
    'date' => 'date', // This automatically casts the date to a Carbon instance
];

/**
     * Reserve all equipment in a set for a time slot
     */
    public function reserveSetEquipment($date, $timeSlot)
    {
        try {
            return DB::transaction(function () use ($date, $timeSlot) {
                $equipmentItems = Equipment::where('sport_id', $this->sport_id)
                    ->where('location_id', $this->location_id)
                    ->where('set', $this->set_number)
                    ->get();
    
                $createdReservations = [];
                
                foreach ($equipmentItems as $equipment) {
                    $reservation = ReservedEquipment::create([
                        'equipment_id' => $equipment->id,
                        'booking_id' => $this->id,
                        'time_slot' => $timeSlot,
                        'set' => $this->set_number,
                        'date' => $date
                    ]);
                    
                    $createdReservations[] = $reservation;
                    
                    // Update equipment status
                    $equipment->update(['availability_status' => 'reserved']);
                }
    
                \Log::info('Reservations created:', $createdReservations);
                return $createdReservations;
            });
        } catch (\Exception $e) {
            \Log::error('Reservation failed:', ['error' => $e->getMessage()]);
            throw $e;
        }
    }
    

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function sport()
    {
        return $this->belongsTo(sport::class);
    }


public function reservedEquipment()
{
    return $this->hasMany(ReservedEquipment::class);
}

    public function location()
    {
        return $this->belongsTo(Location::class);
    }


    public function canBeEdited()
{
    // Example: Only allow editing if the booking date is in the future
    $bookingDateTime = Carbon::parse($this->date . ' ' . $this->time);
    return $this->date->istoday()||$this->date->isfuture();

    $bookingStart = Carbon::parse($this->date->format('Y-m-d') . ' ' . explode('-', $this->time_slot)[0]);
    return now()->lt($bookingStart->subHour());
}


public function canBeCancelled()
{
    // Assuming you have a 'date' and 'time' field or similar
    $bookingDateTime = Carbon::parse($this->date . ' ' . $this->time);
    return $this->date->isFuture();
    
   
}
public function equipmentReports()
{
    return $this->hasMany(EquipmentDamageReport::class);
}

public function equipment()
{
    return $this->belongsToMany(Equipment::class, 'reserved_equipment', 'booking_id', 'equipment_id')
    ->withPivot(['date', 'time_slot'])
    ->select('equipment.*');
    
}
/**
 * The gameplay associated with this booking (if any)
 */
public function gameplay()
{
    return $this->hasOne(Gameplay::class);
}

/**
 * Check if this booking has an associated gameplay
 */
public function isGameplay(): bool
{
    return $this->gameplay !== null;
}

/**
 * Check if gameplay can be created for this booking
 */
public function canCreateGameplay(): bool
{
    // Only allow gameplay creation for future bookings
    return $this->date->isFuture() && !$this->isGameplay();
}



public function feedback()
{
    return $this->hasOne(BookingFeedback::class);
}

public function canBeRated()
{
    // Get booking start time
    $bookingStart = Carbon::parse($this->date->format('Y-m-d') . ' ' . explode('-', $this->time_slot)[0]);
    
    // Booking can be rated if it's in the past
    return now()->gt($bookingStart);
}

}
