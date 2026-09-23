<div class="card overflow-hidden">
    <div class="border-b border-gray-200 p-4 sm:p-5">
        <h3 class="text-lg font-semibold text-gray-900">Quick Actions</h3>
    </div>
    <div class="p-4 sm:p-5">
        <div class="space-y-3">
            <a href="{{ route('transactions.create') }}"
                class="flex items-center rounded-lg border border-dtms-primary/20 bg-dtms-primary/10 p-4 transition-colors hover:bg-dtms-primary/15">
                <div class="mr-4 flex h-10 w-10 items-center justify-center rounded-lg bg-dtms-primary">
                    <i data-lucide="plus" class="h-6 w-6 text-white"></i>
                </div>
                <div>
                    <p class="font-medium text-gray-900">Create New Transaction</p>
                    <p class="text-sm text-gray-500">Start a new document workflow</p>
                </div>
            </a>
            <a href="{{ route('transactions.list') }}"
                class="flex items-center rounded-lg border border-gray-200 bg-gray-50 p-4 transition-colors hover:bg-gray-100">
                <div class="mr-4 flex h-10 w-10 items-center justify-center rounded-lg bg-dtms-secondary">
                    <i data-lucide="list" class="h-6 w-6 text-white"></i>
                </div>
                <div>
                    <p class="font-medium text-gray-900">View All Transactions</p>
                    <p class="text-sm text-gray-500">Browse transaction history</p>
                </div>
            </a>
            <a href="{{ route('reports.headReport') }}"
                class="flex items-center rounded-lg border border-dtms-accent/30 bg-dtms-accent/10 p-4 transition-colors hover:bg-dtms-accent/15">
                <div class="mr-4 flex h-10 w-10 items-center justify-center rounded-lg bg-dtms-accent">
                    <i data-lucide="bar-chart-2" class="h-6 w-6 text-dtms-secondary"></i>
                </div>
                <div>
                    <p class="font-medium text-gray-900">View Reports</p>
                    <p class="text-sm text-gray-500">Access analytics and insights</p>
                </div>
            </a>
        </div>
    </div>
</div>
