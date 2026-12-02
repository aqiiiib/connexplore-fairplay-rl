<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BookingFeedback;
use Illuminate\Http\Request;

class BookingFeedbackController extends Controller
{
    public function index()
    {
        $feedbacks = BookingFeedback::with(['user', 'booking'])
            ->latest()
            ->paginate(10);
            
        return view('admin.feedback.index', compact('feedbacks'));
    }

    // public function show(BookingFeedback $feedback)
    // {
    //     return view('admin.feedback.show', compact('feedback'));
    // }

    // public function destroy(BookingFeedback $feedback)
    // {
    //     $feedback->delete();
    //     return redirect()->route('admin.feedback.index')
    //            ->with('success', 'Feedback deleted successfully');
    // }
}
