@if ($review->due_date)
    <div class="flex items-center gap-2 {{ $review->isOverdue() ? 'text-error' : (is_today($review->due_date) ? 'text-warning' : '') }}">
        <i data-lucide="calendar" class="w-4 h-4"></i>
        {{ $review->due_date->format('M d, Y') }}
        @if ($review->isOverdue())
            <span class="badge badge-error badge-sm">
                Beyond Time Processing
            </span>
        @elseif(is_today($review->due_date))
            <span class="badge badge-warning badge-sm">
                Today
            </span>
        @endif
    </div>
@else
    <span class="text-gray-400">No deadline</span>
@endif
