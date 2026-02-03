{{-- Countdown Timer Partial --}}
<div class="col-span-full">
    <dt class="text-sm text-gray-500 mb-2">Time Remaining</dt>
    <dd>
        <div id="countdown-timer" class="p-4 bg-gradient-to-r from-blue-50 to-indigo-50 rounded-lg border-2 border-blue-200">
            <div class="flex items-center justify-between mb-2">
                <span class="text-sm font-semibold text-blue-900">Review Deadline Countdown</span>
                <i data-lucide="timer" class="w-5 h-5 text-blue-600"></i>
            </div>
            <div id="countdown-display" class="grid grid-cols-4 gap-2 text-center">
                <div class="bg-white rounded-lg p-3 shadow">
                    <div id="days" class="text-2xl font-bold text-blue-600">--</div>
                    <div class="text-xs text-gray-600 uppercase">Days</div>
                </div>
                <div class="bg-white rounded-lg p-3 shadow">
                    <div id="hours" class="text-2xl font-bold text-blue-600">--</div>
                    <div class="text-xs text-gray-600 uppercase">Hours</div>
                </div>
                <div class="bg-white rounded-lg p-3 shadow">
                    <div id="minutes" class="text-2xl font-bold text-blue-600">--</div>
                    <div class="text-xs text-gray-600 uppercase">Minutes</div>
                </div>
                <div class="bg-white rounded-lg p-3 shadow">
                    <div id="seconds" class="text-2xl font-bold text-blue-600">--</div>
                    <div class="text-xs text-gray-600 uppercase">Seconds</div>
                </div>
            </div>
            <div id="countdown-message" class="mt-3 text-center text-sm"></div>
        </div>
    </dd>
</div>
