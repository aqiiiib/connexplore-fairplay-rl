<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BookingFeedback extends Model
{
    protected $fillable = [
        'booking_id',
        'user_id',
        'rating',
        'comments'
    ];

    // Relationship to Booking
    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    // Relationship to User
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
