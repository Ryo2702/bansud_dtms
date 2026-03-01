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

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-6 mb-8">
    <x-stat-card 
        title="Total Transactions" 
        :value="$myTransactions" 
        icon="file-text" 
        color="blue"
        description="Transactions created by you" 
    />

    <x-stat-card 
        title="In Progress" 
        :value="$inProgressTransactions" 
        icon="clock" 
        color="amber"
        description="Currently being processed" 
    />

    <x-stat-card 
        title="Returned" 
        :value="$returnedTransactions" 
        icon="corner-up-left" 
        color="orange"
        description="Returned for revision" 
    />

    <x-stat-card 
        title="Completed" 
        :value="$completedTransactions" 
        icon="check-circle" 
        color="green"
        description="Successfully completed" 
    />

    <x-stat-card 
        title="Cancelled" 
        :value="$cancelledTransactions" 
        icon="x-circle" 
        color="red"
        description="Cancelled transactions" 
    />
</div>
