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
