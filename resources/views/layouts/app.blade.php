<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="dtms">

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
    <div id="sidebar-overlay" class="fixed inset-0 z-40 bg-opacity-50 lg:hidden"></div>

    <!-- Main Layout Container -->
    <nav class="flex h-screen overflow-hidden">
        <!-- Sidebar -->
        <aside id="mobile-sidebar"
            class="fixed top-0 left-0 z-50 w-64 h-screen text-dtms-primary transition-transform duration-300 ease-in-out transform -translate-x-full bg-white lg:translate-x-0 lg:static lg:shrink-0">
            <x-sidebar />
        </aside>


        <div class="flex flex-col flex-1 overflow-hidden">
            @php
                $user = Auth::user();
                $isAdmin = $user->type === 'Admin';
                $logo =
                    !$isAdmin && $user->department && $user->department->logo
                        ? Storage::url($user->department->logo)
                        : null;
                $currentRoute = request()->route()->getName();
            @endphp


            <div class="navbar flex navbar-custom justify-between ">
                <div class="navbar-start flex items-center justify-center">
                    <!-- Hamburger Menu Button (Mobile Only) -->
                    <button id="hamburger-btn" class="hamburger-btn p-2 mr-2 rounded-lg lg:hidden">
                        <i data-lucide="menu" class="hamburger-icon w-6 h-6"></i>
                    </button>

                    <h1 class="text-3xl flex font-bold ml-2 navbar-title">
                        <div class="mr-3">
                            @if ($logo)
                                <img src="{{ $logo }}" alt="Department Logo"
                                    class="w-15 h-15 rounded-full lg:ml-0 border-2 border-white">
                            @endif
                        </div>

                        <div class="items-center">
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


                <div class="navbar-end flex items-center gap-2">

                    <!-- Message bell (shows pop-up toasts) -->
                    {{-- <div class="relative">
                        <button id="message-bell"
                            class="message-bell-btn relative inline-flex items-center justify-center p-2 rounded-full transition-colors"
                            title="Transaction Messages">
                            <div class="relative">
                                <i data-lucide="message-circle" class="message-bell-icon w-6 h-6"></i>
                                <span id="message-badge"
                                    class="hidden absolute top-0 right-0 inline-flex items-center justify-center px-2 py-1 text-xs font-bold leading-none text-white transform translate-x-1/2 -translate-y-1/2 bg-blue-600 rounded-full"></span>
                            </div>
                        </button>
                    </div> --}}

                    <!-- Notification bell -->
                    <div class="relative" id="notification-container">
                        <button id="notification-bell"
                            class="notification-bell-btn relative inline-flex items-center justify-center p-2 rounded-full transition-colors"
                            aria-label="Notifications" aria-haspopup="true" aria-expanded="false">
                            <div class="relative">
                                <i data-lucide="bell" class="notification-bell-icon w-6 h-6"></i>
                                <span id="notification-badge"
                                    class="hidden absolute -top-1 -right-1 inline-flex items-center justify-center min-w-[18px] h-[18px] px-1 text-xs font-bold leading-none text-white bg-red-600 rounded-full"></span>
                            </div>
                        </button>

                        <!-- Notification Dropdown -->
                        <div id="notification-dropdown"
                            class="hidden absolute right-0 mt-3 w-96 bg-white text-gray-900 rounded-xl shadow-2xl notification-dropdown overflow-hidden"
                            style="z-index: 200;">

                            <!-- Header -->
                            <div class="px-4 py-3 notification-dropdown-header flex items-center justify-between">
                                <div>
                                    <h3 class="font-bold text-base" style="color: #27548A;">Notifications</h3>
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
                                        class="hidden ml-1 text-[10px] bg-red-100 text-red-600 px-1.5 py-0.5 rounded-full font-semibold"></span>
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

                    <!-- Search Bar Desktop -->
                    <div
                        class="fixed top-18 left-1/2 transform -translate-x-1/2 hidden md:block z-30 w-full max-w-2xl px-4">
                        <form action="{{ route('transactions.search') }}" method="POST"
                            class="flex items-center bg-white border border-gray-200 rounded-lg shadow-lg px-3 py-2">
                            @csrf
                            <div class="relative flex-1">
                                <input type="text" name="tracking_number"
                                    placeholder="Search Document Tracking Number..."
                                    class="w-full px-4 py-3 pr-10 text-base bg-white border-2 border-gray-200 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                                    required>
                                <button type="submit"
                                    class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-500 hover:text-blue-600 transition-colors"
                                    title="Search Transaction">
                                    <i data-lucide="search" class="w-5 h-5"></i>
                                </button>
                            </div>
                        </form>
                    </div>

                </div>
            </div>

            <!-- Search Bar Mobile -->
            <div class="block md:hidden bg-white border-b border-gray-200 px-4 py-2 mb-4">
                <form action="{{ route('transactions.search') }}" method="POST"
                    class="flex items-center bg-white border border-gray-200 rounded-lg shadow-md px-2 py-1">
                    @csrf
                    <div class="relative flex-1">
                        <input type="text" name="tracking_number" placeholder="Search Tracking Number..."
                            class="w-full px-3 py-2 pr-9 text-sm bg-white border border-gray-200 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                            required>
                        <button type="submit"
                            class="absolute right-2 top-1/2 transform -translate-y-1/2 text-gray-500 hover:text-blue-600 transition-colors"
                            title="Search Transaction">
                            <i data-lucide="search" class="w-4 h-4"></i>
                        </button>
                    </div>
                </form>
            </div>

            <!-- Main Content Area -->
            <main class="flex-1 p-6 md:pt-40 overflow-y-auto bg-dtms-bg relative mt-12 md:mt-0">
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
