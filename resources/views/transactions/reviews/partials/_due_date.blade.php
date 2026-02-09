@if ($review->due_date)
    <div class="flex items-center gap-2 {{ $review->isProcessingTimeOverdue() ? 'text-error' : (is_today($review->due_date) ? 'text-warning' : '') }}">
        <i data-lucide="calendar" class="w-4 h-4"></i>
        {{ $review->due_date->format('M d, Y') }}
        @if ($review->isProcessingTimeOverdue())
            <span class="inline-flex items-center px-2 py-1 text-xs font-semibold text-red-800 bg-red-100 rounded-full">
                Beyond Time Processing
            </span>
        @elseif(is_today($review->due_date))
            <span class="inline-flex items-center px-2 py-1 text-xs font-semibold text-yellow-800 bg-yellow-100 rounded-full">
                Today
            </span>
        @endif
    </div>
@else
    <span class="text-gray-400">No deadline</span>
@endif
