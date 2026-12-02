<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(rgba(0, 0, 0, 0.75), rgba(0, 0, 0, 0.75)),
                        url('{{ asset('images/bg.webp') }}') no-repeat center center fixed;
            background-size: cover;
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
            color: white;
        }
        
        .dashboard-card {
            background: rgba(45, 55, 72, 0.8);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            transition: all 0.3s ease;
        }
        
        .dashboard-card:hover {
            transform: translateY(-5px);
            background: rgba(49, 130, 206, 0.6);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
        }
        
        .navbar {
            background-color: rgba(45, 55, 72, 0.95);
            backdrop-filter: blur(10px);
        }
    </style>
</head>
<body class="flex flex-col min-h-screen">
    <!-- Navbar -->
    <nav class="navbar p-4 shadow-md sticky top-0 z-50">
        <div class="container mx-auto flex items-center justify-between">
            <!-- Logo + Brand -->
            <div class="flex items-center space-x-4">
                <img src="{{ asset('images/logo.png') }}" alt="Logo" class="h-10">
                <h1 class="text-xl md:text-2xl font-bold bg-gradient-to-r from-blue-400 to-purple-500 bg-clip-text text-transparent">
                    ConneXplore
                </h1>
            </div>

            <!-- Navigation Links -->
            <div class="hidden md:flex space-x-6 items-center">
                <a href="{{ url('/index') }}" class="text-white hover:text-blue-400 transition">Home</a>
                <a href="{{ route('users.about-us') }}" class="text-white hover:text-blue-400 transition">About</a>
                <a href="{{ route('users.sports-page') }}" class="text-white hover:text-blue-400 transition">Sports</a>
                <a href="{{ route('users.events') }}" class="text-white hover:text-blue-400 transition">Events</a>
                <a href="{{ route('users.contact') }}" class="text-white hover:text-blue-400 transition">Contact</a>
            </div>

            

            <!-- Logout Button -->
            <div class="flex items-center space-x-4">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="flex items-center space-x-2 bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg">
                        <i class="fas fa-sign-out-alt"></i>
                        <span class="hidden md:inline">Logout</span>
                    </button>
                </form>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="flex-grow container mx-auto px-4 py-8">
        <div class="text-center mb-12">
            <h1 class="text-3xl md:text-4xl font-bold mb-4">Admin Dashboard</h1>
            <p class="text-gray-300 max-w-2xl mx-auto">Manage your sports facilities and equipment!</p>
        </div>

        <!-- Navigation Cards -->
        <div class="flex flex-col items-center">
            <!-- First Row - Single Column for smaller screens -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6 w-full max-w-2xl">
                <!-- Manage Sports -->
                <a href="{{ route('sports.index') }}" class="dashboard-card rounded-xl p-6 flex flex-col items-center text-center">
                    <div class="bg-blue-500 bg-opacity-20 p-4 rounded-full mb-4">
                        <i class="fas fa-running text-2xl text-blue-300"></i>
                    </div>
                    <h3 class="text-xl font-semibold mb-2">Manage Sports</h3>
                    <p class="text-gray-300 text-sm">Organize sports activities</p>
                </a>

                <!-- Manage Equipment -->
                <a href="{{route('equipment.index')}}" class="dashboard-card rounded-xl p-6 flex flex-col items-center text-center">
                    <div class="bg-blue-500 bg-opacity-20 p-4 rounded-full mb-4">
                        <i class="fas fa-basketball-ball text-2xl text-blue-300"></i>
                    </div>
                    <h3 class="text-xl font-semibold mb-2">Manage Equipment</h3>
                    <p class="text-gray-300 text-sm">Track sports inventory</p>
                </a>
            </div>

            <!-- Second Row - Bookings and Damage Reports centered -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 w-full max-w-2xl">
                <!-- Manage Bookings -->
                <a href="{{ route('admin.bookings.index') }}" class="dashboard-card rounded-xl p-6 flex flex-col items-center text-center">
                    <div class="bg-blue-500 bg-opacity-20 p-4 rounded-full mb-4">
                        <i class="fas fa-calendar-alt text-2xl text-blue-300"></i>
                    </div>
                    <h3 class="text-xl font-semibold mb-2">Manage Bookings</h3>
                    <p class="text-gray-300 text-sm">Handle reservations</p>
                </a>

                <!-- Damage Reports -->
                <a href="{{ route('admin.equipment.reports') }}" class="dashboard-card rounded-xl p-6 flex flex-col items-center text-center">
                    <div class="bg-blue-500 bg-opacity-20 p-4 rounded-full mb-4">
                        <i class="fas fa-exclamation-triangle text-2xl text-blue-300"></i>
                    </div>
                    <h3 class="text-xl font-semibold mb-2">Damage Reports</h3>
                    <p class="text-gray-300 text-sm">Manage equipment issues</p>
                </a>

                <a href="{{ route('admin.booking-feedback.index') }}" class="dashboard-card rounded-xl p-6 flex flex-col items-center text-center">
    <div class="bg-blue-500 bg-opacity-20 p-4 rounded-full mb-4">
        <i class="fas fa-calendar-check text-2xl text-blue-300"></i>
    </div>
    <h3 class="text-xl font-semibold mb-2">Booking Feedback</h3>
    <p class="text-gray-300 text-sm">View booking feedback</p>
</a>

<a href="{{ route('fairplay.insights') }}" class="dashboard-card rounded-xl p-6 flex flex-col items-center text-center">
    <div class="bg-blue-500 bg-opacity-20 p-4 rounded-full mb-4">
        <i class="fas fa-brain text-2xl text-blue-300"></i>
    </div>
    <h3 class="text-xl font-semibold mb-2">AI Insights</h3>
    <p class="text-gray-300 text-sm">FairPlay-RL decisions, waitlist and flagged behaviour</p>
</a>
            </div>
        </div>


    </main>

    @include('partials.footer')
</body>
</html>