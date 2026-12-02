<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingFeedback;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BookingFeedbackController extends Controller
{
    // Show feedback form
    public function create(Booking $booking)
    {
        // Only allow feedback for user's own bookings
        if ($booking->user_id != Auth::id()) {
            abort(403, 'Unauthorized action.');
        }
        
        // Check if booking is eligible for feedback
        if (!$booking->canBeRated()) {
            return redirect()->route('bookings.my')
                ->with('error', 'This booking cannot be rated yet.');
        }
        
        // Prevent duplicate feedback
        if ($booking->feedback) {
            return redirect()->route('bookings.my')
                ->with('error', 'You have already submitted feedback for this booking.');
        }

        return view('bookings.feedback', compact('booking'));
    }

    // Store feedback
    public function store(Request $request, Booking $booking)
    {
        // Validate input
        $validated = $request->validate([
            'rating' => 'required|integer|between:1,5',
            'comments' => 'nullable|string|max:1000',

        ]);

        // Create feedback
        $booking->feedback()->create([
            'user_id' => Auth::id(),
            'rating' => $validated['rating'],
            'comments' => $validated['comments'],
           
        ]);

        return redirect()->route('bookings.my')
            ->with('success', 'Thank you for your feedback!');
    }
}