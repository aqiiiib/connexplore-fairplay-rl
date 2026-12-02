<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profile</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(rgba(0, 0, 0, 0.75), rgba(0, 0, 0, 0.75)),
                        url('{{ asset('images/bg.webp') }}') no-repeat center center fixed;
            background-size: cover;
        }
    </style>
</head>
<body class="bg-gray-100 text-gray-800">
    <div class="min-h-screen flex flex-col">
        <!-- Navbar -->
        <nav class="bg-gray-800 p-4 shadow-md">
            <div class="container mx-auto flex justify-between items-center">
                <div class="flex items-center space-x-4">
                    <img src="{{ asset('images/logo.png') }}" alt="Logo" class="h-10">
                    <h1 class="text-white text-xl md:text-2xl font-semibold">Edit Profile</h1>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="text-white hover:text-gray-300">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </button>
                </form>
            </div>
        </nav>

        <!-- Main Content -->
        <main class="flex-grow container mx-auto p-4 md:p-8">
            <div class="max-w-md mx-auto bg-white rounded-lg shadow-lg overflow-hidden">
                <!-- Success Message -->
                @if(session('success'))
    <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-4" role="alert">
        <div class="flex items-center">
            <i class="fas fa-check-circle mr-2"></i>
            <p>{{ session('success') }}</p>
        </div>
    </div>
@endif

                <div class="p-6">
                    <h2 class="text-2xl font-bold text-center mb-6">Update Your Profile</h2>
                    
                    <form action="{{ route('profile.update') }}" method="POST">
                        @csrf
                        @method('patch')

                        <!-- Bio Field -->
                        <div class="mb-4">
                            <label for="bio" class="block text-gray-700 font-medium mb-2">Bio</label>
                            <textarea name="bio" id="bio" rows="4" 
                                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                                required>{{ old('bio', $profile->bio) }}</textarea>
                        </div>

                        <!-- Interests Field -->
                        <div class="mb-6">
                            <label for="interests" class="block text-gray-700 font-medium mb-2">Interests</label>
                            <textarea name="interests" id="interests" rows="4"
                                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                                required>{{ old('interests', $profile->interests) }}</textarea>
                        </div>

                        <!-- Submit Button -->
                        <button type="submit" 
                            class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-md transition duration-300">
                            Update Profile
                        </button>
                    </form>

                    <!-- Dashboard Link -->
                    <div class="mt-4 text-center">
                        <a href="{{ route('dashboard') }}" 
                           class="text-blue-600 hover:text-blue-800 font-medium">
                            <i class="fas fa-arrow-left mr-1"></i> Back to Dashboard
                        </a>
                    </div>
                </div>
            </div>
        </main>

        <!-- Footer -->
        <footer class="bg-gray-800 text-white p-4 text-center">
            <p>&copy; {{ date('Y') }} Connexplore. All rights reserved.</p>
        </footer>
    </div>
</body>
</html>