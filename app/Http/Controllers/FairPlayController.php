<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Services\FairPlayAI;
use Illuminate\Support\Facades\Auth;

/**
 * Pages that show the FairPlay-RL AI results inside ConneXplore.
 */
class FairPlayController extends Controller
{
    /** Students: suggested teammates from the graph neural network. */
    public function teammates()
    {
        $result = FairPlayAI::recommend(Auth::id(), 5);

        return view('fairplay.teammates', [
            'peers' => $result['peers'] ?? [],
            'serviceDown' => $result === null,
        ]);
    }

    /** Admin: flagged students, the waitlist, and recent AI booking decisions. */
    public function insights()
    {
        $anomalies = FairPlayAI::anomalies();

        return view('fairplay.insights', [
            'flagged' => $anomalies['flagged'] ?? [],
            'checked' => $anomalies['checked'] ?? 0,
            'serviceDown' => $anomalies === null,
            'waitlisted' => Booking::where('status', 'waitlisted')->orderBy('date')->get(),
            'decisions' => Booking::whereNotNull('ai_decision')->latest()->take(15)->get(),
            'counts' => [
                'confirmed' => Booking::where('status', 'confirmed')->whereNotNull('ai_decision')->count(),
                'waitlisted' => Booking::where('status', 'waitlisted')->count(),
                'not_served' => Booking::where('status', 'not_served')->count(),
            ],
        ]);
    }
}
