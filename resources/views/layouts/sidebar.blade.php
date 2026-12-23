<aside
    class="w-64 bg-white border-r border-gray-200 flex flex-col justify-between h-full py-6 px-4 shrink-0 overflow-y-auto">
    <!-- Menu Utama -->
    <nav class="space-y-2">
        <a href="{{ url('/') }}"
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
        <!-- Dropdown Master -->
        @php $isMasterActive = request()->is('master*'); @endphp
        <div>
            <button type="button" onclick="toggleMasterMenu()"
                class="w-full flex items-center justify-between px-4 py-2.5 rounded-lg text-gray-800 hover:bg-gray-100 font-medium {{ $isMasterActive ? 'bg-gray-100 font-semibold' : '' }}">
                <div class="flex items-center gap-3">
                    <i class="fa-solid fa-user-gear w-5 text-center"></i>
                    <span>Master</span>
                </div>
                <i id="masterChevron"
                    class="fa-solid fa-chevron-down text-xs transition-transform duration-200 {{ $isMasterActive ? 'rotate-180' : '' }}"></i>
            </button>

            <div id="masterSubmenu" class="mt-1 ml-9 space-y-1 {{ $isMasterActive ? '' : 'hidden' }}">
                <a href="{{ route('master.users.index') }}"
                    class="block px-3 py-2 rounded-lg text-sm hover:bg-gray-100 {{ request()->is('master/users*') ? 'text-blue-600 font-semibold bg-blue-50' : 'text-gray-700' }}">
                    Master User
                </a>
                <a href="{{ route('master.roles.index') }}"
                    class="block px-3 py-2 rounded-lg text-sm hover:bg-gray-100 {{ request()->is('master/roles*') ? 'text-blue-600 font-semibold bg-blue-50' : 'text-gray-700' }}">
                    Master Role
                </a>
                <a href="{{ route('master.categories.index') }}"
                    class="block px-3 py-2 rounded-lg text-sm hover:bg-gray-100 {{ request()->is('master/categories*') ? 'text-blue-600 font-semibold bg-blue-50' : 'text-gray-700' }}">
                    Master Kategori
                </a>
                <a href="{{ route('master.departments.index') }}"
                    class="block px-3 py-2 rounded-lg text-sm hover:bg-gray-100 {{ request()->is('master/departments*') ? 'text-blue-600 font-semibold bg-blue-50' : 'text-gray-700' }}">
                    Master Departemen
                </a>
                <a href="{{ route('master.statuses.index') }}"
                    class="block px-3 py-2 rounded-lg text-sm hover:bg-gray-100 {{ request()->is('master/statuses*') ? 'text-blue-600 font-semibold bg-blue-50' : 'text-gray-700' }}">
                    Master Status
                </a>
            </div>
        </div>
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


<script>
    function toggleMasterMenu() {
        const submenu = document.getElementById('masterSubmenu');
        const chevron = document.getElementById('masterChevron');
        submenu.classList.toggle('hidden');
        chevron.classList.toggle('rotate-180');
    }
</script>
