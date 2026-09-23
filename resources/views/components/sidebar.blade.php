@auth
    <div class="flex h-full flex-col bg-dtms-bg sidebar-border">
        <!-- Header -->
        <div class="flex items-center justify-between p-4 text-white sidebar-header">
            <div class="flex items-center space-x-3">
                <div>
                    <h1 class="text-sm font-bold tracking-wide">DTMS</h1>
                    <p class="text-xs text-white/80">Document Tracking Management System</p>
                </div>
            </div>

            <!-- Mobile Close Button -->
            <button id="close-btn" class="p-2 rounded-lg hover:bg-white/10 lg:hidden">
                <i data-lucide="x" class="w-5 h-5 text-white"></i>
            </button>
        </div>

        @php
            $user = Auth::user();
        @endphp

        <!-- Navigation Menu -->
        <div class="flex-1 overflow-y-auto bg-white/40 p-3">
            <ul class="w-full space-y-1">
                <!-- Dashboard -->
                <li class="mb-1">
                    <a href="{{ route('dashboard') }}"
                        class="nav-link flex items-center gap-3 rounded-lg px-3 py-2 font-medium transition-colors {{ request()->route()->getName() === 'dashboard' ? 'active' : '' }}">
                        <i data-lucide="home" class="w-5 h-5"></i>
                        <span>Dashboard</span>
                    </a>
                </li>

                <!-- Admin Section -->
                @if ($user->type === 'Admin')
                    <li class="px-3 pt-4 pb-2">
                        <div class="section-header px-3 py-2 rounded-md">
                            <span class="section-header-text text-xs font-bold uppercase tracking-wider">System Management</span>
                        </div>
                    </li>

                    <li class="mb-1">
                        <a href="{{ route('admin.departments.index') }}"
                            class="nav-link flex items-center gap-3 rounded-lg px-3 py-2 font-medium transition-colors {{ Str::startsWith(request()->route()->getName(), 'admin.departments') ? 'active' : '' }}">
                            <i data-lucide="building-2" class="w-5 h-5"></i>
                            <span>Departments</span>
                        </a>
                    </li>

                    <li class="mb-1">
                        <a href="{{ route('admin.users.index') }}"
                            class="nav-link flex items-center gap-3 rounded-lg px-3 py-2 font-medium transition-colors {{ Str::startsWith(request()->route()->getName(), 'admin.users') ? 'active' : '' }}">
                            <i data-lucide="users" class="w-5 h-5"></i>
                            <span>Department Heads</span>
                        </a>
                    </li>

                    <li class="px-3 pt-4 pb-2">
                        <div class="section-header px-3 py-2 rounded-md">
                            <span class="section-header-text text-xs font-bold uppercase tracking-wider">Configuration</span>
                        </div>
                    </li>

                    <li class="mb-1">
                        <a href="{{ route('admin.time-control.index') }}"
                            class="nav-link flex items-center gap-3 rounded-lg px-3 py-2 font-medium transition-colors {{ Str::startsWith(request()->route()->getName(), 'admin.time-control') ? 'active' : '' }}">
                            <i data-lucide="clock" class="w-5 h-5"></i>
                            <span>Time Control</span>
                            @if (\App\Services\TimeController::isOverridden())
                                <span class="inline-flex items-center justify-center px-2 py-1 text-xs font-extrabold bg-dtms-accent text-dtms-secondary rounded-full">
                                    TEST
                                </span>
                            @endif
                        </a>
                    </li>

                    <li class="mb-1">
                        <a href="{{ route('admin.workflows.index') }}"
                            class="nav-link flex items-center gap-3 rounded-lg px-3 py-2 font-medium transition-colors {{ Str::startsWith(request()->route()->getName(), 'admin.workflows') && !Str::contains(request()->route()->getName(), 'archive') ? 'active' : '' }}">
                            <i data-lucide="file-type" class="w-5 h-5"></i>
                            <span>Transaction Workflow</span>
                        </a>
                    </li>

                    <li class="px-3 pt-4 pb-2">
                        <div class="section-header px-3 py-2 rounded-md">
                            <span class="section-header-text text-xs font-bold uppercase tracking-wider">Document Management</span>
                        </div>
                    </li>

                    <li class="mb-1">
                        <a href="{{ route('transactions.list') }}"
                            class="nav-link flex items-center gap-3 rounded-lg px-3 py-2 font-medium transition-colors {{ request()->route()->getName() === 'transactions.list' ? 'active' : '' }}">
                            <i data-lucide="folder-open" class="w-5 h-5"></i>
                            <span>Document Tracking</span>
                            @php
                                $adminTransactionsCount = \App\Models\Transaction::where('transaction_status', 'in_progress')->count();
                            @endphp
                            @if ($adminTransactionsCount > 0)
                                <span
                                    class="inline-flex items-center justify-center min-w-[1.25rem] h-5 px-1.5 text-xs font-extrabold bg-dtms-error text-white rounded-full">{{ $adminTransactionsCount }}</span>
                            @endif
                        </a>
                    </li>

                    <li class="mb-1">
                        <a href="{{ route('transactions.reviews.index') }}"
                            class="nav-link flex items-center gap-3 rounded-lg px-3 py-2 font-medium transition-colors {{ Str::startsWith(request()->route()->getName(), 'transactions.reviews') ? 'active' : '' }}">
                            <i data-lucide="clipboard-check" class="w-5 h-5"></i>
                            <span>Reviews</span>
                            @php
                                $adminReviewsCount = \App\Models\TransactionReviewer::where('status', 'pending')
                                    ->where('received_status', 'pending')
                                    ->whereHas('transaction', function ($query) {
                                        $query->where('transaction_status', '!=', 'cancelled');
                                    })
                                    ->count();
                            @endphp
                            @if ($adminReviewsCount > 0)
                                <span
                                    class="inline-flex items-center justify-center min-w-[1.25rem] h-5 px-1.5 text-xs font-extrabold bg-dtms-error text-white rounded-full">{{ $adminReviewsCount }}</span>
                            @endif
                        </a>
                    </li>

                    <li class="px-3 pt-4 pb-2">
                        <div class="section-header px-3 py-2 rounded-md">
                            <span class="section-header-text text-xs font-bold uppercase tracking-wider">Archives</span>
                        </div>
                    </li>
                    <li class="mb-1">
                        <a href="{{ route('admin.workflows.archive.index') }}"
                            class="nav-link flex items-center gap-3 rounded-lg px-3 py-2 font-medium transition-colors {{ Str::startsWith(request()->route()->getName(), 'admin.workflows.archive') ? 'active' : '' }}">
                            <i data-lucide="archive" class="w-5 h-5"></i>
                            <span>Workflows</span>
                        </a>
                    </li>

                    <li class="mb-1">
                        <a href="{{ route('transactions.archive.index') }}"
                            class="nav-link flex items-center gap-3 rounded-lg px-3 py-2 font-medium transition-colors {{ Str::contains(request()->route()->getName(), 'archive') ? 'active' : '' }}">
                            <i data-lucide="archive" class="w-5 h-5"></i>
                            <span>Archives Transaction</span>
                        </a>
                    </li>

                    <li class="px-3 pt-4 pb-2">
                        <div class="bg-dtms-accent/10 px-3 py-2 rounded-md border-l-4 border-dtms-accent">
                            <span class="text-dtms-primary text-xs font-bold uppercase tracking-wider">Reports & Analytics</span>
                        </div>
                    </li>

                    <li class="mb-1">
                        <a href="{{ route('reports.adminReport') }}"
                            class="nav-link flex items-center gap-3 rounded-lg px-3 py-2 font-medium transition-colors {{ Str::startsWith(request()->route()->getName(), 'reports') ? 'active' : '' }}">
                            <i data-lucide="bar-chart-3" class="w-5 h-5"></i>
                            <span>Reports</span>
                        </a>
                    </li>


                    <li class="mb-1">
                        <a href="{{ route('admin.audit-logs.index') }}"
                            class="nav-link flex items-center gap-3 rounded-lg px-3 py-2 font-medium transition-colors {{ Str::startsWith(request()->route()->getName(), 'admin.audit-logs') ? 'active' : '' }}">
                            <i data-lucide="shield-check" class="w-5 h-5"></i>
                            <span>User Logs</span>
                        </a>
                    </li>

                    <li class="mb-1">
                        <a href="{{ route('admin.transaction-logs.index') }}"
                            class="nav-link flex items-center gap-3 rounded-lg px-3 py-2 font-medium transition-colors {{ Str::startsWith(request()->route()->getName(), 'admin.transaction-logs') ? 'active' : '' }}">
                            <i data-lucide="activity" class="w-5 h-5"></i>
                            <span>Logs</span>
                        </a>
                    </li>
                @else
                    <li class="px-3 pt-4 pb-2">
                        <div class="section-header px-3 py-2 rounded-md">
                            <span class="section-header-text text-xs font-bold uppercase tracking-wider">Transactions</span>
                        </div>
                    </li>

                    <li class="mb-1">
                        <a href="{{ route('transactions.create') }}"
                            class="nav-link flex items-center gap-3 rounded-lg px-3 py-2 font-medium transition-colors {{ request()->route()->getName() === 'transactions.create' ? 'active' : '' }}">
                            <i data-lucide="file-text" class="w-5 h-5"></i>
                            <span>Create Document Transactions</span>
                        </a>
                    </li>

                    <li class="mb-1">
                        <a href="{{ route('transactions.list') }}"
                            class="nav-link flex items-center gap-3 rounded-lg px-3 py-2 font-medium transition-colors {{ request()->route()->getName() === 'transactions.list' ? 'active' : '' }}">
                            <i data-lucide="folder-open" class="w-5 h-5"></i>
                            <span>Document Tracking</span>
                            @php
                                $myTransactionsCount = \App\Models\Transaction::where('created_by', $user->id)
                                    ->where('transaction_status', 'in_progress')
                                    ->count();
                            @endphp
                            @if ($myTransactionsCount > 0)
                                <span
                                    class="inline-flex items-center justify-center min-w-[1.25rem] h-5 px-1.5 text-xs font-extrabold bg-dtms-error text-white rounded-full">{{ $myTransactionsCount }}</span>
                            @endif
                        </a>
                    </li>

                    <li class="mb-1">
                        <a href="{{ route('transactions.reviews.index') }}"
                            class="nav-link flex items-center gap-3 rounded-lg px-3 py-2 font-medium transition-colors {{ Str::contains(request()->route()->getName(), 'reviews') ? 'active' : '' }}">
                            <i data-lucide="clipboard-check" class="w-5 h-5"></i>
                            <span>Reviews</span>
                            @php
                                $unreadReviewsCount = \App\Models\TransactionReviewer::where('reviewer_id', $user->id)
                                    ->where('status', 'pending')
                                    ->where('received_status', 'pending')
                                    ->whereHas('transaction', function ($query) {
                                        $query->where('transaction_status', '!=', 'cancelled');
                                    })
                                    ->count();
                            @endphp
                            @if ($unreadReviewsCount > 0)
                                <span
                                    class="inline-flex items-center justify-center min-w-[1.25rem] h-5 px-1.5 text-xs font-extrabold bg-dtms-error text-white rounded-full">{{ $unreadReviewsCount }}</span>
                            @endif
                        </a>
                    </li>

                    <li class="mb-1">
                        <a href="{{ route('transactions.archive.index') }}"
                            class="nav-link flex items-center gap-3 rounded-lg px-3 py-2 font-medium transition-colors {{ Str::contains(request()->route()->getName(), 'archive') ? 'active' : '' }}">
                            <i data-lucide="archive" class="w-5 h-5"></i>
                            <span>Archive</span>
                        </a>
                    </li>

                    <li class="px-3 pt-4 pb-2">
                        <div class="bg-dtms-accent/10 px-3 py-2 rounded-md border-l-4 border-dtms-accent">
                            <span class="text-dtms-primary text-xs font-bold uppercase tracking-wider">Reports & Analytics</span>
                        </div>
                    </li>

                    <li class="mb-1">
                        <a href="{{ route('reports.headReport') }}"
                            class="nav-link flex items-center gap-3 rounded-lg px-3 py-2 font-medium transition-colors {{ Str::startsWith(request()->route()->getName(), 'reports') ? 'active' : '' }}">
                            <i data-lucide="bar-chart-3" class="w-5 h-5"></i>
                            <span>Reports</span>
                        </a>
                    </li>
                @endif

                <!-- Settings -->
                <li class="px-3 pt-4 pb-2">
                    <div class="section-header px-3 py-2 rounded-md">
                        <span class="section-header-text text-xs font-bold uppercase tracking-wider">Settings</span>
                    </div>
                </li>

                <li class="mb-1">
                    <a href="{{ route('profile.show') }}"
                        class="nav-link flex items-center gap-3 rounded-lg px-3 py-2 font-medium transition-colors {{ Str::startsWith(request()->route()->getName(), 'profile') ? 'active' : '' }}">
                        <i data-lucide="user-round" class="w-5 h-5"></i>
                        <span>Profile</span>
                    </a>
                </li>
            </ul>
        </div>

        <!-- User Info & Logout -->
        <div class="p-4 sidebar-footer">
            <div class="flex items-center gap-3 mb-3">
                <div class="w-10 h-10 rounded-full text-white flex items-center justify-center font-bold text-lg sidebar-avatar">
                    {{ strtoupper(substr($user->name, 0, 1)) }}
                </div>
                <div class="flex-1 min-w-0">
                    <div class="text-sm font-bold truncate sidebar-username">{{ $user->name }}</div>
                    <div class="text-xs truncate sidebar-email">{{ $user->email }}</div>
                </div>
            </div>
            <button onclick="window['logoutModal'].showModal()"
                class="w-full inline-flex items-center justify-center px-4 py-2.5 bg-white text-sm font-bold rounded-lg transition-colors sidebar-logout-btn">
                <i data-lucide="log-out" class="w-4 h-4 mr-2"></i>
                Logout
            </button>
        </div>
    </div>

@endauth
