<?php

use App\Models\Booking;
use App\Models\Equipment;
use App\Models\ReservedEquipment;
use Carbon\Carbon;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
 * FairPlay-RL waitlist resolution.
 * One hour before a session starts, any free equipment set goes to waitlisted
 * students, those with the fewest bookings in the last 4 weeks first (the same
 * rule the reinforcement learning agent was trained with). Anyone left over is
 * marked "not_served".
 * Use --all to resolve every waitlisted booking now (handy for a demo).
 */
Artisan::command('fairplay:resolve-waitlist {--all}', function () {
    $now = Carbon::now();
    $waiting = Booking::where('status', 'waitlisted')->get()->filter(function ($b) use ($now) {
        $start = Carbon::parse($b->date->format('Y-m-d') . ' ' . explode('-', $b->time_slot)[0]);
        return $this->option('all') || $now->gte($start->copy()->subHour());
    });

    $confirmed = 0;
    $notServed = 0;
    foreach ($waiting->groupBy(fn ($b) => "{$b->sport_id}|{$b->location_id}|{$b->date->format('Y-m-d')}|{$b->time_slot}") as $group) {
        $first = $group->first();
        $date = $first->date->format('Y-m-d');

        $allSets = Equipment::where('sport_id', $first->sport_id)->where('location_id', $first->location_id)
            ->pluck('set')->unique();
        $takenSets = ReservedEquipment::whereDate('date', $date)->where('time_slot', $first->time_slot)
            ->whereIn('equipment_id', Equipment::where('sport_id', $first->sport_id)->where('location_id', $first->location_id)->pluck('id'))
            ->pluck('set')->unique();
        $freeSets = $allSets->diff($takenSets)->values();

        $ordered = $group->sortBy(fn ($b) => [
            Booking::where('user_id', $b->user_id)->where('status', 'confirmed')
                ->whereDate('date', '>=', $now->copy()->subDays(28))->count(),
            $b->created_at,
        ]);

        foreach ($ordered as $booking) {
            if ($freeSets->isEmpty()) {
                $booking->update(['status' => 'not_served']);
                $notServed++;
                continue;
            }
            $set = $freeSets->contains($booking->set_number) ? $booking->set_number : $freeSets->first();
            $freeSets = $freeSets->reject(fn ($s) => $s == $set)->values();
            $booking->update(['status' => 'confirmed', 'set_number' => $set]);
            $booking->reserveSetEquipment($date, $booking->time_slot);
            $confirmed++;
        }
    }
    $this->info("Waitlist resolved: {$confirmed} confirmed, {$notServed} not served.");
})->purpose('Confirm waitlisted bookings fairly 1 hour before each session');

Schedule::command('fairplay:resolve-waitlist')->everyFiveMinutes();
