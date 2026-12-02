{{-- Shared site footer (ESOFT Metro Campus). Included on every page with @include('partials.footer') --}}
<footer class="bg-black text-gray-400 py-10 mt-10">
    <div class="max-w-6xl mx-auto px-6 grid grid-cols-1 md:grid-cols-3 gap-8">
        <div>
            <div class="flex items-center mb-3">
                <img src="{{ asset('images/logo.png') }}" alt="ConneXplore" class="h-10 mr-3">
                <span class="text-white text-xl font-bold">ConneXplore</span>
            </div>
            <p class="text-sm leading-6">
                Smart sports facility booking for ESOFT Metro Campus students, with fair, AI-assisted
                allocation by FairPlay-RL.
            </p>
        </div>

        <div>
            <h4 class="text-white text-lg font-semibold mb-3">ESOFT Metro Campus</h4>
            <p class="text-sm leading-6 italic">No. 03, De Fonseka Place,<br>Colombo 04, Sri Lanka.</p>
            <p class="text-sm mt-2"><i class="fas fa-phone-alt text-pink-500 mr-2"></i>+94 11 7 572 572</p>
            <p class="text-sm mt-1"><i class="fas fa-globe text-pink-500 mr-2"></i>
                <a href="https://www.esoft.lk" target="_blank" rel="noopener noreferrer" class="hover:text-white">www.esoft.lk</a>
            </p>
        </div>

        <div>
            <h4 class="text-white text-lg font-semibold mb-3">About this project</h4>
            <p class="text-sm leading-6">
                Final year project, CS6P05ES Software Engineering.<br>
                BEng (Hons) Software Engineering (Top-up), London Metropolitan University, delivered at ESOFT Metro Campus.
            </p>
        </div>
    </div>
    <p class="text-center text-xs text-gray-600 mt-8">&copy; {{ date('Y') }} ConneXplore &middot; FairPlay-RL</p>
</footer>
