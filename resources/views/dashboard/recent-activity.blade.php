@php
    $controller = app(\App\Http\Controllers\ProfileController::class);
    $activities = $controller->getRecentActivity();
@endphp

<div class="bg-white rounded-lg shadow-md overflow-hidden">
    <div class="p-6 border-b border-gray-200">
        <h3 class="text-lg font-semibold text-gray-900">Recent Activity</h3>
    </div>
    <div class="p-6">
        @if ($activities->count() > 0)
            <div class="space-y-3 mt-4">
                @foreach ($activities as $activity)
                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg border border-gray-200">
                        <div class="flex items-center gap-3">
                            <div class="w-2 h-2 rounded-full {{ $activity['type'] === 'review_assigned' ? 'bg-blue-500' : 'bg-green-500' }}"></div>
                            <div>
                                <p class="text-sm font-medium text-gray-900">{{ $activity['description'] }}</p>
                                <p class="text-xs text-gray-500">{{ $activity['date']->diffForHumans() }}</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium {{ $activity['status'] === 'pending' ? 'bg-yellow-100 text-yellow-800' : ($activity['status'] === 'approved' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800') }}">
                                {{ ucfirst($activity['status']) }}
                            </span>
                            <a href="{{ $activity['url'] }}" class="inline-flex items-center px-3 py-1 text-xs font-medium text-blue-600 hover:text-blue-800 border border-blue-600 rounded-lg hover:bg-blue-50 transition-colors">View</a>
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
