<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Feedback | ConneXplore</title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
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
        
        .feedback-stars {
            display: inline-flex;
            direction: rtl;
            unicode-bidi: bidi-override;
        }
        
        .feedback-stars input {
            display: none;
        }
        
        .feedback-stars label {
            color: #4b5563; /* Gray-600 for empty stars */
            font-size: 2rem;
            padding: 0 5px;
            cursor: pointer;
            transition: color 0.2s;
        }
        
        .feedback-stars input:checked ~ label,
        .feedback-stars label:hover,
        .feedback-stars label:hover ~ label {
            color: #fbbf24; /* Amber-400 for gold stars */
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
                    ConneXplore System - Feedback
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
    </nav>

    <!-- Main Content -->
    <div class="container py-8">
        <div class="max-w-3xl mx-auto">
            <div class="glass-card p-6 rounded-xl shadow-lg">
                <div class="flex items-center justify-between mb-6">
                    <h2 class="text-2xl font-bold text-white">Booking Feedback</h2>
                    <a href="{{ route('bookings.my') }}" class="text-blue-400 hover:text-blue-300 flex items-center">
                        <i class="fas fa-arrow-left mr-2"></i> Back to My Bookings
                    </a>
                </div>

                <!-- Booking Details Card -->
                <div class="bg-gray-800/50 p-4 rounded-lg mb-6 border-l-4 border-blue-500">
                    <h3 class="text-lg font-semibold mb-3 text-blue-400 flex items-center">
                        <i class="fas fa-calendar-check mr-2"></i> Booking Details
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="flex items-start">
                            <div class="w-32 text-gray-400">
                                <i class="fas fa-running mr-2"></i> Sport:
                            </div>
                            <div class="text-white font-medium">{{ $booking->sport_name }}</div>
                        </div>
                        <div class="flex items-start">
                            <div class="w-32 text-gray-400">
                                <i class="fas fa-map-marker-alt mr-2"></i> Location:
                            </div>
                            <div class="text-white font-medium">{{ $booking->location_name }}</div>
                        </div>
                        <div class="flex items-start">
                            <div class="w-32 text-gray-400">
                                <i class="fas fa-calendar-day mr-2"></i> Date:
                            </div>
                            <div class="text-white font-medium">{{ $booking->date->format('M d, Y') }}</div>
                        </div>
                        <div class="flex items-start">
                            <div class="w-32 text-gray-400">
                                <i class="fas fa-clock mr-2"></i> Time Slot:
                            </div>
                            <div class="text-white font-medium">{{ $booking->time_slot }}</div>
                        </div>
                        <div class="flex items-start">
                            <div class="w-32 text-gray-400">
                                <i class="fas fa-layer-group mr-2"></i> Set Number:
                            </div>
                            <div class="text-white font-medium">{{ $booking->set_number }}</div>
                        </div>
                    </div>
                </div>

                <!-- Feedback Form -->
                <form method="POST" action="{{ route('booking-feedback.store', $booking) }}">
                    @csrf

                    <!-- Rating Section -->
                    <div class="mb-8">
                        <label class="block text-gray-300 mb-4 text-lg font-medium">
                            <i class="fas fa-star mr-2 text-yellow-400"></i> How would you rate your experience?
                        </label>
                        <div class="feedback-stars flex justify-center space-x-2">
                            @for($i = 5; $i >= 1; $i--)
                                <input type="radio" id="star{{ $i }}" name="rating" value="{{ $i }}" 
                                    {{ old('rating') == $i ? 'checked' : '' }} required>
                                <label for="star{{ $i }}" title="{{ $i }} star{{ $i > 1 ? 's' : '' }}" class="transition-transform hover:scale-125">★</label>
                            @endfor
                        </div>
                        @error('rating')
                            <p class="text-red-400 mt-2 text-center">
                                <i class="fas fa-exclamation-circle mr-1"></i> {{ $message }}
                            </p>
                        @enderror
                    </div>

                    <!-- Comments Section -->
                    <div class="mb-6">
                        <label for="comments" class="block text-gray-300 mb-2 text-lg font-medium">
                            <i class="fas fa-comment-dots mr-2 text-blue-400"></i> Additional comments
                            <span class="text-sm text-gray-400">(optional)</span>
                        </label>
                        <textarea name="comments" id="comments" rows="5"
                            class="w-full bg-gray-700 border border-gray-600 rounded-lg px-4 py-3 text-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition"
                            placeholder="What did you like or what could be improved?">{{ old('comments') }}</textarea>
                    </div>

                    

                    <!-- Submit Button -->
                    <button type="submit"
                        class="w-full bg-gradient-to-r from-blue-600 to-purple-600 hover:from-blue-700 hover:to-purple-700 text-white font-bold py-3 px-4 rounded-lg transition-all duration-300 transform hover:scale-[1.02] shadow-lg">
                        <i class="fas fa-paper-plane mr-2"></i> Submit Feedback
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-black/80 py-6 mt-12">
        <div class="container mx-auto px-4 text-center text-gray-400 text-sm">
            &copy; {{ date('Y') }} ConneXplore System. All rights reserved.
        </div>
    </footer>
</body>
</html>