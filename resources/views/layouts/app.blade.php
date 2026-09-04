<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'CvSU Carmona LMS') }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

    <script>window.APP_BASE_URL = @json(url('/'));</script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        body {
            background: linear-gradient(to right, #0f766e, #1e3a8a);
        }

        #sidebar.sidebar-hidden {
            display: none !important;
        }
    </style>
</head>

<body class="font-sans antialiased text-gray-800">

    <div class="flex min-h-screen">

        <!-- SIDEBAR -->
        <aside id="sidebar" class="w-64 bg-white shadow-lg hidden md:flex flex-col">

            <div class="p-4 border-b flex items-center justify-between space-x-2">
                <a href="{{ route('dashboard') }}" class="flex items-center space-x-2">
                    <img src="{{ asset('images/logo.png') }}" class="h-10 w-auto">
                    <span class="leading-tight">
                        <span class="block font-bold text-lg">CvSU LMS</span>
                        <span class="block text-[11px] text-gray-500">Cavite State University<br>– Carmona Campus</span>
                    </span>
                </a>

                <button onclick="toggleSidebar()" title="Hide sidebar"
                    class="flex items-center justify-center w-8 h-8 rounded-full bg-gray-100 hover:bg-gray-200 text-gray-600 hover:text-gray-900 text-lg font-bold leading-none transition shrink-0">
                    «
                </button>
            </div>

            <nav class="flex-1 p-4 space-y-2 text-sm">

                <a href="{{ route('dashboard') }}"
                    class="block px-3 py-2 rounded
                    {{ request()->routeIs('dashboard') ? 'bg-gradient-to-r from-green-500 to-blue-500 text-white shadow-lg' : 'hover:bg-green-100' }}">
                    🏠 Dashboard
                </a>

                @if(auth()->user()->isFaculty())

                    <div class="text-xs font-bold text-gray-400 uppercase px-3 mt-4 mb-2">
                        Teaching
                    </div>

                    @if(Route::has('courses.index'))
                    <a href="{{ route('courses.index') }}"
                        class="block px-3 py-2 rounded
                        {{ request()->routeIs('courses.*') ? 'bg-gradient-to-r from-green-500 to-blue-500 text-white shadow-lg' : 'hover:bg-green-100' }}">
                        📚 My Courses
                    </a>
                    @endif

                    <a href="{{ route('activities.index') }}"
                        class="block px-3 py-2 rounded
                        {{ request()->routeIs('activities.*') ? 'bg-gradient-to-r from-green-500 to-blue-500 text-white shadow-lg' : 'hover:bg-green-100' }}">
                        📝 Assessments &amp; Activities
                    </a>

                    <a href="{{ route('gradebook.index') }}"
                        class="block px-3 py-2 rounded
                        {{ request()->routeIs('gradebook.*') ? 'bg-gradient-to-r from-green-500 to-blue-500 text-white shadow-lg' : 'hover:bg-green-100' }}">
                        📗 Gradebook
                    </a>

                    <a href="{{ route('students.index') }}"
                        class="block px-3 py-2 rounded
                        {{ request()->routeIs('students.*') ? 'bg-gradient-to-r from-green-500 to-blue-500 text-white shadow-lg' : 'hover:bg-green-100' }}">
                        🎓 Students
                    </a>

                    <div class="text-xs font-bold text-gray-400 uppercase px-3 mt-4 mb-2">
                        Communication
                    </div>

                    <a href="{{ route('announce.index') }}"
                        class="block px-3 py-2 rounded
                        {{ request()->routeIs('announce.*') ? 'bg-gradient-to-r from-green-500 to-blue-500 text-white shadow-lg' : 'hover:bg-green-100' }}">
                        📢 Announcements
                    </a>

                    <a href="{{ route('messages.index') }}"
                        class="flex items-center justify-between px-3 py-2 rounded
                        {{ request()->routeIs('messages.*') ? 'bg-gradient-to-r from-green-500 to-blue-500 text-white shadow-lg' : 'hover:bg-green-100' }}">
                        <span>💬 Messages</span>
                        @if($unreadMessagesCount > 0)
                            <span class="bg-red-500 text-white text-xs font-semibold min-w-[1.25rem] h-5 px-1 flex items-center justify-center rounded-full">
                                {{ $unreadMessagesCount > 9 ? '9+' : $unreadMessagesCount }}
                            </span>
                        @endif
                    </a>

                    <div class="text-xs font-bold text-gray-400 uppercase px-3 mt-4 mb-2">
                        Planning
                    </div>

                    <a href="{{ route('calendar.index') }}"
                        class="block px-3 py-2 rounded
                        {{ request()->routeIs('calendar.*') ? 'bg-gradient-to-r from-green-500 to-blue-500 text-white shadow-lg' : 'hover:bg-green-100' }}">
                        🗓️ Calendar
                    </a>

                    <div class="text-xs font-bold text-gray-400 uppercase px-3 mt-4 mb-2">
                        Reports
                    </div>

                    <a href="{{ route('analytics.index') }}"
                        class="block px-3 py-2 rounded
                        {{ request()->routeIs('analytics.*') ? 'bg-gradient-to-r from-green-500 to-blue-500 text-white shadow-lg' : 'hover:bg-green-100' }}">
                        📊 Learning Analytics
                    </a>

                @endif

                @if(auth()->user()->isStudent())

                    <div class="text-xs font-bold text-gray-400 uppercase px-3 mt-4 mb-2">
                        My Learning
                    </div>

                    @if(Route::has('courses.index'))
                    <a href="{{ route('courses.index') }}"
                        class="block px-3 py-2 rounded
                        {{ request()->routeIs('courses.index') || request()->routeIs('courses.show') ? 'bg-gradient-to-r from-green-500 to-blue-500 text-white shadow-lg' : 'hover:bg-green-100' }}">
                        📚 My Courses
                    </a>
                    @endif

                    @if(Route::has('courses.join'))
                    <a href="{{ route('courses.join') }}"
                        class="block px-3 py-2 rounded
                        {{ request()->routeIs('courses.join*') ? 'bg-gradient-to-r from-green-500 to-blue-500 text-white shadow-lg' : 'hover:bg-green-100' }}">
                        🔑 Join a Course
                    </a>
                    @endif

                    @if(Route::has('activities.index'))
                    <a href="{{ route('activities.index') }}"
                        class="block px-3 py-2 rounded
                        {{ request()->routeIs('activities.*') ? 'bg-gradient-to-r from-green-500 to-blue-500 text-white shadow-lg' : 'hover:bg-green-100' }}">
                        📝 Assessments &amp; Activities
                    </a>
                    @endif

                    <a href="{{ route('gradebook.index') }}"
                        class="block px-3 py-2 rounded
                        {{ request()->routeIs('gradebook.*') ? 'bg-gradient-to-r from-green-500 to-blue-500 text-white shadow-lg' : 'hover:bg-green-100' }}">
                        📗 My Grades
                    </a>

                    <a href="{{ route('messages.index') }}"
                        class="flex items-center justify-between px-3 py-2 rounded
                        {{ request()->routeIs('messages.*') ? 'bg-gradient-to-r from-green-500 to-blue-500 text-white shadow-lg' : 'hover:bg-green-100' }}">
                        <span>💬 Messages</span>
                        @if($unreadMessagesCount > 0)
                            <span class="bg-red-500 text-white text-xs font-semibold min-w-[1.25rem] h-5 px-1 flex items-center justify-center rounded-full">
                                {{ $unreadMessagesCount > 9 ? '9+' : $unreadMessagesCount }}
                            </span>
                        @endif
                    </a>

                    <a href="{{ route('calendar.index') }}"
                        class="block px-3 py-2 rounded
                        {{ request()->routeIs('calendar.*') ? 'bg-gradient-to-r from-green-500 to-blue-500 text-white shadow-lg' : 'hover:bg-green-100' }}">
                        🗓️ Calendar
                    </a>

                @endif

                @if(auth()->user()->isAdmin())

                    <div class="text-xs font-bold text-gray-400 uppercase px-3 mt-4 mb-2">
                        Administration
                    </div>

                    @if(Route::has('courses.index'))
                    <a href="{{ route('courses.index') }}"
                        class="block px-3 py-2 rounded
                        {{ request()->routeIs('courses.*') ? 'bg-gradient-to-r from-green-500 to-blue-500 text-white shadow-lg' : 'hover:bg-green-100' }}">
                        📖 Course Catalog
                    </a>
                    @endif

                    @if(Route::has('enrollments.index'))
                    <a href="{{ route('enrollments.index') }}"
                        class="block px-3 py-2 rounded
                        {{ request()->routeIs('enrollments.*') ? 'bg-gradient-to-r from-green-500 to-blue-500 text-white shadow-lg' : 'hover:bg-green-100' }}">
                        📝 Enrollments
                    </a>
                    @endif

                    <a href="{{ route('gradebook.index') }}"
                        class="block px-3 py-2 rounded
                        {{ request()->routeIs('gradebook.*') ? 'bg-gradient-to-r from-green-500 to-blue-500 text-white shadow-lg' : 'hover:bg-green-100' }}">
                        📗 Gradebook
                    </a>

                    @if(Route::has('reports.index'))
                    <a href="{{ route('reports.index') }}"
                        class="block px-3 py-2 rounded
                        {{ request()->routeIs('reports.*') ? 'bg-gradient-to-r from-green-500 to-blue-500 text-white shadow-lg' : 'hover:bg-green-100' }}">
                        📊 Reports
                    </a>
                    @endif

                @endif

                <div class="text-xs font-bold text-gray-400 uppercase px-3 mt-4 mb-2">
                    Account
                </div>

                <a href="{{ route('profile.edit') }}"
                    class="block px-3 py-2 rounded
                    {{ request()->routeIs('profile.*') ? 'bg-gradient-to-r from-green-500 to-blue-500 text-white shadow-lg' : 'hover:bg-green-100' }}">
                    ⚙️ Settings
                </a>

            </nav>

            <div class="p-4 border-t flex items-center gap-2">
                <img src="{{ asset('images/logo.png') }}" class="h-8 w-auto shrink-0">
                <div class="leading-tight">
                    <span class="block text-xs font-semibold text-gray-700">Cavite State University</span>
                    <span class="block text-xs text-gray-500">Carmona Campus</span>
                    <span class="block text-[11px] text-green-700 font-medium">Learn &bull; Engage &bull; Grow</span>
                </div>
            </div>

        </aside>

        <!-- MAIN -->
        <div class="flex-1 flex flex-col">

            <!-- TOP NAVBAR -->
            <nav class="bg-white shadow px-6 py-3 flex justify-between items-center">

                <div class="flex items-center gap-3">
                    <button id="sidebarShowBtn" onclick="toggleSidebar()" title="Show sidebar"
                        class="hidden text-gray-500 hover:text-gray-800 text-xl leading-none">
                        »
                    </button>

                    <span class="font-semibold text-lg">
                        {{ auth()->user()->role->name ?? 'Panel' }} Panel
                    </span>
                </div>

                <div class="flex items-center space-x-4">

                    <!-- NOTIFICATION -->
                    <div class="relative">
                        <button onclick="toggleNotif()" class="text-xl focus:outline-none">
                            🔔
                        </button>

                        <span id="notifBadge" class="absolute -top-2 -right-2 bg-red-500 text-white text-xs px-1 rounded-full {{ $totalNotifCount > 0 ? '' : 'hidden' }}">
                            {{ $totalNotifCount }}
                        </span>

                        <div id="notifDropdown" class="hidden absolute right-0 mt-2 w-64 bg-white rounded-lg shadow-lg border text-sm z-40">
                            <div class="p-3 border-b font-semibold">Notifications</div>

                            <div id="notifList" class="max-h-64 overflow-y-auto">

                                @forelse($notifications as $notif)

                                <form method="POST" action="{{ route('notifications.read', $notif->id) }}">
                                    @csrf

                                    <button type="submit" class="w-full text-left px-4 py-3 border-b hover:bg-gray-100">

                                        <div class="text-sm font-semibold {{ $notif->is_read ? 'text-gray-500' : 'text-gray-900' }}">
                                            {{ $notif->title }}
                                        </div>

                                        <div class="text-xs text-gray-500">
                                            {{ $notif->message }}
                                        </div>

                                        <div class="text-[10px] text-gray-400">
                                            {{ $notif->created_at->diffForHumans() }}
                                        </div>

                                    </button>
                                </form>

                                @empty
                                    <div id="notifEmpty" class="p-3 text-gray-500 text-sm">
                                        No new notifications
                                    </div>
                                @endforelse

                            </div>
                        </div>
                    </div>

                    <!-- USER -->
                    <a href="{{ route('profile.edit') }}" class="flex items-center gap-2 text-sm font-medium hover:opacity-80">
                        @if(auth()->user()->photo_url)
                            <img src="{{ auth()->user()->photo_url }}" class="w-8 h-8 rounded-full object-cover">
                        @else
                            <span class="w-8 h-8 rounded-full bg-gray-300 text-gray-600 flex items-center justify-center text-xs font-bold">
                                {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                            </span>
                        @endif

                        <span>
                            {{ auth()->user()->name }}
                            <span class="text-xs text-gray-500 font-normal">
                                ({{ auth()->user()->role->name ?? '—' }})
                            </span>
                        </span>
                    </a>

                    <!-- LOGOUT -->
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="bg-red-500 text-white px-3 py-1 rounded hover:bg-red-600">
                            Logout
                        </button>
                    </form>

                </div>

            </nav>

            <!-- HEADER -->
            @isset($header)
                <div class="p-6 pb-0">
                    <div class="bg-white rounded-xl shadow px-6 py-4">
                        {{ $header }}
                    </div>
                </div>
            @endisset

            <!-- CONTENT -->
            <main class="p-6">
                {{ $slot ?? '' }}
                @yield('content')
            </main>

        </div>

    </div>

    <script>
        function toggleNotif() {
            document.getElementById('notifDropdown').classList.toggle('hidden');
        }

        // Sidebar hide/show — state remembered in localStorage since this is a
        // server-rendered app (no SPA state to persist it across page loads).
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const hidden = sidebar.classList.toggle('sidebar-hidden');
            document.getElementById('sidebarShowBtn').classList.toggle('hidden', !hidden);
            localStorage.setItem('sidebarHidden', hidden);
        }

        document.addEventListener('DOMContentLoaded', function () {
            if (localStorage.getItem('sidebarHidden') === 'true') {
                document.getElementById('sidebar').classList.add('sidebar-hidden');
                document.getElementById('sidebarShowBtn').classList.remove('hidden');
            }
        });

        document.addEventListener('click', function (e) {
            const dropdown = document.getElementById('notifDropdown');
            const button = e.target.closest('button');

            if (!e.target.closest('#notifDropdown') && !button) {
                dropdown.classList.add('hidden');
            }
        });
    </script>

    @auth
    <script>
        // Live notification push over Reverb — window.Echo is set up in
        // resources/js/echo.js (loaded via app.js on every page).
        document.addEventListener('DOMContentLoaded', function () {
            const readUrlTemplate = @json(route('notifications.read', ['notification' => '__ID__']));

            window.Echo.private('notifications.{{ auth()->id() }}')
                .listen('.notification.created', function (e) {
                    const badge = document.getElementById('notifBadge');
                    badge.textContent = e.unread_count;
                    badge.classList.remove('hidden');

                    const empty = document.getElementById('notifEmpty');
                    if (empty) empty.remove();

                    const list = document.getElementById('notifList');

                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = readUrlTemplate.replace('__ID__', e.id);

                    const csrf = document.createElement('input');
                    csrf.type = 'hidden';
                    csrf.name = '_token';
                    csrf.value = @json(csrf_token());
                    form.appendChild(csrf);

                    const button = document.createElement('button');
                    button.type = 'submit';
                    button.className = 'w-full text-left px-4 py-3 border-b hover:bg-gray-100';

                    const title = document.createElement('div');
                    title.className = 'text-sm font-semibold text-gray-900';
                    title.textContent = e.title;

                    const message = document.createElement('div');
                    message.className = 'text-xs text-gray-500';
                    message.textContent = e.message;

                    const time = document.createElement('div');
                    time.className = 'text-[10px] text-gray-400';
                    time.textContent = e.created_at;

                    button.append(title, message, time);
                    form.appendChild(button);
                    list.insertBefore(form, list.firstChild);
                });
        });
    </script>
    @endauth
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        // Global replacement for the native browser confirm() popup — used
        // app-wide via onsubmit="return lmsConfirm(event, 'message')".
        function lmsConfirm(event, message) {
            event.preventDefault();

            const form = event.target.form
                || (event.target.tagName === 'FORM' ? event.target : event.target.closest('form'));

            const isDestructive = /delete|remove|drop|deactivate/i.test(message);

            Swal.fire({
                icon: isDestructive ? 'warning' : 'question',
                title: isDestructive ? 'Are you sure?' : 'Please Confirm',
                text: message,
                showCancelButton: true,
                confirmButtonText: isDestructive ? 'Yes, proceed' : 'Yes',
                cancelButtonText: 'Cancel',
                confirmButtonColor: isDestructive ? '#dc2626' : '#2563eb',
            }).then((result) => {
                if (result.isConfirmed && form) {
                    form.submit();
                }
            });

            return false;
        }
    </script>

    @stack('scripts')
</body>
</html>
