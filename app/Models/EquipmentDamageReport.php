<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EquipmentDamageReport extends Model
{
    protected $fillable = [
        'user_id',
        'booking_id',
        'equipment_id',
        'set_number',
        'booking_date',
        'booking_time_slot',
        'type',
        'description',
        'image_path',
        'status',
    ];
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }
    public function equipment()
    {
        return $this->belongsTo(Equipment::class);
    }
}

