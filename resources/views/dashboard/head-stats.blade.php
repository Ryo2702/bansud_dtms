@php
    $user = auth()->user();
    
    // Get user-specific statistics
    $myTransactions = \App\Models\Transaction::where('created_by', $user->id)->count();

    $pendingTransactions = \App\Models\TransactionReviewer::where('reviewer_id', $user->id)
        ->where('status', 'pending')
        ->count();

    $alreadyReviewed = \App\Models\TransactionReviewer::where('reviewer_id', $user->id)
        ->where('status', 'approved')
        ->distinct('transaction_id')
        ->count('transaction_id');

    $completedTransactions = \App\Models\Transaction::where('created_by', $user->id)
        ->where('transaction_status', 'completed')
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
        title="Total Pending" 
        :value="$pendingTransactions" 
        icon="clock" 
        color="amber"
        description="Awaiting your review" 
    />

    <x-stat-card 
        title="Completed" 
        :value="$completedTransactions" 
        icon="check-circle" 
        color="green"
        description="Total processed" 
    />

    <x-stat-card 
        title="Reviewed" 
        :value="$alreadyReviewed" 
        icon="check-square" 
        color="purple"
        description="Reviews you have approved" 
    />
</div>
