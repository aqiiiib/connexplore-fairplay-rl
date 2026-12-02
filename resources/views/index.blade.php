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
                        <a href="{{ route('fairplay.teammates') }}" class="block px-4 py-2 text-white hover:bg-gray-700 transition">
                            <i class="fas fa-user-friends mr-2"></i> Find Teammates (AI)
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
            <a href="{{ route('fairplay.teammates') }}" class="nav-item text-white">Find Teammates (AI)</a>
            <a href="{{ route('equipment_damage_reports.create') }}" class="nav-item text-white">Report Damage</a>
            <a href="{{ route('equipment_damage_reports.index') }}" class="nav-item text-white">View Reports</a>
        </div>
    </div>
</header>

    <!-- Main Content -->
    <main class="flex-grow container mx-auto p-4 pt-8">
        <!-- Hero Section -->
        <section class="text-center mb-12">
            <h1 class="text-3xl md:text-4xl font-bold mb-4 text-white">Welcome to ConneXplore!</h1>
            <p class="text-gray-300 max-w-2xl mx-auto mb-6">
                Welcome to your one-stop platform for booking indoor sports at ESOFT Metro Campus!
With just a few taps, you can secure your spot, reserve your favorite equipment and dive into the action, whether it is a friendly match or a serious showdown.
Quick, simple, and built for students and staff like you!


            </p>
            <a href="{{ route('bookings.create') }}" 
               class="inline-block bg-blue-600 hover:bg-blue-700 text-white font-medium py-2 px-6 rounded-md transition">
                Book Now
            </a>
        </section>

        <!-- Sports Section -->
        <section class="mb-12">
            <h2 class="text-2xl font-bold mb-6 text-center text-white">Available Sports</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <div class="sport-card bg-gray-800 p-6 rounded-lg transition">
                    <div class="flex items-center mb-3">
                        <i class="fas fa-chess text-blue-400 mr-3 text-xl"></i>
                        <h3 class="text-lg font-semibold">Chess</h3>
                    </div>
                    <p class="text-gray-400">Timeless board game that develops strategic thinking, focus, and foresight.</p>
                </div>
                <div class="sport-card bg-gray-800 p-6 rounded-lg transition">
                    <div class="flex items-center mb-3">
                        <i class="fas fa-futbol text-green-400 mr-3 text-xl"></i>
                        <h3 class="text-lg font-semibold">Futsal</h3>
                    </div>
                    <p class="text-gray-400">Fast-paced indoor football that hones skills, speed, and teamwork.</p>
                </div>
                <div class="sport-card bg-gray-800 p-6 rounded-lg transition">
                    <div class="flex items-center mb-3">
                        <i class="fas fa-table-tennis text-yellow-400 mr-3 text-xl"></i>
                        <h3 class="text-lg font-semibold">Table Tennis</h3>
                    </div>
                    <p class="text-gray-400">Fast and fun racket sport that sharpens reflexes and coordination.</p>
                </div>
                <div class="sport-card bg-gray-800 p-6 rounded-lg transition">
                    <div class="flex items-center mb-3">
                        <i class="fas fa-gamepad text-purple-400 mr-3 text-xl"></i>
                        <h3 class="text-lg font-semibold">Carrom</h3>
                    </div>
                    <p class="text-gray-400">Popular indoor game that blends strategy, aim, and finger flicking skills.</p>
                </div>
                <div class="sport-card bg-gray-800 p-6 rounded-lg transition">
                    <div class="flex items-center mb-3">
                        <!-- <i class="fas fa-cards text-red-400 mr-3 text-xl"></i> -->
                        <i class="fas fa-layer-group text-red-400 mr-3 text-xl"></i>

                        <h3 class="text-lg font-semibold">Card Games</h3>
                    </div>
                    <p class="text-gray-400">Enjoy classic and modern card games that test your strategy and luck.</p>
                </div>
                <div class="sport-card bg-gray-800 p-6 rounded-lg transition">
                    <div class="flex items-center mb-3">
                        <!-- <i class="fas fa-billiard text-indigo-400 mr-3 text-xl"></i> -->
                        <i class="fas fa-bowling-ball text-green-400 mr-3 text-xl"></i>

                        <h3 class="text-lg font-semibold">Pool</h3>
                    </div>
                    <p class="text-gray-400">Precision cue sport that blends skill, focus, and friendly competition.</p>
                </div>
                <div class="sport-card bg-gray-800 p-6 rounded-lg transition">
                    <div class="flex items-center mb-3">
                    <i class="fas fa-table-tennis text-white mr-3 text-xl"></i>
                        <h3 class="text-lg font-semibold">Squash</h3>
                    </div>
                    <p class="text-gray-400">High-energy indoor racket game that challenges speed, endurance, and precision.</p>
                </div>
            </div>
        </section>

        <!-- Reviews Section -->
        <section class="mb-12">
            <h2 class="text-2xl font-bold mb-6 text-center text-white">User Reviews</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="bg-gray-800 p-6 rounded-lg">
                    <div class="flex items-center mb-3">
                        <div class="w-10 h-10 rounded-full bg-blue-500/20 flex items-center justify-center mr-3">
                            <i class="fas fa-user text-blue-400"></i>
                        </div>
                        <div>
                            <h3 class="font-medium">Alex Johnson</h3>
                            <div class="flex text-yellow-400 text-sm">
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star-half-alt"></i>
                            </div>
                        </div>
                    </div>
                    <p class="text-gray-300 italic">
                        "Great facilities and easy booking system!"
                    </p>
                </div>
                <div class="bg-gray-800 p-6 rounded-lg">
                    <div class="flex items-center mb-3">
                        <div class="w-10 h-10 rounded-full bg-green-500/20 flex items-center justify-center mr-3">
                            <i class="fas fa-user text-green-400"></i>
                        </div>
                        <div>
                            <h3 class="font-medium">Sarah Lee</h3>
                            <div class="flex text-yellow-400 text-sm">
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star-half-alt"></i>
                                <i class="far fa-star"></i>
                            </div>
                        </div>
                    </div>
                    <p class="text-gray-300 italic">
                        "Enjoyable experience, would love more evening slots."
                    </p>
                </div>
            </div>
        </section>
    </main>

    @include('partials.footer')

    <!-- Add Alpine.js for dropdown functionality -->
<script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>

<script>
    // Mobile menu toggle
    document.getElementById('mobile-menu-btn').addEventListener('click', function() {
        const menu = document.getElementById('mobile-menu');
        menu.classList.toggle('hidden');
    });
</script>
</body>
</html>