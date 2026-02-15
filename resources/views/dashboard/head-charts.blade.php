{{-- Head Analytics Section --}}
<div class="mb-6">
    <h2 class="text-2xl font-bold text-gray-900 mb-1">My Analytics</h2>
    <p class="text-sm text-gray-500">Your personal performance metrics</p>
</div>

{{-- Head Charts --}}
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    {{-- My Transaction Status --}}
    <div class="bg-white rounded-lg shadow-md overflow-hidden">
        <div class="p-6 border-b border-gray-200">
            <h3 class="text-lg font-semibold text-gray-900">My Transaction Status</h3>
            <p class="text-sm text-gray-500 mt-1">Status breakdown of your transactions</p>
        </div>
        <div class="p-6">
            <canvas id="myTransactionStatusChart" height="120"></canvas>
        </div>
    </div>

    {{-- My Review Activity --}}
    <div class="bg-white rounded-lg shadow-md overflow-hidden">
        <div class="p-6 border-b border-gray-200">
            <h3 class="text-lg font-semibold text-gray-900">My Review Activity</h3>
            <p class="text-sm text-gray-500 mt-1">Your review decisions in the last 30 days</p>
        </div>
        <div class="p-6">
            <canvas id="myReviewActivityChart" height="120"></canvas>
        </div>
    </div>
</div>

{{-- Monthly Trends --}}
<div class="grid grid-cols-1 gap-6 mb-6">
    <div class="bg-white rounded-lg shadow-md overflow-hidden">
        <div class="p-6 border-b border-gray-200">
            <h3 class="text-lg font-semibold text-gray-900">My Transaction Trends</h3>
            <p class="text-sm text-gray-500 mt-1">Your activity over the last 30 days</p>
        </div>
        <div class="p-6">
            <canvas id="myTransactionTrendsChart" height="100"></canvas>
        </div>
    </div>
</div>
