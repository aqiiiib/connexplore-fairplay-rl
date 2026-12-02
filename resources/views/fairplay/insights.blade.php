<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Insights | Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-900 text-white min-h-screen">
    <nav class="bg-gray-800 px-6 py-4 flex justify-between items-center">
        <a href="{{ route('admin') }}" class="text-xl font-bold">ConneXplore Admin</a>
        <a href="{{ route('admin') }}" class="hover:text-blue-400"><i class="fas fa-arrow-left mr-1"></i> Dashboard</a>
    </nav>

    <main class="max-w-6xl mx-auto px-6 py-10 space-y-10">
        <div>
            <h1 class="text-3xl font-bold"><i class="fas fa-brain mr-2 text-blue-400"></i>FairPlay-RL AI Insights</h1>
            <p class="text-gray-400 mt-1">Booking decisions from the reinforcement learning agent and behaviour flagged by anomaly detection.</p>
        </div>

        @if ($serviceDown)
            <div class="bg-yellow-600/20 text-yellow-300 rounded-lg p-4">
                The AI service is not running. Bookings are being confirmed first-come-first-served until it is started
                (<code>python api.py</code> in the <code>fairplay_ai</code> folder).
            </div>
        @endif

        <section class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="bg-gray-800 rounded-lg p-5">
                <p class="text-gray-400 text-sm">Confirmed by AI</p>
                <p class="text-3xl font-bold text-green-400">{{ $counts['confirmed'] }}</p>
            </div>
            <div class="bg-gray-800 rounded-lg p-5">
                <p class="text-gray-400 text-sm">On the waitlist</p>
                <p class="text-3xl font-bold text-yellow-400">{{ $counts['waitlisted'] }}</p>
            </div>
            <div class="bg-gray-800 rounded-lg p-5">
                <p class="text-gray-400 text-sm">Waitlisted, no set left</p>
                <p class="text-3xl font-bold text-red-400">{{ $counts['not_served'] }}</p>
            </div>
        </section>

        <section>
            <h2 class="text-xl font-semibold mb-3"><i class="fas fa-triangle-exclamation mr-2 text-red-400"></i>Unusual booking behaviour</h2>
            <p class="text-gray-400 text-sm mb-3">Isolation Forest checked {{ $checked }} students with at least 3 bookings.</p>
            @if (empty($flagged))
                <div class="bg-gray-800 rounded-lg p-5 text-gray-300">No students flagged.</div>
            @else
                <table class="w-full bg-gray-800 rounded-lg overflow-hidden">
                    <thead class="bg-gray-700 text-left text-sm">
                        <tr><th class="px-4 py-3">Student</th><th class="px-4 py-3">Why flagged</th><th class="px-4 py-3">Anomaly score</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($flagged as $f)
                            <tr class="border-t border-gray-700">
                                <td class="px-4 py-3">{{ $f['name'] }} (ID {{ $f['user_id'] }})</td>
                                <td class="px-4 py-3">{{ ucfirst($f['reason']) }}</td>
                                <td class="px-4 py-3">{{ $f['score'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>

        <section>
            <h2 class="text-xl font-semibold mb-3"><i class="fas fa-hourglass-half mr-2 text-yellow-400"></i>Waitlist</h2>
            <p class="text-gray-400 text-sm mb-3">Resolved automatically 1 hour before each session (<code>php artisan fairplay:resolve-waitlist</code>).</p>
            @if ($waitlisted->isEmpty())
                <div class="bg-gray-800 rounded-lg p-5 text-gray-300">Nobody is waiting.</div>
            @else
                <table class="w-full bg-gray-800 rounded-lg overflow-hidden">
                    <thead class="bg-gray-700 text-left text-sm">
                        <tr><th class="px-4 py-3">Student</th><th class="px-4 py-3">Sport</th><th class="px-4 py-3">Date</th><th class="px-4 py-3">Slot</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($waitlisted as $b)
                            <tr class="border-t border-gray-700">
                                <td class="px-4 py-3">{{ $b->user_name }}</td>
                                <td class="px-4 py-3">{{ $b->sport_name }}</td>
                                <td class="px-4 py-3">{{ $b->date->format('M j, Y') }}</td>
                                <td class="px-4 py-3">{{ $b->time_slot }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>

        <section>
            <h2 class="text-xl font-semibold mb-3"><i class="fas fa-robot mr-2 text-blue-400"></i>Recent AI booking decisions</h2>
            @if ($decisions->isEmpty())
                <div class="bg-gray-800 rounded-lg p-5 text-gray-300">No bookings have been made through the AI yet.</div>
            @else
                <table class="w-full bg-gray-800 rounded-lg overflow-hidden text-sm">
                    <thead class="bg-gray-700 text-left">
                        <tr><th class="px-4 py-3">Student</th><th class="px-4 py-3">Sport / slot</th><th class="px-4 py-3">AI decision</th><th class="px-4 py-3">Status now</th><th class="px-4 py-3">Reason</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($decisions as $b)
                            <tr class="border-t border-gray-700 align-top">
                                <td class="px-4 py-3">{{ $b->user_name }}</td>
                                <td class="px-4 py-3">{{ $b->sport_name }}<br><span class="text-gray-400">{{ $b->date->format('M j') }}, {{ $b->time_slot }}</span></td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-1 rounded-full {{ $b->ai_decision === 'accept' ? 'bg-green-600/30 text-green-300' : 'bg-yellow-600/30 text-yellow-300' }}">
                                        {{ $b->ai_decision === 'accept' ? 'Confirm' : 'Waitlist' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">{{ str_replace('_', ' ', $b->status) }}</td>
                                <td class="px-4 py-3 text-gray-400">{{ $b->ai_reason }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>
    </main>
</body>
</html>
