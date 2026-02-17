<div class="bg-white rounded-lg shadow-md p-6 mb-6">
    <h3 class="text-lg font-bold text-gray-800 mb-4 flex items-center gap-2">
        <i data-lucide="shield-alert" class="w-5 h-5 text-dtms-primary"></i>
        Daily Hour Limit Control
    </h3>
    <p class="text-gray-600 mb-4 text-sm">
        Enable or disable the 9-hour daily limit validation for transaction creation. Useful for testing workflows that exceed the daily limit.
    </p>
    <form action="{{ route('admin.time-control.hour-limit.toggle') }}" method="POST" class="space-y-4">
        @csrf
        <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg border-2 border-gray-200">
            <div>
                <p class="font-semibold text-gray-800">9-Hour Daily Limit Validation</p>
                <p class="text-xs text-gray-500 mt-1">
                    Current Status: 
                    @if(cache('disable_hour_limit', false))
                        <span class="text-red-600 font-bold">DISABLED (Testing Mode)</span>
                    @else
                        <span class="text-green-600 font-bold">ENABLED (Production Mode)</span>
                    @endif
                </p>
            </div>
            <label class="relative inline-flex items-center cursor-pointer">
                <input type="checkbox" name="disable_hour_limit" value="1" 
                    {{ cache('disable_hour_limit', false) ? 'checked' : '' }}
                    class="sr-only peer"
                    onchange="this.form.submit()">
                <div class="w-14 h-7 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-blue-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-0.5 after:left-[4px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-6 after:w-6 after:transition-all peer-checked:bg-red-500"></div>
                <span class="ml-3 text-sm font-medium text-gray-700">
                    {{ cache('disable_hour_limit', false) ? 'Disabled' : 'Enabled' }}
                </span>
            </label>
        </div>
        <div class="bg-yellow-50 border-l-4 border-yellow-400 p-3 rounded">
            <div class="flex items-start gap-2">
                <i data-lucide="info" class="w-4 h-4 text-yellow-600 flex-shrink-0 mt-0.5"></i>
                <p class="text-xs text-yellow-700">
                    When disabled, transactions exceeding 9 hours can be created. Remember to re-enable this after testing.
                </p>
            </div>
        </div>
    </form>
</div>
