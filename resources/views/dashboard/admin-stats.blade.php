@php
    // Admin Statistics
    $totalUsers = \App\Models\User::whereDoesntHave('roles', function($q) {
        $q->where('name', 'Admin');
    })->count();

    $totalDepartments = \App\Models\Department::where('status', 1)->count();
    $totalHeads = \App\Models\User::whereHas('roles', function($q) {
        $q->where('name', 'Head');
    })->count();
    $totalTransactions = \App\Models\Transaction::count();
    
    // Transaction statuses (from transactions table)
    $totalInProgress = \App\Models\Transaction::where('transaction_status', 'in_progress')
        ->where('current_state', 'not like', 'returned_to_%')
        ->count();
    $totalCancelled = \App\Models\Transaction::where('transaction_status', 'cancelled')->count();
    $totalCompleted = \App\Models\Transaction::where('transaction_status', 'completed')->count();
    
    // Currently returned transactions (active returns only, not historical re-counts)
    $totalReturnedToOrigin = \App\Models\Transaction::where('current_state', 'returned_to_origin')
        ->where('transaction_status', 'in_progress')
        ->count();

    // 'returned_to_previous_step' is the seeded literal; 'returned_to_{dept_slug}' is what the
    // live workflow engine writes — both mean the same thing: returned to a previous step reviewer.
    $totalReturnedToPrevious = \App\Models\Transaction::where(function($q) {
            $q->where('current_state', 'returned_to_previous_step')
              ->orWhere(function($q2) {
                  $q2->where('current_state', 'like', 'returned_to_%')
                     ->whereNotIn('current_state', ['returned_to_origin', 'returned_to_previous_step']);
              });
        })
        ->where('transaction_status', 'in_progress')
        ->count();

    $totalReturnedTransactions = $totalReturnedToOrigin + $totalReturnedToPrevious;
    
    //Level of urgency (from transactions table)
    $totalNormal = \App\Models\Transaction::where('level_of_urgency', 'normal')->count();
    $totalUrgent = \App\Models\Transaction::where('level_of_urgency', 'urgent')->count();
    $totalHighlyUrgent = \App\Models\Transaction::where('level_of_urgency', 'highly_urgent')->count();

    // Reviewer actions (from transaction_reviewers table)
    $totalReviewerPending = \App\Models\TransactionReviewer::where('status', 'pending')->count();
    $totalReviewerApproved = \App\Models\TransactionReviewer::where('status', 'approved')->count();

    // Classifications (from workflows table)
    $totalSimple = \App\Models\Transaction::whereHas('workflow', function($q) {
        $q->where('classification', 'simple');
    })->count();
    $totalComplex = \App\Models\Transaction::whereHas('workflow', function($q) {
        $q->where('classification', 'complex');
    })->count();
    $totalHighlyTechnical = \App\Models\Transaction::whereHas('workflow', function($q) {
        $q->where('classification', 'highly_technical');
    })->count();
@endphp

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    <x-stat-card 
        title="Total Transactions" 
        :value="$totalTransactions" 
        icon="file-text" 
        color="green"
        description="Created transactions" 
    />

    <x-stat-card 
        title="Heads / Departments" 
        :value="$totalHeads . '/' . $totalDepartments" 
        icon="building-2" 
        color="purple"
        description="Active heads and departments" 
    />

    <x-stat-card 
        title="Returned" 
        :value="$totalReturnedTransactions" 
        icon="corner-up-left" 
        color="orange"
        description="returned transactions" 
    />

    <x-stat-card 
        title="Status Overview" 
        :value="$totalInProgress + $totalCancelled + $totalCompleted" 
        icon="activity" 
        color="blue"
        description="In Progress: {{ $totalInProgress }} | Cancelled: {{ $totalCancelled }} | Completed: {{ $totalCompleted }}" 
    />

    <x-stat-card 
        title="Reviewer Actions" 
        :value="$totalReviewerPending + $totalReviewerApproved" 
        icon="user-check" 
        color="teal"
        description="Pending: {{ $totalReviewerPending }} | Approved: {{ $totalReviewerApproved }}" 
    />

    <x-stat-card 
        title="Classifications" 
        :value="$totalSimple + $totalComplex + $totalHighlyTechnical" 
        icon="layers" 
        color="indigo"
        description="Simple: {{ $totalSimple }} | Complex: {{ $totalComplex }} | Technical: {{ $totalHighlyTechnical }}" 
    />

    <x-stat-card 
        title="Urgency Levels" 
        :value="$totalNormal + $totalUrgent + $totalHighlyUrgent" 
        icon="clock" 
        color="yellow"
        description="Normal: {{ $totalNormal }} | Urgent: {{ $totalUrgent }} | Highly Urgent: {{ $totalHighlyUrgent }}" 
    />
</div>
