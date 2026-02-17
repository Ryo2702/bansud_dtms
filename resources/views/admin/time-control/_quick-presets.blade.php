<div class="bg-white rounded-lg shadow-md p-6">
    <h3 class="text-lg font-bold text-gray-800 mb-4 flex items-center gap-2">
        <i data-lucide="zap" class="w-5 h-5 text-dtms-primary"></i>
        Quick Presets
    </h3>
    <form action="{{ route('admin.time-control.quick-set') }}" method="POST" class="space-y-3">
        @csrf
        <button type="submit" name="preset" value="next_office_day"
            class="w-full bg-blue-500 hover:bg-blue-600 text-white font-semibold py-2 px-4 rounded-lg transition-colors duration-200 flex items-center gap-2">
            <i data-lucide="chevron-right" class="w-4 h-4"></i>
            Next Office Day (9:00 AM)
        </button>
        <button type="submit" name="preset" value="previous_office_day"
            class="w-full bg-blue-500 hover:bg-blue-600 text-white font-semibold py-2 px-4 rounded-lg transition-colors duration-200 flex items-center gap-2">
            <i data-lucide="chevron-left" class="w-4 h-4"></i>
            Previous Office Day (9:00 AM)
        </button>
        <button type="submit" name="preset" value="add_3_office_days"
            class="w-full bg-green-500 hover:bg-green-600 text-white font-semibold py-2 px-4 rounded-lg transition-colors duration-200 flex items-center gap-2">
            <i data-lucide="briefcase" class="w-4 h-4"></i>
            +3 Office Days
        </button>
        <button type="submit" name="preset" value="add_5_office_days"
            class="w-full bg-green-500 hover:bg-green-600 text-white font-semibold py-2 px-4 rounded-lg transition-colors duration-200 flex items-center gap-2">
            <i data-lucide="briefcase" class="w-4 h-4"></i>
            +5 Office Days
        </button>
        <button type="submit" name="preset" value="add_1_week"
            class="w-full bg-purple-500 hover:bg-purple-600 text-white font-semibold py-2 px-4 rounded-lg transition-colors duration-200 flex items-center gap-2">
            <i data-lucide="calendar-plus" class="w-4 h-4"></i>
            +1 Week
        </button>
    </form>
</div>
