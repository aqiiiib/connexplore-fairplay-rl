<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings | ConneXplore</title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(rgba(0, 0, 0, 0.85), rgba(0, 0, 0, 0.85)),
                        url('{{ asset('images/bg.webp') }}') no-repeat center center fixed;
            background-size: cover;
            min-height: 100vh;
        }

        .glass-card {
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .hover-scale {
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .hover-scale:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
        }

        .profile-dropdown {
            position: relative;
        }

        .profile-dropdown-content {
            display: none;
            position: absolute;
            right: 0;
            background-color: rgba(31, 41, 55, 0.9);
            backdrop-filter: blur(8px);
            border-radius: 0.5rem;
            overflow: hidden;
            z-index: 50;
            min-width: 180px;
        }

        .profile-dropdown:hover .profile-dropdown-content {
            display: block;
        }

        .profile-dropdown-content a {
            display: block;
            padding: 0.5rem 1rem;
            color: #d1d5db;
            text-decoration: none;
        }

        .profile-dropdown-content a:hover {
            background-color: rgba(55, 65, 81, 0.81);
        }

        @media (max-width: 768px) {
            .responsive-table {
                overflow-x: auto;
                white-space: nowrap;
            }

            .action-buttons {
                display: flex;
                flex-direction: column;
                gap: 0.5rem;
            }
        }
    </style>
</head>
<body class="text-gray-100">
    <!-- Navbar -->
    <nav class="bg-gray-900/80 backdrop-blur-md py-4 shadow-lg sticky top-0 z-10">
        <div class="container mx-auto px-4 flex items-center justify-between">
            <div class="flex items-center space-x-4">
                <img src="{{ asset('images/logo.png') }}" alt="Logo" class="h-10">
                <h1 class="text-xl md:text-2xl font-bold bg-gradient-to-r from-blue-400 to-purple-500 bg-clip-text text-transparent">
                    ConneXplore
                </h1>
            </div>
            <div class="flex items-center space-x-4">
                <div class="profile-dropdown">
                    <button class="flex items-center space-x-2 text-white focus:outline-none">
                        <i class="fas fa-user-circle text-2xl"></i>
                        <span class="hidden md:inline">{{ Auth::user()->name }}</span>
                        <i class="fas fa-caret-down"></i>
                    </button>
                    <div class="profile-dropdown-content">
                        <a href="{{ url('/index') }}"><i class="fas fa-home mr-2"></i> Home</a>
                        <a href="{{ route('bookings.my') }}"><i class="fas fa-calendar-alt mr-2"></i> My Bookings</a>
                        <a href="{{ route('equipment_damage_reports.create') }}"><i class="fas fa-exclamation-triangle mr-2"></i> Report Damage</a>
                        <a href="{{ route('equipment_damage_reports.index') }}"><i class="fas fa-list-alt mr-2"></i> View Reports</a>
                    </div>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-md transition">
                        <i class="fas fa-sign-out-alt"></i>
                        <span class="hidden md:inline ml-2">Logout</span>
                    </button>
                </form>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="container mx-auto px-4 py-8">
        <div class="glass-card rounded-xl p-6 shadow-lg">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-8">
                <div>
                    <h2 class="text-2xl md:text-3xl font-bold mb-2">My Bookings</h2>
                    <p class="text-gray-300">View and manage your equipment bookings</p>
                </div>
                <div class="mt-4 md:mt-0">
                    <a href="{{ route('index') }}" class="inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition">
                        <i class="fas fa-home mr-2"></i> Return Home
                    </a>
                </div>
            </div>

            <!-- Alerts -->
            @if(session('success'))
                <div class="mb-6 p-4 bg-green-600/20 border border-green-500 rounded-lg flex items-start">
                    <i class="fas fa-check-circle text-green-400 mt-1 mr-3"></i>
                    <p class="font-medium text-green-100">{{ session('success') }}</p>
                </div>
            @endif

            @if(session('error'))
                <div class="mb-6 p-4 bg-red-600/20 border border-red-500 rounded-lg flex items-start">
                    <i class="fas fa-exclamation-circle text-red-400 mt-1 mr-3"></i>
                    <p class="font-medium text-red-100">{{ session('error') }}</p>
                </div>
            @endif

            <!-- Feedback Stats -->
            @if (!$bookings->isEmpty())
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                    <div class="glass-card p-4 rounded-lg flex items-center">
                        <div class="p-3 rounded-full bg-blue-600/20 text-blue-400 mr-4">
                            <i class="fas fa-calendar-alt text-xl"></i>
                        </div>
                        <div>
                            <p class="text-gray-400 text-sm">Total Bookings</p>
                            <p class="text-2xl font-bold">{{ $bookings->count() }}</p>
                        </div>
                    </div>
                    <div class="glass-card p-4 rounded-lg flex items-center">
                        <div class="p-3 rounded-full bg-green-600/20 text-green-400 mr-4">
                            <i class="fas fa-check-circle text-xl"></i>
                        </div>
                        <div>
                            <p class="text-gray-400 text-sm">Feedback Given</p>
                            <p class="text-2xl font-bold">{{ $bookings->where('feedback', '!==', null)->count() }}</p>
                        </div>
                    </div>
                    <div class="glass-card p-4 rounded-lg flex items-center">
                        <div class="p-3 rounded-full bg-yellow-600/20 text-yellow-400 mr-4">
                            <i class="fas fa-star text-xl"></i>
                        </div>
                        <div>
                            <p class="text-gray-400 text-sm">Pending Feedback</p>
                            <p class="text-2xl font-bold">{{ $bookings->filter(fn($b) => $b->canBeRated() && !$b->feedback)->count() }}</p>
                        </div>
                    </div>
                </div>
            @endif

            <!-- Bookings Table -->
            @if ($bookings->isEmpty())
                <div class="text-center py-12 glass-card rounded-lg">
                    <i class="fas fa-calendar-times text-5xl text-gray-400 mb-4"></i>
                    <h3 class="text-xl font-semibold text-gray-300">No bookings found</h3>
                    <p class="text-gray-400 mt-2">You haven't made any equipment bookings yet.</p>
                    <div class="mt-6 bg-gray-800/50 p-4 rounded-lg inline-block">
                        <p class="text-gray-300">After completing bookings, you can provide feedback to help us improve!</p>
                    </div>
                </div>
            @else
                <div class="responsive-table overflow-x-auto rounded-lg">
                    <table class="w-full">
                        <thead class="bg-gray-700/50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase">Student ID</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase">Sport</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase">Set</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase">Location</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase">Date</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase">Time</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase">Status</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-300 uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-700/50">
                            @foreach ($bookings as $booking)
                                <tr class="hover:bg-gray-700/20 hover-scale">
                                    <td class="px-6 py-4">{{ $booking->cbnumber }}</td>
                                    <td class="px-6 py-4">{{ $booking->sport_name }}</td>
                                    <td class="px-6 py-4">{{ $booking->set_number }}</td>
                                    <td class="px-6 py-4">{{ $booking->location_name }}</td>
                                    <td class="px-88 py-4">{{ $booking->date->format('M j, Y') }}</td>
                                    <td class="px-6 py-4">
                                        {{ $booking->time_slot }}
                                        @if(($booking->status ?? 'confirmed') !== 'confirmed')
                                            <span class="block mt-1 text-xs {{ $booking->status === 'waitlisted' ? 'text-yellow-400' : 'text-red-400' }}">
                                                {{ $booking->status === 'waitlisted' ? 'Waitlisted' : 'Not served (slot full)' }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4">
                                        @if($booking->feedback)
                                            <span class="inline-flex items-center px-2 py-1 bg-green-600/20 text-green-400 rounded-full text-xs">
                                                <i class="fas fa-check-circle mr-1"></i> Feedback Submitted
                                            </span>
                                        @elseif($booking->canBeRated())
                                            <span class="inline-flex items-center px-2 py-1 bg-yellow-600/20 text-yellow-400 rounded-full text-xs">
                                                <i class="fas fa-exclamation-circle mr-1"></i> Feedback Due
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2 py-1 bg-blue-600/20 text-blue-400 rounded-full text-xs">
                                                <i class="fas fa-clock mr-1"></i> Upcoming
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <div class="action-buttons flex flex-col sm:flex-row sm:space-x-2">
                                            @if($booking->canBeEdited())
                                                <a href="{{ route('bookings.edit', $booking->id) }}" class="px-3 py-1 bg-blue-600 hover:bg-blue-700 text-white rounded-md text-sm">
                                                    <i class="fas fa-edit mr-1"></i> Edit
                                                </a>
                                            @endif
                                            <form action="{{ route('bookings.destroy', $booking->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to cancel this booking?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="px-3 py-1 bg-red-600 hover:bg-red-700 text-white rounded-md text-sm">
                                                    <i class="fas fa-times mr-1"></i> Cancel
                                                </button>
                                            </form>
                                            @if($booking->canBeRated() && !$booking->feedback)
                                                <a href="{{ route('booking-feedback.create', $booking) }}" class="px-3 py-1 bg-purple-600 hover:bg-purple-700 text-white rounded-md text-sm">
                                                    <i class="fas fa-star mr-1"></i> Feedback
                                                </a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
        
    </main>

    @include('partials.footer')
</body>
</html>
