<div class="bg-white rounded-lg shadow-md p-6">
    <h3 class="text-lg font-bold text-gray-800 mb-4 flex items-center gap-2">
        <i data-lucide="timer" class="w-5 h-5 text-dtms-primary"></i>
        Default Grace Period
    </h3>
    <p class="text-gray-600 mb-4 text-sm">
        Set the default grace period before auto-receiving transactions when reviewers don't manually confirm receipt.
    </p>
    <form action="{{ route('admin.time-control.grace-period.update') }}" method="POST" class="space-y-4">
        @csrf
        <div>
            <label class="block text-sm font-semibold text-gray-700 mb-2">Grace Period (minutes)</label>
            <input type="number" name="grace_period_minutes" min="0"
                value="{{ cache('default_grace_period_minutes', $defaultGracePeriod) }}"
                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-dtms-primary focus:border-transparent"
                required>
            <p class="text-xs text-gray-500 mt-1">Default: 60 minutes (1 hour)</p>
        </div>
        <button type="submit"
            class="w-full bg-green-500 hover:bg-green-600 text-white font-bold py-3 px-4 rounded-lg transition-colors duration-200 flex items-center justify-center gap-2">
            <i data-lucide="save" class="w-5 h-5"></i>
            Update Grace Period
        </button>
    </form>

    <div class="mt-4 pt-4 border-t border-gray-200">
        <form action="{{ route('admin.time-control.grace-period.process') }}" method="POST" class="mb-2">
            @csrf
            <button type="submit"
                class="w-full bg-blue-500 hover:bg-blue-600 text-white font-semibold py-2 px-4 rounded-lg transition-colors duration-200 flex items-center justify-center gap-2">
                <i data-lucide="play-circle" class="w-4 h-4"></i>
                Process Expired Grace Periods Now
            </button>
        </form>
        <form action="{{ route('admin.time-control.grace-period.recalculate') }}" method="POST">
            @csrf
            <button type="submit"
                class="w-full bg-purple-500 hover:bg-purple-600 text-white font-semibold py-2 px-4 rounded-lg transition-colors duration-200 flex items-center justify-center gap-2">
                <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                Recalculate Pending Grace Periods
            </button>
        </form>
        <p class="text-xs text-gray-500 mt-2 text-center">Auto-processes every minute</p>
    </div>
</div>
