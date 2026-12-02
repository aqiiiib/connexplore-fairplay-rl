<?php

namespace Database\Seeders;

use App\Models\Location;
use App\Models\Sport;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Demo data for showing FairPlay-RL working (screenshots, viva demo).
 * Adds 19 students with about three weeks of past bookings, friend groups who
 * play together, one heavy booker and one student with an unusual booking burst.
 *
 * Run:  php artisan db:seed --class=DemoSeeder
 * All demo students log in with password: password
 * Safe to run again: demo students from an earlier run are removed first.
 */
class DemoSeeder extends Seeder
{
    protected array $slots = ['08:00-10:00', '10:00-12:00', '12:00-14:00', '14:00-16:00', '16:00-17:00', '18:00-20:00'];

    public function run(): void
    {
        mt_srand(7);
        $location = Location::first();
        $sports = Sport::pluck('id', 'name');

        $people = [
            // name, email prefix, favourite sport, bookings over 3 weeks, group
            ['Aqib Nazar',        'aqib',      'Badminton',    4, 'A'],
            ['Kavindu Perera',    'kavindu',   'Badminton',    9, 'A'],  // heavy booker
            ['Nimesha Fernando',  'nimesha',   'Badminton',    3, 'A'],
            ['Tharindu Silva',    'tharindu',  'Badminton',    2, 'A'],
            ['Sachini Jayasuriya','sachini',   'Badminton',    3, 'A'],
            ['Dilan Rathnayake',  'dilan',     'Futsal',       4, 'B'],
            ['Ishara Gunawardena','ishara',    'Futsal',       3, 'B'],
            ['Malith Bandara',    'malith',    'Futsal',       3, 'B'],
            ['Hasini Wickramasinghe','hasini', 'Futsal',       2, 'B'],
            ['Chamod Herath',     'chamod',    'Table Tennis', 3, 'C'],
            ['Piumi Senanayake',  'piumi',     'Table Tennis', 4, 'C'],
            ['Yasiru Dissanayake','yasiru',    'Table Tennis', 2, 'C'],
            ['Ruvini Karunaratne','ruvini',    'Pool',         3, 'D'],
            ['Shehan Abeysekara', 'shehan',    'Pool',         3, 'D'],
            ['Anjali Ranasinghe', 'anjali',    'Chess',        2, 'E'],
            ['Kasun Weerasinghe', 'kasun',     'Chess',        3, 'E'],
            ['Oshadi Mendis',     'oshadi',    'Carrom',       2, 'E'],
            ['Lahiru Samarasekara','lahiru',   'Carrom',       1, null],
            ['Ravindu Jayawardena','ravindu',  'Badminton',   12, null], // unusual burst
        ];

        // real email addresses for some demo students (booking emails go to these inboxes)
        $emails = ['aqib' => 'aqibnazar3@gmail.com'];

        // remove demo students (and their bookings and games) from an earlier run
        $old = User::whereIn('email', array_map(fn ($p) => "{$p[1]}@connexplore.test", $people))->pluck('id');
        // real accounts are never deleted: only the demo bookings made for them earlier are removed
        $realIds = User::whereIn('email', array_values($emails))->pluck('id');
        $demoBookingIds = DB::table('bookings')->whereIn('user_id', $realIds)->where('cbnumber', 'like', 'E3001%')->pluck('id');
        if ($demoBookingIds->isNotEmpty()) {
            $games = DB::table('gameplays')->whereIn('booking_id', $demoBookingIds)->pluck('id');
            DB::table('gameplay_participants')->whereIn('gameplay_id', $games)->delete();
            DB::table('gameplays')->whereIn('id', $games)->delete();
            DB::table('reserved_equipment')->whereIn('booking_id', $demoBookingIds)->delete();
            DB::table('bookings')->whereIn('id', $demoBookingIds)->delete();
        }
        if ($old->isNotEmpty()) {
            $oldGames = DB::table('gameplays')->whereIn('creator_id', $old)
                ->orWhereIn('booking_id', DB::table('bookings')->whereIn('user_id', $old)->pluck('id'))->pluck('id');
            DB::table('gameplay_participants')->whereIn('gameplay_id', $oldGames)->orWhereIn('user_id', $old)->delete();
            DB::table('gameplays')->whereIn('id', $oldGames)->delete();
            DB::table('reserved_equipment')->whereIn('booking_id', DB::table('bookings')->whereIn('user_id', $old)->pluck('id'))->delete();
            DB::table('bookings')->whereIn('user_id', $old)->delete();
            User::whereIn('id', $old)->delete();
        }

        $ids = [];
        foreach ($people as [$name, $prefix]) {
            $email = $emails[$prefix] ?? "{$prefix}@connexplore.test";
            // keep an account that already exists (and its password); otherwise create it
            $user = User::where('email', $email)->first() ?? User::forceCreate([
                'name' => $name,
                'email' => $email,
                'password' => Hash::make('password'),
                'role' => 2,
                'email_verified_at' => now(),
                'otp_verified_at' => now(),
            ]);
            $ids[$prefix] = $user->id;
        }

        $today = Carbon::today();
        $bookingsByGroup = [];
        foreach ($people as $i => [$name, $prefix, $fav, $count, $group]) {
            for ($k = 0; $k < $count; $k++) {
                $sportName = mt_rand(1, 10) <= 8 ? $fav : $sports->keys()->random();
                if ($prefix === 'ravindu') {
                    // twelve bookings all packed into the last week, each made ~6 days ahead
                    $date = $today->copy()->subDays(mt_rand(1, 6));
                    $lead = mt_rand(140, 160);
                } else {
                    $date = $today->copy()->subDays(mt_rand(1, 21));
                    $lead = $prefix === 'kavindu' ? mt_rand(40, 70) : mt_rand(3, 36);
                }
                $slot = $this->slots[array_rand($this->slots)];
                $created = $date->copy()->setTimeFromTimeString(explode('-', $slot)[0])->subHours($lead);

                $bookingId = DB::table('bookings')->insertGetId([
                    'user_id' => $ids[$prefix],
                    'user_name' => $name,
                    'cbnumber' => 'E' . (300100 + $i), // ESOFT-style student ID
                    'sport_id' => $sports[$sportName],
                    'sport_name' => $sportName,
                    'location_id' => $location->id,
                    'location_name' => $location->branch,
                    'date' => $date->format('Y-m-d') . ' 00:00:00',
                    'time_slot' => $slot,
                    'set_number' => 1,
                    'status' => 'confirmed',
                    'created_at' => $created,
                    'updated_at' => $created,
                ]);
                if ($group) {
                    $bookingsByGroup[$group][] = [$bookingId, $prefix, $created];
                }
            }
        }

        // Friends join each other's games: this builds the co-play graph for the GNN
        $members = [];
        foreach ($people as [, $prefix, , , $group]) {
            if ($group) {
                $members[$group][] = $prefix;
            }
        }
        foreach ($bookingsByGroup as $group => $list) {
            foreach (array_slice($list, 0, 4) as [$bookingId, $creator, $created]) {
                $others = array_values(array_diff($members[$group], [$creator]));
                shuffle($others);
                $joiners = array_slice($others, 0, min(2, count($others)));
                $gameId = DB::table('gameplays')->insertGetId([
                    'booking_id' => $bookingId,
                    'creator_id' => $ids[$creator],
                    'max_players' => 4,
                    'current_players' => 1 + count($joiners),
                    'status' => 'completed',
                    'created_at' => $created,
                    'updated_at' => $created,
                ]);
                foreach (array_merge([$creator], $joiners) as $p) {
                    DB::table('gameplay_participants')->insert([
                        'gameplay_id' => $gameId,
                        'user_id' => $ids[$p],
                        'joined_at' => $created,
                        'created_at' => $created,
                        'updated_at' => $created,
                    ]);
                }
            }
        }

        // A classmate from outside the usual group sometimes joins in
        $extraGame = DB::table('gameplays')->insertGetId([
            'booking_id' => $bookingsByGroup['A'][0][0],
            'creator_id' => $ids['nimesha'],
            'max_players' => 4,
            'current_players' => 2,
            'status' => 'completed',
            'created_at' => now()->subDays(5),
            'updated_at' => now()->subDays(5),
        ]);
        foreach (['nimesha', 'chamod'] as $p) {
            DB::table('gameplay_participants')->insert([
                'gameplay_id' => $extraGame, 'user_id' => $ids[$p],
                'joined_at' => now()->subDays(5), 'created_at' => now()->subDays(5), 'updated_at' => now()->subDays(5),
            ]);
        }

        $this->command?->info('Demo data added: 19 students (password: password), including aqibnazar3@gmail.com and kavindu@connexplore.test (heavy booker).');
    }
}
