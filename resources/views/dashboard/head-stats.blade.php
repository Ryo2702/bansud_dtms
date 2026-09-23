@php
    $user = auth()->user();

    // Get user-specific statistics
    $myTransactions = \App\Models\Transaction::where('created_by', $user->id)->count();

    $inProgressTransactions = \App\Models\Transaction::where('created_by', $user->id)
        ->where('transaction_status', 'in_progress')
        ->where('current_state', 'not like', 'returned_to_%')
        ->count();

    $returnedToOrigin = \App\Models\Transaction::where('created_by', $user->id)
        ->where('current_state', 'returned_to_origin')
        ->where('transaction_status', 'in_progress')
        ->count();

    $returnedToPrevious = \App\Models\Transaction::where('created_by', $user->id)
        ->where(function ($q) {
            $q->where('current_state', 'returned_to_previous_step')
              ->orWhere(function ($q2) {
                  $q2->where('current_state', 'like', 'returned_to_%')
                     ->whereNotIn('current_state', ['returned_to_origin', 'returned_to_previous_step']);
              });
        })
        ->where('transaction_status', 'in_progress')
        ->count();

    $returnedTransactions = $returnedToOrigin + $returnedToPrevious;

    $completedTransactions = \App\Models\Transaction::where('created_by', $user->id)
        ->where('transaction_status', 'completed')
        ->count();

    $cancelledTransactions = \App\Models\Transaction::where('created_by', $user->id)
        ->where('transaction_status', 'cancelled')
        ->count();
@endphp

<div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-stat-card 
        title="Total Transactions" 
        :value="$myTransactions" 
        icon="file-text" 
        color="primary"
        description="Transactions created by you" 
    />

    <x-stat-card 
        title="In Progress" 
        :value="$inProgressTransactions" 
        icon="clock" 
        color="warning"
        description="Currently being processed" 
    />

    <x-stat-card 
        title="Returned" 
        :value="$returnedTransactions" 
        icon="corner-up-left" 
        color="accent"
        description="Returned for revision" 
    />

    <x-stat-card 
        title="Completed" 
        :value="$completedTransactions" 
        icon="check-circle" 
        color="success"
        description="Successfully completed" 
    />

    <x-stat-card 
        title="Cancelled" 
        :value="$cancelledTransactions" 
        icon="x-circle" 
        color="error"
        description="Cancelled transactions" 
    />
</div>
