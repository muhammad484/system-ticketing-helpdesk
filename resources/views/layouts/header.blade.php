<header class="bg-gray-300 h-16 px-6 flex items-center justify-between sticky top-0 z-30">
    <!-- Logo -->
    <a href="{{ url('/dashboard') }}" class="text-2xl font-extrabold text-red-600 tracking-tight">
        Tolong Aku
    </a>

    <!-- Right Section: Notification & User -->
    <div class="flex items-center space-x-4">
        <button type="button"
            class="w-9 h-9 rounded-full bg-blue-600 text-white flex items-center justify-center hover:bg-blue-700 transition">
            <i class="fa-solid fa-bell text-sm"></i>
        </button>
        <span class="text-gray-800 font-medium text-sm">
            {{ auth()->user()->name ?? 'Nama user' }}
        </span>
    </div>
</header>
