<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Connex Explore</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(rgba(0, 0, 0, 0.85), rgba(0, 0, 0, 0.85)),
                        url('{{ asset('images/bg.webp') }}') no-repeat center center fixed;
            background-size: cover;
            color: #fff;
        }
        .nav-item:hover {
            color: #3b82f6;
            transform: translateY(-2px);
        }
        .sport-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 15px rgba(0, 0, 0, 0.3);
        }
    </style>
</head>
<body class="min-h-screen flex flex-col">
    <!-- Header -->
    <header class="bg-gray-900 p-4 shadow-md sticky top-0 z-50 ">
    <div class="container mx-auto flex justify-between items-center">
    <div class="flex items-center space-x-4">
                <img src="{{ asset('images/logo.png') }}" alt="Logo" class="h-10">
                <h1 class="text-xl md:text-2xl font-bold bg-gradient-to-r from-blue-400 to-purple-500 bg-clip-text text-transparent">
                    ConneXplore
                </h1>
            </div>
        <nav class="hidden md:flex space-x-6 items-center">
            <a href="{{ url('/index') }}" class="nav-item text-white transition">Home</a>
            <a href="{{ route('users.about-us') }}" class="nav-item text-white transition">About</a>
            <a href="{{ route('users.sports-page') }}" class="nav-item text-white transition">Sports</a>
            <a href="{{ route('users.events') }}" class="nav-item text-white transition">Events</a>
            <a href="{{ route('users.contact') }}" class="nav-item text-white transition">Contact</a>
            
            <!-- Profile Dropdown -->
            <div class="relative" x-data="{ open: false }" @mouseenter="open = true" @mouseleave="open = false">
                <button @click="open = !open" class="flex items-center text-white transition focus:outline-none">
                    <i class="fas fa-user-circle text-2xl"></i>
                </button>
                <div x-show="open" @click.away="open = false" 
                     class="absolute right-0 mt-2 w-48 bg-gray-800 rounded-md shadow-lg z-50 border border-gray-700"
                     x-transition:enter="transition ease-out duration-100"
                     x-transition:enter-start="transform opacity-0 scale-95"
                     x-transition:enter-end="transform opacity-100 scale-100"
                     x-transition:leave="transition ease-in duration-75"
                     x-transition:leave-start="transform opacity-100 scale-100"
                     x-transition:leave-end="transform opacity-0 scale-95">
                    <div class="py-1">
                        <a href="{{ route('dashboard') }}" class="block px-4 py-2 text-white hover:bg-gray-700 transition">
                            <i class="fas fa-tachometer-alt mr-2"></i> Profile
                        </a>
                        <a href="{{ route('bookings.my') }}" class="block px-4 py-2 text-white hover:bg-gray-700 transition">
                            <i class="fas fa-calendar-alt mr-2"></i> My Bookings
                        </a>
                        <a href="{{ route('equipment_damage_reports.create') }}" class="block px-4 py-2 text-white hover:bg-gray-700 transition">
                            <i class="fas fa-exclamation-triangle mr-2"></i> Report Damage
                        </a>
                        <a href="{{ route('equipment_damage_reports.index') }}" class="block px-4 py-2 text-white hover:bg-gray-700 transition">
                            <i class="fas fa-list-alt mr-2"></i> View Reports
                        </a>
                    </div>
                </div>
            </div>
        </nav>
        
        <div class="flex items-center space-x-0">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-md transition">
                    <i class="fas fa-sign-out-alt"></i>
                    <span class="hidden md:inline ml-2">Logout</span>
                </button>
            </form>
            <button id="mobile-menu-btn" class="md:hidden text-white text-xl focus:outline-none">
                <i class="fas fa-bars"></i>
            </button>
        </div>
    </div>
    
    <!-- Mobile Menu -->
    <div id="mobile-menu" class="md:hidden hidden bg-gray-800 p-4">
        <div class="flex flex-col space-y-3">
            <a href="{{ url('/index') }}" class="nav-item text-white">Home</a>
            <a href="{{ route('users.about-us') }}" class="nav-item text-white">About</a>
            <a href="{{ route('users.sports-page') }}" class="nav-item text-white">Sports</a>
            <a href="{{ route('users.events') }}" class="nav-item text-white">Events</a>
            <a href="{{ route('users.contact') }}" class="nav-item text-white">Contact</a>
            <a href="{{ route('dashboard') }}" class="nav-item text-white">Profile</a>
            <a href="{{ route('bookings.my') }}" class="nav-item text-white">My Bookings</a>
            <a href="{{ route('equipment_damage_reports.create') }}" class="nav-item text-white">Report Damage</a>
            <a href="{{ route('equipment_damage_reports.index') }}" class="nav-item text-white">View Reports</a>
        </div>
    </div>
</header>
<br><br>
<main class="container mx-auto p-0">
    <h1 class="text-3xl font-bold mb-6 text-center text-white">2025 Sports Events</h1>
    <div class="flex flex-wrap justify-center gap-6">
        <main class="container mx-auto p-4">       

    <!-- User Gameplays Section -->
    <h2 class="text-2xl font-semibold mb-4 text-blue-400 border-b border-blue-400 pb-2">Available Gameplays</h2>
    <div class="flex flex-wrap justify-center gap-6">
        @foreach($gameplays as $gameplay)
        <div class="bg-gradient-to-r from-gray-800 via-gray-700 to-gray-800 p-6 rounded-lg shadow-xl transform hover:scale-105 transition duration-300 w-full md:w-1/3 lg:w-1/4">
            <div class="flex justify-between items-start mb-2">
                <h3 class="text-2xl font-semibold text-blue-400">{{ $gameplay->booking->sport->name }}</h3>
                <span class="bg-blue-500 text-white text-xs px-2 py-1 rounded">
                    {{ $gameplay->participants->count() }}/{{ $gameplay->max_players }} players
                </span>
            </div>
            
            <p class="text-gray-300"><i class="fas fa-calendar-day mr-2"></i> <strong>Date:</strong> {{ $gameplay->booking->date->format('F j, Y') }}</p>
            <p class="text-gray-300"><i class="fas fa-clock mr-2"></i> <strong>Time:</strong> {{ $gameplay->booking->time_slot }}</p>
            <p class="text-gray-300"><i class="fas fa-map-marker-alt mr-2"></i> <strong>Venue:</strong> {{ $gameplay->booking->location->branch }}</p>
            <p class="text-gray-300"><i class="fas fa-users mr-2"></i> <strong>Organizer:</strong> {{ $gameplay->creator->name }}</p>
            
            @if($gameplay->notes)
                <p class="text-gray-300 mt-2"><i class="fas fa-info-circle mr-2"></i> {{ Str::limit($gameplay->notes, 80) }}</p>
            @endif
            
            @auth
                @if($gameplay->participants->contains(auth()->id()))
                    <button class="bg-blue-100 hover:bg-blue-100 text-black font-bold py-2 px-4 rounded mt-4 w-full  leave-gameplay-btn" data-gameplay-id="{{ $gameplay->id }}">
                        <i class="fas fa-user-minus mr-2"></i> Leave Gameplay
                    </button>
                @elseif($gameplay->participants->count() < $gameplay->max_players)
                    <button class="bg-blue-100 hover:bg-blue-100 text-black font-bold py-2 px-4 rounded mt-4 w-full join-gameplay" 
                            data-gameplay-id="{{ $gameplay->id }}">
                        <i class="fas fa-user-plus mr-2"></i> Join Gameplay
                    </button>
                @else
                    <button class="bg-gray-500 text-white font-bold py-2 px-4 rounded mt-4 w-full" disabled>
                        <i class="fas fa-times-circle mr-2"></i> Full
                    </button>
                @endif
            @else
                <a href="{{ route('login') }}" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded mt-4 w-full inline-block text-center">
                    <i class="fas fa-sign-in-alt mr-2"></i> Login to Join
                </a>
            @endauth
        </div>
        @endforeach
        
        @if($gameplays->isEmpty())
        <div class="text-gray-400 text-center w-full py-8">
            <i class="fas fa-info-circle text-4xl mb-4"></i>
            <p class="text-xl">No available gameplays at the moment</p>
            <p>Create your own gameplay from your bookings!</p>
        </div>
        @endif
    </div>
    </div>
</main>
<br><br><br><br><br>
@include('partials.footer')


</body>
<!-- Add Alpine.js for dropdown functionality -->
<script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
<script>


document.addEventListener('DOMContentLoaded', function() {
    // Handle joining gameplays
    document.querySelectorAll('.join-gameplay').forEach(button => {
        button.addEventListener('click', async function() {
            const gameplayId = this.dataset.gameplayId;
            const button = this;
            
            button.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Joining...';
            button.disabled = true;
            
            try {
                const response = await fetch(`/gameplays/${gameplayId}/join`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                        'Content-Type': 'application/json'
                    }
                });
                
                const data = await response.json();
                
                if (response.ok) {
                    // Success - reload the page to show updated status
                    window.location.reload();
                } else {
                    alert(data.message || 'Failed to join gameplay');
                    button.innerHTML = '<i class="fas fa-user-plus mr-2"></i> Join Gameplay';
                    button.disabled = false;
                }
            } catch (error) {
                console.error('Error:', error);
                alert('An error occurred while joining the gameplay');
                button.innerHTML = '<i class="fas fa-user-plus mr-2"></i> Join Gameplay';
                button.disabled = false;
            }
        });
    });
});
document.addEventListener('DOMContentLoaded', function() {
    // Leave gameplay button handler
    document.querySelectorAll('.leave-gameplay-btn').forEach(button => {
        button.addEventListener('click', async function() {
            const gameplayId = this.dataset.gameplayId;
            const url = this.dataset.url;
            const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
            
            if (!confirm('Are you sure you want to leave this gameplay?')) {
                return;
            }

            try {
                // Show loading state
                const originalText = this.innerHTML;
                this.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Leaving...';
                this.disabled = true;

                const response = await fetch(`/gameplays/${gameplayId}/leave`,{
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                        'Content-Type': 'application/json'
                    }
                  
                });

                const data = await response.json();
                if (response.ok) {
                    // Success - reload or update UI
                    window.location.reload();
                } else {
                    // Show error
                    alert(data.message || 'Failed to leave gameplay');
                    this.innerHTML = originalText;
                    this.disabled = false;
                }
            } catch (error) {
                console.error('Error:', error);
                alert('Network error occurred');
                button.innerHTML = '<i class="fas fa-user-plus mr-2"></i> Leave Gameplay';
                button.disabled = false;
            }
        });
    });

    // Mobile menu toggle
    document.getElementById('mobile-menu-btn').addEventListener('click', function() {
        const menu = document.getElementById('mobile-menu');
        menu.classList.toggle('hidden');
    });
});
</script>
</html>
