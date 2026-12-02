<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Carbon\Carbon;

class Gameplay extends Model
{
    protected $fillable = [
        'booking_id',
        'creator_id',
        'max_players',
        'current_players',
        'status'
    ];

    /**
     * The booking this gameplay is associated with
     */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /**
     * The user who created this gameplay
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    /**
     * Users who have joined this gameplay
     */
    public function participants(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'gameplay_participants')
            ->withTimestamps()
            ->withPivot('joined_at');
    }

    /**
     * Check if gameplay has available slots
     */
    public function getAvailableSlotsAttribute(): int
    {
        return $this->max_players - $this->current_players;
    }

    /**
     * Check if gameplay is full
     */
    public function getIsFullAttribute(): bool
    {
        return $this->available_slots <= 0;
    }

    /**
     * Add a participant to the gameplay
     */
    public function addParticipant(User $user): void
    {
        if ($this->isFull) {
            throw new \Exception('Gameplay is already full');
        }

        if ($this->participants()->where('user_id', $user->id)->exists()) {
            throw new \Exception('User already joined this gameplay');
        }

        $this->participants()->attach($user->id);
        $this->increment('current_players');

        if ($this->isFull) {
            $this->update(['status' => 'full']);
        }
    }

    /**
     * Remove a participant from the gameplay
     */
    public function removeParticipant(User $user): void
    {
        if (!$this->participants()->where('user_id', $user->id)->exists()) {
            throw new \Exception('User is not part of this gameplay');
        }

        $this->participants()->detach($user->id);
        $this->decrement('current_players');

        if ($this->status === 'full') {
            $this->update(['status' => 'open']);
        }
    }
public function isActive()
{
    $booking = $this->booking;
    $endTime = Carbon::parse($booking->date->format('Y-m-d') . ' ' . explode('-', $booking->time_slot)[1]);
    
    return now()->lt($endTime);
}

public function isFull()
{
    return $this->participants->count() >= $this->max_players;
}
public function isParticipant($userId)
{
    return $this->participants()->where('user_id', $userId)->exists();
}
}