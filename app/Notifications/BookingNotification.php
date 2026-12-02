<?php
namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BookingNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public $booking;
    public $action; // 'created', 'updated', or 'cancelled'

    public function __construct($booking, $action)
    {
        $this->booking = $booking;
        $this->action = $action;
    }

    public function via($notifiable)
    {
        return ['mail'];
    }

    public function toMail($notifiable)
    {
        $subject = "Booking " . ucfirst($this->action);
        $message = (new MailMessage)
                    ->subject($subject)
                    ->greeting('Hello ' . $this->booking->user->name . '!');

        switch ($this->action) {
            case 'created':
                $message->line('Your booking has been confirmed.')
                        ->line('Sport: ' . $this->booking->sport->name)
                        ->line('Date: ' . $this->booking->date->format('M d, Y'))
                        ->line('Time: ' . $this->booking->time_slot)
                        ->line('Location: ' . $this->booking->location->name)
                        ->action('View Booking', route('bookings.show', $this->booking));
                break;
                
            case 'updated':
                $message->line('Your booking has been updated.')
                        ->line('Sport: ' . $this->booking->sport->name)
                        ->line('New Date: ' . $this->booking->date->format('M d, Y'))
                        ->line('New Time: ' . $this->booking->time_slot)
                        ->line('Location: ' . $this->booking->location->name)
                        ->action('View Booking', url('bookings.show' , $this->booking->id));
                break;
                
            case 'cancelled':
                $message->line('Your booking has been cancelled.')
                        ->line('Sport: ' . $this->booking->sport->name)
                        ->line('Date: ' . $this->booking->date->format('M d, Y'))
                        ->line('Time: ' . $this->booking->time_slot)
                        ->line('Location: ' . $this->booking->location->name)
                        ->line('We hope to see you again soon!');

                break;
        }

        return $message;
    }
}