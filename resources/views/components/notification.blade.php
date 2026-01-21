<div class="flex justify-end gap-3 z-50">
    <!-- Notification bell -->
    <div class="relative">
        <button id="notification-bell" tabindex="0" class="p-2 rounded-full hover:bg-white/10 text-white transition-colors">
            <div class="relative">
                <i data-lucide="bell" fill="none" class="h-6 w-6 text-white"></i>
                <span id="notification-badge"
                    class="absolute -top-1 -right-1 flex items-center justify-center min-w-[18px] h-[18px] px-1 text-[10px] font-bold text-white bg-red-500 rounded-full hidden"></span>
            </div>
        </button>
        
        <!-- Notification Dropdown -->
        <div id="notification-dropdown" tabindex="0" class="hidden absolute right-0 z-[100] mt-3 w-80 max-h-96 overflow-y-auto bg-white rounded-lg shadow-xl border border-gray-200">
            <div class="p-4 border-b border-gray-200 bg-gray-50">
                <h3 class="font-bold text-lg text-gray-900">Notifications</h3>
                <p class="text-sm text-gray-500">Recent updates</p>
            </div>
            
            <div id="notification-list" class="divide-y divide-gray-200">
                <div class="p-4 text-center text-sm text-gray-400">
                    Loading notifications...
                </div>
            </div>
            
            <div class="p-3 border-t border-gray-200 bg-gray-50 text-center">
                <button id="mark-all-read" class="px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 rounded-md transition-colors">
                    Mark all as read
                </button>
            </div>
        </div>
    </div>
</div>
