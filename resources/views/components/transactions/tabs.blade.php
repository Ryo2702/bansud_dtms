@props(['tab', 'stats'])

<div class="bg-white rounded-lg shadow mb-6 border border-gray-200">
    <div class="flex border-b border-gray-200 overflow-x-auto">
        <a href="{{ route('transactions.my', ['tab' => 'all']) }}"
            class="flex items-center gap-2 px-6 py-3 text-sm font-medium border-b-2 transition-colors whitespace-nowrap {{ $tab === 'all' ? 'border-blue-600 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
            <i data-lucide="list" class="w-4 h-4"></i>
            <span>All</span>
            <span class="inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold leading-none text-white bg-gray-400 rounded-full">{{ $stats['all'] ?? 0 }}</span>
        </a>
        <a href="{{ route('transactions.my', ['tab' => 'in_progress']) }}"
            class="flex items-center gap-2 px-6 py-3 text-sm font-medium border-b-2 transition-colors whitespace-nowrap {{ $tab === 'in_progress' ? 'border-blue-600 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
            <i data-lucide="loader" class="w-4 h-4"></i>
            <span>In Progress</span>
            <span class="inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold leading-none text-white {{ ($stats['in_progress'] ?? 0) > 0 ? 'bg-blue-500' : 'bg-gray-400' }} rounded-full">{{ $stats['in_progress'] ?? 0 }}</span>
        </a>
        <a href="{{ route('transactions.my', ['tab' => 'rejected']) }}"
            class="flex items-center gap-2 px-6 py-3 text-sm font-medium border-b-2 transition-colors whitespace-nowrap {{ $tab === 'rejected' ? 'border-blue-600 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
            <i data-lucide="refresh-cw" class="w-4 h-4"></i>
            <span>Resubmission</span>
            <span class="inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold leading-none text-white {{ ($stats['rejected'] ?? 0) > 0 ? 'bg-red-500' : 'bg-gray-400' }} rounded-full">{{ $stats['rejected'] ?? 0 }}</span>
        </a>
        <a href="{{ route('transactions.my', ['tab' => 'returned']) }}"
            class="flex items-center gap-2 px-6 py-3 text-sm font-medium border-b-2 transition-colors whitespace-nowrap {{ $tab === 'returned' ? 'border-blue-600 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
            <i data-lucide="corner-down-left" class="w-4 h-4"></i>
            <span>Returned</span>
            <span class="inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold leading-none text-white {{ ($stats['returned'] ?? 0) > 0 ? 'bg-orange-500' : 'bg-gray-400' }} rounded-full">{{ $stats['returned'] ?? 0 }}</span>
        </a>
        <a href="{{ route('transactions.my', ['tab' => 'pending_receipt']) }}"
            class="flex items-center gap-2 px-6 py-3 text-sm font-medium border-b-2 transition-colors whitespace-nowrap {{ $tab === 'pending_receipt' ? 'border-blue-600 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
            <i data-lucide="inbox" class="w-4 h-4"></i>
            <span>To Receive</span>
            <span class="inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold leading-none text-white {{ ($stats['pending_receipt'] ?? 0) > 0 ? 'bg-yellow-500' : 'bg-gray-400' }} rounded-full">{{ $stats['pending_receipt'] ?? 0 }}</span>
        </a>
        <a href="{{ route('transactions.my', ['tab' => 'completed']) }}"
            class="flex items-center gap-2 px-6 py-3 text-sm font-medium border-b-2 transition-colors whitespace-nowrap {{ $tab === 'completed' ? 'border-blue-600 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
            <i data-lucide="check-circle" class="w-4 h-4"></i>
            <span>Completed</span>
            <span class="inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold leading-none text-white {{ ($stats['completed'] ?? 0) > 0 ? 'bg-green-500' : 'bg-gray-400' }} rounded-full">{{ $stats['completed'] ?? 0 }}</span>
        </a>
        <a href="{{ route('transactions.my', ['tab' => 'cancelled']) }}"
            class="flex items-center gap-2 px-6 py-3 text-sm font-medium border-b-2 transition-colors whitespace-nowrap {{ $tab === 'cancelled' ? 'border-blue-600 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
            <i data-lucide="x-circle" class="w-4 h-4"></i>
            <span>Cancelled</span>
            <span class="inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold leading-none text-white {{ ($stats['cancelled'] ?? 0) > 0 ? 'bg-red-500' : 'bg-gray-400' }} rounded-full">{{ $stats['cancelled'] ?? 0 }}</span>
        </a>
    </div>
</div>
