<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BookingEndedNotification extends Notification implements ShouldQueue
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
            ->subject('Your booking has ended')
            ->line('Your ' . $this->booking->sport->name . ' booking has now ended.')
            ->line('We hope you had a great session!')
            ->line('Date: ' . $this->booking->date->format('M j, Y'))
            ->line('Time: ' . $this->booking->time_slot)
            ->line('Location: ' . $this->booking->location->name)
            ->action('Leave Feedback', route('bookings.feedback', $this->booking));
    }

    public function toArray($notifiable)
    {
        return [
            'message' => 'Your booking has ended',
            'booking_id' => $this->booking->id,
            'url' => route('bookings.feedback', $this->booking),
        ];
    }
}