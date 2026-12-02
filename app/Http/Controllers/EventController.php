<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Gameplay;
use Illuminate\Support\Facades\Auth;
use App\Notifications\PlayerJoinedNotification;
use Illuminate\Support\Facades\Notification;

class EventController extends Controller
{
    // In your EventsController or similar
public function index()
{
    $gameplays = Gameplay::with(['booking.sport', 'booking.location', 'creator'])
        ->whereHas('booking', function($query) {
            $query->where('date', '>=', now()->toDateString())
                  ->orWhere(function($q) {
                      $q->whereDate('date', now()->toDateString())
                        ->where('time_slot', '>', now()->format('H:i:s'));
                  });
        })
        ->orderBy('created_at')
        ->get();

    return view('users.events', compact( 'gameplays'));
}
// app/Http/Controllers/GameplayController.php
public function join(Gameplay $gameplay)
{
    // Check if gameplay is still available
    if (!$gameplay->isActive()) {
        return response()->json(['message' => 'This gameplay is no longer available'], 400);
    }

    // Check if user is already a participant
    if ($gameplay->participants->contains(auth()->id())) {
        return response()->json(['message' => 'You are already part of this gameplay'], 400);
    }

    // Check if there are available slots
    if ($gameplay->isFull()) {
        return response()->json(['message' => 'This gameplay is already full'], 400);
    }

    // Add user to participants
    $gameplay->participants()->attach(auth()->id());
    $gameplay->creator->notify(new PlayerJoinedNotification(auth()->user(), $gameplay));
    $gameplay->creator->notify((new \App\Notifications\PlayerJoinedNotification(auth()->user(), $gameplay))->onConnection('sync'));
    return response()->json(['message' => 'Successfully joined the gameplay']);
}

public function leave(Gameplay $gameplay)
{
    // Remove user from participants
    $gameplay->participants()->detach(auth()->id());

    // If no participants left (except possibly creator), delete the gameplay
    if ($gameplay->participants()->count() < 1) {
        $gameplay->delete();
        
    }

    return response()->json(['message' => 'Successfully you left the gameplay']);
}

}
