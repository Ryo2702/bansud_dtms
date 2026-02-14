{{-- Review Actions Partial --}}
@if ($reviewer->received_status === 'received')
<x-card title="Your Decision">
    {{-- Decision Type Dropdown --}}
    <div class="mb-6">
        <label class="block mb-2">
            <span class="text-lg font-semibold">Select Your Decision</span>
        </label>
        <select id="decisionType" class="w-full border rounded-lg px-3 py-2 text-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
            <option value="">Choose an action</option>
            <option value="approve">Approve</option>
            <option value="return">Return</option>
        </select>
    </div>

    {{-- Approve Form --}}
    <div id="approveForm" class="decision-form hidden">
        <div class="p-4 border-2 border-success rounded-lg bg-success/10">
            <h3 class="text-lg font-semibold text-success flex items-center gap-2 mb-3">
                <i data-lucide="check-circle" class="w-5 h-5"></i>
                Approval Path (Forward-Moving Actions)
            </h3>
            <p class="text-sm text-gray-600 mb-4">
                Select the appropriate action to move this transaction forward in the workflow.
            </p>
            <form action="{{ route('transactions.reviews.approve', $reviewer) }}" method="POST"
                id="approve-form">
                @csrf

                {{-- Action Type Selection --}}
                <div class="mb-4">
                    <label class="block mb-2">
                        <span class="font-medium">Action Type <span class="text-red-500">*</span></span>
                    </label>
                    <select name="approve_type" class="w-full border rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-green-500" required id="approve_type">
                        <option value="">Select action type...</option>
                        <option value="review">Review - Checks correctness without assuming liability
                        </option>
                        <option value="validate">Validate - Confirms compliance with rules, plans, or law
                        </option>
                        <option value="approve">Approve - Exercises legal authority (binding signature)
                        </option>
                        <option value="certify">Certify - Attests to a specific fact (funds, delivery,
                            inspection)</option>
                    </select>
                    <p class="text-sm text-gray-500 mt-2" id="action_description">Choose the action that best describes your decision</p>
                </div>

                {{-- Remarks Field --}}
                <div class="mb-4">
                    <label class="block mb-2">
                        <span class="font-medium">Remarks</span>
                    </label>
                    <textarea name="remarks" class="w-full border rounded-md p-2 focus:outline-none focus:ring-2 focus:ring-gray-300" rows="3"
                        placeholder="Add any comments, notes, or recommendations..."></textarea>
                </div>
                <button type="submit"
                    class="w-full px-4 py-2.5 bg-green-600 hover:bg-green-700 text-white font-medium rounded-lg transition-colors duration-200 flex items-center justify-center gap-2">
                    <i data-lucide="check" class="w-4 h-4"></i>
                    Submit Approve
                </button>
            </form>
        </div>
    </div>

    {{-- Unified Return Form --}}
    <div id="returnForm" class="decision-form hidden">
        <div class="p-4 border-2 border-warning rounded-lg bg-warning/10">
            <h3 class="text-lg font-semibold text-warning flex items-center gap-2 mb-3">
                <i data-lucide="corner-up-left" class="w-5 h-5"></i>
                Return Transaction
            </h3>
            <p class="text-sm text-gray-600 mb-4">
                Send this transaction back for corrections or further review.
            </p>
            <form action="{{ route('transactions.reviews.return', $reviewer) }}" method="POST" id="return-form">
                @csrf

                {{-- Return Target Selection (Dropdown) --}}
                <div class="mb-4">
                    <label class="block mb-2">
                        <span class="font-medium">Return To <span class="text-red-500">*</span></span>
                    </label>
                    @php
                        // Get all approved reviewers before current step
                        $availableReviewers = $reviewer->transaction->reviewers()
                            ->where('status', 'approved')
                            ->where('revision_number', '<', $reviewer->revision_number)
                            ->with(['reviewer', 'department'])
                            ->orderBy('created_at', 'desc')
                            ->get();
                    @endphp
                    
                    <select name="return_target_reviewer_id" class="w-full border rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-yellow-400" required>
                        <option value="">Select where to return...</option>
                        
                        {{-- Return to Origin Option --}}
                        <option value="origin" 
                            data-revision="origin"
                            data-department="{{ $reviewer->transaction->originDepartment->name ?? 'Origin Department' }}">
                            Return to Origin - {{ $reviewer->transaction->originDepartment->name ?? 'Origin Department' }}
                        </option>
                        
                        @if($availableReviewers->isNotEmpty())
                            <optgroup label="Previous Reviewers">
                                @foreach($availableReviewers as $targetReviewer)
                                    <option value="{{ $targetReviewer->id }}" 
                                        data-revision="{{ $targetReviewer->revision_number }}"
                                        data-department="{{ $targetReviewer->department->name }}">
                                        {{ $targetReviewer->reviewer->name }} - {{ $targetReviewer->department->name }} 
                                        (Rev. #{{ $targetReviewer->revision_number }})
                                    </option>
                                @endforeach
                            </optgroup>
                        @endif
                    </select>
                    <p class="text-sm text-gray-500 mt-2">
                        @if($availableReviewers->isNotEmpty())
                            Select to return to origin or a previous reviewer. Current revision: #{{ $reviewer->revision_number }}
                        @else
                            Select "Return to Origin" to send this transaction back to the originating department.
                        @endif
                    </p>
                </div>

                {{-- Return/Rejection Reason Category --}}
                <div class="mb-4">
                    <label class="block mb-2">
                        <span class="font-medium">Category <span class="text-red-500">*</span></span>
                    </label>
                    <select name="return_reason_category" class="w-full border rounded-md px-3 py-2 text-yellow-600 focus:outline-none focus:ring-2 focus:ring-yellow-400" required>
                        <option value="">Select category...</option>
                        <option value="incomplete_documents">Incomplete Documents</option>
                        <option value="incorrect_information">Incorrect Information</option>
                        <option value="missing_signatures">Missing Signatures</option>
                        <option value="compliance_issues">Compliance Issues</option>
                        <option value="budget_concerns">Budget Concerns</option>
                        <option value="policy_violation">Policy Violation</option>
                        <option value="technical_errors">Technical Errors</option>
                        <option value="other">Other</option>
                    </select>
                </div>

                {{-- Return Reason --}}
                <div class="mb-4">
                    <label class="block mb-2">
                        <span class="font-medium">Reason for Return</span>
                    </label>
                    <textarea name="return_reason" class="w-full border rounded-md p-2 focus:outline-none focus:ring-2 focus:ring-yellow-400" rows="3"
                        placeholder="Please provide a detailed explanation for returning this transaction..."></textarea>
                </div>

                <button type="submit"
                    class="w-full px-4 py-2.5 bg-yellow-600 hover:bg-yellow-700 text-white font-medium rounded-lg transition-colors duration-200 flex items-center justify-center gap-2">
                    <i data-lucide="corner-up-left" class="w-4 h-4"></i>
                    Return Transaction
                </button>
            </form>
        </div>
    </div>
</x-card>
@else
{{-- Not Received Notice --}}
<x-card>
    <div class="p-6 text-center">
        <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-yellow-100 mb-4">
            <i data-lucide="package-x" class="w-8 h-8 text-yellow-600"></i>
        </div>
        <h3 class="text-lg font-semibold text-gray-900 mb-2">Transaction Not Yet Received</h3>
        <p class="text-gray-600 mb-4">
            This transaction must be marked as received before you can review and make a decision.
        </p>
        @if (auth()->user()->isHead() || auth()->user()->type === 'Staff')
            @if ($reviewer->isResubmissionFromRejection())
                {{-- Resubmit button for direct resubmissions --}}
                @php
                    $receiverName = $reviewer->received_by_name ?? auth()->user()->name;
                    $receiverEmail = $reviewer->received_by_email ?? auth()->user()->email;
                    $receiverType = $reviewer->received_by_type ?? (auth()->user()->isHead() ? 'Head' : 'Staff');
                    $receivedBy = $reviewer->received_by;
                @endphp
                <p class="text-sm text-gray-500 mb-4">
                    This is a resubmission. Please confirm receipt to continue.
                </p>
                <div class="flex flex-col sm:flex-row gap-3 justify-center">
                    <button type="button"
                        onclick="showResubmitModal('{{ $reviewer->id }}', '{{ $reviewer->transaction->transaction_code }}', '{{ $reviewer->iteration_number }}', '{{ $receiverName }}', '{{ $receiverEmail }}', '{{ $receiverType }}', '{{ $receivedBy }}')"
                        class="inline-flex items-center gap-2 px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-md">
                        <i data-lucide="check-circle" class="w-4 h-4 mr-2"></i>
                        Confirm Resubmission Receipt
                    </button>
                    <a href="{{ route('transactions.reviews.index') }}" class="inline-flex items-center gap-2 px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
                        <i data-lucide="arrow-left" class="w-4 h-4 mr-2"></i>
                        Back to Reviews
                    </a>
                </div>
            @else
                {{-- Regular receive/not received buttons --}}
                <p class="text-sm text-gray-500 mb-4">
                    Please confirm whether you have received this transaction.
                </p>
                <div class="flex flex-col sm:flex-row gap-3 justify-center">
                    <button type="button"
                        onclick="showReceiveModalInline('{{ $reviewer->id }}', '{{ $reviewer->transaction->transaction_code }}')"
                        class="inline-flex items-center gap-2 px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-md">
                        <i data-lucide="check-circle" class="w-4 h-4 mr-2"></i>
                        Mark as Received
                    </button>
                    <button type="button"
                        onclick="showNotReceivedModalInline('{{ $reviewer->id }}', '{{ $reviewer->transaction->transaction_code }}')"
                        class="inline-flex items-center gap-2 px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-md">
                        <i data-lucide="x-circle" class="w-4 h-4 mr-2"></i>
                        Mark as Not Received
                    </button>
                    <a href="{{ route('transactions.reviews.index') }}" class="inline-flex items-center gap-2 px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
                        <i data-lucide="arrow-left" class="w-4 h-4 mr-2"></i>
                        Back to Reviews
                    </a>
                </div>
            @endif
        @else
            <p class="text-sm text-gray-500 mb-4">
                Please wait for your department head or staff to mark this transaction as received.
            </p>
            <a href="{{ route('transactions.reviews.index') }}" class="btn btn-outline">
                <i data-lucide="arrow-left" class="w-4 h-4 mr-2"></i>
                Back to Reviews
            </a>
        @endif
    </div>
</x-card>
@endif
