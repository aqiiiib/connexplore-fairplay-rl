<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Bookings - Admin Panel</title>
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

        .sidebar {
            background-color: #2d3748;
            color: white;
            padding: 40px 20px 20px 20px;
            height: auto;
            width: 250px;
            margin-top: auto;
        }

        .sidebar a {
            color: white;
            text-decoration: none;
            padding: 12px;
            font-weight: bold;
            display: block;
            margin-bottom: 10px;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .sidebar a:hover {
            background-color: #3182ce;
            color: white;
        }

        .content {
            padding: 20px;
            margin-left: 270px;
        }

        .navbar {
            background-color: #2d3748;
        }

        .status-badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 500;
        }
        .status-active { background-color: #dcfce7; color: #166534; }
        .status-completed { background-color: #e0f2fe; color: #075985; }
        .btn-action {
            padding: 6px 12px;
            border-radius: 6px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s;
        }
        .btn-cancel {
            background-color: #fee2e2;
            color: #b91c1c;
        }
        .btn-cancel:hover {
            background-color: #fecaca;
        }
        .btn-disabled {
            background-color: #e2e8f0;
            color: #64748b;
            cursor: not-allowed;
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
        
    

    <br><br>

    @if(session('success'))
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg relative mb-4 max-w-4xl mx-auto" role="alert">
            <strong class="font-bold">Success! 🎉</strong>
            <span class="block sm:inline">{{ session('success') }}</span>
        </div>
    @endif

    <h2 class="text-white text-4xl font-bold text-center">
        Manage Bookings
    </h2>

    @if($bookings->isEmpty())
        <div class="bg-white rounded-lg shadow p-8 text-center max-w-4xl mx-auto mt-8">
            <img src="https://cdn-icons-png.flaticon.com/512/4076/4076478.png" alt="No bookings" class="w-24 mx-auto mb-4">
            <h3 class="text-lg font-medium text-gray-700">No Bookings Found</h3>
            <p class="text-gray-500">There are currently no bookings in the system.</p>
        </div>
    @else
    <div class="overflow-x-auto">
    <table class="table-auto w-full max-w-6xl mx-auto mt-4 border-collapse rounded-lg shadow-lg">
        <thead class="bg-gradient-to-r from-blue-600 to-purple-600 text-white text-lg">
            <tr>
                <th class="px-6 py-2 text-left">User</th>
                <th class="px-6 py-2 text-left">Sport</th>
                <th class="px-6 py-2 text-left">Location</th>
                <th class="px-6 py-2 text-left">Date</th>
                <th class="px-7 py-2 text-left">Time Slot</th>
                <th class="px-6 py-2 text-left">Set</th>
                <th class="px-6 py-2 text-left">Status</th>
                <th class="px-6 py-2 text-left">Actions</th>
            </tr>
        </thead>
        <tbody class="text-base">
            @foreach($bookings as $booking)
            @php
                $timeSlot = explode('-', $booking->time_slot);
                $endTime = \Carbon\Carbon::parse($booking->date->format('Y-m-d') . ' ' . trim($timeSlot[1]));
                $cutoffTime = $endTime->copy()->subMinutes(15);
                $isPast = now()->gt($endTime);
                $canCancel = now()->lt($cutoffTime);
                $statusClass = $isPast ? 'status-completed' : 'status-active';
                $statusText = $isPast ? 'Completed' : 'Active';
            @endphp
            <tr class="border-b even:bg-gray-100 odd:bg-white hover:bg-gray-200 transition">
                <td class="px-6 py-4">
                    <div class="font-semibold">{{ $booking->user_name }}</div>
                    <div class="text-sm text-gray-500">{{ $booking->cbnumber }}</div>
                </td>
                <td class="px-8 py-4">{{ $booking->sport_name }}</td>
                <td class="px-8 py-4">{{ $booking->location_name }}</td>
                <td class="px-8 py-4">{{ $booking->date->format('M d, Y') }}</td>
                <td class="px-8 py-4">{{ $booking->time_slot }}</td>
                <td class="px-8 py-4">Set {{ $booking->set_number }}</td>
                <td class="px-8 py-4">
                    <span class="inline-block px-3 py-1 rounded-full text-sm font-medium 
                        {{ $isPast ? 'bg-blue-100 text-blue-800' : 'bg-green-100 text-green-800' }}">
                        {{ $statusText }}
                    </span>
                </td>
                <td class="px-6 py-4">
                    @if($canCancel)
                        <form action="{{ route('admin.bookings.destroy', $booking->id) }}" method="POST" class="inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-md transition"
                                onclick="return confirm('Are you sure you want to cancel this booking?\n\nCancellation allowed until {{ $cutoffTime->format('g:i A') }}')">
                                Cancel
                            </button>
                        </form>
                    @else
                        <button class="bg-gray-300 text-gray-600 px-4 py-2 rounded-md cursor-not-allowed" disabled
                            title="{{ $isPast ? 'Booking has ended' : 'Cancellation deadline passed (' . $cutoffTime->format('g:i A') . ')' }}">
                            Cancel
                        </button>
                    @endif
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>

    @endif

    <div class="flex justify-center space-x-4 mt-8">
        <a href="{{ route('admin') }}" 
           class="bg-gray-700 hover:bg-gray-800 text-white font-bold py-3 px-6 rounded-lg shadow-md transition">
            <i class="fas fa-tachometer-alt mr-2"></i>Admin Dashboard
        </a>
    </div>

    <br><br>

    @include('partials.footer')
</body>
</html>
