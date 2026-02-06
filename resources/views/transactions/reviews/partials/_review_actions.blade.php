{{-- Review Actions Partial --}}
@if ($reviewer->received_status === 'received')
<x-card title="Your Decision">
    {{-- Decision Type Dropdown --}}
    <div class="form-control mb-6">
        <label class="label">
            <span class="label-text font-semibold text-lg">Select Your Decision</span>
        </label>
        <select id="decisionType" class="select select-bordered select-lg">
            <option value="">Choose an action</option>
            <option value="approve">Approve</option>
            @if ($reviewer->transaction->workflow && $reviewer->transaction->workflow->allowsSkipping() && $reviewer->transaction->total_workflow_steps > 2)
                <option value="skip">Skip</option>
            @endif
            <option value="return">Return</option>
        </select>
    </div>

    <div class="space-y-4">
        {{-- Approval Path Actions --}}
        <div id="approveForm" class="decision-form hidden p-4 border-2 border-success rounded-lg bg-success/10">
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
                <div class="form-control mb-4">
                    <label class="label">
                        <span class="label-text font-medium">Action Type <span
                                class="text-error">*</span></span>
                    </label>
                    <select name="approve_type" class="select select-bordered" required id="approve_type">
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
                    <label class="label">
                        <span class="label-text-alt text-gray-500" id="action_description">Choose the action
                            that best describes your decision</span>
                    </label>
                </div>

                {{-- Document Attachments --}}
                <div class="form-control mb-4">
                    <label class="label">
                        <span class="label-text font-medium">Attached Documents</span>
                        <span class="label-text-alt text-gray-500">Select from your department's tags</span>
                    </label>
                    <div class="space-y-2 max-h-48 overflow-y-auto border border-gray-300 rounded-lg p-3">
                        @if($documentTags && $documentTags->count() > 0)
                            @foreach($documentTags as $tag)
                            <label class="flex items-center gap-2 p-2 hover:bg-gray-50 rounded cursor-pointer">
                                <input type="checkbox" name="document_tags[]" value="{{ $tag->id }}" class="checkbox checkbox-sm">
                                <span class="text-sm">{{ $tag->name }}</span>
                            </label>
                            @endforeach
                        @else
                            <p class="text-sm text-gray-500 text-center py-2">No document tags available for your department</p>
                        @endif
                    </div>
                    <label class="label">
                        <span class="label-text-alt text-gray-500">Select all documents attached to this transaction</span>
                    </label>
                </div>

                {{-- Other Documents Field --}}
                <div class="form-control mb-4">
                    <label class="label">
                        <span class="label-text font-medium">Other Documents (if any)</span>
                    </label>
                    <input type="text" name="other_documents" class="input input-bordered"
                        placeholder="Enter other document names, separated by commas">
                    <label class="label">
                        <span class="label-text-alt text-gray-500">Add any additional documents not in the list above</span>
                    </label>
                </div>

                {{-- Remarks Field --}}
                <div class="form-control mb-4">
                    <label class="label">
                        <span class="label-text font-medium">Remarks</span>
                    </label>
                    <textarea name="remarks" class="textarea textarea-bordered" rows="3"
                        placeholder="Add any comments, notes, or recommendations..."></textarea>
                </div>
                <button type="submit"
                    class="w-full px-4 py-2.5 bg-green-600 hover:bg-green-700 text-white font-medium rounded-lg transition-colors duration-200 flex items-center justify-center gap-2">
                    <i data-lucide="check" class="w-4 h-4"></i>
                    Submit Approve
                </button>
            </form>
        </div>

        {{-- Skip Button --}}
        @if ($reviewer->transaction->workflow && $reviewer->transaction->workflow->allowsSkipping() && $reviewer->transaction->total_workflow_steps > 2)
        <div id="skipForm" class="decision-form hidden p-4 border-2 border-purple-500 rounded-lg bg-purple-50">
            <h3 class="text-lg font-semibold text-purple-700 flex items-center gap-2 mb-3">
                <i data-lucide="fast-forward" class="w-5 h-5"></i>
                Skip This Step
            </h3>
            <p class="text-sm text-gray-600 mb-4">
                Skip this review step and move directly to the next department. This requires special authorization.
            </p>
            <form action="{{ route('transactions.reviews.skip', $reviewer) }}" method="POST"
                id="skip-form" onsubmit="return confirm('Are you sure you want to SKIP this review step? This action cannot be undone.')">
                @csrf

                {{-- Skip Category --}}
                <div class="form-control mb-4">
                    <label class="label">
                        <span class="label-text font-medium">Skip Category <span
                                class="text-error">*</span></span>
                    </label>
                    <select name="skip_category" class="select select-bordered select-purple" required>
                        <option value="">Select category...</option>
                        <option value="urgent_priority">Urgent Priority</option>
                        <option value="reviewer_unavailable">Reviewer Unavailable</option>
                        <option value="not_applicable">Not Applicable</option>
                        <option value="emergency_bypass">Emergency Bypass</option>
                        <option value="delegated_authority">Delegated Authority</option>
                        <option value="technical_issue">Technical Issue</option>
                        <option value="pre_approved">Pre-Approved</option>
                        <option value="duplicate_review">Duplicate Review</option>
                        <option value="temporary_skip">Temporary Skip</option>
                        <option value="other">Other</option>
                    </select>
                </div>

                {{-- Skip Reason --}}
                <div class="form-control mb-4">
                    <label class="label">
                        <span class="label-text font-medium">Reason for Skipping <span
                                class="text-error">*</span></span>
                    </label>
                    <textarea name="skip_reason" class="textarea textarea-bordered" rows="3"
                        placeholder="Please provide a detailed explanation for skipping this step..." required></textarea>
                </div>

                <button type="submit"
                    class="w-full px-4 py-2.5 bg-purple-600 hover:bg-purple-700 text-white font-medium rounded-lg transition-colors duration-200 flex items-center justify-center gap-2">
                    <i data-lucide="fast-forward" class="w-4 h-4"></i>
                    Skip This Step
                </button>
            </form>
        </div>
        @endif

        {{-- Unified Return Form --}}
        <div id="returnForm" class="decision-form hidden p-4 border-2 border-warning rounded-lg bg-warning/10">
            <h3 class="text-lg font-semibold text-warning flex items-center gap-2 mb-3">
                <i data-lucide="corner-up-left" class="w-5 h-5"></i>
                Return Transaction
            </h3>
            <p class="text-sm text-gray-600 mb-4">
                Send this transaction back for corrections or further review.
            </p>
            <form id="return-form">
                @csrf

                {{-- Return Type Selection --}}
                <div class="form-control mb-4">
                    <label class="label">
                        <span class="label-text font-medium">Return To <span class="text-error">*</span></span>
                    </label>
                    <div class="space-y-2">
                        @if ($reviewer->transaction->current_workflow_step > 1)
                        <label class="flex items-start gap-3 p-3 border border-gray-300 rounded-lg cursor-pointer hover:bg-gray-50">
                            <input type="radio" name="return_type" value="previous" class="radio radio-warning mt-1">
                            <div>
                                <div class="font-medium">Previous Step</div>
                                <div class="text-xs text-gray-500">Send back to the previous reviewer for corrections</div>
                            </div>
                        </label>
                        @endif
                        <label class="flex items-start gap-3 p-3 border border-gray-300 rounded-lg cursor-pointer hover:bg-gray-50">
                            <input type="radio" name="return_type" value="origin" class="radio radio-warning mt-1">
                            <div>
                                <div class="font-medium">Origin (Submitter)</div>
                                <div class="text-xs text-gray-500">Return to the original submitter for major revisions</div>
                            </div>
                        </label>
                    </div>
                </div>

                {{-- Action Type (for origin return only) --}}
                <div class="form-control mb-4" id="actionTypeField" style="display: none;">
                    <label class="label">
                        <span class="label-text font-medium">Action Type <span class="text-error">*</span></span>
                    </label>
                    <select name="approve_type" class="select select-bordered select-error">
                        <option value="">Select action type...</option>
                        <option value="return_revision">Return for Revision</option>
                        <option value="resubmit">Require Resubmit</option>
                    </select>
                </div>

                {{-- Return/Rejection Reason Category --}}
                <div class="form-control mb-4">
                    <label class="label">
                        <span class="label-text font-medium">Category <span class="text-error">*</span></span>
                    </label>
                    <select name="reason_category" class="select select-bordered select-warning" required>
                        <option value="">Select category...</option>
                        <option value="missing_information">Missing Information</option>
                        <option value="requires_clarification">Requires Clarification</option>
                        <option value="incorrect_documents">Incorrect Documents</option>
                        <option value="needs_correction">Needs Correction</option>
                        <option value="additional_review_needed">Additional Review Needed</option>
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
                <div class="form-control mb-4">
                    <label class="label">
                        <span class="label-text font-medium">Reason for Return <span class="text-error">*</span></span>
                    </label>
                    <textarea name="reason" class="textarea textarea-bordered textarea-warning" rows="3"
                        placeholder="Please provide a detailed explanation for returning this transaction..." required></textarea>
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
                        class="btn btn-success">
                        <i data-lucide="check-circle" class="w-4 h-4 mr-2"></i>
                        Confirm Resubmission Receipt
                    </button>
                    <a href="{{ route('transactions.reviews.index') }}" class="btn btn-outline">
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
                        class="btn btn-success">
                        <i data-lucide="check-circle" class="w-4 h-4 mr-2"></i>
                        Mark as Received
                    </button>
                    <button type="button"
                        onclick="showNotReceivedModalInline('{{ $reviewer->id }}', '{{ $reviewer->transaction->transaction_code }}')"
                        class="btn btn-error">
                        <i data-lucide="x-circle" class="w-4 h-4 mr-2"></i>
                        Mark as Not Received
                    </button>
                    <a href="{{ route('transactions.reviews.index') }}" class="btn btn-outline">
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
