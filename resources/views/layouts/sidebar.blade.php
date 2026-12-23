        @php
            // Data notifikasi sementara (nanti bisa diganti dari database)
            $notifications = $notifications ?? [
                [
                    'id' => 1,
                    'title' => 'Tiket Baru Masuk',
                    'message' => '#TKT-20250219-0004 - Perbaikan PC Lab 2',
                    'time' => '5 menit yang lalu',
                    'url' => url('/tickets/TKT-20250219-0004'),
                    'is_read' => false,
                ],
                [
                    'id' => 2,
                    'title' => 'Komentar Baru',
                    'message' => 'Budi Santoso membalas diskusi pada tiket #TKT-20250219-0004',
                    'time' => '25 menit yang lalu',
                    'url' => url('/tickets/TKT-20250219-0004'),
                    'is_read' => false,
                ],
                [
                    'id' => 3,
                    'title' => 'Status Tiket Diperbarui',
                    'message' => '#TKT-20250218-0002 telah diubah menjadi In Progress',
                    'time' => '2 jam yang lalu',
                    'url' => url('/tickets/TKT-20250219-0004'),
                    'is_read' => true,
                ],
                [
                    'id' => 4,
                    'title' => 'Tiket Selesai',
                    'message' => '#TKT-20250217-0001 - Ganti Tinta Printer telah selesai',
                    'time' => '1 hari yang lalu',
                    'url' => url('/tickets/TKT-20250219-0004'),
                    'is_read' => true,
                ],
            ];

            $unreadNotifications = collect($notifications)->where('is_read', false);
            $readNotifications = collect($notifications)->where('is_read', true);
            $unreadCount = $unreadNotifications->count();
        @endphp
<aside
    class="w-64 bg-white border-r border-gray-200 flex flex-col justify-between h-full py-6 px-4 shrink-0 overflow-y-auto">
    <!-- Menu Utama -->
    <nav class="space-y-2">
        <a href="{{ url('/') }}"
            class="flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-800 hover:bg-gray-100 font-medium {{ request()->is('/', 'dashboard') ? 'bg-gray-100 font-semibold' : '' }}">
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

        <!-- Notifikasi -->
        <div id="notificationWrapper">
            <button type="button" onclick="toggleNotification()"
                class="w-full flex items-center justify-between px-4 py-2.5 rounded-lg text-gray-800 hover:bg-gray-100 font-medium focus:outline-none">
                <div class="flex items-center gap-3">
                    <i class="fa-solid fa-bell w-5 text-center"></i>
                    <span>Notifikasi</span>
                </div>
                @if ($unreadCount > 0)
                    <span
                        class="min-w-5 h-5 px-1.5 rounded-full bg-red-600 text-white text-[11px] font-bold flex items-center justify-center">
                        {{ $unreadCount }}
                    </span>
                @endif
            </button>

            <!-- Dropdown Notifikasi -->
            <div id="notificationDropdown"
                class="hidden fixed left-4 right-4 sm:right-auto sm:left-[17rem] bottom-24 sm:w-96 bg-white border border-gray-200 rounded-2xl shadow-xl overflow-hidden z-50">
                <!-- Header Dropdown -->
                <div class="px-4 py-3 border-b border-gray-100 flex items-center justify-between">
                    <h3 class="text-sm font-bold text-gray-900">
                        Notifikasi
                        @if ($unreadCount > 0)
                            <span
                                class="ml-1 px-2 py-0.5 text-[11px] font-semibold bg-blue-100 text-blue-700 rounded-full">
                                {{ $unreadCount }} baru
                            </span>
                        @endif
                    </h3>
                    <button type="button" onclick="markAllRead()"
                        class="text-xs text-blue-600 hover:underline font-medium">
                        Tandai semua dibaca
                    </button>
                </div>

                <!-- Tab Filter (Belum Dibaca / Sudah Dibaca) -->
                <div class="flex border-b border-gray-100 bg-gray-50 text-xs font-semibold">
                    <button type="button" onclick="switchNotifTab('unread')" id="notifTabUnread"
                        class="flex-1 py-2.5 text-center border-b-2 border-blue-600 text-blue-600 transition">
                        Belum Dibaca ({{ $unreadCount }})
                    </button>
                    <button type="button" onclick="switchNotifTab('read')" id="notifTabRead"
                        class="flex-1 py-2.5 text-center border-b-2 border-transparent text-gray-500 hover:text-gray-800 transition">
                        Sudah Dibaca ({{ $readNotifications->count() }})
                    </button>
                </div>

                <!-- List Notifikasi Belum Dibaca -->
                <div id="notifListUnread" class="max-h-72 overflow-y-auto divide-y divide-gray-100">
                    @forelse ($unreadNotifications as $notif)
                        <a href="{{ $notif['url'] }}"
                            class="flex items-start gap-3 px-4 py-3 bg-blue-50/50 hover:bg-blue-50 transition">
                            <span class="w-2.5 h-2.5 mt-1.5 rounded-full bg-blue-600 shrink-0"></span>
                            <div class="flex-1 min-w-0">
                                <p class="text-xs font-bold text-gray-900">{{ $notif['title'] }}</p>
                                <p class="text-xs text-gray-600 mt-0.5 line-clamp-2">{{ $notif['message'] }}</p>
                                <p class="text-[11px] text-gray-400 mt-1">{{ $notif['time'] }}</p>
                            </div>
                        </a>
                    @empty
                        <div class="px-4 py-8 text-center text-xs text-gray-500">
                            Tidak ada notifikasi baru.
                        </div>
                    @endforelse
                </div>

                <!-- List Notifikasi Sudah Dibaca -->
                <div id="notifListRead" class="hidden max-h-72 overflow-y-auto divide-y divide-gray-100">
                    @forelse ($readNotifications as $notif)
                        <a href="{{ $notif['url'] }}"
                            class="flex items-start gap-3 px-4 py-3 bg-white hover:bg-gray-50 transition">
                            <span class="w-2.5 h-2.5 mt-1.5 rounded-full bg-gray-300 shrink-0"></span>
                            <div class="flex-1 min-w-0">
                                <p class="text-xs font-semibold text-gray-700">{{ $notif['title'] }}</p>
                                <p class="text-xs text-gray-500 mt-0.5 line-clamp-2">{{ $notif['message'] }}</p>
                                <p class="text-[11px] text-gray-400 mt-1">{{ $notif['time'] }}</p>
                            </div>
                        </a>
                    @empty
                        <div class="px-4 py-8 text-center text-xs text-gray-500">
                            Belum ada notifikasi yang dibaca.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
        <a href="{{ url('/settings') }}"
            class="flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-800 hover:bg-gray-100 font-medium">
            <i class="fa-solid fa-gear w-5 text-center"></i>
            <span>Setting</span>
        </a>

        <!-- Tombol Trigger Modal Logout -->
        <button type="button" onclick="openLogoutModal()"
            class="w-full flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-800 hover:bg-red-50 hover:text-red-600 font-medium transition">
            <i class="fa-solid fa-right-from-bracket w-5 text-center"></i>
            <span>Logout</span>
        </button>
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

<script>
    function toggleNotification() {
        const dropdown = document.getElementById('notificationDropdown');
        dropdown.classList.toggle('hidden');
    }

    function switchNotifTab(tab) {
        const isUnread = tab === 'unread';

        document.getElementById('notifListUnread').classList.toggle('hidden', !isUnread);
        document.getElementById('notifListRead').classList.toggle('hidden', isUnread);

        const tabUnread = document.getElementById('notifTabUnread');
        const tabRead = document.getElementById('notifTabRead');

        if (isUnread) {
            tabUnread.className = 'flex-1 py-2.5 text-center border-b-2 border-blue-600 text-blue-600 transition';
            tabRead.className =
                'flex-1 py-2.5 text-center border-b-2 border-transparent text-gray-500 hover:text-gray-800 transition';
        } else {
            tabRead.className = 'flex-1 py-2.5 text-center border-b-2 border-blue-600 text-blue-600 transition';
            tabUnread.className =
                'flex-1 py-2.5 text-center border-b-2 border-transparent text-gray-500 hover:text-gray-800 transition';
        }
    }

    function markAllRead() {
        // Placeholder untuk nanti disambungkan ke route POST /notifications/mark-all-read
        alert('Semua notifikasi ditandai sudah dibaca.');
    }

    // Tutup dropdown otomatis jika klik di luar area notifikasi
    document.addEventListener('click', function(event) {
        const wrapper = document.getElementById('notificationWrapper');
        const dropdown = document.getElementById('notificationDropdown');
        if (wrapper && !wrapper.contains(event.target)) {
            dropdown.classList.add('hidden');
        }
    });
</script>
