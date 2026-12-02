<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Bootstrap CSS CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100 text-gray-100">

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
            display: block;
            overflow-x: auto;
            white-space: nowrap;
        }

        .responsive-table td,
        .responsive-table th {
            min-width: 120px;
        }

        .action-buttons {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .action-buttons a,
        .action-buttons button,
        .action-buttons form {
            width: 100%;
            justify-content: center;
        }
    }
</style>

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
</nav>

<!-- Main Content -->
<div class="container mx-auto max-w-6xl mt-10 p-6 bg-white rounded-lg shadow-lg">
    <h2 class="text-3xl font-bold mb-4 text-center text-gray-800">Damage and Loss Reports</h2>

    @if(session('success'))
    <div class="bg-green-100 text-green-800 px-4 py-3 rounded mb-4">
        {{ session('success') }}
    </div>
    @endif
    

    <div class="overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200 bg-white rounded-lg shadow-lg">
        <thead class="bg-gradient-to-r from-blue-500 to-purple-500 text-white">
            <tr>
                <th class="px-6 py-3 text-left text-sm font-bold uppercase tracking-wider">Report ID</th>
                <th class="px-6 py-3 text-left text-sm font-bold uppercase tracking-wider">Booking Ref</th>
                <th class="px-6 py-3 text-left text-sm font-bold uppercase tracking-wider">Date/Time</th>
                <th class="px-6 py-3 text-left text-sm font-bold uppercase tracking-wider">Set</th>
                <th class="px-6 py-3 text-left text-sm font-bold uppercase tracking-wider">Equipment</th>
                <th class="px-6 py-3 text-left text-sm font-bold uppercase tracking-wider">Reported By</th>
                <th class="px-6 py-3 text-left text-sm font-bold uppercase tracking-wider">Status</th>
            </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
            @foreach($reports->groupBy('booking_id') as $bookingReports)
                @foreach($bookingReports->groupBy('set_number') as $setReports)
                    <tr class="hover:bg-gray-100 transition">
                        <td class="px-6 py-4 text-sm text-gray-700">{{ $setReports->first()->id }}</td>
                        <td class="px-6 py-4 text-sm text-gray-700">#{{ $setReports->first()->booking_id }}</td>
                        <td class="px-6 py-4 text-sm text-gray-700">
                            {{ $setReports->first()->booking_date }}<br>
                            <span class="text-gray-500 text-xs">{{ $setReports->first()->booking_time_slot }}</span>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-700">Set {{ $setReports->first()->set_number }}</td>
                        <td class="px-6 py-4 text-sm text-gray-700">
                            @foreach($setReports as $report)
                                {{ $report->equipment->name }}@if(!$loop->last), @endif
                            @endforeach
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-700">{{ $setReports->first()->user->name }}</td>
                        <td class="px-6 py-4 text-sm">
                            <span class="inline-block px-3 py-1 rounded-full text-xs font-semibold
                                @if($setReports->first()->status === 'approved') bg-green-100 text-green-700
                                @elseif($setReports->first()->status === 'pending') bg-yellow-100 text-yellow-700
                                @else bg-red-100 text-red-700
                                @endif">
                                {{ ucfirst($setReports->first()->status) }}
                            </span>
                        </td>
                    </tr>
                @endforeach
            @endforeach
        </tbody>
    </table>
</div>

    <div class="mt-6">
        {{ $reports->links() }}
    </div>

    <div class="flex justify-center mt-8">
        <a href="{{ route('admin') }}" class="bg-gray-700 hover:bg-gray-800 text-white font-semibold px-6 py-3 rounded-lg shadow transition">
            <i class="fas fa-tachometer-alt mr-2"></i> Admin Dashboard
        </a>
    </div>
</div>

 @include('partials.footer')

<!-- Bootstrap JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
