<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Suggested Teammates | ConneXplore</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-900 text-white min-h-screen">
    <nav class="bg-gray-800 px-6 py-4 flex justify-between items-center">
        <a href="{{ url('/index') }}" class="text-xl font-bold">ConneXplore</a>
        <div class="space-x-4">
            <a href="{{ url('/index') }}" class="hover:text-blue-400">Home</a>
            <a href="{{ route('users.sports-page') }}" class="hover:text-blue-400">Sports</a>
            <a href="{{ route('bookings.my') }}" class="hover:text-blue-400">My Bookings</a>
        </div>
    </nav>

    <main class="max-w-3xl mx-auto px-6 py-10">
        <h1 class="text-3xl font-bold mb-2"><i class="fas fa-user-friends mr-2 text-blue-400"></i>Suggested teammates</h1>
        <p class="text-gray-400 mb-8">
            Picked by FairPlay-RL's graph neural network from who has played together and which sports each student books.
        </p>

        @if ($serviceDown)
            <div class="bg-yellow-600/20 text-yellow-300 rounded-lg p-4">
                The AI service is not running right now, so suggestions are unavailable.
                Start it with <code>python api.py</code> in the <code>fairplay_ai</code> folder.
            </div>
        @elseif (empty($peers))
            <div class="bg-gray-800 rounded-lg p-6 text-gray-300">
                No suggestions yet. Make a few bookings or join a game and check back.
            </div>
        @else
            <div class="space-y-3">
                @foreach ($peers as $i => $peer)
                    <div class="bg-gray-800 rounded-lg p-5 flex items-center justify-between">
                        <div class="flex items-center">
                            <div class="w-10 h-10 rounded-full bg-blue-600 flex items-center justify-center font-bold mr-4">
                                {{ strtoupper(substr($peer['name'], 0, 1)) }}
                            </div>
                            <div>
                                <p class="font-semibold">{{ $peer['name'] }}</p>
                                <p class="text-sm text-gray-400">{{ ucfirst($peer['reason']) }}</p>
                            </div>
                        </div>
                        <span class="text-sm text-gray-400">#{{ $i + 1 }}</span>
                    </div>
                @endforeach
            </div>
        @endif
    </main>
</body>
</html>
