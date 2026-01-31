@props([
    'totalLogs' => 0,
    'todayLogs' => 0,
    'weeklyLogs' => 0,
    'topActions' => collect(),
])
@if($topActions->count() > 1)
    <x-card title="Action Breakdown" compact="true" class="mb-6">
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-4">
            @foreach($topActions->take(10) as $actionData)
                <div class="text-center">
                    <x-status-badge
                        :status="$actionData['action']"
                        :variants="[
                            'login' => 'badge-success',
                            'logout' => 'badge-info',
                            'create' => 'badge-primary',
                            'update' => 'badge-warning',
                            'delete' => 'badge-error',
                            'approve' => 'badge-success',
                            'completed' => 'badge-primary',
                            'reject' => 'badge-error',
                            'forward' => 'badge-info',
                            'download' => 'badge-secondary',
                        ]"
                        :labels="[
                            'login' => 'Login',
                            'logout' => 'Logout',
                            'create' => 'Create',
                            'update' => 'Update',
                            'delete' => 'Delete',
                            'approve' => 'Approve',
                            'complete' => 'Completed',
                            'reject' => 'Reject',
                            'forward' => 'Forward',
                            'download' => 'Download',
                        ]"
                        class="mb-1"
                    />
                    <div class="text-sm font-semibold text-gray-900">{{ $actionData['count'] }}</div>
                    <div class="text-xs text-gray-500">
                        {{ round(($actionData['count'] / $totalLogs) * 100, 1) }}%
                    </div>
                </div>
            @endforeach
        </div>
    </x-card>
@endif
