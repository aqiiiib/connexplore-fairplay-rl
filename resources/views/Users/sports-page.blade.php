<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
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
    <header class="bg-gray-900 p-4 shadow-md sticky top-0 z-50">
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
        
        <div class="flex items-center space-x-4">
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

    <main class="container mx-auto p-10 "> 
        <h1 class="text-3xl font-bold mb-6 text-center">Schedule Your Game Now!</h1>

        {{-- Success message --}}
        @if (session('success'))
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-6 max-w-xl mx-auto text-center">
                {{ session('success') }}
            </div>
        @endif

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach ($sports as $sport)
                <div class="bg-gray-700 rounded-lg overflow-hidden shadow-lg">
                    <img src="{{ asset('storage/' . $sport->image) }}" alt="{{ $sport->name }}" class="w-full h-48 object-cover">
                    <div class="p-4">
                        <h3 class="text-xl font-semibold text-white">{{ $sport->name }}</h3>
                        <p class="text-gray-300">{{ $sport->description }}</p>
                        <br>
                        <a href="{{ route('bookings.create') }}" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded mt-3 inline-block">
                            Book Now
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    </main>


    @include('partials.footer')

</body>

<!-- Add Alpine.js for dropdown functionality -->
<script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>

<script>
    // Mobile menu toggle
    document.getElementById('mobile-menu-btn').addEventListener('click', function() {
        const menu = document.getElementById('mobile-menu');
        menu.classList.toggle('hidden');
    });
</script>

</html>
