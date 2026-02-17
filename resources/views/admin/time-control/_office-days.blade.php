<div class="bg-white rounded-lg shadow-md p-6 mb-6">
    <h3 class="text-lg font-bold text-gray-800 mb-4 flex items-center gap-2">
        <i data-lucide="calendar-days" class="w-5 h-5 text-dtms-primary"></i>
        Office Days Configuration
    </h3>

    <form action="{{ route('admin.time-control.office-days.update') }}" method="POST">
        @csrf
        <div class="mb-4">
            <p class="text-sm text-gray-600 mb-3">Select which days are considered office days for workflow processing:</p>
            <div class="flex flex-wrap gap-2">
                @php
                    $dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
                    $currentOfficeDays = $timeInfo['office_days'];
                @endphp
                @foreach ($dayNames as $index => $day)
                    <label class="flex items-center px-4 py-3 rounded-lg border-2 cursor-pointer transition-all
                        {{ in_array($index, $currentOfficeDays) ? 'bg-green-100 border-green-500 text-green-800' : 'bg-gray-50 border-gray-200 text-gray-600 hover:bg-gray-100' }}">
                        <input type="checkbox" name="office_days[]" value="{{ $index }}"
                            {{ in_array($index, $currentOfficeDays) ? 'checked' : '' }}
                            class="mr-2 w-4 h-4 text-green-600 border-gray-300 rounded focus:ring-green-500">
                        <span class="font-semibold">{{ $day }}</span>
                    </label>
                @endforeach
            </div>
        </div>

        <div class="flex items-center justify-between pt-4 border-t border-gray-200">
            <div>
                @if ($timeInfo['is_office_day'])
                    <span class="px-3 py-1 bg-green-100 text-green-800 text-sm font-bold rounded-full">
                        <i data-lucide="check" class="w-4 h-4 inline"></i> Today is Office Day
                    </span>
                @else
                    <span class="px-3 py-1 bg-gray-100 text-gray-600 text-sm font-bold rounded-full">
                        <i data-lucide="x" class="w-4 h-4 inline"></i> Today is Non-Office Day
                    </span>
                @endif
            </div>
            <button type="submit"
                class="bg-green-500 hover:bg-green-600 text-white font-bold py-2 px-6 rounded-lg transition-colors duration-200 flex items-center gap-2">
                <i data-lucide="save" class="w-4 h-4"></i>
                Update Office Days
            </button>
        </div>
    </form>
</div>
