@props(['tab', 'stats'])

<div class="border-b border-gray-200">
    <nav class="flex space-x-1 overflow-x-auto" aria-label="Tabs">
        <a href="{{ route('transactions.my', ['tab' => 'all']) }}"
            class="whitespace-nowrap px-4 py-3 text-sm font-medium border-b-2 transition-colors inline-flex items-center gap-2 {{ $tab === 'all' ? 'border-blue-600 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
            All
            <span class="inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold text-white bg-gray-400 rounded-full">{{ $stats['all'] ?? 0 }}</span>
        </a>
        <a href="{{ route('transactions.my', ['tab' => 'in_progress']) }}"
            class="whitespace-nowrap px-4 py-3 text-sm font-medium border-b-2 transition-colors inline-flex items-center gap-2 {{ $tab === 'in_progress' ? 'border-blue-600 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
            In Progress
            <span class="inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold text-white {{ ($stats['in_progress'] ?? 0) > 0 ? 'bg-blue-500' : 'bg-gray-400' }} rounded-full">{{ $stats['in_progress'] ?? 0 }}</span>
        </a>
        <a href="{{ route('transactions.my', ['tab' => 'rejected']) }}"
            class="whitespace-nowrap px-4 py-3 text-sm font-medium border-b-2 transition-colors inline-flex items-center gap-2 {{ $tab === 'rejected' ? 'border-blue-600 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
            Resubmission
            <span class="inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold text-white {{ ($stats['rejected'] ?? 0) > 0 ? 'bg-red-500' : 'bg-gray-400' }} rounded-full">{{ $stats['rejected'] ?? 0 }}</span>
        </a>
        <a href="{{ route('transactions.my', ['tab' => 'pending_receipt']) }}"
            class="whitespace-nowrap px-4 py-3 text-sm font-medium border-b-2 transition-colors inline-flex items-center gap-2 {{ $tab === 'pending_receipt' ? 'border-blue-600 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
            On Receive
            <span class="inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold text-white {{ ($stats['pending_receipt'] ?? 0) > 0 ? 'bg-yellow-500' : 'bg-gray-400' }} rounded-full">{{ $stats['pending_receipt'] ?? 0 }}</span>
        </a>
        <a href="{{ route('transactions.my', ['tab' => 'completed']) }}"
            class="whitespace-nowrap px-4 py-3 text-sm font-medium border-b-2 transition-colors inline-flex items-center gap-2 {{ $tab === 'completed' ? 'border-blue-600 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
            Completed
            <span class="inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold text-white {{ ($stats['completed'] ?? 0) > 0 ? 'bg-green-500' : 'bg-gray-400' }} rounded-full">{{ $stats['completed'] ?? 0 }}</span>
        </a>
        <a href="{{ route('transactions.my', ['tab' => 'cancelled']) }}"
            class="whitespace-nowrap px-4 py-3 text-sm font-medium border-b-2 transition-colors inline-flex items-center gap-2 {{ $tab === 'cancelled' ? 'border-blue-600 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
            Cancelled
            <span class="inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold text-white bg-gray-400 rounded-full">{{ $stats['cancelled'] ?? 0 }}</span>
        </a>
    </nav>
</div>
