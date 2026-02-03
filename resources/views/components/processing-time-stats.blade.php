{{-- Processing Time Statistics Summary Component --}}
@props(['stats' => []])

@php
    $onTimeCount = $stats['on_time'] ?? 0;
    $beyondCount = $stats['beyond_processing'] ?? 0;
    $overdueCount = $stats['overdue'] ?? 0;
    $totalCount = $onTimeCount + $beyondCount + $overdueCount;

    $onTimePercentage = $totalCount > 0 ? round(($onTimeCount / $totalCount) * 100, 1) : 0;
    $beyondPercentage = $totalCount > 0 ? round(($beyondCount / $totalCount) * 100, 1) : 0;
    $overduePercentage = $totalCount > 0 ? round(($overdueCount / $totalCount) * 100, 1) : 0;
@endphp

<div class="bg-white rounded-lg shadow p-6 border border-gray-200">
    <h3 class="text-lg font-semibold mb-4 flex items-center gap-2">
        <i data-lucide="timer" class="w-5 h-5 text-primary"></i>
        Processing Time Performance
    </h3>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
        {{-- On Time --}}
        <div class="bg-green-50 border border-green-200 rounded-lg p-4">
            <div class="flex items-center justify-between mb-2">
                <div class="flex items-center gap-2">
                    <i data-lucide="check-circle" class="w-5 h-5 text-green-600"></i>
                    <span class="text-sm font-medium text-green-900">On Time</span>
                </div>
                <span class="text-xs font-semibold text-green-700 bg-green-100 px-2 py-1 rounded">
                    {{ $onTimePercentage }}%
                </span>
            </div>
            <div class="text-3xl font-bold text-green-700">{{ $onTimeCount }}</div>
            <div class="text-xs text-green-600 mt-1">Processed within expected time</div>
        </div>

        {{-- Beyond Processing --}}
        <div class="bg-orange-50 border border-orange-200 rounded-lg p-4">
            <div class="flex items-center justify-between mb-2">
                <div class="flex items-center gap-2">
                    <i data-lucide="clock" class="w-5 h-5 text-orange-600"></i>
                    <span class="text-sm font-medium text-orange-900">Beyond Processing</span>
                </div>
                <span class="text-xs font-semibold text-orange-700 bg-orange-100 px-2 py-1 rounded">
                    {{ $beyondPercentage }}%
                </span>
            </div>
            <div class="text-3xl font-bold text-orange-700">{{ $beyondCount }}</div>
            <div class="text-xs text-orange-600 mt-1">30 mins - 1 hour over expected time</div>
        </div>

        {{-- Overdue --}}
        <div class="bg-red-50 border border-red-200 rounded-lg p-4">
            <div class="flex items-center justify-between mb-2">
                <div class="flex items-center gap-2">
                    <i data-lucide="alert-circle" class="w-5 h-5 text-red-600"></i>
                    <span class="text-sm font-medium text-red-900">Overdue</span>
                </div>
                <span class="text-xs font-semibold text-red-700 bg-red-100 px-2 py-1 rounded">
                    {{ $overduePercentage }}%
                </span>
            </div>
            <div class="text-3xl font-bold text-red-700">{{ $overdueCount }}</div>
            <div class="text-xs text-red-600 mt-1">More than 1 hour over expected time</div>
        </div>
    </div>

    {{-- Progress Bar --}}
    @if($totalCount > 0)
        <div class="space-y-2">
            <div class="flex justify-between text-xs text-gray-600">
                <span>Processing Time Distribution</span>
                <span>{{ $totalCount }} total reviews</span>
            </div>
            <div class="flex h-4 rounded-full overflow-hidden bg-gray-200">
                @if($onTimePercentage > 0)
                    <div class="bg-green-500" style="width: {{ $onTimePercentage }}%" title="On Time: {{ $onTimePercentage }}%"></div>
                @endif
                @if($beyondPercentage > 0)
                    <div class="bg-orange-500" style="width: {{ $beyondPercentage }}%" title="Beyond Processing: {{ $beyondPercentage }}%"></div>
                @endif
                @if($overduePercentage > 0)
                    <div class="bg-red-500" style="width: {{ $overduePercentage }}%" title="Overdue: {{ $overduePercentage }}%"></div>
                @endif
            </div>
        </div>
    @endif
</div>
