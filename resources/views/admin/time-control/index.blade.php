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
            <div class="flex items-center gap-4">
                <div class="flex gap-2">
                    @php
                        $dayNames = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
                    @endphp
                    @foreach ($dayNames as $index => $day)
                        <span class="px-3 py-2 rounded-lg text-sm font-semibold {{ in_array($index, $timeInfo['office_days']) ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-400' }}">
                            {{ $day }}
                        </span>
                    @endforeach
                </div>
                <div class="ml-auto">
                    @if ($timeInfo['is_office_day'])
                        <span class="px-3 py-1 bg-green-100 text-green-800 text-sm font-bold rounded-full">
                            <i data-lucide="check" class="w-4 h-4 inline"></i> Office Day
                        </span>
                    @else
                        <span class="px-3 py-1 bg-gray-100 text-gray-600 text-sm font-bold rounded-full">
                            <i data-lucide="x" class="w-4 h-4 inline"></i> Non-Office Day
                        </span>
                    @endif
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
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
</script>
@endpush
