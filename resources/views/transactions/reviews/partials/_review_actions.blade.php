{{-- Review Actions Partial --}}
@if ($reviewer->received_status === 'received' && $reviewer->status === 'pending')
@php
    $transaction = $reviewer->transaction;
    $workflow = $transaction->workflow;
    $isAtOrigin = false; // Always allow returning to origin even if in the same department
    $isResubmission = in_array($reviewer->return_source ?? '', ['from_later_step', 'from_next_step']);
    
    $availableReviewers = collect();
    
    if ($workflow->allow_return_to_previous || $workflow->allow_return_to_any_previous || $workflow->allow_return_to_specific_step) {
        $query = $reviewer->transaction->reviewers()
            ->where('status', 'approved')
            ->where('department_id', '!=', $reviewer->department_id)
            ->where(function($query) use ($reviewer) {
                $query->where('revision_number', '<', $reviewer->revision_number)
                      ->orWhere(function($q) use ($reviewer) {
                          $q->where('revision_number', '=', $reviewer->revision_number)
                            ->where('created_at', '<', $reviewer->created_at);
                      });
            })
            ->where('id', '!=', $reviewer->id)
            ->with(['reviewer', 'department'])
            ->orderBy('created_at', 'desc');
            
        $allPreviousReviewers = $query->get()->unique('department_id');
        
        if ($workflow->allow_return_to_previous && !$workflow->allow_return_to_any_previous && !$workflow->allow_return_to_specific_step) {
            // Only allow returning to the immediate previous reviewer
            $availableReviewers = $allPreviousReviewers->take(1);
        } else {
            // Allow returning to any previous reviewer
            $availableReviewers = $allPreviousReviewers;
        }
    }
@endphp
<x-card title="Your Decision">
    {{-- Decision Type Dropdown --}}
    <div class="mb-6">
        <label class="block mb-2">
            <span class="text-lg font-semibold">Select Your Decision</span>
        </label>
        <select id="decisionType" class="w-full border rounded-lg px-3 py-2 text-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
            <option value="">Choose an action</option>
            <option value="approve">{{ $isResubmission ? 'Resubmit' : 'Approve' }}</option>
            <option value="return">Return</option>
        </select>
    </div>

    {{-- Approve / Resubmit Form --}}
    <div id="approveForm" class="decision-form hidden">
        @if ($isResubmission)
            {{-- Resubmission via Modal --}}
            <div class="p-4 border-2 {{ $reviewer->selection_type === 'origin' ? 'border-indigo-400' : 'border-purple-400' }} rounded-lg {{ $reviewer->selection_type === 'origin' ? 'bg-indigo-50' : 'bg-purple-50' }}">
                <h3 class="text-lg font-semibold {{ $reviewer->selection_type === 'origin' ? 'text-indigo-700' : 'text-purple-700' }} flex items-center gap-2 mb-3">
                    <i data-lucide="{{ $reviewer->selection_type === 'origin' ? 'refresh-cw' : 'arrow-left-circle' }}" class="w-5 h-5"></i>
                    {{ $reviewer->selection_type === 'origin' ? 'Resubmit to Origin Review' : 'Resubmit to Previous Step Review' }}
                </h3>
                <p class="text-sm text-gray-600 mb-4">
                    {{ $reviewer->selection_type === 'origin' ? 'Submit your corrected transaction back to the review process from the origin.' : 'Submit your corrected transaction back to the reviewer who returned it.' }}
                </p>
                @if ($reviewer->selection_type === 'origin')
                    <button type="button"
                        onclick="openCreatorResubmitModal('{{ $reviewer->transaction->hashId }}', '{{ $reviewer->transaction->transaction_code }}')"
                        class="w-full px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-lg transition-colors duration-200 flex items-center justify-center gap-2">
                        <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                        Resubmit Transaction
                    </button>
                @else
                    <button type="button"
                        onclick="openPreviousResubmitModal('{{ encodeId($reviewer->id) }}', '{{ $reviewer->transaction->transaction_code }}')"
                        class="w-full px-4 py-2.5 bg-purple-600 hover:bg-purple-700 text-white font-medium rounded-lg transition-colors duration-200 flex items-center justify-center gap-2">
                        <i data-lucide="arrow-left-circle" class="w-4 h-4"></i>
                        Resubmit Transaction
                    </button>
                @endif
            </div>
        @else
            {{-- Normal Approval Form --}}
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
                            <option value="review">Review - Checks correctness without assuming liability</option>
                            <option value="validate">Validate - Confirms compliance with rules, plans, or law</option>
                            <option value="approve">Approve - Exercises legal authority (binding signature)</option>
                            <option value="certify">Certify - Attests to a specific fact (funds, delivery, inspection)</option>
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
                    @php
                        $isLastStep = $transaction->current_workflow_step >= $transaction->total_workflow_steps;
                        $buttonText = $isLastStep ? 'Forward Submit' : 'Submit Approve';
                    @endphp
                    <button type="submit"
                        class="w-full px-4 py-2.5 bg-green-600 hover:bg-green-700 text-white font-medium rounded-lg transition-colors duration-200 flex items-center justify-center gap-2">
                        <i data-lucide="check" class="w-4 h-4"></i>
                        {{ $buttonText }}
                    </button>
                </form>
            </div>
        @endif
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

                    <select name="return_target_reviewer_id" class="w-full border rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-yellow-400" required>
                        <option value="">Select where to return...</option>
                        
                        {{-- Return to Origin Option (hidden if already at origin) --}}
                        @if(!$isAtOrigin && $workflow->allow_return_to_originator)
                            <option value="origin" 
                                data-revision="origin"
                                data-department="{{ $reviewer->transaction->originDepartment->name ?? 'Origin Department' }}">
                                Return to Origin - {{ $reviewer->transaction->originDepartment->name ?? 'Origin Department' }}
                            </option>
                        @endif
                        
                        @if($availableReviewers->isNotEmpty())
                            <optgroup label="Previous Reviewers">
                                @foreach($availableReviewers as $targetReviewer)
                                    <option value="{{ $targetReviewer->id }}" 
                                        data-revision="{{ $targetReviewer->revision_number }}"
                                        data-department="{{ $targetReviewer->department->name }}">
                                        {{ $targetReviewer->reviewer->name }} - {{ $targetReviewer->department->name }}
                                    </option>
                                @endforeach
                            </optgroup>
                        @endif
                    </select>
                    <p class="text-sm text-gray-500 mt-2">
                        @if($isAtOrigin && $availableReviewers->isEmpty())
                            No return options available. You are at the origin department.
                        @elseif($availableReviewers->isNotEmpty())
                            Select {{ (!$isAtOrigin && $workflow->allow_return_to_originator) ? 'to return to origin or ' : '' }}a previous reviewer. Current revision: #{{ $reviewer->revision_number }}
                        @elseif(!$isAtOrigin && $workflow->allow_return_to_originator)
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
<x-card>
    <div class="p-6 text-center">
        @if($reviewer->status === 'approved')
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-green-100 mb-4">
                <i data-lucide="check-circle" class="w-8 h-8 text-green-600"></i>
            </div>
            <h3 class="text-lg font-semibold text-gray-900 mb-2">Already Approved</h3>
            <p class="text-gray-600 mb-4">
                You have already approved this transaction. It has been forwarded to the next step in the workflow.
            </p>
            <a href="{{ route('transactions.reviews.index') }}"
                class="inline-flex items-center gap-2 px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
                <i data-lucide="arrow-left" class="w-4 h-4"></i>
                Back to Reviews
            </a>
        @elseif(in_array($reviewer->status, ['returned', 're_submit']))
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-orange-100 mb-4">
                <i data-lucide="clock" class="w-8 h-8 text-orange-600"></i>
            </div>
            <h3 class="text-lg font-semibold text-gray-900 mb-2">Awaiting Resubmission</h3>
            <p class="text-gray-600 mb-4">
                You returned this transaction. It is now waiting for the receiving department to make corrections and resubmit.
            </p>
            <div class="flex flex-col items-center gap-3">
                <span class="inline-flex items-center gap-2 px-4 py-2 text-sm font-semibold rounded-full
                    {{ $reviewer->isReturnToOrigin() ? 'bg-orange-100 text-orange-800' : 'bg-purple-100 text-purple-800' }}">
                    <i data-lucide="{{ $reviewer->isReturnToOrigin() ? 'corner-down-left' : 'arrow-left-circle' }}" class="w-4 h-4"></i>
                    {{ $reviewer->isReturnToOrigin() ? 'Returned to Origin' : 'Returned to Previous Step' }}
                </span>
                @if($reviewer->return_reason)
                    <p class="text-sm text-gray-500 max-w-md">
                        <span class="font-medium">Reason:</span> {{ $reviewer->return_reason }}
                    </p>
                @endif
                <a href="{{ route('transactions.reviews.index', ['tab' => 'returned']) }}"
                    class="inline-flex items-center gap-2 px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50 mt-2">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i>
                    Back to Returned Tab
                </a>
            </div>
        @else
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-yellow-100 mb-4">
                <i data-lucide="package-x" class="w-8 h-8 text-yellow-600"></i>
            </div>
            <h3 class="text-lg font-semibold text-gray-900 mb-2">Transaction Not Yet Received</h3>
            <p class="text-gray-600 mb-4">
                This transaction must be marked as received before you can review and make a decision.
            </p>
            @if (auth()->user()->isHead())
                @php
                    // Distinguish between resubmission SENDER and RECEIVER:
                    // - Sender: person who was asked to fix something (selection_type=origin/previous, return_source=from_later_step/from_next_step)
                    // - Receiver: person who originally returned it and is now getting the corrected version back (return_source=from_originator)
                    $isResubmissionSender = $reviewer->status === 'pending'
                        && in_array($reviewer->selection_type ?? '', ['origin', 'previous'])
                        && in_array($reviewer->return_source ?? '', ['from_later_step', 'from_next_step']);

                    $isResubmissionReceiver = $reviewer->status === 'pending'
                        && $reviewer->return_source === 'from_originator'
                        && $reviewer->revision_number > 1;
                @endphp
                @if($isResubmissionSender)
                    {{-- Resubmission SENDER — needs to resubmit the corrected transaction --}}
                    <p class="text-sm text-gray-500 mb-4">
                        <span class="badge {{ $reviewer->selection_type === 'origin' ? 'badge-info' : 'badge-warning' }} badge-lg gap-2 mb-2">
                            <i data-lucide="{{ $reviewer->selection_type === 'origin' ? 'refresh-cw' : 'arrow-left-circle' }}" class="w-4 h-4"></i>
                            {{ $reviewer->selection_type === 'origin' ? 'Returned to Origin — Resubmission Required' : 'Returned to Previous Step — Resubmission Required' }}
                        </span>
                        <br>
                        {{ $reviewer->selection_type === 'origin' ? 'This transaction was returned to origin for corrections. Please resubmit when ready.' : 'This transaction was returned to your step for corrections. Please resubmit when ready.' }}
                    </p>
                    <div class="flex flex-col sm:flex-row gap-3 justify-center">
                        @if ($reviewer->selection_type === 'origin')
                            <button type="button"
                                onclick="openCreatorResubmitModal('{{ $reviewer->transaction->hashId }}', '{{ $reviewer->transaction->transaction_code }}')"
                                class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-md transition-colors duration-200">
                                <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                                Resubmit Transaction
                            </button>
                        @else
                            <button type="button"
                                onclick="openPreviousResubmitModal('{{ encodeId($reviewer->id) }}', '{{ $reviewer->transaction->transaction_code }}')"
                                class="inline-flex items-center gap-2 px-4 py-2 bg-purple-600 hover:bg-purple-700 text-white rounded-md transition-colors duration-200">
                                <i data-lucide="arrow-left-circle" class="w-4 h-4"></i>
                                Resubmit Transaction
                            </button>
                        @endif
                        <a href="{{ route('transactions.reviews.index') }}"
                            class="inline-flex items-center gap-2 px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
                            <i data-lucide="arrow-left" class="w-4 h-4 mr-2"></i>
                            Back to Reviews
                        </a>
                    </div>
                @elseif($isResubmissionReceiver)
                    {{-- Resubmission RECEIVER — the corrected transaction is back, confirm receipt for re-review --}}
                    <p class="text-sm text-gray-500 mb-4">
                        <span class="badge badge-success badge-lg gap-2 mb-2">
                            <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                            Resubmitted Transaction — Ready for Re-Review
                        </span>
                        <br>
                        This transaction has been corrected and resubmitted. Please confirm receipt to begin your re-review.
                    </p>
                    <div class="flex flex-col sm:flex-row gap-3 justify-center">
                        <x-receive-action-buttons :reviewerId="encodeId($reviewer->id)" :transactionCode="$reviewer->transaction->transaction_code" />
                        <a href="{{ route('transactions.reviews.index') }}"
                            class="inline-flex items-center gap-2 px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
                            <i data-lucide="arrow-left" class="w-4 h-4 mr-2"></i>
                            Back to Reviews
                        </a>
                    </div>
                @else
                    {{-- First-time / fresh receipt --}}
                    <p class="text-sm text-gray-500 mb-4">
                        Please confirm whether you have received this transaction.
                    </p>
                    <div class="flex flex-col sm:flex-row gap-3 justify-center">
                        <x-receive-action-buttons :reviewerId="encodeId($reviewer->id)" :transactionCode="$reviewer->transaction->transaction_code" />
                        <a href="{{ route('transactions.reviews.index') }}"
                            class="inline-flex items-center gap-2 px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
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
        @endif
    </div>
</x-card>
@endif
