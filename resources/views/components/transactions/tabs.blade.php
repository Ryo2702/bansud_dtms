@props(['tab', 'stats'])

<div class="card mb-6 overflow-hidden">
    <div class="flex overflow-x-auto border-b border-gray-200">
        <a href="{{ route('transactions.my', ['tab' => 'all']) }}"
            class="flex items-center gap-2 whitespace-nowrap border-b-2 px-4 py-3 text-sm font-medium transition-colors sm:px-6 {{ $tab === 'all' ? 'border-dtms-primary text-dtms-primary' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700' }}">
            <i data-lucide="list" class="w-4 h-4"></i>
            <span>All</span>
            <span class="badge badge-xs badge-neutral">{{ $stats['all'] ?? 0 }}</span>
        </a>
        <a href="{{ route('transactions.my', ['tab' => 'in_progress']) }}"
            class="flex items-center gap-2 whitespace-nowrap border-b-2 px-4 py-3 text-sm font-medium transition-colors sm:px-6 {{ $tab === 'in_progress' ? 'border-dtms-primary text-dtms-primary' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700' }}">
            <i data-lucide="loader" class="w-4 h-4"></i>
            <span>In Progress</span>
            <span class="badge badge-xs {{ ($stats['in_progress'] ?? 0) > 0 ? 'badge-primary' : 'badge-neutral' }}">{{ $stats['in_progress'] ?? 0 }}</span>
        </a>
        <a href="{{ route('transactions.my', ['tab' => 'returned']) }}"
            class="flex items-center gap-2 whitespace-nowrap border-b-2 px-4 py-3 text-sm font-medium transition-colors sm:px-6 {{ $tab === 'returned' ? 'border-dtms-primary text-dtms-primary' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700' }}">
            <i data-lucide="corner-down-left" class="w-4 h-4"></i>
            <span>Returned</span>
            <span class="badge badge-xs {{ ($stats['returned'] ?? 0) > 0 ? 'badge-warning' : 'badge-neutral' }}">{{ $stats['returned'] ?? 0 }}</span>
        </a>
        <a href="{{ route('transactions.my', ['tab' => 'pending_receipt']) }}"
            class="flex items-center gap-2 whitespace-nowrap border-b-2 px-4 py-3 text-sm font-medium transition-colors sm:px-6 {{ $tab === 'pending_receipt' ? 'border-dtms-primary text-dtms-primary' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700' }}">
            <i data-lucide="inbox" class="w-4 h-4"></i>
            <span>To Receive</span>
            <span class="badge badge-xs {{ ($stats['pending_receipt'] ?? 0) > 0 ? 'badge-warning' : 'badge-neutral' }}">{{ $stats['pending_receipt'] ?? 0 }}</span>
        </a>
        <a href="{{ route('transactions.my', ['tab' => 'completed']) }}"
            class="flex items-center gap-2 whitespace-nowrap border-b-2 px-4 py-3 text-sm font-medium transition-colors sm:px-6 {{ $tab === 'completed' ? 'border-dtms-primary text-dtms-primary' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700' }}">
            <i data-lucide="check-circle" class="w-4 h-4"></i>
            <span>Completed</span>
            <span class="badge badge-xs {{ ($stats['completed'] ?? 0) > 0 ? 'badge-success' : 'badge-neutral' }}">{{ $stats['completed'] ?? 0 }}</span>
        </a>
        <a href="{{ route('transactions.my', ['tab' => 'cancelled']) }}"
            class="flex items-center gap-2 whitespace-nowrap border-b-2 px-4 py-3 text-sm font-medium transition-colors sm:px-6 {{ $tab === 'cancelled' ? 'border-dtms-primary text-dtms-primary' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700' }}">
            <i data-lucide="x-circle" class="w-4 h-4"></i>
            <span>Cancelled</span>
            <span class="badge badge-xs {{ ($stats['cancelled'] ?? 0) > 0 ? 'badge-error' : 'badge-neutral' }}">{{ $stats['cancelled'] ?? 0 }}</span>
        </a>
    </div>
</div>
