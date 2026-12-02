<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report Equipment Damage or Loss | ConneXplore</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(rgba(0, 0, 0, 0.85), rgba(0, 0, 0, 0.85)),
                        url('{{ asset('images/bg.webp') }}') no-repeat center center fixed;
            background-size: cover;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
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
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
        }

        .equipment-item {
            transition: all 0.2s ease;
            border-left: 4px solid transparent;
        }

        .equipment-item:hover {
            background-color: #f8f9fa;
            border-left: 4px solid #3b82f6;
        }

        .btn-primary {
            background: linear-gradient(135deg, #3b82f6, #6366f1);
            border: none;
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(59, 130, 246, 0.4);
        }

        .btn-secondary {
            background-color: #4a5568;
            color: white;
        }

        .btn-secondary:hover {
            background-color: #2d3748;
        }

        @media (max-width: 768px) {
            .responsive-grid {
                grid-template-columns: 1fr;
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
    <main class="flex-grow container mx-auto px-4 py-8">
        <div class="max-w-4xl mx-auto">
            <div class="glass-card p-6 md:p-8">
                <div class="flex items-center mb-6">
                    <div class="bg-red-100 p-3 rounded-full mr-4">
                        <i class="fas fa-exclamation-triangle text-red-600 text-2xl"></i>
                    </div>
                    <h2 class="text-3xl font-bold text-gray-800">Report Equipment Damage or Loss</h2>
                </div>

                <form id="damage-report-form" action="{{ route('damage-reports.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
                    @csrf

                    <!-- Hidden Fields -->
                    <input type="hidden" name="booking_id" value="{{ $lastBooking->id }}">
                    <input type="hidden" name="sport_id" value="{{ $sportid }}">
                    <input type="hidden" name="set_number" value="{{ $lastBooking->set_number }}">

                    <!-- Booking Information Section -->
                    <div class="bg-gray-50 p-5 rounded-lg border-l-4 border-blue-500">
                        <h3 class="text-xl font-semibold mb-4 text-gray-700 flex items-center">
                            <i class="fas fa-calendar-check mr-2 text-blue-500"></i> Booking Information
                        </h3>

                        <div class="grid responsive-grid md:grid-cols-2 gap-4">
                            <div class="flex items-start">
                                <div class="w-32 text-gray-500">
                                    <i class="fas fa-hashtag mr-2"></i> Set:
                                </div>
                                <div class="text-gray-800 font-medium">{{ $lastBooking->set_number }}</div>
                            </div>

                            <div class="flex items-start">
                                <div class="w-32 text-gray-500">
                                    <i class="fas fa-barcode mr-2"></i> Reference:
                                </div>
                                <div class="text-gray-800 font-medium">#{{ $lastBooking->id }}</div>
                            </div>

                            <div class="flex items-start">
                                <div class="w-32 text-gray-500">
                                    <i class="fas fa-clock mr-2"></i> Time Slot:
                                </div>
                                <div class="text-gray-800 font-medium">{{ $lastBooking->time_slot }}</div>
                            </div>

                            <div class="flex items-start">
                                <div class="w-32 text-gray-500">
                                    <i class="fas fa-calendar-day mr-2"></i> Date:
                                </div>
                                <div class="text-gray-800 font-medium">{{ $lastBooking->date->format('M j, Y') }}</div>
                            </div>

                            <div class="md:col-span-2 flex items-start">
                                <div class="w-32 text-gray-500">
                                    <i class="fas fa-running mr-2"></i> Sport:
                                </div>
                                <div class="text-gray-800 font-medium">{{ $sportName }}</div>
                            </div>
                        </div>
                    </div>

                    <!-- Equipment List -->
                    <div class="bg-gray-50 p-5 rounded-lg border-l-4 border-blue-500">
                        <h3 class="text-xl font-semibold mb-4 text-gray-700 flex items-center">
                            <i class="fas fa-tshirt mr-2 text-blue-500"></i> Equipment in Set
                        </h3>
                        <div class="space-y-3">
                            @foreach($equipmentSet as $equipment)
                            <div class="equipment-item bg-white p-4 rounded-lg shadow-sm">
                                <div class="flex items-center">
                                    <div class="mr-4 text-blue-500">
                                        @if($equipment->type === 'rackets')
                                            <i class="fas fa-table-tennis text-xl"></i>
                                        @else
                                            <i class="fas fa-basketball-ball text-xl"></i>
                                        @endif
                                    </div>
                                    <div>
                                        <h4 class="font-medium text-gray-800">{{ $equipment->name }}</h4>
                                        <p class="text-sm text-gray-500">ID: {{ $equipment->equipment_id }}</p>
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        </div>
                    </div>

                    <!-- Damage Details -->
                    <div class="bg-gray-50 p-5 rounded-lg border-l-4 border-blue-500">
                        <h3 class="text-xl font-semibold mb-4 text-gray-700 flex items-center">
                            <i class="fas fa-exclamation-circle mr-2 text-red-500"></i> Damage Details
                        </h3>

                        <div class="mb-4">
                            <label for="description" class="block text-gray-700 font-medium mb-2 flex items-center">
                                <i class="fas fa-align-left mr-2 text-blue-500"></i> Description*
                            </label>
                            <textarea id="description" name="description" rows="5"
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all text-gray-800 bg-white"
                                required placeholder="Please describe the damage in detail (required)">{{ old('description') }}</textarea>
                            @error('description')
                                <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="block text-gray-700 font-medium mb-2 flex items-center">
                                <i class="fas fa-camera mr-2 text-blue-500"></i> Upload Damage Photo
                            </label>
                            <div class="flex items-center space-x-4">
                                <label class="cursor-pointer">
                                    <span class="inline-flex items-center px-4 py-3 bg-white border border-gray-300 rounded-lg shadow-sm text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-all">
                                        <i class="fas fa-upload mr-2"></i>
                                        Choose File
                                    </span>
                                    <input type="file" id="image" name="image" accept="image/*" class="hidden">
                                </label>
                                <span id="file-name" class="text-sm text-gray-500">No file chosen</span>
                            </div>
                            @error('image')
                                <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                            @enderror
                            <p class="text-sm text-gray-500 mt-1">Optional but recommended (max 2MB, JPG/PNG)</p>
                        </div>
                    </div>

                    <!-- Form Actions -->
                    <div class="flex flex-col sm:flex-row justify-between space-y-4 sm:space-y-0 sm:space-x-4">
                        <div class="mt-4 md:mt-0">
                            <a href="{{ route('index') }}" class="inline-flex items-center px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-all">
                                <i class="fas fa-home mr-2"></i> Return Home
                            </a>
                        </div>
                        <button type="submit" class="btn-primary flex items-center justify-center px-6 py-3 rounded-lg text-white font-medium">
                            <i class="fas fa-paper-plane mr-2"></i> Submit Report
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <!-- Footer (same as your original) -->

    <!-- JavaScript -->
    <script>
        // File input display
        document.getElementById('image').addEventListener('change', function(e) {
            const fileName = e.target.files[0] ? e.target.files[0].name : 'No file chosen';
            document.getElementById('file-name').textContent = fileName;
        });

        // Attach only to the damage report form
        document.getElementById('damage-report-form').addEventListener('submit', function(e) {
            const description = document.getElementById('description').value.trim();
            if (!description) {
                e.preventDefault();
                alert('Please provide a description of the damage');
                document.getElementById('description').focus();
            }
        });
    </script>
</body>
</html>
