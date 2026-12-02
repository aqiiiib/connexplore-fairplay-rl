<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Equipment Sets by Sport</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(rgba(0, 0, 0, 0.85), rgba(0, 0, 0, 0.85)),
                        url('{{ asset('images/bg.webp') }}') no-repeat center center fixed;
            background-size: cover;
            font-family: 'Inter', sans-serif;
        }
        .sport-column {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 12px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
        }
        .set-box {
            background: rgba(255, 255, 255, 0.98);
            border-radius: 8px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
        }
        .set-box:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.12);
        }
        .equipment-item {
            border-left: 3px solid #3b82f6;
            transition: all 0.2s ease;
        }
        .equipment-item:hover {
            background-color: #f8fafc;
        }
        .status-available {
            background-color: #d1fae5;
            color: #065f46;
        }
        .status-unavailable {
            background-color: #fee2e2;
            color: #b91c1c;
        }
        .sport-icon {
            background-color: #ebf5ff;
            color: #3b82f6;
        }
        .sport-header {
            background: linear-gradient(135deg, #3b82f6, #1d4ed8);
            color: white;
        }
    </style>
</head>
<body class="min-h-screen flex flex-col">
    <!-- Navbar -->
    <nav class="bg-gray-900 p-4 shadow-md sticky top-0 z-50">
        <div class="container mx-auto flex items-center justify-between">
        <div class="flex items-center space-x-4">
                <img src="{{ asset('images/logo.png') }}" alt="Logo" class="h-10">
                <h1 class="text-xl md:text-2xl font-bold bg-gradient-to-r from-blue-400 to-purple-500 bg-clip-text text-transparent">
                    ConneXplore
                </h1>
            </div>
            <div class="flex items-center space-x-4">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-md transition">
                    <i class="fas fa-sign-out-alt"></i>
                    <span class="hidden md:inline ml-2">Logout</span>
                </button>
            </form>
            </div>
        </div>
        </div>
    </nav>

<!-- Main Content -->
<main class="container mx-auto px-4 py-8 flex-grow">
    <!-- Success Message -->
    @if(session('success'))
    <div class="mb-6 p-4 bg-green-100 border-l-4 border-green-500 text-green-700 rounded">
        <div class="flex items-center">
            <i class="fas fa-check-circle mr-2"></i>
            <span>{{ session('success') }}</span>
        </div>
    </div>
    @endif

    <!-- Page Header -->
    <div class="flex flex-col md:flex-row justify-between items-center mb-8">
        <h2 class="text-3xl font-bold text-white mb-4 md:mb-0">Sport Equipment Sets</h2>
        <div class="flex space-x-4">
            <a href="{{ route('equipment.create') }}" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-4 rounded-lg flex items-center">
                <i class="fas fa-plus mr-2"></i> Add Equipment
            </a>
            <a href="{{ route('admin') }}" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-4 rounded-lg flex items-center">
                <i class="fas fa-tachometer-alt mr-2"></i> Dashboard
            </a>
        </div>
    </div>

    <!-- Group Equipment by Sport, then by Set and Location -->
    @php
        $groupedBySport = $equipments->groupBy('sport_id');
    @endphp

    @if($groupedBySport->isEmpty())
    <div class="set-box p-8 text-center">
        <i class="fas fa-box-open text-5xl text-gray-400 mb-4"></i>
        <h3 class="text-xl font-semibold mb-2">No Equipment Sets Found</h3>
        <p class="text-gray-600 mb-4">Get started by adding equipment to your first set</p>
        <a href="{{ route('equipment.create') }}" class="inline-block bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-6 rounded-lg">
            <i class="fas fa-plus mr-2"></i> Create Set
        </a>
    </div>
    @else
    <div class="grid grid-cols-1 lg:grid-cols-2 xl:grid-cols-3 gap-6">
        @foreach($groupedBySport as $sportId => $equipments)
            @php
                $sport = App\Models\Sport::find($sportId);
                $sets = $equipments->groupBy(['set', 'location_id']);
                $sportIcons = [
                    'chess' => 'fa-chess',
                    'basketball' => 'fa-basketball-ball',
                    'football' => 'fa-futbol',
                    'tennis' => 'fa-table-tennis',
                    'badminton' => 'fa-table-tennis',
                    'volleyball' => 'fa-volleyball-ball',
                ];
                $icon = $sportIcons[strtolower($sport->name)] ?? 'fa-running';
            @endphp
            
            <div class="sport-column">
                <!-- Sport Header -->
                <div class="sport-header p-4 rounded-t-lg flex items-center">
                    <div class="sport-icon p-3 rounded-full mr-4 bg-white bg-opacity-20">
                        <i class="fas {{ $icon }} text-xl"></i>
                    </div>
                    <h3 class="text-xl font-bold">{{ $sport->name }}</h3>
                </div>
                
                <!-- Sets for this Sport -->
                <div class="p-4 space-y-4">
                    @foreach($sets as $setNumber => $locations)
                        @foreach($locations as $locationId => $equipmentItems)
                            @php
                                $location = App\Models\Location::find($locationId);
                                $isCompleteSet = $equipmentItems->where('availability_status', 'unavailable')->count() == 0;
                            @endphp
                            
                            <div class="set-box p-4 border border-gray-100">
                                <!-- Set Header -->
                                <div class="flex justify-between items-center mb-3 pb-2 border-b border-gray-100">
                                    <div>
                                        <h4 class="font-semibold">Set #{{ $setNumber }}</h4>
                                        <div class="flex items-center text-sm text-gray-600 mt-1">
                                            <i class="fas fa-map-marker-alt mr-2 text-blue-500"></i>
                                            <span>{{ $location->branch }}</span>
                                        </div>
                                    </div>
                                    <span class="px-2 py-1 rounded-full text-xs font-semibold {{ $isCompleteSet ? 'status-available' : 'status-unavailable' }}">
                                        {{ $isCompleteSet ? 'Complete' : 'Partial' }}
                                    </span>
                                </div>
                                
                                <!-- Equipment Items -->
                                <div class="space-y-3">
                                    @foreach($equipmentItems as $equipment)
                                    <div class="equipment-item p-3 rounded-lg">
                                        <div class="flex justify-between items-start">
                                            <div>
                                                <h5 class="font-medium">{{ $equipment->name }}</h5>
                                                <div class="flex items-center mt-1">
                                                    <span class="px-2 py-1 rounded-full text-xs font-semibold {{ $equipment->availability_status == 'available' ? 'status-available' : 'status-unavailable' }}">
                                                        {{ ucfirst($equipment->availability_status) }}
                                                    </span>
                                                </div>
                                            </div>
                                            <div class="flex space-x-2">
                                                <a href="{{ route('equipment.edit', $equipment) }}" class="text-blue-600 hover:text-blue-800 p-1">
                                                    <i class="fas fa-edit text-sm"></i>
                                                </a>
                                                <form method="POST" action="{{ route('equipment.destroy', $equipment) }}" onsubmit="return confirm('Delete this equipment item?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="text-red-600 hover:text-red-800 p-1">
                                                        <i class="fas fa-trash text-sm"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                        
                                        @if($equipment->image)
                                        <div class="mt-2">
                                            <img src="{{ asset('storage/' . $equipment->image) }}" 
                                                 alt="{{ $equipment->name }}" 
                                                 class="w-full h-24 object-contain rounded-lg border border-gray-200">
                                        </div>
                                        @endif
                                    </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
    @endif
</main>

@include('partials.footer')

</body>
</html>