@extends('layouts.app')

@section('content')
    <div class="container mx-auto px-4 py-6">
        <!-- Header -->
        <div class="mb-6">
            <h1 class="text-3xl font-bold text-gray-800 flex items-center gap-3">
                <i data-lucide="clock" class="w-8 h-8 text-dtms-primary"></i>
                Time Control Panel
            </h1>
            <p class="text-gray-600 mt-2">Manipulate system time for testing transactions and workflows</p>
        </div>

        <!-- Alert Messages -->
        @if (session('success'))
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-6 flex items-center gap-3">
                <i data-lucide="check-circle" class="w-5 h-5"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if (session('error'))
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-6 flex items-center gap-3">
                <i data-lucide="alert-circle" class="w-5 h-5"></i>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        <!-- Current Time Status -->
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

        <!-- Office Days Info -->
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

        <!-- Custom Non-Working Days Calendar -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-6">
            <h3 class="text-lg font-bold text-gray-800 mb-4 flex items-center gap-2">
                <i data-lucide="calendar-x" class="w-5 h-5 text-dtms-primary"></i>
                Custom Non-Working Days Calendar
            </h3>
            <p class="text-sm text-gray-600 mb-4">
                Mark specific dates as non-working days (holidays, special events, etc.). These dates will be excluded from office day calculations.
            </p>

            <!-- Month Navigation -->
            <div class="flex items-center justify-between mb-4">
                <button type="button" id="prevMonth" class="px-4 py-2 bg-gray-200 hover:bg-gray-300 rounded-lg font-semibold transition-colors duration-200 flex items-center gap-2">
                    <i data-lucide="chevron-left" class="w-4 h-4"></i>
                    Previous
                </button>
                <div class="text-center">
                    <h4 id="currentMonthYear" class="text-xl font-bold text-gray-800"></h4>
                </div>
                <button type="button" id="nextMonth" class="px-4 py-2 bg-gray-200 hover:bg-gray-300 rounded-lg font-semibold transition-colors duration-200 flex items-center gap-2">
                    Next
                    <i data-lucide="chevron-right" class="w-4 h-4"></i>
                </button>
            </div>

            <!-- Calendar Grid -->
            <div class="border border-gray-200 rounded-lg overflow-hidden">
                <div class="grid grid-cols-7 bg-gray-100">
                    <div class="p-3 text-center font-bold text-gray-700 border-r border-gray-200">Sun</div>
                    <div class="p-3 text-center font-bold text-gray-700 border-r border-gray-200">Mon</div>
                    <div class="p-3 text-center font-bold text-gray-700 border-r border-gray-200">Tue</div>
                    <div class="p-3 text-center font-bold text-gray-700 border-r border-gray-200">Wed</div>
                    <div class="p-3 text-center font-bold text-gray-700 border-r border-gray-200">Thu</div>
                    <div class="p-3 text-center font-bold text-gray-700 border-r border-gray-200">Fri</div>
                    <div class="p-3 text-center font-bold text-gray-700">Sat</div>
                </div>
                <div id="calendarDays" class="grid grid-cols-7 bg-white">
                    <!-- Calendar days will be generated by JavaScript -->
                </div>
            </div>

            <!-- Legend -->
            <div class="flex flex-wrap gap-4 mt-4 text-sm">
                <div class="flex items-center gap-2">
                    <div class="w-4 h-4 bg-blue-100 border-2 border-blue-500 rounded"></div>
                    <span class="text-gray-600">Today</span>
                </div>
                <div class="flex items-center gap-2">
                    <div class="w-4 h-4 bg-red-100 border-2 border-red-500 rounded"></div>
                    <span class="text-gray-600">Custom Non-Working Day</span>
                </div>
                <div class="flex items-center gap-2">
                    <div class="w-4 h-4 bg-gray-100 rounded"></div>
                    <span class="text-gray-600">Regular Non-Office Day (Weekend)</span>
                </div>
                <div class="flex items-center gap-2">
                    <div class="w-4 h-4 bg-white border border-gray-300 rounded"></div>
                    <span class="text-gray-600">Office Day</span>
                </div>
            </div>
        </div>

        <!-- Daily Hour Limit Control -->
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

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Grace Period Configuration -->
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

            <!-- Set Custom Time -->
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

            <!-- Quick Presets -->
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

            <!-- Advance Time -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <h3 class="text-lg font-bold text-gray-800 mb-4 flex items-center gap-2">
                    <i data-lucide="fast-forward" class="w-5 h-5 text-dtms-primary"></i>
                    Advance Time
                </h3>
                <form action="{{ route('admin.time-control.advance') }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Amount</label>
                        <input type="number" name="amount" min="1" value="1"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-dtms-primary focus:border-transparent"
                            required>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Unit</label>
                        <select name="unit"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-dtms-primary focus:border-transparent"
                            required>
                            <option value="minutes">Minutes</option>
                            <option value="hours">Hours</option>
                            <option value="days" selected>Days</option>
                            <option value="weeks">Weeks</option>
                        </select>
                    </div>
                    <button type="submit"
                        class="w-full bg-indigo-500 hover:bg-indigo-600 text-white font-bold py-3 px-4 rounded-lg transition-colors duration-200 flex items-center justify-center gap-2">
                        <i data-lucide="skip-forward" class="w-5 h-5"></i>
                        Advance Time
                    </button>
                </form>
            </div>

            <!-- Reset Time -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <h3 class="text-lg font-bold text-gray-800 mb-4 flex items-center gap-2">
                    <i data-lucide="rotate-ccw" class="w-5 h-5 text-dtms-primary"></i>
                    Reset Time
                </h3>
                <p class="text-gray-600 mb-4">Clear the time override and return to real system time.</p>
                <form action="{{ route('admin.time-control.clear') }}" method="POST">
                    @csrf
                    <button type="submit"
                        class="w-full bg-red-500 hover:bg-red-600 text-white font-bold py-3 px-4 rounded-lg transition-colors duration-200 flex items-center justify-center gap-2"
                        onclick="return confirm('Are you sure you want to reset to real time?')">
                        <i data-lucide="refresh-cw" class="w-5 h-5"></i>
                        Reset to Real Time
                    </button>
                </form>
            </div>
        </div>

        <!-- Warning Notice -->
        <div class="bg-yellow-50 border-l-4 border-yellow-400 p-6 mt-6 rounded-lg">
            <div class="flex items-start gap-3">
                <i data-lucide="alert-triangle" class="w-6 h-6 text-yellow-600 flex-shrink-0 mt-1"></i>
                <div>
                    <h4 class="font-bold text-yellow-800 mb-2">Testing Mode Only</h4>
                    <p class="text-yellow-700 text-sm">
                        This time control module is designed for testing purposes only. It manipulates the system time
                        for transaction testing and workflow validation. All time-dependent operations in the system will
                        use the overridden time when set. Remember to reset to real time after testing.
                    </p>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    // Initialize Lucide icons
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }

    // Auto-refresh time display every minute
    setInterval(() => {
        location.reload();
    }, 60000);

    // Office days checkbox styling update
    document.addEventListener('DOMContentLoaded', function() {
        const checkboxes = document.querySelectorAll('input[name="office_days[]"]');
        checkboxes.forEach(checkbox => {
            checkbox.addEventListener('change', function() {
                const label = this.closest('label');
                if (this.checked) {
                    label.classList.remove('bg-gray-50', 'border-gray-200', 'text-gray-600', 'hover:bg-gray-100');
                    label.classList.add('bg-green-100', 'border-green-500', 'text-green-800');
                } else {
                    label.classList.remove('bg-green-100', 'border-green-500', 'text-green-800');
                    label.classList.add('bg-gray-50', 'border-gray-200', 'text-gray-600', 'hover:bg-gray-100');
                }
            });
        });

        // Calendar functionality
        initializeCalendar();
    });

    // Calendar state
    let currentCalendarYear = {{ $currentYear }};
    let currentCalendarMonth = {{ $currentMonth }};
    let customNonWorkingDays = @json($customNonWorkingDays);
    const officeDays = @json($timeInfo['office_days']);
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

    function initializeCalendar() {
        renderCalendar();
        
        document.getElementById('prevMonth').addEventListener('click', () => {
            currentCalendarMonth--;
            if (currentCalendarMonth < 1) {
                currentCalendarMonth = 12;
                currentCalendarYear--;
            }
            loadCustomDaysAndRender();
        });

        document.getElementById('nextMonth').addEventListener('click', () => {
            currentCalendarMonth++;
            if (currentCalendarMonth > 12) {
                currentCalendarMonth = 1;
                currentCalendarYear++;
            }
            loadCustomDaysAndRender();
        });
    }

    async function loadCustomDaysAndRender() {
        try {
            const response = await fetch(`{{ route('admin.time-control.custom-days.get') }}?year=${currentCalendarYear}&month=${currentCalendarMonth}`);
            const data = await response.json();
            if (data.success) {
                customNonWorkingDays = data.customDays;
                renderCalendar();
            }
        } catch (error) {
            console.error('Failed to load custom days:', error);
            renderCalendar();
        }
    }

    function renderCalendar() {
        const monthNames = ['January', 'February', 'March', 'April', 'May', 'June', 
                           'July', 'August', 'September', 'October', 'November', 'December'];
        
        document.getElementById('currentMonthYear').textContent = 
            `${monthNames[currentCalendarMonth - 1]} ${currentCalendarYear}`;

        const firstDay = new Date(currentCalendarYear, currentCalendarMonth - 1, 1);
        const lastDay = new Date(currentCalendarYear, currentCalendarMonth, 0);
        const daysInMonth = lastDay.getDate();
        const startingDayOfWeek = firstDay.getDay();

        const today = new Date();
        const todayString = `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, '0')}-${String(today.getDate()).padStart(2, '0')}`;

        let calendarHTML = '';

        // Empty cells before first day
        for (let i = 0; i < startingDayOfWeek; i++) {
            calendarHTML += '<div class="p-4 border-r border-b border-gray-200 bg-gray-50"></div>';
        }

        // Days of the month
        for (let day = 1; day <= daysInMonth; day++) {
            const dateString = `${currentCalendarYear}-${String(currentCalendarMonth).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
            const dayOfWeek = new Date(currentCalendarYear, currentCalendarMonth - 1, day).getDay();
            
            const isToday = dateString === todayString;
            const isCustomNonWorking = customNonWorkingDays.includes(dateString);
            const isOfficeDay = officeDays.includes(dayOfWeek);
            
            let classes = 'p-4 border-r border-b border-gray-200 text-center cursor-pointer hover:bg-gray-50 transition-colors duration-200';
            let dayClasses = 'inline-flex items-center justify-center w-10 h-10 rounded-full font-semibold';
            
            if (isCustomNonWorking) {
                dayClasses += ' bg-red-100 border-2 border-red-500 text-red-800';
            } else if (isToday) {
                dayClasses += ' bg-blue-100 border-2 border-blue-500 text-blue-800';
            } else if (!isOfficeDay) {
                dayClasses += ' bg-gray-100 text-gray-500';
            } else {
                dayClasses += ' bg-white border border-gray-300 text-gray-800 hover:border-gray-400';
            }

            calendarHTML += `
                <div class="${classes}" onclick="toggleDay('${dateString}')">
                    <div class="${dayClasses}">
                        ${day}
                    </div>
                </div>
            `;
        }

        // Fill remaining cells
        const totalCells = startingDayOfWeek + daysInMonth;
        const remainingCells = totalCells % 7 === 0 ? 0 : 7 - (totalCells % 7);
        for (let i = 0; i < remainingCells; i++) {
            calendarHTML += '<div class="p-4 border-r border-b border-gray-200 bg-gray-50"></div>';
        }

        document.getElementById('calendarDays').innerHTML = calendarHTML;
        
        // Reinitialize Lucide icons
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    }

    async function toggleDay(dateString) {
        const date = new Date(dateString);
        const formattedDate = date.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
        
        let description = null;
        if (!customNonWorkingDays.includes(dateString)) {
            description = prompt(`Mark ${formattedDate} as non-working day.\n\nReason (optional):`);
            if (description === null) return; // User cancelled
        } else {
            if (!confirm(`Remove ${formattedDate} from non-working days?`)) {
                return;
            }
        }

        try {
            const response = await fetch('{{ route('admin.time-control.custom-days.toggle') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    date: dateString,
                    description: description
                })
            });

            const data = await response.json();
            
            if (data.success) {
                if (data.added) {
                    customNonWorkingDays.push(dateString);
                } else {
                    customNonWorkingDays = customNonWorkingDays.filter(d => d !== dateString);
                }
                renderCalendar();
                
                // Show success message
                showNotification(data.message, 'success');
            } else {
                showNotification(data.message || 'Failed to update', 'error');
            }
        } catch (error) {
            console.error('Error toggling day:', error);
            showNotification('Failed to update: ' + error.message, 'error');
        }
    }

    function showNotification(message, type) {
        const bgColor = type === 'success' ? 'bg-green-500' : 'bg-red-500';
        const notification = document.createElement('div');
        notification.className = `fixed top-4 right-4 ${bgColor} text-white px-6 py-3 rounded-lg shadow-lg z-50 flex items-center gap-2`;
        notification.innerHTML = `
            <i data-lucide="${type === 'success' ? 'check-circle' : 'alert-circle'}" class="w-5 h-5"></i>
            <span>${message}</span>
        `;
        document.body.appendChild(notification);
        
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
        
        setTimeout(() => {
            notification.remove();
        }, 3000);
    }
</script>
@endpush
