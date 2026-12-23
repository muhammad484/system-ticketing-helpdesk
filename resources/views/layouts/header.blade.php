<header class="bg-white border-b border-gray-200 h-16 px-6 flex items-center justify-between sticky top-0 z-30">
    <!-- Logo -->
    <a href="{{ url('/') }}" class="text-2xl font-extrabold text-red-600 tracking-tight">
        Tolong Aku
    </a>

    <!-- Right Section: User -->
    <div class="flex items-center space-x-4">
        <span class="text-gray-800 font-medium text-sm">
            {{ auth()->user()->name ?? 'Nama user' }}
        </span>
    </div>
</header>
