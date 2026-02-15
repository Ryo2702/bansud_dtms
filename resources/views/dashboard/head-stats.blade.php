@php
    $user = auth()->user();
    
    // Get user-specific statistics
    $myTransactions = \App\Models\Transaction::where('created_by', $user->id)->count();

    $totalReviews = \App\Models\Transaction::whereHas('reviewers', function ($q) use ($user) {
        $q->where('reviewer_id', $user->id);
    })->count();

    $completedTransactions = \App\Models\Transaction::where('created_by', $user->id)
        ->where('transaction_status', 'completed')
        ->count();

    $myRequests = \App\Models\Transaction::where('created_by', $user->id)
        ->count();
@endphp

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    <x-stat-card 
        title="Total Transactions" 
        :value="$myTransactions" 
        icon="file-text" 
        color="blue"
        description="Transactions created by you" 
    />

    <x-stat-card 
        title="Total Reviews" 
        :value="$totalReviews" 
        icon="clock" 
        color="amber"
        description="All reviews assigned to you" 
    />

    <x-stat-card 
        title="Completed" 
        :value="$completedTransactions" 
        icon="check-circle" 
        color="emerald"
        description="Total processed" 
    />

    <x-stat-card 
        title="Total Requests" 
        :value="$myRequests" 
        icon="inbox" 
        color="violet"
        description="Total requests" 
    />
</div>
