@auth
    <div class="flex flex-col h-full bg-dtms-bg shadow-lg sidebar-border">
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
        <div class="flex-1 overflow-y-auto p-3 bg-gray-50">
            <ul class="w-full space-y-1">
                <!-- Dashboard -->
                <li class="mb-1">
                    <a href="{{ route('dashboard') }}"
                        class="nav-link flex items-center gap-3 p-3 rounded-lg font-medium transition-all duration-200 {{ request()->route()->getName() === 'dashboard' ? 'active' : '' }} bg-white shadow-md">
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
                            class="nav-link flex items-center gap-3 p-3 rounded-lg font-medium transition-all duration-200 {{ Str::startsWith(request()->route()->getName(), 'admin.departments') ? 'active' : '' }} bg-white shadow-md">
                            <i data-lucide="building-2" class="w-5 h-5"></i>
                            <span>Departments</span>
                        </a>
                    </li>

                    <li class="mb-1">
                        <a href="{{ route('admin.users.index') }}"
                            class="nav-link flex items-center gap-3 p-3 rounded-lg font-medium transition-all duration-200 {{ Str::startsWith(request()->route()->getName(), 'admin.users') ? 'active' : '' }} bg-white shadow-md">
                            <i data-lucide="users" class="w-5 h-5"></i>
                            <span>Heads</span>
                        </a>
                    </li>

                    <li class="px-3 pt-4 pb-2">
                        <div class="section-header px-3 py-2 rounded-md">
                            <span class="section-header-text text-xs font-bold uppercase tracking-wider">Configuration</span>
                        </div>
                    </li>

                    <li class="mb-1">
                        <a href="{{ route('admin.time-control.index') }}"
                            class="nav-link flex items-center gap-3 p-3 rounded-lg font-medium transition-all duration-200 {{ Str::startsWith(request()->route()->getName(), 'admin.time-control') ? 'active' : '' }} bg-white shadow-md">
                            <i data-lucide="clock" class="w-5 h-5"></i>
                            <span>Time Control</span>
                            @if (\App\Services\TimeController::isOverridden())
                                <span class="inline-flex items-center justify-center px-2 py-1 text-xs font-extrabold bg-orange-600 text-white rounded-full shadow-md">
                                    TEST
                                </span>
                            @endif
                        </a>
                    </li>

                    <li class="mb-1">
                        <a href="{{ route('admin.workflows.index') }}"
                            class="nav-link flex items-center gap-3 p-3 rounded-lg font-medium transition-all duration-200 {{ Str::startsWith(request()->route()->getName(), 'admin.workflows') && !Str::contains(request()->route()->getName(), 'archive') ? 'active' : '' }} bg-white shadow-md">
                            <i data-lucide="file-type" class="w-5 h-5"></i>
                            <span>Transaction</span>
                        </a>
                    </li>

                    <li class="mb-1">
                        <a href="{{ route('admin.document-tags.index') }}"
                            class="nav-link flex items-center gap-3 p-3 rounded-lg font-medium transition-all duration-200 {{ Str::startsWith(request()->route()->getName(), 'admin.document-tags') ? 'active' : '' }} bg-white shadow-md">
                            <i data-lucide="file-type" class="w-5 h-5"></i>
                            <span>Documents</span>
                        </a>

                    </li>

                    <li class="px-3 pt-4 pb-2">
                        <div class="section-header px-3 py-2 rounded-md">
                            <span class="section-header-text text-xs font-bold uppercase tracking-wider">Document Management</span>
                        </div>
                    </li>

                    <li class="mb-1">
                        <a href="{{ route('transactions.list') }}"
                            class="nav-link flex items-center gap-3 p-3 rounded-lg font-medium transition-all duration-200 {{ request()->route()->getName() === 'transactions.list' ? 'active' : '' }} bg-white shadow-md">
                            <i data-lucide="folder-open" class="w-5 h-5"></i>
                            <span>Document Tracking</span>
                            @php
                                $adminTransactionsCount = \App\Models\Transaction::where('transaction_status', 'in_progress')->count();
                            @endphp
                            @if ($adminTransactionsCount > 0)
                                <span
                                    class="inline-flex items-center justify-center min-w-[1.25rem] h-5 px-1.5 text-xs font-extrabold bg-red-600 text-white rounded-full shadow-md">{{ $adminTransactionsCount }}</span>
                            @endif
                        </a>
                    </li>

                    <li class="mb-1">
                        <a href="{{ route('transactions.reviews.index') }}"
                            class="nav-link flex items-center gap-3 p-3 rounded-lg font-medium transition-all duration-200 {{ Str::startsWith(request()->route()->getName(), 'transactions.reviews') ? 'active' : '' }} bg-white shadow-md">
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
                                    class="inline-flex items-center justify-center min-w-[1.25rem] h-5 px-1.5 text-xs font-extrabold bg-red-600 text-white rounded-full shadow-md">{{ $adminReviewsCount }}</span>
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
                            class="nav-link flex items-center gap-3 p-3 rounded-lg font-medium transition-all duration-200 {{ Str::startsWith(request()->route()->getName(), 'admin.workflows.archive') ? 'active' : '' }} bg-white shadow-md">
                            <i data-lucide="archive" class="w-5 h-5"></i>
                            <span>Workflows</span>
                        </a>
                    </li>


                    <li class="px-3 pt-4 pb-2">
                        <div class="bg-dtms-accent/10 px-3 py-2 rounded-md border-l-4 border-dtms-accent">
                            <span class="text-dtms-primary text-xs font-bold uppercase tracking-wider">Reports & Analytics</span>
                        </div>
                    </li>

                    <li class="mb-1">
                        <a href="{{ route('reports.adminReport') }}"
                            class="nav-link flex items-center gap-3 p-3 rounded-lg font-medium transition-all duration-200 {{ Str::startsWith(request()->route()->getName(), 'reports') ? 'active' : '' }} bg-white shadow-md">
                            <i data-lucide="bar-chart-3" class="w-5 h-5"></i>
                            <span>Reports</span>
                        </a>
                    </li>


                    <li class="mb-1">
                        <a href="{{ route('admin.audit-logs.index') }}"
                            class="nav-link flex items-center gap-3 p-3 rounded-lg font-medium transition-all duration-200 {{ Str::startsWith(request()->route()->getName(), 'admin.audit-logs') ? 'active' : '' }} bg-white shadow-md">
                            <i data-lucide="shield-check" class="w-5 h-5"></i>
                            <span>User Logs</span>
                        </a>
                    </li>

                    <li class="mb-1">
                        <a href="{{ route('admin.transaction-logs.index') }}"
                            class="nav-link flex items-center gap-3 p-3 rounded-lg font-medium transition-all duration-200 {{ Str::startsWith(request()->route()->getName(), 'admin.transaction-logs') ? 'active' : '' }} bg-white shadow-md">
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
                            class="nav-link flex items-center gap-3 p-3 rounded-lg font-medium transition-all duration-200 {{ request()->route()->getName() === 'transactions.create' ? 'active' : '' }} bg-white shadow-md">
                            <i data-lucide="file-text" class="w-5 h-5"></i>
                            <span>Create Documents</span>
                        </a>
                    </li>

                    <li class="mb-1">
                        <a href="{{ route('transactions.list') }}"
                            class="nav-link flex items-center gap-3 p-3 rounded-lg font-medium transition-all duration-200 {{ request()->route()->getName() === 'transactions.list' ? 'active' : '' }} bg-white shadow-md">
                            <i data-lucide="folder-open" class="w-5 h-5"></i>
                            <span>Document Tracking</span>
                            @php
                                $myTransactionsCount = \App\Models\Transaction::where('created_by', $user->id)
                                    ->where('transaction_status', 'in_progress')
                                    ->count();
                            @endphp
                            @if ($myTransactionsCount > 0)
                                <span
                                    class="inline-flex items-center justify-center min-w-[1.25rem] h-5 px-1.5 text-xs font-extrabold bg-red-600 text-white rounded-full shadow-md">{{ $myTransactionsCount }}</span>
                            @endif
                        </a>
                    </li>

                    <li class="mb-1">
                        <a href="{{ route('transactions.reviews.index') }}"
                            class="nav-link flex items-center gap-3 p-3 rounded-lg font-medium transition-all duration-200 {{ Str::contains(request()->route()->getName(), 'reviews') ? 'active' : '' }} bg-white shadow-md">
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
                                    class="inline-flex items-center justify-center min-w-[1.25rem] h-5 px-1.5 text-xs font-extrabold bg-red-600 text-white rounded-full shadow-md">{{ $unreadReviewsCount }}</span>
                            @endif
                        </a>
                    </li>

                    <li class="mb-1">
                        <a href="{{ route('transactions.archive.index') }}"
                            class="nav-link flex items-center gap-3 p-3 rounded-lg font-medium transition-all duration-200 {{ Str::contains(request()->route()->getName(), 'archive') ? 'active' : '' }} bg-white shadow-md">
                            <i data-lucide="archive" class="w-5 h-5"></i>
                            <span>Archive</span>
                        </a>
                    </li>


                    <li class="px-3 pt-4 pb-2">
                        <div class="section-header px-3 py-2 rounded-md">
                            <span class="section-header-text text-xs font-bold uppercase tracking-wider">Team Management</span>
                        </div>
                    </li>

                    <li class="mb-1">
                        <a href="{{ route('staff.index') }}"
                            class="nav-link flex items-center gap-3 p-3 rounded-lg font-medium transition-all duration-200 {{ Str::startsWith(request()->route()->getName(), 'staff') ? 'active' : '' }} bg-white shadow-md">
                            <i data-lucide="users-round" class="w-5 h-5"></i>
                            <span>Staff Management</span>
                        </a>
                    </li>


                    <li class="px-3 pt-4 pb-2">
                        <div class="bg-dtms-accent/10 px-3 py-2 rounded-md border-l-4 border-dtms-accent">
                            <span class="text-dtms-primary text-xs font-bold uppercase tracking-wider">Reports & Analytics</span>
                        </div>
                    </li>

                    <li class="mb-1">
                        <a href="{{ route('reports.headReport') }}"
                            class="nav-link flex items-center gap-3 p-3 rounded-lg font-medium transition-all duration-200 {{ Str::startsWith(request()->route()->getName(), 'reports') ? 'active' : '' }} bg-white shadow-md">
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
                        class="nav-link flex items-center gap-3 p-3 rounded-lg font-medium transition-all duration-200 {{ Str::startsWith(request()->route()->getName(), 'profile') ? 'active' : '' }} bg-white shadow-md">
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
                class="w-full inline-flex items-center justify-center px-4 py-2.5 bg-white text-sm font-bold rounded-lg transition-all duration-200 shadow-sm sidebar-logout-btn">
                <i data-lucide="log-out" class="w-4 h-4 mr-2"></i>
                Logout
            </button>
        </div>
    </div>

@endauth

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Get all notification badges
        const badges = document.querySelectorAll('.inline-flex.items-center.justify-center');

        // Apply pop animation and bold styling to each badge
        badges.forEach(badge => {
            // Make text bold
            badge.style.fontWeight = 'bold';

            // Add pop animation
            badge.style.animation = 'popUp 0.3s ease-out';
        });

        // Add animation keyframes
        const style = document.createElement('style');
        style.textContent = `
            @keyframes popUp {
                0% {
                    transform: scale(0.5);
                    opacity: 0;
                }
                50% {
                    transform: scale(1.1);
                }
                100% {
                    transform: scale(1);
                    opacity: 1;
                }
            }

            .inline-flex.items-center.justify-center {
                font-weight: bold !important;
            }
        `;
        document.head.appendChild(style);
    });
</script>
