<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BookingReminderNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public $booking;

    public function __construct($booking)
    {
        $this->booking = $booking;
    }

    public function via($notifiable)
    {
        return ['mail'];
    }

    public function toMail($notifiable)
    {
        return (new MailMessage)
            ->subject('Reminder: Your booking starts soon!')
            ->line('Your ' . $this->booking->sport->name . ' booking is starting in 5 minutes.')
            ->line('Date: ' . $this->booking->date->format('M j, Y'))
            ->line('Time: ' . $this->booking->time_slot)
            ->line('Location: ' . $this->booking->location->name);
            }

    public function toArray($notifiable)
    {
        return [
            'message' => 'Your booking starts in 5 minutes',
            'booking_id' => $this->booking->id,
            'url' => route('bookings.show', $this->booking),
        ];
    }
}