<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">
    <title>@yield('title', 'DTMS ')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-dtms-bg text-dtms-text">
    <!-- Mobile Sidebar Overlay -->
    <div id="sidebar-overlay" class="fixed inset-0 z-40 hidden bg-black/30 lg:hidden"></div>

    <!-- Main Layout Container -->
    <nav class="flex h-dvh min-h-screen overflow-hidden">
        <!-- Sidebar -->
        <aside id="mobile-sidebar"
            class="fixed inset-y-0 left-0 z-50 w-64 -translate-x-full transform bg-white text-dtms-primary transition-transform duration-300 ease-in-out lg:static lg:translate-x-0 lg:shrink-0">
            <x-sidebar />
        </aside>


        <div class="flex min-w-0 flex-1 flex-col overflow-hidden">
            @php
                $user = Auth::user();
                $isAdmin = $user->type === 'Admin';
                $logo =
                    !$isAdmin && $user->department && $user->department->logo
                        ? Storage::url($user->department->logo)
                        : null;
                $currentRoute = request()->route()->getName();
            @endphp


            <div class="navbar flex items-center justify-between navbar-custom">
                <div class="navbar-start flex min-w-0 items-center">
                    <!-- Hamburger Menu Button (Mobile Only) -->
                    <button id="hamburger-btn" class="hamburger-btn mr-2 rounded-lg p-2 lg:hidden">
                        <i data-lucide="menu" class="hamburger-icon w-6 h-6"></i>
                    </button>

                    <h1 class="navbar-title flex min-w-0 items-center text-lg font-bold sm:text-xl">
                        <div class="mr-3 shrink-0">
                            @if ($logo)
                                <img src="{{ $logo }}" alt="Department Logo"
                                    class="h-10 w-10 rounded-full border-2 border-white object-cover">
                            @endif
                        </div>

                        <div class="min-w-0 truncate">
                            @if ($isAdmin)
                                <span class="hidden sm:inline">System Administrator</span>
                                <span class="sm:hidden">Admin</span>
                            @else
                                <span
                                    class="hidden md:inline">{{ $user->department->name ?? 'System Administrator' }}</span>
                                <span
                                    class="md:hidden">{{ Str::limit($user->department->name ?? 'System Administrator', 8) }}</span>
                            @endif
                        </div>

                    </h1>
                </div>


                <div class="navbar-end flex items-center gap-1 sm:gap-2">

                    <!-- Notification bell -->
                    <div class="relative" id="notification-container">
                        <button id="notification-bell"
                            class="notification-bell-btn relative inline-flex items-center justify-center p-2 rounded-full transition-colors"
                            aria-label="Notifications" aria-haspopup="true" aria-expanded="false">
                            <div class="relative">
                                <i data-lucide="bell" class="notification-bell-icon w-6 h-6"></i>
                                <span id="notification-badge"
                                    class="hidden absolute -top-1 -right-1 inline-flex h-[18px] min-w-[18px] items-center justify-center rounded-full bg-dtms-error px-1 text-xs font-bold leading-none text-white"></span>
                            </div>
                        </button>

                        <!-- Notification Dropdown -->
                        <div id="notification-dropdown"
                            class="notification-dropdown absolute right-0 mt-3 hidden overflow-hidden rounded-xl bg-white text-gray-900 shadow-xl sm:w-96"
                            style="z-index: 200;">

                            <!-- Header -->
                            <div class="px-4 py-3 notification-dropdown-header flex items-center justify-between">
                                <div>
                                    <h3 class="text-dtms-primary text-base font-bold">Notifications</h3>
                                    <p class="text-xs text-gray-500" id="notification-subtitle">Recent updates</p>
                                </div>
                                <button id="mark-all-read"
                                    class="text-xs px-3 py-1.5 font-medium rounded-md transition-colors notification-mark-read-btn whitespace-nowrap">
                                    Mark all read
                                </button>
                            </div>

                            <!-- Filter Tabs -->
                            <div class="flex border-b border-gray-100 px-4 gap-5">
                                <button class="notification-tab active-tab py-2 text-sm font-medium transition-colors" data-tab="all">
                                    All
                                </button>
                                <button class="notification-tab py-2 text-sm font-medium transition-colors text-gray-400" data-tab="unread">
                                    Unread
                                    <span id="unread-tab-badge"
                                        class="hidden ml-1 rounded-full bg-dtms-error/10 px-1.5 py-0.5 text-[10px] font-semibold text-dtms-error"></span>
                                </button>
                            </div>

                            <!-- Notification List -->
                            <div id="notification-list" class="overflow-y-auto max-h-80 notification-dropdown-list divide-y divide-gray-50">
                                <div class="py-8 text-center text-sm text-gray-400">
                                    <i data-lucide="loader-circle" class="w-6 h-6 mx-auto mb-2 animate-spin"></i>
                                    Loading...
                                </div>
                            </div>

                            <!-- Footer -->
                            <div class="px-4 py-2.5 notification-dropdown-footer text-center">
                                <span class="text-xs text-gray-400" id="notification-footer-info">Showing recent notifications</span>
                            </div>
                        </div>
                    </div>

                </div>
            </div>

            <!-- Document Search -->
            <div class="border-b border-gray-200 bg-white px-4 py-3 sm:px-6">
                <form action="{{ route('transactions.search') }}" method="POST"
                    class="mx-auto flex w-full max-w-2xl items-center rounded-lg border border-gray-200 bg-white px-2 py-1 shadow-sm">
                    @csrf
                    <div class="relative flex-1">
                        <input type="text" name="tracking_number" placeholder="Search document tracking number..."
                            class="input w-full border-0 bg-transparent pr-10 text-sm shadow-none focus:ring-0"
                            required>
                        <button type="submit"
                            class="absolute right-2 top-1/2 -translate-y-1/2 rounded p-1 text-gray-500 transition-colors hover:text-dtms-primary"
                            title="Search Transaction">
                            <i data-lucide="search" class="w-4 h-4"></i>
                        </button>
                    </div>
                </form>
            </div>

            <!-- Main Content Area -->
            <main class="min-w-0 flex-1 overflow-y-auto bg-dtms-bg">
                @yield('content')
            </main>
        </div>
    </nav>

    {{-- Flash Messages --}}
    <x-toast :message="session('success')" type="success" title="Success" :timeout="5000" position="bottom-right" />
    <x-toast :message="session('error')" type="error" title="Error" :timeout="6000" position="bottom-right" />
    <x-toast :message="session('warning')" type="warning" title="Warning" :timeout="8000" position="bottom-right" />
    <x-toast :messages="$errors->all()" type="warning" title="Validation Failed" :timeout="8000" position="bottom-right" />

    {{-- Logout Confirmation Modal --}}
    <x-modal id="logoutModal" title="Confirm Logout" size="md">
        <p class="py-4 text-black">Are you sure you want to logout?</p>
        <div class="flex justify-end gap-3 mt-6">
            <button type="button"
                class="px-4 py-2 rounded-lg border border-gray-300 bg-white text-black hover:bg-gray-100 transition-colors"
                onclick="window['logoutModal'].close()">
                Cancel
            </button>
            <form action="{{ route('logout') }}" method="POST" class="inline">
                @csrf
                <button type="submit"
                    class="sidebar-logout-modal-btn px-4 py-2 rounded-lg text-white transition-colors flex items-center">
                    <i data-lucide="log-out" class="w-4 h-4 mr-2"></i>
                    Logout
                </button>
            </form>
        </div>
    </x-modal>

    @unless(request()->routeIs('transactions.reviews.review') || (auth()->check() && auth()->user()->hasRole('Admin')))
        @include('transactions.reviews.partials._urgent_queue_modal')
    @endunless
    @stack('scripts')

    {{-- Initialize route definitions for JavaScript modules --}}
    <script>
        window.routes = {
            notificationsList: '{{ route('notifications.list') }}',
            notificationsCounts: '{{ route('notifications.counts') }}',
            notificationsMarkRead: '{{ route('notifications.mark-read') }}',
            notificationsMarkAllRead: '{{ route('notifications.mark-all-read') }}',
            messagesRecent: '{{ route('messages.recent') }}',
            messagesCount: '{{ route('messages.count') }}'
        };
        window.userConfig = {
            isAdmin: {{ auth()->check() && auth()->user()->isAdmin() ? 'true' : 'false' }},
        };
    </script>

    {{-- Load modular JavaScript files --}}
    @vite(['resources/js/sidebar.js', 'resources/js/notifications.js', 'resources/js/messages.js', 'resources/js/urgent-queue.js'])
</body>

</html>
