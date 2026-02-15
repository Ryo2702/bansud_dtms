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
    $totalInProgress = \App\Models\Transaction::where('transaction_status', 'in_progress')->count();
    $totalCancelled = \App\Models\Transaction::where('transaction_status', 'cancelled')->count();
    $totalCompleted = \App\Models\Transaction::where('transaction_status', 'completed')->count();
    
    // Reviewer-based statuses (from transaction_reviewers table)
    $totalReturned = \App\Models\TransactionReviewer::where('status', 'returned')->count();
    $totalApproved = \App\Models\TransactionReviewer::where('status', 'approved')->count();
    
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
    
    // Other stats
    $totalArchived = \App\Models\Workflow::where('is_archived', true)->count();
    $totalReviewed = \App\Models\TransactionReviewer::distinct('transaction_id')->count('transaction_id');
@endphp

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    <x-stat-card 
        title="Total Transactions" 
        :value="$totalTransactions" 
        icon="file-text" 
        color="emerald"
        description="Created transactions" 
    />

    <x-stat-card 
        title="Heads / Departments" 
        :value="$totalHeads . '/' . $totalDepartments" 
        icon="building-2" 
        color="violet"
        description="Active heads and departments" 
    />

    <x-stat-card 
        title="Returned" 
        :value="$totalReturned" 
        icon="corner-up-left" 
        color="orange"
        description="Returned transactions" 
    />

    <x-stat-card 
        title="In Progress" 
        :value="$totalInProgress" 
        icon="loader" 
        color="blue"
        description="Currently in progress" 
    />

    <x-stat-card 
        title="Cancelled" 
        :value="$totalCancelled" 
        icon="x-circle" 
        color="red"
        description="Cancelled transactions" 
    />

    <x-stat-card 
        title="Approved" 
        :value="$totalApproved" 
        icon="check-circle" 
        color="green"
        description="Approved transactions" 
    />

    <x-stat-card 
        title="Completed" 
        :value="$totalCompleted" 
        icon="check-check" 
        color="emerald"
        description="Completed transactions" 
    />

    <x-stat-card 
        title="Simple" 
        :value="$totalSimple" 
        icon="circle" 
        color="cyan"
        description="Simple classification" 
    />

    <x-stat-card 
        title="Complex" 
        :value="$totalComplex" 
        icon="circle-dashed" 
        color="amber"
        description="Complex classification" 
    />

    <x-stat-card 
        title="Highly Technical" 
        :value="$totalHighlyTechnical" 
        icon="zap" 
        color="purple"
        description="Highly technical classification" 
    />

    <x-stat-card 
        title="Archived Workflows" 
        :value="$totalArchived" 
        icon="archive" 
        color="gray"
        description="Archived workflows" 
    />

    <x-stat-card 
        title="Reviewed" 
        :value="$totalReviewed" 
        icon="eye" 
        color="indigo"
        description="Total reviewed transactions" 
    />
</div>
