@auth
    <div class="flex flex-col h-full bg-primary">
        <!-- Header -->
        <div class="flex items-center justify-between p-4 text-white border-b border-white/10">
            <div class="flex items-center space-x-3">
                <div>
                    <h1 class="text-lg font-bold">DOCTRAMS</h1>
                    <p class="text-xs text-white/70">Document Tracking Managament System</p>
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
        <div class="flex-1 overflow-y-auto p-2">
            <ul class="w-full space-y-1">
                <!-- Dashboard -->
                <li class="mb-1">
                    <a href="{{ route('dashboard') }}"
                        class="flex items-center gap-3 p-3 rounded-lg text-white hover:bg-white/10 {{ request()->route()->getName() === 'dashboard' ? 'bg-white/20' : '' }}">
                        <i data-lucide="home" class="w-5 h-5"></i>
                        <span>Dashboard</span>
                    </a>
                </li>

                <!-- Admin Section -->
                @if ($user->type === 'Admin')
                    <li class="px-3 pt-4 pb-2">
                        <span class="text-white/70 text-xs font-semibold uppercase tracking-wider">System Management</span>
                    </li>

                    <li class="mb-1">
                        <a href="{{ route('admin.departments.index') }}"
                            class="flex items-center gap-3 p-3 rounded-lg text-white hover:bg-white/10 {{ Str::startsWith(request()->route()->getName(), 'admin.departments') ? 'bg-white/20' : '' }}">
                            <i data-lucide="building-2" class="w-5 h-5"></i>
                            <span>Departments</span>
                        </a>
                    </li>

                    <li class="mb-1">
                        <a href="{{ route('admin.users.index') }}"
                            class="flex items-center gap-3 p-3 rounded-lg text-white hover:bg-white/10 {{ Str::startsWith(request()->route()->getName(), 'admin.users') ? 'bg-white/20' : '' }}">
                            <i data-lucide="users" class="w-5 h-5"></i>
                            <span>Heads</span>
                        </a>
                    </li>

                    <li class="px-3 pt-4 pb-2">
                        <span class="text-white/70 text-xs font-semibold uppercase tracking-wider">Configuration</span>
                    </li>

                    <li class="mb-1">
                        <a href="{{ route('admin.workflows.index') }}"
                            class="flex items-center gap-3 p-3 rounded-lg text-white hover:bg-white/10 {{ Str::startsWith(request()->route()->getName(), 'transaction-types') ? 'bg-white/20' : '' }}">
                            <i data-lucide="file-type" class="w-5 h-5"></i>
                            <span>Transaction</span>
                        </a>
                    </li>

                    <li class="mb-1">
                        <a href="{{ route('admin.document-tags.index') }}"
                            class="flex items-center gap-3 p-3 rounded-lg text-white hover:bg-white/10 {{ Str::startsWith(request()->route()->getName(), 'transaction-types') ? 'bg-white/20' : '' }}">
                            <i data-lucide="file-type" class="w-5 h-5"></i>
                            <span>Documents</span>
                        </a>

                    </li>
                    <li class="px-3 pt-4 pb-2">
                        <span class="text-white/70 text-xs font-semibold uppercase tracking-wider">Archives</span>
                    </li>
                    <li class="mb-1">
                        <a href="{{ route('admin.workflows.archive.index') }}"
                            class="flex items-center gap-3 p-3 rounded-lg text-white hover:bg-white/10 {{ Str::startsWith(request()->route()->getName(), 'admin.workflows.archive') ? 'bg-white/20' : '' }}">
                            <i data-lucide="archive" class="w-5 h-5"></i>
                            <span>Workflows</span>
                        </a>
                    </li>


                    <li class="px-3 pt-4 pb-2">
                        <span class="text-white/70 text-xs font-semibold uppercase tracking-wider">Reports &
                            Analytics</span>
                    </li>

                    <li class="mb-1">
                        <a href="{{ route('reports.adminReport') }}"
                            class="flex items-center gap-3 p-3 rounded-lg text-white hover:bg-white/10 {{ Str::startsWith(request()->route()->getName(), 'reports') ? 'bg-white/20' : '' }}">
                            <i data-lucide="bar-chart-3" class="w-5 h-5"></i>
                            <span>Reports</span>
                        </a>
                    </li>


                    <li class="mb-1">
                        <a href="{{ route('admin.audit-logs.index') }}"
                            class="flex items-center gap-3 p-3 rounded-lg text-white hover:bg-white/10 {{ Str::startsWith(request()->route()->getName(), 'admin.audit-logs') ? 'bg-white/20' : '' }}">
                            <i data-lucide="shield-check" class="w-5 h-5"></i>
                            <span>User Logs</span>
                        </a>
                    </li>

                    <li class="mb-1">
                        <a href="{{ route('admin.transaction-logs.index') }}"
                            class="flex items-center gap-3 p-3 rounded-lg text-white hover:bg-white/10 {{ Str::startsWith(request()->route()->getName(), 'admin.transaction-logs') ? 'bg-white/20' : '' }}">
                            <i data-lucide="activity" class="w-5 h-5"></i>
                            <span>Logs</span>
                        </a>
                    </li>
                @else
                    <li class="px-3 pt-4 pb-2">
                        <span class="text-white/70 text-xs font-semibold uppercase tracking-wider">Transactions</span>
                    </li>

                    <li class="mb-1">
                        <a href="{{ route('transactions.create') }}"
                            class="flex items-center gap-3 p-3 rounded-lg text-white hover:bg-white/10 {{ request()->route()->getName() === 'transactions.create' ? 'bg-white/20' : '' }}">
                            <i data-lucide="file-text" class="w-5 h-5"></i>
                            <span>Create Documents</span>
                        </a>
                    </li>

                    <li class="mb-1">
                        <a href="{{ route('transactions.list') }}"
                            class="flex items-center gap-3 p-3 rounded-lg text-white hover:bg-white/10 {{ request()->route()->getName() === 'transactions.list' ? 'bg-white/20' : '' }}">
                            <i data-lucide="folder-open" class="w-5 h-5"></i>
                            <span>Document Tracking</span>
                            @php
                                $myTransactionsCount = \App\Models\Transaction::where('created_by', $user->id)
                                    ->where('transaction_status', 'in_progress')
                                    ->count();
                            @endphp
                            @if ($myTransactionsCount > 0)
                                <span
                                    class="inline-flex items-center justify-center min-w-[1.25rem] h-5 px-1.5 text-xs font-medium bg-blue-500 text-white rounded-full">{{ $myTransactionsCount }}</span>
                            @endif
                        </a>
                    </li>

                    <li class="mb-1">
                        <a href="{{ route('transactions.reviews.index') }}"
                            class="flex items-center gap-3 p-3 rounded-lg text-white hover:bg-white/10 {{ Str::contains(request()->route()->getName(), 'reviews') ? 'bg-white/20' : '' }}">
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
                                    class="inline-flex items-center justify-center min-w-[1.25rem] h-5 px-1.5 text-xs font-medium bg-yellow-500 text-white rounded-full">{{ $unreadReviewsCount }}</span>
                            @endif
                        </a>
                    </li>

                    <li class="mb-1">
                        <a href="{{ route('transactions.archive.index') }}"
                            class="flex items-center gap-3 p-3 rounded-lg text-white hover:bg-white/10 {{ Str::contains(request()->route()->getName(), 'archive') ? 'bg-white/20' : '' }}">
                            <i data-lucide="archive" class="w-5 h-5"></i>
                            <span>Archive</span>
                        </a>
                    </li>


                    <li class="px-3 pt-4 pb-2">
                        <span class="text-white/70 text-xs font-semibold uppercase tracking-wider">Team Management</span>
                    </li>

                    <li class="mb-1">
                        <a href="{{ route('staff.index') }}"
                            class="flex items-center gap-3 p-3 rounded-lg text-white hover:bg-white/10 {{ Str::startsWith(request()->route()->getName(), 'staff') ? 'bg-white/20' : '' }}">
                            <i data-lucide="users-round" class="w-5 h-5"></i>
                            <span>Staff Management</span>
                        </a>
                    </li>


                    <li class="px-3 pt-4 pb-2">
                        <span class="text-white/70 text-xs font-semibold uppercase tracking-wider">Reports &
                            Analytics</span>
                    </li>

                    <li class="mb-1">
                        <a href="{{ route('reports.headReport') }}"
                            class="flex items-center gap-3 p-3 rounded-lg text-white hover:bg-white/10 {{ Str::startsWith(request()->route()->getName(), 'reports') ? 'bg-white/20' : '' }}">
                            <i data-lucide="bar-chart-3" class="w-5 h-5"></i>
                            <span>Reports</span>
                        </a>
                    </li>
                @endif

                <!-- Settings -->
                <li class="px-3 pt-4 pb-2">
                    <span class="text-white/70 text-xs font-semibold uppercase tracking-wider">Settings</span>
                </li>

                <li class="mb-1">
                    <a href="{{ route('profile.show') }}"
                        class="flex items-center gap-3 p-3 rounded-lg text-white hover:bg-white/10 {{ Str::startsWith(request()->route()->getName(), 'profile') ? 'bg-white/20' : '' }}">
                        <i data-lucide="user-round" class="w-5 h-5"></i>
                        <span>Profile</span>
                    </a>
                </li>
            </ul>
        </div>

        <!-- User Info & Logout -->
        <div class="p-4 border-t border-white/10">
            <div class="flex-1 min-w-0">
                <div class="text-sm font-medium text-white truncate">{{ $user->name }}</div>
                <div class="text-xs text-white/70 truncate">{{ $user->email }}</div>
            </div>
        </div>

        <button onclick="window['logoutModal'].showModal()"
            class="w-full inline-flex items-center justify-center px-4 py-2 border border-white/30 text-white text-sm font-medium rounded-lg hover:bg-white hover:text-blue-600 transition-colors">
            <i data-lucide="log-out" class="w-4 h-4 mr-2"></i>
            Logout
        </button>
    </div>
    </div>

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
                    class="px-4 py-2 rounded-lg border border-red-600 bg-red-600 text-white hover:bg-red-700 transition-colors flex items-center">
                    <i data-lucide="log-out" class="w-4 h-4 mr-2"></i>
                    Logout
                </button>
            </form>
        </div>
    </x-modal>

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
