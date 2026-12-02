<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Damage Reports | Connexplore</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Bootstrap CSS CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(rgba(0, 0, 0, 0.85), rgba(0, 0, 0, 0.85)),
                        url('{{ asset('images/bg.webp') }}') no-repeat center center fixed;
            background-size: cover;
            min-height: 100vh;
        }

        .hover-scale {
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .hover-scale:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);}


            .profile-dropdown {
            position: relative;
        }

        .profile-dropdown-content {
            display: none;
            position: absolute;
            right: 0;
            background-color: rgba(31, 41, 55, 0.9); /* dark backdrop */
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
            color: #d1d5db; /* text-gray-300 */
            text-decoration: none;
        }

        .profile-dropdown-content a:hover {
            background-color: rgba(55, 65, 81, 0.8); /* slightly darker on hover */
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
        
        .rating-stars {
            display: inline-flex;
            direction: rtl;
            unicode-bidi: bidi-override;
        }
        
        .rating-stars input {
            display: none;
        }
        
        .rating-stars label {
            color: #ddd;
            font-size: 1.2rem;
            padding: 0 2px;
            cursor: pointer;
        }
        
        .rating-stars input:checked ~ label,
        .rating-stars label:hover,
        .rating-stars label:hover ~ label {
            color: #ffc107;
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
        

        

        .glass-card {
            background: rgba(30, 41, 59, 0.6);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 1rem;
            box-shadow: 0 4px 30px rgba(0, 0, 0, 0.5);
        }

        .report-row:hover {
            background-color: rgba(255, 255, 255, 0.1);
            transform: translateY(-2px);
            box-shadow: 0 6px 12px -2px rgba(0, 0, 0, 0.4);
            transition: all 0.2s ease;
        }

        .status-pending {
            background-color: #fef3c7;
            color: #92400e;
        }

        .status-approved {
            background-color: #d1fae5;
            color: #065f46;
        }

        .status-rejected {
            background-color: #fee2e2;
            color: #991b1b;
        }
    </style>
</head>
<body class="text-gray-200">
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



    <!-- Main Content -->
    <div class="container mx-auto p-6 glass-card my-8">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-bold text-gray-100">My Damage Reports</h1>
            <a href="{{ route('index') }}" class="inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-all">
                <i class="fas fa-home mr-2"></i> Return Home
            </a>
        </div>

        @if(session('success'))
            <div class="bg-green-600 bg-opacity-20 border-l-4 border-green-400 text-green-300 p-4 mb-6 rounded">
                <div class="flex items-center">
                    <i class="fas fa-check-circle mr-2"></i>
                    <p>{{ session('success') }}</p>
                </div>
            </div>
        @endif

        @if(session('error'))
            <div class="bg-yellow-600 bg-opacity-20 border-l-4 border-yellow-400 text-yellow-300 p-4 mb-6 rounded">
                <div class="flex items-center">
                    <i class="fas fa-info-circle mr-2"></i>
                    <p>{{ session('error') }}</p>
                </div>
            </div>
        @endif

        @if($reports->isEmpty())
            <div class="text-center py-12">
                <i class="fas fa-clipboard-list text-5xl text-gray-500 mb-4"></i>
                <h3 class="text-xl font-semibold text-gray-300">No reports submitted yet</h3>
                <p class="text-gray-400 mt-2">You haven't submitted any damage reports.</p>
                <a href="{{ route('equipment_damage_reports.create') }}" class="btn btn-primary mt-4">
                    <i class="fas fa-plus mr-2"></i> Report Damage
                </a>
            </div>
        @else
            <div class="overflow-x-auto rounded-lg border border-gray-700">
                <table class="min-w-full divide-y divide-gray-700">
                    <thead class="bg-gray-800">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Report ID</th>
                            <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Date Reported</th>
                            <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Equipment</th>
                            <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Sport</th>
                            <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Damage Description</th>
                            <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Image</th>
                        </tr>
                    </thead>
                    <tbody class="bg-gray-900 divide-y divide-gray-700">
                        @foreach($reports as $report)
                        <tr class="report-row">
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">#{{ $report->id }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">{{ $report->created_at->format('M d, Y h:i A') }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">{{ $report->equipment->name }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">{{ $report->equipment->sport->name }}</td>
                            <td class="px-6 py-4 text-sm">
                                <div class="max-w-xs truncate hover:text-clip hover:whitespace-normal">
                                    {{ $report->description }}
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                @if($report->image_path)
                                    <a href="{{ asset('storage/' . $report->image_path) }}" target="_blank" class="inline-block">
                                        <img src="{{ asset('storage/' . $report->image_path) }}" 
                                             alt="Damage Report Image" 
                                             class="h-12 w-12 rounded object-cover hover:shadow-lg transition-shadow cursor-pointer">
                                    </a>
                                @else
                                    <span class="text-gray-500">No image</span>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="mt-4">
                {{ $reports->links() }}
            </div>
        @endif
    </div>

    @include('partials.footer')
</body>
</html>
