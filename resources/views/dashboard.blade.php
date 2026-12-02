<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Dashboard</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Bootstrap CSS CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(rgba(0, 0, 0, 0.75), rgba(0, 0, 0, 0.75)),
                        url('{{ asset('images/bg.webp') }}') no-repeat center center fixed;
            background-size: cover;
            color: #2d3748;
        }
        .navbar {
            background-color: #2d3748;
        }
        .content {
            padding: 20px;
        }
        .profile-dropdown {
            position: relative;
            display: inline-block;
        }
        .profile-dropdown-content {
            display: none;
            position: absolute;
            right: 0;
            background-color: #2d3748;
            min-width: 200px;
            box-shadow: 0px 8px 16px 0px rgba(0,0,0,0.2);
            z-index: 1;
            border-radius: 8px;
            overflow: hidden;
        }
        .profile-dropdown-content a {
            color: white;
            padding: 12px 16px;
            text-decoration: none;
            display: block;
            transition: background-color 0.3s;
        }
        .profile-dropdown-content a:hover {
            background-color: #3182ce;
        }
        .profile-dropdown:hover .profile-dropdown-content {
            display: block;
        }
    </style>



</head>
<body class="bg-gray-100 text-gray-800">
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
                        <a href="{{ url('/index') }}">
                            <i class="fas fa-home mr-2"></i> Home
                        </a>
                        <a href="{{ route('bookings.my') }}">
                            <i class="fas fa-calendar-alt mr-2"></i> My Bookings
                        </a>
                        <a href="{{ route('equipment_damage_reports.create') }}">
                            <i class="fas fa-exclamation-triangle mr-2"></i> Report Damage
                        </a>
                        <a href="{{ route('equipment_damage_reports.index') }}">
                            <i class="fas fa-list-alt mr-2"></i> View Submitted Reports
                        </a>
                    </div>
                </div>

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
    </nav>

    <!-- Dashboard Content -->
    <div class="content">
        <!-- Welcome Section -->
        <div class="p-6 bg-gradient-to-r from-blue-600 to-blue-800 text-white rounded-lg shadow-md mb-8">
            <h2 class="text-3xl font-semibold mb-2">Welcome, {{ Auth::user()->name }}!</h2>
            <p class="text-lg">Here are your account details:</p>
            <div class="mt-4 space-y-1">
                <p><strong>Name:</strong> {{ Auth::user()->name }}</p>
                <p><strong>Email:</strong> {{ Auth::user()->email }}</p>
            </div>
        </div>

        <!-- Flash Message -->
        @if(session('success'))
    <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-4" role="alert">
        <div class="flex items-center">
            <i class="fas fa-check-circle mr-2"></i>
            <p>{{ session('success') }}</p>
        </div>
    </div>
@endif

        <!-- Profile Card -->
        <div class="p-6 bg-white rounded-lg shadow-md mb-10">
            <h3 class="text-2xl font-semibold text-gray-800 mb-4">Your Profile</h3>
            @php
                $userProfile = \App\Models\UserProfile::where('user_id', auth()->id())->first();
            @endphp

            @if ($userProfile)
                <div class="space-y-4">
                    <div>
                        <h4 class="text-lg font-medium">Bio:</h4>
                        <p>{{ $userProfile->bio }}</p>
                    </div>
                    <div>
                        <h4 class="text-lg font-medium">Interests:</h4>
                        <p>{{ $userProfile->interests }}</p>
                    </div>
                    <a href="{{ route('profiles.edit') }}" class="inline-block bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-4 rounded mt-4">
                        Edit Profile
                    </a>
                </div>
            @else
                <p class="mb-4">You haven't set up your profile yet.</p>
                <a href="{{ route('profiles.create') }}" class="inline-block bg-green-600 hover:bg-green-700 text-white font-semibold py-2 px-4 rounded transition duration-200">
                    Create Profile
                </a>
            @endif
        </div>

        @include('partials.footer')
    </div>

    <script>
        // Toggle profile dropdown on click for mobile
        document.querySelector('.profile-dropdown button').addEventListener('click', function() {
            if (window.innerWidth < 768) {
                document.querySelector('.profile-dropdown-content').classList.toggle('hidden');
            }
        });

        // Close dropdown when clicking outside
        document.addEventListener('click', function(event) {
            const dropdown = document.querySelector('.profile-dropdown');
            if (!dropdown.contains(event.target)) {
                document.querySelector('.profile-dropdown-content').classList.add('hidden');
            }
        });
    </script>
</body>
</html>