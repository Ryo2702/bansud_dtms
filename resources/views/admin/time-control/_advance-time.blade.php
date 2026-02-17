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
