<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PlayerJoinedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public $player;
    public $gameplay;

    public function __construct($player, $gameplay)
    {
        $this->player = $player;
        $this->gameplay = $gameplay;
    }

    public function via($notifiable)
    {
        return ['mail'];
    }

    public function toMail($notifiable)
    {
        return (new MailMessage)
            ->subject('New Player Joined Your Gameplay Session')
            ->greeting('Hello ' . $notifiable->name . '!')
            ->line($this->player->name . ' has joined your gameplay session.')
            ->line('Date: ' . $this->gameplay->booking->date->format('M j, Y'))
            ->line('Time: ' . $this->gameplay->booking->time_slot)
            ->action('View Session', route('bookings.show', $this->gameplay))
            ->line('Thank you for using our platform!');
    }
}