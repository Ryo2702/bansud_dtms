<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    <!-- Real Time Card -->
    <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-blue-500">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-bold text-gray-800 flex items-center gap-2">
                <i data-lucide="clock" class="w-5 h-5 text-blue-500"></i>
                Real System Time
            </h3>
        </div>
        <div class="space-y-2">
            <p class="text-2xl font-mono font-bold text-gray-800">
                {{ $timeInfo['real_time']->format('Y-m-d H:i:s') }}
            </p>
            <p class="text-sm text-gray-600">{{ $timeInfo['real_time']->format('l, F j, Y') }}</p>
        </div>
    </div>

    <!-- System Time Card -->
    <div class="bg-white rounded-lg shadow-md p-6 border-l-4 {{ $timeInfo['is_overridden'] ? 'border-orange-500' : 'border-green-500' }}">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-bold text-gray-800 flex items-center gap-2">
                <i data-lucide="calendar-clock" class="w-5 h-5 {{ $timeInfo['is_overridden'] ? 'text-orange-500' : 'text-green-500' }}"></i>
                Current System Time
            </h3>
            @if ($timeInfo['is_overridden'])
                <span class="px-3 py-1 bg-orange-100 text-orange-800 text-xs font-bold rounded-full">OVERRIDDEN</span>
            @else
                <span class="px-3 py-1 bg-green-100 text-green-800 text-xs font-bold rounded-full">REAL TIME</span>
            @endif
        </div>
        <div class="space-y-2">
            <p class="text-2xl font-mono font-bold text-gray-800">
                {{ $timeInfo['system_time']->format('Y-m-d H:i:s') }}
            </p>
            <p class="text-sm text-gray-600">{{ $timeInfo['system_time']->format('l, F j, Y') }}</p>
            @if ($timeInfo['is_overridden'])
                <p class="text-sm text-orange-600 font-semibold mt-2">
                    <i data-lucide="info" class="w-4 h-4 inline"></i>
                    Difference: {{ $timeInfo['difference'] }}
                </p>
            @endif
        </div>
    </div>
</div>
