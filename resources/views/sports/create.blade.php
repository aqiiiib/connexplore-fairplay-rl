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
        }
        .form-container {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(5px);
        }
        .btn-primary {
            transition: all 0.3s ease;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }
    </style>
</head>
<body class="bg-gray-100">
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
    <div class="container mx-auto px-4 py-8">
        <div class="text-center mb-8">
            <h1 class="text-4xl text-white font-bold mb-2">Sport Creation Form</h1>
            <p class="text-gray-300">Add a new sport to the system</p>
        </div>

        <form method="POST" action="{{ route('sports.store') }}" enctype="multipart/form-data" 
              class="form-container max-w-2xl mx-auto p-8 rounded-xl shadow-2xl">
            @csrf
            @method('POST')

            <!-- Success Message -->
            @if (session('success'))
                <div class="mb-6 p-4 bg-green-500 text-white font-semibold rounded-lg text-center">
                    <i class="fas fa-check-circle mr-2"></i>{{ session('success') }}
                </div>
            @endif

            <!-- Location Dropdown -->
            <div class="mb-6">
                <label for="location_id" class="block text-gray-700 font-bold mb-3">Location</label>
                <select name="location_id" id="location_id" 
                        class="w-full p-3 border-2 border-gray-300 rounded-lg focus:outline-none focus:border-blue-500 transition">
                    <option value="">Select a location</option>
                    @foreach ($locations as $location)
                        <option value="{{ $location->id }}">{{ $location->branch }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Name Input -->
            <div class="mb-6">
                <label for="name" class="block text-gray-700 font-bold mb-3">Sport Name</label>
                <input type="text" name="name" id="name" placeholder="Enter sport name" 
                       class="w-full p-3 border-2 border-gray-300 rounded-lg focus:outline-none focus:border-blue-500 transition">
            </div>

            <!-- Players Inputs -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                <div>
                    <label for="max_players" class="block text-gray-700 font-bold mb-3">Max Players</label>
                    <input type="number" name="max_players" id="max_players" placeholder="Enter max players" 
                           class="w-full p-3 border-2 border-gray-300 rounded-lg focus:outline-none focus:border-blue-500 transition">
                </div>
                <div>
                    <label for="min_players" class="block text-gray-700 font-bold mb-3">Min Players</label>
                    <input type="number" name="min_players" id="min_players" placeholder="Enter min players" 
                           class="w-full p-3 border-2 border-gray-300 rounded-lg focus:outline-none focus:border-blue-500 transition">
                </div>
            </div>

            <!-- Image Input -->
            <div class="mb-8">
                <label for="image" class="block text-gray-700 font-bold mb-3">Sport Image</label>
                <div class="border-2 border-dashed border-gray-300 rounded-lg p-4 text-center">
                    <input type="file" name="image" id="image" 
                           class="w-full opacity-0 absolute cursor-pointer">
                    <label for="image" class="cursor-pointer">
                        <i class="fas fa-cloud-upload-alt text-3xl text-gray-400 mb-2"></i>
                        <p class="text-gray-600">Click to upload or drag and drop</p>
                        <p class="text-sm text-gray-500 mt-1">PNG, JPG, JPEG (Max. 5MB)</p>
                    </label>
                </div>
            </div>

            <!-- Submit Button -->
            <div class="mb-6">
                <button type="submit" 
                        class="btn-primary w-full bg-blue-600 text-white p-4 rounded-lg font-bold hover:bg-blue-700">
                    <i class="fas fa-save mr-2"></i>Save New Sport
                </button>
            </div>

            <!-- Action Buttons -->
            <div class="flex flex-col sm:flex-row justify-center gap-4 mt-6">
                <a href="{{ route('sports.index') }}" 
                   class="btn-primary bg-blue-600 hover:bg-blue-700 text-white px-6 py-3 rounded-lg font-semibold text-center">
                    <i class="fas fa-arrow-left mr-2"></i>Back to Sports
                </a>
                <a href="{{ route('admin') }}" 
                   class="btn-primary bg-gray-600 hover:bg-gray-700 text-white px-6 py-3 rounded-lg font-semibold text-center">
                    <i class="fas fa-tachometer-alt mr-2"></i>Admin Dashboard
                </a>
            </div>
        </form>
    </div>

    @include('partials.footer')
</body>
</html>