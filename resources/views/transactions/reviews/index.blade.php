@extends('layouts.app')

@section('title', 'Reviews')

@section('content')
    <x-container>
        <div class="mb-6">
            <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4">
                <div>
                    <h1 class="text-3xl font-bold">Reviews</h1>
                    <p class="text-gray-600 mt-1">Transactions received for your review</p>
                </div>
                <div class="flex gap-2">
                    <button onclick="manualRefresh()" 
                        class="inline-flex items-center px-3 py-2 border border-gray-300 text-gray-700 text-sm font-medium rounded-lg hover:bg-gray-100">
                        <i data-lucide="refresh-cw" class="w-4 h-4 mr-2"></i>
                        Refresh
                    </button>
                    <a href="{{ route('transactions.list') }}"
                        class="inline-flex items-center px-3 py-2 border border-gray-300 text-gray-700 text-sm font-medium rounded-lg hover:bg-gray-100">
                        <i data-lucide="arrow-left" class="w-4 h-4 mr-2"></i>
                        Back to My Transactions
                    </a>
                </div>
            </div>
        </div>

        {{-- Tabs --}}
        <div class="bg-white rounded-lg shadow mb-6 border border-gray-200">
            <div class="flex border-b border-gray-200">
                <a href="{{ route('transactions.reviews.index', ['tab' => 'pending']) }}"
                    class="flex items-center gap-2 px-6 py-3 text-sm font-medium border-b-2 transition-colors {{ $tab === 'pending' ? 'border-blue-600 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
                    <i data-lucide="inbox" class="w-4 h-4"></i>
                    <span>Pending Reviews</span>
                    <span class="inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold leading-none text-white {{ ($stats['pending'] ?? 0) > 0 ? 'bg-blue-600' : 'bg-gray-400' }} rounded-full">{{ $stats['pending'] ?? 0 }}</span>
                </a>
                <a href="{{ route('transactions.reviews.index', ['tab' => 'resubmission']) }}"
                    class="flex items-center gap-2 px-6 py-3 text-sm font-medium border-b-2 transition-colors {{ $tab === 'resubmission' ? 'border-blue-600 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
                    <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                    <span>Resubmissions</span>
                    <span class="inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold leading-none text-white {{ ($stats['resubmission'] ?? 0) > 0 ? 'bg-orange-600' : 'bg-gray-400' }} rounded-full">{{ $stats['resubmission'] ?? 0 }}</span>
                </a>
                <a href="{{ route('transactions.reviews.index', ['tab' => 'returned']) }}"
                    class="flex items-center gap-2 px-6 py-3 text-sm font-medium border-b-2 transition-colors {{ $tab === 'returned' ? 'border-blue-600 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
                    <i data-lucide="corner-down-left" class="w-4 h-4"></i>
                    <span>Returned</span>
                    <span class="inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold leading-none text-white {{ ($stats['returned'] ?? 0) > 0 ? 'bg-purple-600' : 'bg-gray-400' }} rounded-full">{{ $stats['returned'] ?? 0 }}</span>
                </a>
                <a href="{{ route('transactions.reviews.index', ['tab' => 'all']) }}"
                    class="flex items-center gap-2 px-6 py-3 text-sm font-medium border-b-2 transition-colors {{ $tab === 'all' ? 'border-blue-600 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
                    <i data-lucide="list" class="w-4 h-4"></i>
                    <span>All Reviews</span>
                    <span class="inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold leading-none text-white bg-gray-400 rounded-full">{{ $stats['all'] ?? 0 }}</span>
                </a>
                <a href="{{ route('transactions.reviews.index', ['tab' => 'reviewed']) }}"
                    class="flex items-center gap-2 px-6 py-3 text-sm font-medium border-b-2 transition-colors {{ $tab === 'reviewed' ? 'border-blue-600 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
                    <i data-lucide="check-circle" class="w-4 h-4"></i>
                    <span>Already Reviewed</span>
                    <span class="inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold leading-none text-white {{ ($stats['reviewed'] ?? 0) > 0 ? 'bg-green-500' : 'bg-gray-400' }} rounded-full">{{ $stats['reviewed'] ?? 0 }}</span>
                </a>
            </div>
        </div>

        {{-- Filter Form --}}
        @include('transactions.reviews.partials._filter_form', ['tab' => $tab])

        {{-- Content based on active tab --}}
        @if ($tab === 'pending')
            {{-- Pending Reviews --}}
            <x-card>
                <div class="p-4 border-b">
                    <h2 class="text-lg font-semibold flex items-center gap-2">
                        <i data-lucide="inbox" class="w-5 h-5 text-primary"></i>
                        Transactions Awaiting Your Review
                    </h2>
                    <p class="text-sm text-gray-500 mt-1">These transactions have been sent to your department for review</p>
                </div>

                <x-data-table :headers="[
                    ['label' => 'ID', 'key' => 'id', 'sortable' => true],
                    ['label' => 'TS#', 'key' => 'workflow_id', 'sortable' => true],
                    ['label' => 'Document Tracking Number', 'key' => 'transaction_code', 'sortable' => true],
                    ['label' => 'Transaction Type'],
                    ['label' => 'Requested By'],
                    ['label' => 'Origin Department'],
                    ['label' => 'Current Step'],
                    ['label' => 'Urgency', 'key' => 'urgency', 'sortable' => true],
                    ['label' => 'Date Filed', 'key' => 'created_at', 'sortable' => true],
                    ['label' => 'Process Time'],
                    ['label' => 'Grace Period', 'key' => 'grace_period', 'sortable' => false],
                    ['label' => 'Receiving Status', 'key' => 'received_status', 'sortable' => true],
                    ['label' => 'Review Status', 'key' => 'status', 'sortable' => true],
                    ['label' => 'Actions'],
                ]" variant="default"
                    emptyMessage="All caught up! No pending reviews at the moment." emptyIcon="check-circle">
                    @foreach ($pendingReviews as $review)
                        @include('transactions.reviews.partials._review_row', ['review' => $review])
                    @endforeach
                </x-data-table>

                {{-- Pagination --}}
                <div class="mt-4">
                    {{ $pendingReviews->links() }}
                </div>
            </x-card>

        @elseif($tab === 'resubmission')
            {{-- Resubmission Reviews --}}
            <x-card>
                <div class="p-4 border-b">
                    <h2 class="text-lg font-semibold flex items-center gap-2">
                        <i data-lucide="refresh-cw" class="w-5 h-5 text-orange-600"></i>
                        Resubmitted Transactions
                    </h2>
                    <p class="text-sm text-gray-500 mt-1">Transactions that were returned and have been resubmitted for your review</p>
                </div>

                <x-data-table :headers="[
                    ['label' => 'ID', 'key' => 'id', 'sortable' => true],
                    ['label' => 'TS#', 'key' => 'workflow_id', 'sortable' => true],
                    ['label' => 'Transaction Number', 'key' => 'transaction_code', 'sortable' => true],
                    ['label' => 'Transaction Type'],
                    ['label' => 'Requested By'],
                    ['label' => 'Origin Department'],
                    ['label' => 'Current Step'],
                    ['label' => 'Urgency', 'key' => 'urgency', 'sortable' => true],
                    ['label' => 'Date Filed', 'key' => 'created_at', 'sortable' => true],
                    ['label' => 'Process Time'],
                    ['label' => 'Grace Period', 'key' => 'grace_period', 'sortable' => false],
                    ['label' => 'Receiving Status', 'key' => 'received_status', 'sortable' => true],
                    ['label' => 'Review Status', 'key' => 'status', 'sortable' => true],
                    ['label' => 'Actions'],
                ]" variant="default"
                    emptyMessage="No resubmitted transactions at the moment." emptyIcon="refresh-cw">
                    @foreach ($resubmissionReviews as $review)
                        @include('transactions.reviews.partials._review_row', ['review' => $review])
                    @endforeach
                </x-data-table>

                {{-- Pagination --}}
                <div class="mt-4">
                    {{ $resubmissionReviews->links() }}
                </div>
            </x-card>

        @elseif($tab === 'returned')
            {{-- Returned Transactions --}}
            <x-card>
                <div class="p-4 border-b">
                    <h2 class="text-lg font-semibold flex items-center gap-2">
                        <i data-lucide="corner-down-left" class="w-5 h-5 text-purple-600"></i>
                        Returned Transactions
                    </h2>
                    <p class="text-sm text-gray-500 mt-1">Transactions that have been returned to their origin department</p>
                </div>

                <x-data-table :headers="[
                    ['label' => 'ID', 'key' => 'id', 'sortable' => true],
                    ['label' => 'TS#', 'key' => 'workflow_id', 'sortable' => true],
                    ['label' => 'Document Tracking Number', 'key' => 'transaction_code', 'sortable' => true],
                    ['label' => 'Transaction Type'],
                    ['label' => 'Requested By'],
                    ['label' => 'Origin Department'],
                    ['label' => 'Current Step'],
                    ['label' => 'Urgency', 'key' => 'urgency', 'sortable' => true],
                    ['label' => 'Date Filed', 'key' => 'created_at', 'sortable' => true],
                    ['label' => 'Process Time'],
                    ['label' => 'Grace Period', 'key' => 'grace_period', 'sortable' => false],
                    ['label' => 'Receiving Status', 'key' => 'received_status', 'sortable' => true],
                    ['label' => 'Review Status', 'key' => 'status', 'sortable' => true],
                    ['label' => 'Actions'],
                ]" variant="default"
                    emptyMessage="No returned transactions at the moment." emptyIcon="corner-down-left">
                    @foreach ($returnedReviews as $review)
                        @include('transactions.reviews.partials._review_row', ['review' => $review])
                    @endforeach
                </x-data-table>

                {{-- Pagination --}}
                <div class="mt-4">
                    {{ $returnedReviews->links() }}
                </div>
            </x-card>

        @elseif($tab === 'all')
            {{-- All Reviews --}}
            <x-card>
                <div class="p-4 border-b">
                    <h2 class="text-lg font-semibold flex items-center gap-2">
                        <i data-lucide="list" class="w-5 h-5 text-gray-600"></i>
                        All Reviews
                    </h2>
                    <p class="text-sm text-gray-500 mt-1">Complete list of all transactions assigned to you for review</p>
                </div>

                <x-data-table :headers="[
                    ['label' => 'ID', 'key' => 'id', 'sortable' => true],
                    ['label' => 'TS#', 'key' => 'workflow_id', 'sortable' => true],
                    ['label' => 'Transaction Number', 'key' => 'transaction_code', 'sortable' => true],
                    ['label' => 'Transaction Type'],
                    ['label' => 'Requester'],
                    ['label' => 'Origin Department'],
                    ['label' => 'Current Step'],
                    ['label' => 'Urgency', 'key' => 'urgency', 'sortable' => true],
                    ['label' => 'Date Filed', 'key' => 'created_at', 'sortable' => true],
                    ['label' => 'Process Time'],
                    ['label' => 'Grace Period', 'key' => 'grace_period', 'sortable' => false],
                    ['label' => 'Receiving Status', 'key' => 'received_status', 'sortable' => true],
                    ['label' => 'Review Status', 'key' => 'status', 'sortable' => true],
                    ['label' => 'Actions'],
                ]" variant="default" emptyMessage="No reviews found." emptyIcon="inbox">
                    @foreach ($allReviews as $review)
                        @include('transactions.reviews.partials._review_row', ['review' => $review])
                    @endforeach
                </x-data-table>

                {{-- Pagination --}}
                <div class="mt-4">
                    {{ $allReviews->links() }}
                </div>
            </x-card>

        @elseif($tab === 'reviewed')
            {{-- Already Reviewed --}}
            <x-card>
                <div class="p-4 border-b">
                    <h2 class="text-lg font-semibold flex items-center gap-2">
                        <i data-lucide="check-circle" class="w-5 h-5 text-success"></i>
                        Transactions You've Reviewed
                    </h2>
                    <p class="text-sm text-gray-500 mt-1">History of transactions you have approved or rejected</p>
                </div>

                <x-data-table :headers="[
                    ['label' => 'ID', 'key' => 'id', 'sortable' => true],
                    ['label' => 'TS#', 'key' => 'workflow_id', 'sortable' => true],
                    ['label' => 'Transaction', 'key' => 'transaction_code', 'sortable' => true],
                    ['label' => 'Transaction Type'],
                    ['label' => 'Requested By'],
                    ['label' => 'Origin Department'],
                    ['label' => 'Current Step'],
                    ['label' => 'Urgency', 'key' => 'urgency', 'sortable' => true],
                    ['label' => 'Reviewed At', 'key' => 'reviewed_at', 'sortable' => true],
                    ['label' => 'Process Time'],
                    ['label' => 'Grace Period', 'key' => 'grace_period', 'sortable' => false],
                    ['label' => 'Receiving Status', 'key' => 'received_status', 'sortable' => true],
                    ['label' => 'Review Status', 'key' => 'status', 'sortable' => true],
                    ['label' => 'Actions'],
                ]" variant="default"
                    emptyMessage="You haven't reviewed any transactions yet." emptyIcon="file-text">
                    @foreach ($reviewedByMe as $review)
                        @include('transactions.reviews.partials._reviewed_row', ['review' => $review])
                    @endforeach
                </x-data-table>

                {{-- Pagination --}}
                <div class="mt-4">
                    {{ $reviewedByMe->links() }}
                </div>
            </x-card>
        @endif
    </x-container>

    {{-- Modals --}}
    @include('transactions.reviews.partials._modals')
   

    @push('scripts')
        @vite('resources/js/transactions-list.js')
        @include('transactions.reviews.partials._scripts')

    @endpush
@endsection
