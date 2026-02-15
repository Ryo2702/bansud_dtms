<div class="bg-white rounded-lg shadow-md overflow-hidden">
    <div class="p-6 border-b border-gray-200">
        <h3 class="text-lg font-semibold text-gray-900">Quick Actions</h3>
    </div>
    <div class="p-6">
        <div class="space-y-3">
            <a href="{{ route('transactions.create') }}"
                class="flex items-center p-4 bg-blue-50 hover:bg-blue-100 rounded-lg transition-colors duration-200">
                <div class="w-10 h-10 bg-blue-500 rounded-lg flex items-center justify-center mr-4">
                    <i data-lucide="plus" class="w-6 h-6 text-white"></i>
                </div>
                <div>
                    <p class="font-medium text-gray-900">Create New Transaction</p>
                    <p class="text-sm text-gray-500">Start a new document workflow</p>
                </div>
            </a>
            <a href="{{ route('transactions.list') }}"
                class="flex items-center p-4 bg-gray-50 hover:bg-gray-100 rounded-lg transition-colors duration-200">
                <div class="w-10 h-10 bg-gray-500 rounded-lg flex items-center justify-center mr-4">
                    <i data-lucide="list" class="w-6 h-6 text-white"></i>
                </div>
                <div>
                    <p class="font-medium text-gray-900">View All Transactions</p>
                    <p class="text-sm text-gray-500">Browse transaction history</p>
                </div>
            </a>
            <a href="{{ route('reports.headReport') }}"
                class="flex items-center p-4 bg-purple-50 hover:bg-purple-100 rounded-lg transition-colors duration-200">
                <div class="w-10 h-10 bg-purple-500 rounded-lg flex items-center justify-center mr-4">
                    <i data-lucide="bar-chart-2" class="w-6 h-6 text-white"></i>
                </div>
                <div>
                    <p class="font-medium text-gray-900">View Reports</p>
                    <p class="text-sm text-gray-500">Access analytics and insights</p>
                </div>
            </a>
        </div>
    </div>
</div>
