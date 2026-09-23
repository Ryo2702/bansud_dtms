@php
    $controller = app(\App\Http\Controllers\ProfileController::class);
    $activities = $controller->getRecentActivity();
@endphp

<div class="card overflow-hidden">
    <div class="border-b border-gray-200 p-4 sm:p-5">
        <h3 class="text-lg font-semibold text-gray-900">Recent Activity</h3>
    </div>
    <div class="p-4 sm:p-5">
        @if ($activities->count() > 0)
            <div class="space-y-3 mt-4">
                @foreach ($activities as $activity)
                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg border border-gray-200">
                        <div class="flex items-center gap-3">
                            <div class="h-2 w-2 rounded-full {{ $activity['type'] === 'review_assigned' ? 'bg-dtms-primary' : 'bg-dtms-success' }}"></div>
                            <div>
                                <p class="text-sm font-medium text-gray-900">{{ $activity['description'] }}</p>
                                <p class="text-xs text-gray-500">{{ $activity['date']->diffForHumans() }}</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="badge badge-sm {{ $activity['status'] === 'pending' ? 'badge-warning' : ($activity['status'] === 'approved' ? 'badge-success' : 'badge-error') }}">
                                {{ ucfirst($activity['status']) }}
                            </span>
                            <a href="{{ $activity['url'] }}" class="btn btn-sm btn-ghost">View</a>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="text-center py-8 text-gray-500">
                <i data-lucide="inbox" class="w-12 h-12 mx-auto mb-2 opacity-50"></i>
                <p>No recent activity</p>
            </div>
        @endif
    </div>
</div>
