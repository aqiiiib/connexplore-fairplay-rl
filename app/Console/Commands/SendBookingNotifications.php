<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Booking;
use Carbon\Carbon;
use App\Notifications\BookingReminderNotification;
use App\Notifications\BookingEndedNotification;

class SendBookingNotifications extends Command
{
    protected $signature = 'bookings:send-notifications';
    protected $description = 'Send booking reminder and ended notifications';

    public function handle()
    {

    $now = Carbon::now();
    // Debug output
    $this->info("Current time: ".$now->toDateTimeString());
    
    // Send 5-minute reminders
    $reminderTime = $now->copy()->addMinutes(1);
    $this->info("Looking for bookings at: ".$reminderTime->format('H:i:s'));
    
    $bookingsForReminder = Booking::whereDate('date', $reminderTime->toDateString())
        ->whereTime('time_slot', $reminderTime->format('H:i:s'))
        ->with(['user', 'sport', 'location'])
        ->get();

    $this->info("Found ".$bookingsForReminder->count()." bookings to remind");
    
    // Rest of your code...
        foreach ($bookingsForReminder as $booking) {
            $booking->user->notify(new BookingReminderNotification($booking));
            $booking->user->notify((new \App\Notifications\BookingReminderNotification($booking))->onConnection('sync'));
            $this->info("Sent reminder for booking #{$booking->id}");
        }

        // Send booking ended notifications
        $endTime = $now->copy()->subMinutes(60); // Assuming 1-hour bookings
        $endedBookings = Booking::whereDate('date', $endTime->toDateString())
        ->whereTime('time_slot', $reminderTime->format('H:i:s'))           
         ->with(['user', 'sport', 'location'])
            ->get();

        foreach ($endedBookings as $booking) {
            $booking->user->notify(new BookingEndedNotification($booking));
            $booking->user->notify((new \App\Notifications\BookingEndedNotification($booking))->onConnection('sync'));
            $this->info("Sent ended notification for booking #{$booking->id}");
        }
    }
}