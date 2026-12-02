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
        }
        
        .form-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(5px);
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }
        
        .input-field {
            transition: all 0.3s ease;
            border: 2px solid #e2e8f0;
        }
        
        .input-field:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.2);
        }
        
        .file-upload {
            border: 2px dashed #e2e8f0;
            transition: all 0.3s ease;
        }
        
        .file-upload:hover {
            border-color: #3b82f6;
            background-color: rgba(59, 130, 246, 0.05);
        }
        
        .navbar {
            background-color: rgba(45, 55, 72, 0.95);
            backdrop-filter: blur(10px);
        }

        .equipment-item {
            background-color: rgba(249, 250, 251, 0.8);
            border: 1px solid #e5e7eb;
        }
    </style>
</head>
<body class="min-h-screen">
    <!-- Navbar -->
    <nav class="navbar p-4 shadow-md sticky top-0 z-50">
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
    <button type="submit" class="flex items-center space-x-2 bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg">
        <i class="fas fa-sign-out-alt"></i>
        <span class="hidden md:inline">Logout</span>
    </button>
</form>

            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="container mx-auto px-4 py-8">
        <div class="text-center mb-8">
            <h1 class="text-3xl md:text-4xl font-bold text-white mb-2">Equipment Creation</h1>
            <p class="text-gray-300">Add multiple equipment items to a sport set</p>
        </div>

        @if($errors->any())
            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded max-w-2xl mx-auto">
                <div class="flex items-center">
                    <i class="fas fa-exclamation-circle mr-2"></i>
                    <strong>Please fix the following:</strong>
                </div>
                <ul class="list-disc list-inside mt-2 ml-4">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if(session('success'))
            <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded max-w-2xl mx-auto">
                <div class="flex items-center">
                    <i class="fas fa-check-circle mr-2"></i>
                    <strong>Success!</strong>
                    <span class="ml-2">{{ session('success') }}</span>
                </div>
            </div>
        @endif

        <div class="form-container max-w-4xl mx-auto p-8">
            <form method="POST" action="{{ route('equipments.store') }}" enctype="multipart/form-data">
                @csrf
                @method('POST')

                <!-- Sport Dropdown -->
                <div class="mb-6">
                    <label for="sport_id" class="block text-gray-700 font-semibold mb-3">Sport</label>
                    <select name="sport_id" id="sport_id" required class="input-field w-full p-3 rounded-lg focus:outline-none">
                        <option value="">Select Sport</option>
                        @foreach($sports as $sport)
                            <option value="{{ $sport->id }}" {{ old('sport_id') == $sport->id ? 'selected' : '' }}>
                                {{ $sport->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Set Number -->
                <div class="mb-6">
                    <label for="set" class="block text-gray-700 font-semibold mb-3">Set Number</label>
                    <input type="number" name="set" id="set" value="{{ old('set', 1) }}" min="1"
                           class="input-field w-full p-3 rounded-lg focus:outline-none" placeholder="Enter set number" required>
                </div>

                <!-- Equipment Items Container -->
                <div class="mb-6">
                    <label class="block text-gray-700 font-semibold mb-3">Equipment Items</label>
                    <div id="equipment-items-container">
                        <!-- First Equipment Item -->
                        <div class="equipment-item mb-4 p-4 rounded-lg">
                            <div class="flex flex-col md:flex-row gap-4 mb-3">
                                <!-- Equipment Name -->
                        <div class="flex-1">
                            <label class="block text-gray-600 mb-1">Equipment Name *</label>
                            <input type="text" name="equipment_names[]" required
                                class="input-field w-full p-2 rounded-lg focus:outline-none" placeholder="e.g., Chess Board">
                        </div>
                                
                                
                                
                                <!-- Location -->
                        <div class="flex-1">
                            <label class="block text-gray-600 mb-1">Location *</label>
                            <select name="location_ids[]" required
                                    class="input-field w-full p-2 rounded-lg focus:outline-none">
                                <option value="">Select Location</option>
                                @foreach($locations as $location)
                                    <option value="{{ $location->id }}">
                                        {{ $location->branch }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                            
                            <!-- Image Upload -->
                            <div>
                                <label class="block text-gray-600 mb-1">Image</label>
                                <div class="file-upload p-4 rounded-lg text-center cursor-pointer">
                                <input type="file" name="images[]" multiple>
                                    <label for="image-0" class="cursor-pointer">
                                        <i class="fas fa-cloud-upload-alt text-2xl text-gray-400 mb-2"></i>
                                        <p class="text-gray-600 text-sm">Click to upload</p>
                                        <p class="text-xs text-gray-500 mt-1">PNG, JPG (Max. 2MB)</p>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Add More Equipment Button -->
                    <button type="button" id="add-equipment" 
                            class="mt-2 bg-gray-200 hover:bg-gray-300 text-gray-800 py-2 px-4 rounded-lg transition">
                        <i class="fas fa-plus mr-2"></i>Add Another Equipment
                    </button>
                </div>

                <!-- Submit Button -->
                <div class="mb-6">
                    <button type="submit" 
                            class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-4 rounded-lg transition duration-200">
                        <i class="fas fa-save mr-2"></i>Save All Equipment
                    </button>
                </div>
            </form>

            <!-- Navigation Buttons -->
            <div class="flex flex-col sm:flex-row justify-center gap-4">
                <a href="{{ route('equipments.index') }}" 
                   class="bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-4 rounded-lg text-center transition">
                    <i class="fas fa-arrow-left mr-2"></i>Back to Equipments
                </a>
                <a href="{{ route('admin') }}" 
                   class="bg-gray-600 hover:bg-gray-700 text-white font-semibold py-2 px-4 rounded-lg text-center transition">
                    <i class="fas fa-tachometer-alt mr-2"></i>Admin Dashboard
                </a>
            </div>
        </div>
    </main>

    @include('partials.footer')

    <script>
    document.addEventListener('DOMContentLoaded', function() {
    const container = document.getElementById('equipment-items-container');
    const addButton = document.getElementById('add-equipment');
    let itemCounter = 0;
    
    addButton.addEventListener('click', function() {
        itemCounter++;
        const newItem = document.createElement('div');
        newItem.className = 'equipment-item mb-4 p-4 rounded-lg';
        newItem.innerHTML = `
            <div class="flex flex-col md:flex-row gap-4 mb-3">
                <div class="flex-1">
                    <label class="block text-gray-600 mb-1">Equipment Name *</label>
                    <input type="text" name="equipment_names[]" required
                           class="input-field w-full p-2 rounded-lg focus:outline-none" placeholder="e.g., Chess Pieces">
                </div>
                
                <div class="flex-1">
                    <label class="block text-gray-600 mb-1">Location *</label>
                    <select name="location_ids[]" required
                            class="input-field w-full p-2 rounded-lg focus:outline-none">
                        <option value="">Select Location</option>
                        @foreach($locations as $location)
                            <option value="{{ $location->id }}">
                                {{ $location->branch }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
            
            <div>
                <label class="block text-gray-600 mb-1">Image</label>
                <div class="file-upload p-4 rounded-lg text-center cursor-pointer">
                    <input type="file" name="images[]" id="image-${itemCounter}" class="hidden">
                    <label for="image-${itemCounter}" class="cursor-pointer">
                        <i class="fas fa-cloud-upload-alt text-2xl text-gray-400 mb-2"></i>
                        <p class="text-gray-600 text-sm">Click to upload</p>
                        <p class="text-xs text-gray-500 mt-1">PNG, JPG (Max. 2MB)</p>
                    </label>
                </div>
            </div>
            
            <button type="button" class="remove-equipment mt-2 text-red-600 hover:text-red-800 text-sm">
                <i class="fas fa-trash mr-1"></i>Remove this item
            </button>
        `;
        
        container.appendChild(newItem);
        
        // Add event listener to the new remove button
        newItem.querySelector('.remove-equipment').addEventListener('click', function() {
            if (container.children.length > 1) {
                container.removeChild(newItem);
            } else {
                alert('You must have at least one equipment item.');
            }
        });
        
        // Add file change event to show filename
        const fileInput = newItem.querySelector('input[type="file"]');
        fileInput.addEventListener('change', function() {
            const fileName = this.files[0]?.name || 'No file selected';
            const uploadLabel = this.nextElementSibling;
            uploadLabel.querySelector('p.text-gray-600').textContent = fileName;
        });
    });
    
    // Add event delegation for remove buttons (for dynamically added items)
    container.addEventListener('click', function(e) {
        if (e.target.classList.contains('remove-equipment') || 
            e.target.closest('.remove-equipment')) {
            const item = e.target.closest('.equipment-item');
            if (item && container.children.length > 1) {
                container.removeChild(item);
            }
        }
    });
    
    // Add file change event for the initial item
    const initialFileInput = document.querySelector('#equipment-items-container input[type="file"]');
    if (initialFileInput) {
        initialFileInput.addEventListener('change', function() {
            const fileName = this.files[0]?.name || 'No file selected';
            const uploadLabel = this.nextElementSibling;
            uploadLabel.querySelector('p.text-gray-600').textContent = fileName;
        });
    }
});
    </script>
</body>
</html>