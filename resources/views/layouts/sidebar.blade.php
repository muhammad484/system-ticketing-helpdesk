<aside
    class="w-64 bg-white border-r border-gray-200 flex flex-col justify-between h-full py-6 px-4 shrink-0 overflow-y-auto">
    <!-- Menu Utama -->
    <nav class="space-y-2">
        <a href="{{ url('/dashboard') }}"
            class="flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-800 hover:bg-gray-100 font-medium {{ request()->is('dashboard') ? 'bg-gray-100 font-semibold' : '' }}">
            <i class="fa-solid fa-house w-5 text-center"></i>
            <span>Dashboard</span>
        </a>
        <a href="{{ url('/tickets') }}"
            class="flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-800 hover:bg-gray-100 font-medium {{ request()->is('tickets*') ? 'bg-gray-100 font-semibold' : '' }}">
            <i class="fa-solid fa-ticket w-5 text-center"></i>
            <span>Ticket</span>
        </a>
        <a href="{{ url('/reports') }}"
            class="flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-800 hover:bg-gray-100 font-medium {{ request()->is('reports*') ? 'bg-gray-100 font-semibold' : '' }}">
            <i class="fa-solid fa-cloud-arrow-down w-5 text-center"></i>
            <span>Report</span>
        </a>
        <a href="{{ url('/master') }}"
            class="flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-800 hover:bg-gray-100 font-medium {{ request()->is('master*') ? 'bg-gray-100 font-semibold' : '' }}">
            <i class="fa-solid fa-user-gear w-5 text-center"></i>
            <span>Master</span>
        </a>
    </nav>

    <!-- Menu Bawah -->
    <div class="space-y-2 pt-6 border-t border-gray-100">
        <a href="{{ url('/settings') }}"
            class="flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-800 hover:bg-gray-100 font-medium">
            <i class="fa-solid fa-gear w-5 text-center"></i>
            <span>Setting</span>
        </a>
        <form action="{{ url('/logout') }}" method="POST">
            @csrf
            <button type="submit"
                class="w-full flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-800 hover:bg-red-50 hover:text-red-600 font-medium transition">
                <i class="fa-solid fa-right-from-bracket w-5 text-center"></i>
                <span>Logout</span>
            </button>
        </form>
    </div>
</aside>
