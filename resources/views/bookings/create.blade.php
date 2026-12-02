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
</head>
<body class="bg-gray-100">
    <style>
        

        .sidebar {
    background-color: #2d3748; /* Matching the navbar color */
    color: white;
    padding: 40px 20px 20px 20px; /* Increased top padding to make the sidebar taller from the top */
    height: auto; /* Adjust height of sidebar based on content */
    width: 250px;
    margin-top: auto; /* Increased margin to create more space between navbar and sidebar */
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
            background-color: #3182ce; /* Hover effect with Tailwind Blue */
            color: white;
        }

        .content {
            padding: 20px;
            margin-left: 270px; /* Adjust to leave space for the sidebar */
        }

      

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

    <!-- Navbar -->
    <nav class="navbar p-4 shadow-md sticky top-0 z-50">
        <div class="container mx-auto flex justify-between items-center">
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
        </div>
    </nav>
<br><br>
<body>

<div class="container mx-auto p-6 glass-card rounded-xl shadow-lg max-w-2xl">
    <div class="text-center mb-8">
        <h2 class="text-3xl font-bold bg-gradient-to-r from-blue-400 to-purple-500 bg-clip-text text-transparent">Create Booking</h2>
        <p class="text-gray-300 mt-2">Reserve your sports facility now</p>
    </div>

    @if(session('success'))
        <div class="mb-6 p-4 bg-green-800/50 border-l-4 border-green-500 rounded-lg">
            <div class="flex items-center">
                <i class="fas fa-check-circle text-green-400 mr-2"></i>
                <span>{{ session('success') }}</span>
            </div>
        </div>
    @endif
    
    @if($errors->any())
        <div class="mb-6 p-4 bg-red-800/50 border-l-4 border-red-500 rounded-lg">
            <div class="flex items-center">
                <i class="fas fa-exclamation-circle text-red-400 mr-2"></i>
                <span>Please fix the following errors:</span>
            </div>
            <ul class="mt-2 ml-6 list-disc">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('bookings.store') }}" method="POST" class="space-y-6">
        @csrf

        <!-- Booking Mode Selection -->
        <div>
            <label class="block text-gray-300 mb-3 font-medium">Booking Mode</label>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <input type="radio" id="bookingModeRegular" name="booking_mode" value="regular" checked 
                           class="hidden peer" onchange="toggleGameplayFields()">
                    <label for="bookingModeRegular" class="flex flex-col items-center justify-between p-4 border-2 border-gray-600 rounded-lg cursor-pointer hover:border-blue-500 peer-checked:border-blue-500 peer-checked:bg-blue-900/20">
                        <div class="flex items-center">
                            <i class="fas fa-calendar-alt text-blue-400 mr-2 text-xl"></i>
                            <span class="text-white">Regular Booking</span>
                        </div>
                    </label>
                </div>
                <div>
                    <input type="radio" id="bookingModeGameplay" name="booking_mode" value="gameplay" 
                           class="hidden peer" onchange="toggleGameplayFields()">
                    <label for="bookingModeGameplay" class="flex flex-col items-center justify-between p-4 border-2 border-gray-600 rounded-lg cursor-pointer hover:border-blue-500 peer-checked:border-blue-500 peer-checked:bg-blue-900/20">
                        <div class="flex items-center">
                            <i class="fas fa-users text-blue-400 mr-2 text-xl"></i>
                            <span class="text-white">Gameplay</span>
                        </div>
                    </label>
                </div>
            </div>
        </div>

        <!-- User Info -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label class="block text-gray-300 mb-2 font-medium">Email Address</label>
                <div class="flex items-center p-3 bg-gray-700/50 rounded-lg">
                    <i class="fas fa-envelope text-gray-400 mr-2"></i>
                    <span class="text-white">{{ Auth::user()->email }}</span>
                </div>
            </div>
            
            <div>
                <label for="cbnumber" class="block text-gray-300 mb-2 font-medium">ESOFT Student ID</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                        <i class="fas fa-id-card text-gray-400"></i>
                    </div>
                    <input type="text" name="cbnumber" class="form-input w-full pl-10 pr-3 py-2.5" 
                           placeholder="e.g. E303402" required value="{{ old('cbnumber') }}">
                </div>
                @error('cbnumber')
                    <p class="text-red-400 text-sm mt-1 flex items-center">
                        <i class="fas fa-exclamation-circle mr-1"></i> {{ $message }}
                    </p>
                @enderror
            </div>
        </div>

        <!-- Sport and Location -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label for="sport_id" class="block text-gray-300 mb-2 font-medium">Sport</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                        <i class="fas fa-running text-gray-400"></i>
                    </div>
                    <select name="sport_id" id="sportSelect" class="form-input w-full pl-10 pr-3 py-2.5 appearance-none" required>
                        <option value="">Select Sport</option>
                        @foreach($sports as $sport)
                            <option value="{{ $sport->id }}" data-max-players="{{ $sport->max_players }}">{{ $sport->name }}</option>
                        @endforeach
                    </select>
                    <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                        <i class="fas fa-chevron-down text-gray-400"></i>
                    </div>
                </div>
            </div>
            
            <div>
                <label for="location_id" class="block text-gray-300 mb-2 font-medium">Location</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                        <i class="fas fa-map-marker-alt text-gray-400"></i>
                    </div>
                    <select name="location_id" id="locationSelect" class="form-input w-full pl-10 pr-3 py-2.5 appearance-none" required>
                        <option value="">Select Location</option>
                        @foreach($locations as $location)
                            <option value="{{ $location->id }}">{{ $location->branch }}</option>
                        @endforeach
                    </select>
                    <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                        <i class="fas fa-chevron-down text-gray-400"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Gameplay Fields -->
        <div id="gameplayFields" class="hidden">
            <label for="max_players" class="block text-gray-300 mb-2 font-medium">
                <i class="fas fa-users mr-1"></i> Number of Players (including you)
            </label>
            <input type="number" name="max_players" id="max_players" min="2" value="2"
                   class="form-input w-full px-4 py-2.5" 
                   placeholder="Enter number of players">
            <p class="text-gray-400 text-sm mt-1">Max players for this sport: <span id="maxPlayersDisplay" class="font-medium">-</span></p>
        </div>

        <!-- Date and Time -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label for="date" class="block text-gray-300 mb-2 font-medium">
                    <i class="far fa-calendar-alt mr-1"></i> Date
                </label>
                <p class="text-gray-400 text-sm mb-2">You can book up to 2 days in advance</p>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                        <i class="far fa-calendar text-gray-400"></i>
                    </div>
                    <input type="date" name="date" id="bookingDate" 
                           class="form-input w-full pl-10 pr-3 py-2.5" 
                           min="{{ date('Y-m-d') }}" 
                           max="{{ \Carbon\Carbon::now()->addDays(2)->format('Y-m-d') }}"
                           required>
                </div>
            </div>
            
            <div>
                <label for="time_slot" class="block text-gray-300 mb-2 font-medium">
                    <i class="far fa-clock mr-1"></i> Time Slot
                </label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                        <i class="far fa-clock text-gray-400"></i>
                    </div>
                    <select name="time_slot" id="timeSlotSelect" class="form-input w-full pl-10 pr-3 py-2.5 appearance-none" required>
                        <option value="">Select Time Slot</option>
                    </select>
                    <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                        <i class="fas fa-chevron-down text-gray-400"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Set Selection -->
        <div>
            <label for="set_number" class="block text-gray-300 mb-2 font-medium">
                <i class="fas fa-layer-group mr-1"></i> Set
            </label>
            <div class="relative">
                <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                    <i class="fas fa-layer-group text-gray-400"></i>
                </div>
                <select name="set_number" id="setSelect" class="form-input w-full pl-10 pr-3 py-2.5 appearance-none" required>
                    <option value="">Select Set</option>
                </select>
                <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                    <i class="fas fa-chevron-down text-gray-400"></i>
                </div>
            </div>
        </div>

        <!-- Submit Button -->
        <button type="submit" id="submitButtonText" 
                class="w-full bg-gradient-to-r from-blue-600 to-purple-600 hover:from-blue-700 hover:to-purple-700 text-white font-bold py-3 px-4 rounded-lg transition-all duration-300 transform hover:scale-[1.02] shadow-lg">
            <i class="fas fa-calendar-plus mr-2"></i> Book Now
        </button>
    </form>
</div>

<style>
    .glass-card {
        background: rgba(45, 55, 72, 0.8);
        backdrop-filter: blur(8px);
        border: 1px solid rgba(255, 255, 255, 0.1);
    }
    .form-input {
        background: rgba(31, 41, 55, 0.7);
        border: 1px solid rgba(255, 255, 255, 0.1);
        color: white;
        transition: all 0.3s ease;
    }
    .form-input:focus {
        background: rgba(31, 41, 55, 0.9);
        border-color: #3B82F6;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.3);
    }
    select.form-input {
        background-image: none;
    }
</style>






</body>
<br><br>
@include('partials.footer')

<script>
document.addEventListener('DOMContentLoaded', function() {
    const sportSelect = document.getElementById('sportSelect');
    const locationSelect = document.getElementById('locationSelect');
    const dateInput = document.getElementById('bookingDate');
    const timeSlotSelect = document.getElementById('timeSlotSelect');
    const setSelect = document.getElementById('setSelect');

    // Set max date (2 days from today)
    const today = new Date();
    const maxDate = new Date();
    maxDate.setDate(today.getDate() + 2);
    dateInput.min = today.toISOString().split('T')[0];
    dateInput.max = maxDate.toISOString().split('T')[0];

    [sportSelect, locationSelect, dateInput].forEach(element => {
        element.addEventListener('change', updateAvailability);
    });

    timeSlotSelect.addEventListener('change', updateSets);

    async function updateAvailability() {
        if (sportSelect.value && locationSelect.value && dateInput.value) {
            try {
                timeSlotSelect.disabled = true;
                timeSlotSelect.innerHTML = '<option value="">Loading time slots...</option>';
                setSelect.innerHTML = '<option value="">Select a time slot first</option>';
                setSelect.disabled = true;

                // Check if date is within allowed window
                const selectedDate = new Date(dateInput.value);
                const today = new Date();
                const maxBookingDate = new Date();
                maxBookingDate.setDate(today.getDate() + 2);
                
                if (selectedDate > maxBookingDate) {
                    timeSlotSelect.innerHTML = '<option value="">Booking allowed only up to 2 days in advance</option>';
                    timeSlotSelect.disabled = true;
                    setSelect.innerHTML = '<option value="">Select a valid date first</option>';
                    setSelect.disabled = true;
                    return;
                }

                const response = await fetch(`/booking/availability?${new URLSearchParams({
                    sport_id: sportSelect.value,
                    location_id: locationSelect.value,
                    date: dateInput.value
                })}`);

                if (!response.ok) throw new Error('Network response was not ok');

                const data = await response.json();
                const now = new Date();
                const currentHour = now.getHours();
                const currentMinutes = now.getMinutes();
                const isToday = new Date(dateInput.value).toDateString() === now.toDateString();

                timeSlotSelect.innerHTML = '<option value="">Select Time Slot</option>';
                if (data.available_slots.length > 0) {
                    data.available_slots.forEach(slot => {
                        const option = document.createElement('option');
                        option.value = slot;
                        option.textContent = slot;
                        
                        if (isToday) {
                            const [startTime, endTime] = slot.split('-');
                            const [startHour, startMinute] = startTime.split(':').map(Number);
                            
                            // Compare hours and minutes
                            if (startHour < currentHour || 
                                (startHour === currentHour && startMinute < currentMinutes)) {
                                option.disabled = true;
                                option.textContent += ' (Past time)';
                            }
                        }
                        
                        timeSlotSelect.appendChild(option);
                    });
                } else {
                    timeSlotSelect.innerHTML = '<option value="">No available slots</option>';
                }
                timeSlotSelect.disabled = false;
            } catch (error) {
                console.error('Error:', error);
                timeSlotSelect.innerHTML = '<option value="">Error loading slots</option>';
            }
        }
    }

    async function updateSets() {
        if (sportSelect.value && locationSelect.value && dateInput.value && timeSlotSelect.value) {
            try {
                setSelect.disabled = true;
                setSelect.innerHTML = '<option value="">Loading sets...</option>';

                const response = await fetch(`/booking/availability?${new URLSearchParams({
                    sport_id: sportSelect.value,
                    location_id: locationSelect.value,
                    date: dateInput.value,
                    time_slot: timeSlotSelect.value
                })}`);

                if (!response.ok) throw new Error('Network response was not ok');

                const data = await response.json();

                setSelect.innerHTML = '<option value="">Select Set</option>';
                if (data.available_sets.length > 0) {
                    data.available_sets.forEach(set => {
                        const option = document.createElement('option');
                        option.value = set;
                        option.textContent = `Set ${set}`;
                        setSelect.appendChild(option);
                    });
                } else {
                    setSelect.innerHTML = '<option value="">No available sets</option>';
                }
                setSelect.disabled = false;
            } catch (error) {
                console.error('Error:', error);
                setSelect.innerHTML = '<option value="">Error loading sets</option>';
            }
        }
    }
});
// Add this to your existing script section
function toggleGameplayFields() {
    const gameplayFields = document.getElementById('gameplayFields');
    const submitButtonText = document.getElementById('submitButtonText');
    const isGameplay = document.getElementById('bookingModeGameplay').checked;
    
    gameplayFields.style.display = isGameplay ? 'block' : 'none';
    submitButtonText.textContent = isGameplay ? 'Create Gameplay' : 'Book Now';
    
    // Update max players when switching modes
    updateMaxPlayers();
}

function updateMaxPlayers() {
    const sportSelect = document.getElementById('sportSelect');
    const maxPlayersInput = document.getElementById('max_players');
    const maxPlayersDisplay = document.getElementById('maxPlayersDisplay');
    
    if (sportSelect.selectedIndex > 0) {
        const maxPlayers = sportSelect.options[sportSelect.selectedIndex].dataset.maxPlayers;
        maxPlayersDisplay.textContent = maxPlayers;
        
        if (document.getElementById('bookingModeGameplay').checked) {
            maxPlayersInput.max = maxPlayers;
            maxPlayersInput.placeholder = `Enter number of players (max ${maxPlayers})`;
        }
    } else {
        maxPlayersDisplay.textContent = '-';
    }
}

// Call this when sport selection changes
document.getElementById('sportSelect').addEventListener('change', updateMaxPlayers);

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    toggleGameplayFields();
});

</script>

</html>