<div class="bg-white rounded-lg shadow-md p-6">
    <h3 class="text-lg font-bold text-gray-800 mb-4 flex items-center gap-2">
        <i data-lucide="calendar" class="w-5 h-5 text-dtms-primary"></i>
        Set Custom Time
    </h3>
    <form action="{{ route('admin.time-control.set') }}" method="POST" class="space-y-4">
        @csrf
        <div>
            <label class="block text-sm font-semibold text-gray-700 mb-2">Date</label>
            <input type="date" name="date"
                value="{{ $timeInfo['system_time']->format('Y-m-d') }}"
                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-dtms-primary focus:border-transparent"
                required>
        </div>
        <div>
            <label class="block text-sm font-semibold text-gray-700 mb-2">Time</label>
            <input type="time" name="time"
                value="{{ $timeInfo['system_time']->format('H:i') }}"
                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-dtms-primary focus:border-transparent"
                required>
        </div>
        <button type="submit"
            class="w-full bg-indigo-500 hover:bg-indigo-600 text-white font-bold py-3 px-4 rounded-lg transition-colors duration-200 flex items-center justify-center gap-2">
            <i data-lucide="play" class="w-5 h-5"></i>
            Set Time
        </button>
    </form>
</div>
