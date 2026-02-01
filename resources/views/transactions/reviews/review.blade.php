@extends('layouts.app')

@section('title', 'Review Transaction')

@section('content')
    <x-container>
        {{-- Breadcrumb --}}
        <div class="mb-6">
            <div class="flex items-center gap-2 text-sm text-gray-500 mb-2">
                <a href="{{ route('transactions.reviews.index') }}" class="hover:text-primary">My Reviews</a>
                <i data-lucide="chevron-right" class="w-4 h-4"></i>
                <span>Review Transaction</span>
            </div>
            <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4">
                <div>
                    <h1 class="text-3xl font-bold">Review Transaction</h1>
                    <p class="text-gray-600 mt-1">{{ $reviewer->transaction->transaction_code }}</p>
                </div>
                <div class="flex gap-2">
                    <a href="{{ route('transactions.reviews.index') }}" class="btn btn-outline btn-primary">
                        <i data-lucide="arrow-left" class="w-4 h-4 mr-2"></i>
                        Back to Reviews
                    </a>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {{-- Main Content --}}
            <div class="lg:col-span-2 space-y-6">
                {{-- Transaction Summary --}}
                <x-card title="Transaction Details">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <dt class="text-sm text-gray-500">Transaction Code</dt>
                            <dd class="font-mono font-bold text-primary text-lg">
                                {{ $reviewer->transaction->transaction_code }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500">Workflow</dt>
                            <dd class="font-medium">{{ $reviewer->transaction->workflow->transaction_name ?? ($reviewer->transaction->transactionType->name ?? 'N/A') }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500">Submitted By</dt>
                            <dd class="flex items-center gap-2 mt-1">
                                <div class="avatar">
                                    <div class="w-8 rounded-full">
                                        <img src="https://ui-avatars.com/api/?name={{ urlencode($reviewer->transaction->creator->full_name ?? $reviewer->transaction->creator->name ?? 'Unknown') }}&background=random"
                                            alt="" />
                                    </div>
                                </div>
                                <div>
                                    <div class="font-medium">{{ $reviewer->transaction->creator->full_name ?? $reviewer->transaction->creator->name ?? 'Unknown' }}</div>
                                    <div class="text-xs text-gray-500">{{ $reviewer->transaction->department->name ?? '' }}
                                    </div>
                                </div>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500">Requested By</dt>
                            <dd class="flex items-center gap-2 mt-1">
                                <div>
                                    @if ($reviewer->transaction->requested_by_staff_id && $reviewer->transaction->requestedByStaff)
                                        <div class="font-medium">{{ $reviewer->transaction->requestedByStaff->full_name }}</div>
                                        <div class="text-xs text-gray-500">{{ $reviewer->transaction->requestedByStaff->position ?? $reviewer->transaction->requestedByStaff->role ?? 'Staff' }}</div>
                                    @elseif ($reviewer->transaction->requester)
                                        <div class="font-medium">{{ $reviewer->transaction->requester->full_name ?? $reviewer->transaction->requester->name ?? 'N/A' }}</div>
                                        @if ($reviewer->transaction->requester->department)
                                            <div class="text-xs text-gray-500">{{ $reviewer->transaction->requester->department->name }}</div>
                                        @endif
                                    @elseif ($reviewer->transaction->creator)
                                        <div class="font-medium">{{ $reviewer->transaction->creator->full_name ?? $reviewer->transaction->creator->name ?? 'N/A' }}</div>
                                        <div class="text-xs text-gray-500">(Creator)</div>
                                    @else
                                        <div class="font-medium text-gray-400">N/A</div>
                                    @endif
                                </div>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500">Origin Department</dt>
                            <dd class="font-medium">{{ $reviewer->transaction->originDepartment->name ?? 'N/A' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500">Level of Urgency</dt>
                            <dd>
                                <x-status-badge :status="$reviewer->transaction->level_of_urgency" :labels="[
                                    'normal' => 'Normal',
                                    'urgent' => 'Urgent',
                                    'highly_urgent' => 'Highly Urgent',
                                ]" :variants="[
                                    'normal' => 'badge-ghost',
                                    'urgent' => 'badge-warning',
                                    'highly_urgent' => 'badge-error',
                                ]" />
                            </dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500">Current Step</dt>
                            <dd class="font-medium">{{ $reviewer->transaction->current_workflow_step }} /
                                {{ $reviewer->transaction->total_workflow_steps }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500">Current State</dt>
                            <dd class="font-medium capitalize">
                                {{ str_replace('_', ' ', $reviewer->transaction->current_state ?? 'N/A') }}</dd>
                        </div>
                        @if ($reviewer->due_date)
                            <div>
                                <dt class="text-sm text-gray-500">Due Date & Time</dt>
                                <dd class="space-y-1">
                                    <div class="font-medium text-sm">{{ $reviewer->due_date->format('M d, Y h:i A') }}</div>
                                    <div>
                                        @if ($reviewer->isOverdue())
                                            <span class="badge badge-error gap-1">
                                                <i data-lucide="alert-circle" class="w-3 h-3"></i>
                                                <span class="font-semibold">Overdue by {{ $reviewer->due_date->diffForHumans(null, true) }}</span>
                                            </span>
                                        @else
                                            <span class="badge badge-info gap-1">
                                                <i data-lucide="clock" class="w-3 h-3"></i>
                                                <span class="font-semibold" id="countdown">{{ $reviewer->due_date->diffForHumans() }}</span>
                                            </span>
                                        @endif
                                    </div>
                                </dd>
                            </div>
                        @endif
                        @php
                            // Get current department's process time from workflow progress
                            $currentStep = collect($workflowProgress['steps'] ?? [])->firstWhere('status', 'current');
                            $processTimeValue = $currentStep['process_time_value'] ?? null;
                            $processTimeUnit = $currentStep['process_time_unit'] ?? null;

                            if ($processTimeValue && $processTimeUnit && $reviewer->created_at) {
                                // Calculate deadline based on process time
                                $deadline = clone $reviewer->created_at;
                                switch($processTimeUnit) {
                                    case 'minutes':
                                        $deadline->addMinutes($processTimeValue);
                                        break;
                                    case 'hours':
                                        $deadline->addHours($processTimeValue);
                                        break;
                                    case 'days':
                                        $deadline->addDays($processTimeValue);
                                        break;
                                    case 'weeks':
                                        $deadline->addWeeks($processTimeValue);
                                        break;
                                }
                                $isProcessOverdue = now()->greaterThan($deadline);
                            }
                        @endphp
                        @if (isset($deadline))
                            <div>
                                <dt class="text-sm text-gray-500">Department Processing Time</dt>
                                <dd class="space-y-1">
                                    <div class="font-medium text-sm">{{ $deadline->format('M d, Y h:i A') }}</div>
                                    <div class="text-xs text-gray-500 mb-1">Allocated: {{ $processTimeValue }} {{ $processTimeUnit }}</div>
                                    <div>
                                        @if ($isProcessOverdue)
                                            <span class="badge badge-error gap-1">
                                                <i data-lucide="alert-triangle" class="w-3 h-3"></i>
                                                <span class="font-semibold">Processing time exceeded by {{ $deadline->diffForHumans(null, true) }}</span>
                                            </span>
                                        @else
                                            <span class="badge badge-success gap-1">
                                                <i data-lucide="timer" class="w-3 h-3"></i>
                                                <span class="font-semibold" id="process-countdown">{{ $deadline->diffForHumans() }}</span>
                                            </span>
                                        @endif
                                    </div>
                                </dd>
                            </div>
                        @endif
                    </div>

                    {{-- Document Tags --}}
                    @if ($reviewer->transaction->workflow && $reviewer->transaction->workflow->documentTags->count() > 0)
                        <div class="mt-4 pt-4 border-t">
                            <dt class="text-sm text-gray-500 mb-2">Required Document Tags</dt>
                            <dd class="flex flex-wrap gap-2">
                                @foreach ($reviewer->transaction->workflow->documentTags as $tag)
                                    <span class="badge badge-success bg-success text-white gap-1">
                                        <i data-lucide="tag" class="w-3 h-3"></i>
                                        {{ $tag->name }}
                                        @if ($tag->pivot->is_required)
                                            <span class="text-xs">*</span>
                                        @endif
                                    </span>
                                @endforeach
                            </dd>
                        </div>
                    @endif

                    {{-- Custom Document Tags --}}
                    @if (
                        $reviewer->transaction->custom_document_tags &&
                            is_array($reviewer->transaction->custom_document_tags) &&
                            count($reviewer->transaction->custom_document_tags) > 0)
                        <div class="mt-4 pt-4 border-t">
                            <dt class="text-sm text-gray-500 mb-2">Custom Document Tags</dt>
                            <dd class="flex flex-wrap gap-2">
                                @foreach ($reviewer->transaction->custom_document_tags as $customTag)
                                    @if (is_string($customTag))
                                        <span class="badge badge-info bg-info text-white gap-1">
                                            <i data-lucide="bookmark" class="w-3 h-3"></i>
                                            {{ $customTag }}
                                        </span>
                                    @elseif(is_array($customTag) && isset($customTag['name']))
                                        <span class="badge badge-info bg-info text-white gap-1">
                                            <i data-lucide="bookmark" class="w-3 h-3"></i>
                                            {{ $customTag['name'] }}
                                        </span>
                                    @endif
                                @endforeach
                            </dd>
                        </div>
                    @endif

                    {{-- Document Attachments Section --}}
                    <div class="mt-4 pt-4 border-t space-y-4">
                        {{-- Original Documents from Origin Department --}}
                        <div>
                            <dt class="text-sm text-gray-500 mb-2 font-semibold">Original Documents (from {{ $reviewer->transaction->originDepartment->name ?? 'Origin Department' }})</dt>
                            <dd>
                                @php
                                    // Get the first reviewer's documents (origin department)
                                    $originReviewer = $reviewer->transaction->reviewers
                                        ->where('iteration_number', 1)
                                        ->sortBy('id')
                                        ->first();

                                    $originDocuments = [];
                                    if ($originReviewer && $originReviewer->custom_document_attach && is_array($originReviewer->custom_document_attach)) {
                                        $originDocuments = $originReviewer->custom_document_attach;
                                    }
                                @endphp
                                @if(count($originDocuments) > 0)
                                    <div class="flex flex-wrap gap-2">
                                        @foreach ($originDocuments as $doc)
                                            <span class="inline-flex items-center px-3 py-1.5 rounded-lg text-sm font-medium bg-green-100 text-green-800 border border-green-300">
                                                <i data-lucide="file-text" class="w-4 h-4 mr-1.5"></i>
                                                {{ $doc }}
                                            </span>
                                        @endforeach
                                    </div>
                                @else
                                    <div class="p-3 bg-gray-50 rounded-lg border border-gray-200 text-center">
                                        <i data-lucide="inbox" class="w-6 h-6 text-gray-400 mx-auto mb-1"></i>
                                        <p class="text-gray-500 text-sm">No documents from origin department</p>
                                    </div>
                                @endif
                            </dd>
                        </div>

                        {{-- Additional Attachments from Previous Reviewers --}}
                        <div>
                            <dt class="text-sm text-gray-500 mb-2 font-semibold">Additional Attachments (by Previous Reviewers)</dt>
                            <dd>
                                @php
                                    // Get all approved reviewers' attachments (excluding the first one which is origin)
                                    $allReviewerAttachments = collect();
                                    $approvedReviewers = $reviewer->transaction->reviewers
                                        ->where('status', 'approved')
                                        ->where('id', '!=', $reviewer->id)
                                        ->where('id', '!=', $originReviewer?->id ?? 0);

                                    foreach ($approvedReviewers as $approvedReviewer) {
                                        if ($approvedReviewer->custom_document_attach && is_array($approvedReviewer->custom_document_attach)) {
                                            foreach ($approvedReviewer->custom_document_attach as $doc) {
                                                $allReviewerAttachments->push([
                                                    'name' => $doc,
                                                    'reviewer' => $approvedReviewer->reviewer->name ?? 'Unknown',
                                                    'department' => $approvedReviewer->department->name ?? 'N/A',
                                                    'reviewed_at' => $approvedReviewer->reviewed_at ? $approvedReviewer->reviewed_at->format('M d, Y h:i A') : null
                                                ]);
                                            }
                                        }
                                    }
                                @endphp
                                @if($allReviewerAttachments->count() > 0)
                                    <div class="flex flex-wrap gap-2">
                                        @foreach ($allReviewerAttachments as $attachment)
                                            <span class="inline-flex items-center px-3 py-1.5 rounded-lg text-sm font-medium bg-blue-100 text-blue-800 border border-blue-300 group relative">
                                                <i data-lucide="file-plus" class="w-4 h-4 mr-1.5"></i>
                                                {{ $attachment['name'] }}
                                                <span class="absolute hidden group-hover:block bottom-full left-1/2 transform -translate-x-1/2 mb-2 px-2 py-1 text-xs bg-gray-800 text-white rounded whitespace-nowrap z-10">
                                                    Added by: {{ $attachment['reviewer'] }} ({{ $attachment['department'] }})
                                                    @if($attachment['reviewed_at'])
                                                        <br>{{ $attachment['reviewed_at'] }}
                                                    @endif
                                                </span>
                                            </span>
                                        @endforeach
                                    </div>
                                @else
                                    <div class="p-3 bg-gray-50 rounded-lg border border-gray-200 text-center">
                                        <i data-lucide="inbox" class="w-6 h-6 text-gray-400 mx-auto mb-1"></i>
                                        <p class="text-gray-500 text-sm">No additional attachments from reviewers</p>
                                    </div>
                                @endif
                            </dd>
                        </div>
                    </div>

                    @if ($reviewer->iteration_number > 1)
                        <div class="mt-4 p-3 bg-info/10 border border-info/30 rounded-lg">
                            <div class="flex items-center gap-2 text-info">
                                <i data-lucide="refresh-cw" class="w-5 h-5"></i>
                                <span class="font-medium">This is resubmission #{{ $reviewer->iteration_number }}</span>
                            </div>
                            <p class="text-sm text-gray-600 mt-1">This transaction was previously rejected and has been
                                resubmitted for review.</p>
                        </div>
                    @endif
                </x-card>

                {{-- Review Due Date --}}
                @if ($reviewer->due_date)
                    <div
                        class="alert {{ $reviewer->isOverdue() ? 'alert-error' : ($reviewer->due_date->isToday() ? 'alert-warning' : 'alert-info') }}">
                        <i data-lucide="clock" class="w-5 h-5"></i>
                        <div>
                            <div class="font-medium">
                                @if ($reviewer->isOverdue())
                                    Review Overdue!
                                @elseif($reviewer->due_date->isToday())
                                    Due Today!
                                @else
                                    Due: {{ $reviewer->due_date->format('M d, Y') }}
                                @endif
                            </div>
                            <div class="text-sm">{{ $reviewer->due_date->diffForHumans() }}</div>
                        </div>
                    </div>
                @endif

                {{-- Review Actions --}}
                <x-card title="Your Decision">
                    <div class="space-y-4">
                        {{-- Approval Path Actions --}}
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
                                <div class="form-control mb-4">
                                    <label class="label">
                                        <span class="label-text font-medium">Action Type <span
                                                class="text-error">*</span></span>
                                    </label>
                                    <select name="action_type" class="select select-bordered" required id="action_type">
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
                                                <label class="flex items-center gap-2 hover:bg-gray-50 p-2 rounded cursor-pointer">
                                                    <input type="checkbox" name="document_attachments[]" value="{{ $tag->name }}" class="checkbox checkbox-sm checkbox-primary">
                                                    <span class="text-sm">{{ $tag->name }}</span>
                                                    @if($tag->description)
                                                        <span class="text-xs text-gray-500 ml-auto">{{ Str::limit($tag->description, 30) }}</span>
                                                    @endif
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
                                    Submit Decision
                                </button>
                            </form>
                        </div>

                        <div class="divider">OR</div>

                        {{-- Rejection / Return Actions --}}
                        <div class="p-4 border-2 border-error rounded-lg bg-error/10">
                            <h3 class="text-lg font-semibold text-error flex items-center gap-2 mb-3">
                                <i data-lucide="x-circle" class="w-5 h-5"></i>
                                Rejection / Resubmission Path (Corrective Actions)
                            </h3>
                            <form action="{{ route('transactions.reviews.reject', $reviewer) }}" method="POST"
                                id="reject-form">
                                @csrf

                                {{-- Rejection Action Type --}}
                                <div class="form-control mb-4">
                                    <label class="label">
                                        <span class="label-text font-medium">Action Type <span
                                                class="text-error">*</span></span>
                                    </label>
                                    <select name="action_type" class="select select-bordered select-error" required>
                                        <option value="">Select action type...</option>
                                        <option value="return_revision">Return for Revision - Send back with findings
                                            (keeps alive)</option>
                                        <option value="resubmit">Require Resubmit - Re-enter approval path after
                                            corrections</option>
                                    </select>
                                </div>

                                {{-- Rejection Reason Category --}}
                                <div class="form-control mb-4">
                                    <label class="label">
                                        <span class="label-text font-medium">Rejection Category <span
                                                class="text-error">*</span></span>
                                    </label>
                                    <select name="rejection_reason_category" class="select select-bordered select-error" required>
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
                                    @error('rejection_reason_category')
                                        <label class="label">
                                            <span class="label-text-alt text-error">{{ $message }}</span>
                                        </label>
                                    @enderror
                                </div>

                                {{-- Rejection Reason --}}
                                <div class="form-control mb-4">
                                    <label class="label">
                                        <span class="label-text font-medium">Detailed Reason for Return/Rejection <span
                                                class="text-error">*</span></span>
                                    </label>
                                    <textarea name="rejection_reason" class="textarea textarea-bordered textarea-error" rows="3"
                                        placeholder="Please explain what needs to be corrected or why this is being returned..." required></textarea>
                                    @error('rejection_reason')
                                        <label class="label">
                                            <span class="label-text-alt text-error">{{ $message }}</span>
                                        </label>
                                    @enderror
                                </div>

                                {{-- Resubmission Deadline --}}
                                <div class="form-control mb-4">
                                    <label class="label">
                                        <span class="label-text font-medium">Resubmission Deadline (Optional)</span>
                                    </label>
                                    <input type="date" name="resubmission_deadline" class="input input-bordered"
                                        min="{{ now()->addDay()->format('Y-m-d') }}">
                                    <label class="label">
                                        <span class="label-text-alt text-gray-500">Set a deadline for corrections and
                                            resubmission</span>
                                    </label>
                                </div>
                                <button type="submit"
                                    class="w-full px-4 py-2.5 bg-red-600 hover:bg-red-700 text-white font-medium rounded-lg transition-colors duration-200 flex items-center justify-center gap-2">
                                    <i data-lucide="corner-up-left" class="w-4 h-4"></i>
                                    Return Transaction
                                </button>
                            </form>
                        </div>
                    </div>
                </x-card>
            </div>

            {{-- Sidebar --}}
            <div class="space-y-6">
                {{-- Review Info --}}
                <x-card title="Review Information">
                    <dl class="space-y-3">
                        <div>
                            <dt class="text-sm text-gray-500">Assigned To</dt>
                            <dd class="flex items-center gap-2 mt-1">
                                <div class="avatar placeholder">
                                    <div class="bg-primary text-white rounded-full w-8">
                                        <span>{{ substr(auth()->user()->name ?? 'U', 0, 1) }}</span>
                                    </div>
                                </div>
                                <span class="font-medium">{{ auth()->user()->name }}</span>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500">Department</dt>
                            <dd class="font-medium">{{ $reviewer->department->name ?? 'N/A' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500">Assigned Date</dt>
                            <dd class="text-sm">{{ $reviewer->created_at->format('M d, Y h:i A') }}</dd>
                        </div>
                        @if ($reviewer->due_date)
                            <div>
                                <dt class="text-sm text-gray-500">Due Date</dt>
                                <dd class="text-sm {{ $reviewer->isOverdue() ? 'text-error font-bold' : '' }}">
                                    {{ $reviewer->due_date->format('M d, Y h:i A') }}
                                    @if (!$reviewer->isOverdue())
                                        <div class="mt-1">
                                            <span
                                                class="badge badge-sm {{ $reviewer->due_date->isToday() ? 'badge-warning' : 'badge-info' }} gap-1">
                                                <i data-lucide="clock" class="w-3 h-3"></i>
                                                <span
                                                    id="sidebar-countdown">{{ $reviewer->due_date->diffForHumans() }}</span>
                                            </span>
                                        </div>
                                    @else
                                        <div class="mt-1">
                                            <span class="badge badge-sm badge-error gap-1">
                                                <i data-lucide="alert-circle" class="w-3 h-3"></i>
                                                Overdue
                                            </span>
                                        </div>
                                    @endif
                                </dd>
                            </div>
                        @endif
                        <div>
                            <dt class="text-sm text-gray-500">Iteration</dt>
                            <dd>
                                @if ($reviewer->iteration_number > 1)
                                    <span class="badge badge-info">Resubmission #{{ $reviewer->iteration_number }}</span>
                                @else
                                    <span class="badge badge-ghost">First Review</span>
                                @endif
                            </dd>
                        </div>
                    </dl>
                </x-card>

                {{-- Workflow Progress (Vertical) --}}
                <x-card title="Workflow Progress">
                    @if (isset($workflowProgress['steps']) && count($workflowProgress['steps']) > 0)
                        <div class="relative">
                            @foreach ($workflowProgress['steps'] as $index => $step)
                                @php
                                    $isCompleted = $step['status'] === 'completed';
                                    $isCurrent = $step['status'] === 'current';
                                    $isReturned = $step['status'] === 'returned';
                                    $isPending = !$isCompleted && !$isCurrent && !$isReturned;
                                @endphp

                                <div
                                    class="flex gap-3 {{ $index < count($workflowProgress['steps']) - 1 ? 'mb-4' : '' }}">
                                    {{-- Vertical Line & Circle --}}
                                    <div class="flex flex-col items-center">
                                        {{-- Circle --}}
                                        <div
                                            class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold border-2 shadow-sm flex-shrink-0
                                            {{ $isCompleted ? 'bg-blue-500 border-blue-500 text-white' : '' }}
                                            {{ $isCurrent ? 'bg-blue-600 border-blue-600 text-white ring-4 ring-blue-200' : '' }}
                                            {{ $isReturned ? 'bg-yellow-500 border-yellow-500 text-white' : '' }}
                                            {{ $isPending ? 'bg-gray-100 border-gray-300 text-gray-400' : '' }}">
                                            @if ($isCompleted)
                                                <i data-lucide="check" class="w-4 h-4"></i>
                                            @elseif($isReturned)
                                                <i data-lucide="rotate-ccw" class="w-3 h-3"></i>
                                            @else
                                                {{ $index + 1 }}
                                            @endif
                                        </div>

                                        {{-- Vertical Line --}}
                                        @if ($index < count($workflowProgress['steps']) - 1)
                                            <div
                                                class="w-0.5 flex-1 h-8 {{ $isCompleted ? 'bg-blue-400' : 'bg-gray-200' }}">
                                            </div>
                                        @endif
                                    </div>

                                    {{-- Step Content --}}
                                    <div class="flex-1 pb-2">
                                        <div
                                            class="font-medium text-sm
                                            {{ $isCompleted ? 'text-blue-700' : '' }}
                                            {{ $isCurrent ? 'text-blue-800' : '' }}
                                            {{ $isReturned ? 'text-yellow-700' : '' }}
                                            {{ $isPending ? 'text-gray-400' : '' }}">
                                            {{ $step['department_name'] ?? 'Unknown' }}
                                        </div>

                                        @if ($isCurrent)
                                            <span
                                                class="inline-block px-2 py-0.5 bg-blue-600 text-white text-xs font-medium rounded-full mt-1">Current
                                                Step</span>
                                            @if (isset($step['action']) && $step['action'])
                                                <div class="text-xs text-gray-600 mt-1">
                                                    {{ $step['action'] }}
                                                </div>
                                            @endif
                                            @if (isset($step['received_by']) && $step['received_by'])
                                                <div class="text-xs text-blue-600 mt-1">
                                                    <i data-lucide="user-check" class="w-3 h-3 inline"></i>
                                                    {{ is_array($step['received_by']) ? $step['received_by']['name'] ?? 'Unknown' : $step['received_by'] }}
                                                </div>
                                            @endif
                                        @elseif($isReturned)
                                            <span
                                                class="inline-block px-2 py-0.5 bg-yellow-500 text-white text-xs font-medium rounded-full mt-1">Returned</span>
                                        @elseif($isCompleted)
                                            <div class="text-xs text-blue-500 mt-1">
                                                <i data-lucide="check" class="w-3 h-3 inline"></i>
                                                Completed
                                            </div>
                                        @else
                                            <div class="text-xs text-gray-400 mt-1">Pending</div>
                                        @endif

                                        @if (isset($step['process_time_value']) && isset($step['process_time_unit']) && ($isCurrent || $isPending))
                                            <div class="text-xs text-gray-500 mt-1 flex items-center gap-1">
                                                <i data-lucide="clock" class="w-3 h-3"></i>
                                                {{ $step['process_time_value'] }} {{ $step['process_time_unit'] }}
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-gray-500 text-sm text-center py-4">No workflow steps available.</p>
                    @endif
                </x-card>

                {{-- Approval History --}}
                @php
                    $approvalHistory = $reviewer->transaction->reviewers()
                        ->where('status', 'approved')
                        ->where('id', '!=', $reviewer->id)
                        ->with(['reviewer', 'department'])
                        ->orderBy('reviewed_at', 'desc')
                        ->get();
                @endphp
                @if ($approvalHistory->isNotEmpty())
                    <x-card title="Approval History">
                        <div class="space-y-4">
                            @foreach ($approvalHistory as $approval)
                                <div class="p-4 bg-green-50 rounded-lg border border-green-200 space-y-3">
                                    <div class="flex items-center gap-2 text-green-700">
                                        <i data-lucide="check-circle" class="w-5 h-5"></i>
                                        <span class="font-semibold">Approved - Iteration #{{ $approval->iteration_number ?? '1' }}</span>
                                    </div>

                                    {{-- Approved By --}}
                                    <div class="space-y-2">
                                        <div class="text-xs text-gray-500 font-semibold">APPROVED BY</div>
                                        <div class="flex items-center gap-3 p-3 bg-white rounded-lg border border-green-100">
                                            <div class="avatar">
                                                <div class="w-10 rounded-full">
                                                    <img src="https://ui-avatars.com/api/?name={{ urlencode($approval->reviewer->full_name ?? $approval->reviewer->name ?? 'Unknown') }}&background=random"
                                                        alt="" />
                                                </div>
                                            </div>
                                            <div class="flex-1">
                                                <div class="text-sm font-semibold text-gray-900">
                                                    {{ $approval->reviewer->full_name ?? $approval->reviewer->name ?? 'Unknown Reviewer' }}
                                                </div>
                                                <div class="text-xs text-gray-600">
                                                    {{ $approval->department->name ?? 'Unknown Department' }}
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Approval Timestamp --}}
                                    @if ($approval->reviewed_at)
                                        <div class="space-y-2">
                                            <div class="text-xs text-gray-500 font-semibold">APPROVAL DATE & TIME</div>
                                            <div class="p-3 bg-white rounded-lg border border-green-100 flex items-center gap-2">
                                                <i data-lucide="calendar" class="w-4 h-4 text-green-600"></i>
                                                <span class="text-sm text-gray-900">{{ $approval->reviewed_at->format('M d, Y \\a\\t h:i A') }}</span>
                                            </div>
                                        </div>
                                    @endif

                                    {{-- Action Type --}}
                                    @if ($approval->action_type)
                                        <div class="space-y-2">
                                            <div class="text-xs text-gray-500 font-semibold">ACTION TYPE</div>
                                            <div class="p-3 bg-white rounded-lg border border-green-100">
                                                <span class="badge badge-success gap-2">
                                                    <i data-lucide="check" class="w-3 h-3"></i>
                                                    {{ ucwords(str_replace('_', ' ', $approval->action_type)) }}
                                                </span>
                                            </div>
                                        </div>
                                    @endif

                                    {{-- Remarks --}}
                                    @if ($approval->remarks)
                                        <div class="space-y-2">
                                            <div class="text-xs text-gray-500 font-semibold">REMARKS</div>
                                            <div class="p-3 bg-white rounded-lg border border-green-100">
                                                <p class="text-sm text-gray-900 leading-relaxed whitespace-pre-wrap">
                                                    {{ $approval->remarks }}
                                                </p>
                                            </div>
                                        </div>
                                    @endif

                                    {{-- Custom Documents Attached --}}
                                    @if ($approval->custom_document_attach && is_array($approval->custom_document_attach) && count($approval->custom_document_attach) > 0)
                                        <div class="space-y-2">
                                            <div class="text-xs text-gray-500 font-semibold">DOCUMENTS ATTACHED</div>
                                            <div class="p-3 bg-white rounded-lg border border-green-100">
                                                <div class="flex flex-wrap gap-2">
                                                    @foreach ($approval->custom_document_attach as $doc)
                                                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-medium bg-green-100 text-green-800 border border-green-300">
                                                            <i data-lucide="file-text" class="w-3 h-3 mr-1"></i>
                                                            {{ $doc }}
                                                        </span>
                                                    @endforeach
                                                </div>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </x-card>
                @endif

                {{-- Previous Rejection (if resubmission) --}}
                @if ($reviewer->iteration_number > 1 && $reviewer->previousReviewer)
                    <x-card title="Previous Review">
                        <div class="p-4 bg-red-50 rounded-lg border border-red-200 space-y-4">
                            <div class="flex items-center gap-2 text-error">
                                <i data-lucide="x-circle" class="w-5 h-5"></i>
                                <span class="font-semibold">Previously Rejected - Iteration #{{ $reviewer->iteration_number - 1 }}</span>
                            </div>

                            {{-- Rejected By --}}
                            @if ($reviewer->previousReviewer->reviewer)
                                <div class="space-y-2">
                                    <div class="text-xs text-gray-500 font-semibold">REJECTED BY</div>
                                    <div class="flex items-center gap-3 p-3 bg-white rounded-lg border border-red-100">
                                        <div class="avatar">
                                            <div class="w-10 rounded-full">
                                                <img src="https://ui-avatars.com/api/?name={{ urlencode($reviewer->previousReviewer->reviewer->name ?? 'Unknown') }}&background=random"
                                                    alt="" />
                                            </div>
                                        </div>
                                        <div class="flex-1">
                                            <div class="text-sm font-semibold text-gray-900">
                                                {{ $reviewer->previousReviewer->reviewer->name ?? 'Unknown' }}</div>
                                            @if ($reviewer->previousReviewer->reviewer->department)
                                                <div class="text-xs text-gray-600">
                                                    {{ $reviewer->previousReviewer->reviewer->department->name }}</div>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @endif

                            {{-- Rejection Timestamp --}}
                            @if ($reviewer->previousReviewer->reviewed_at)
                                <div class="space-y-2">
                                    <div class="text-xs text-gray-500 font-semibold">REJECTION DATE & TIME</div>
                                    <div class="p-3 bg-white rounded-lg border border-red-100 flex items-center gap-2">
                                        <i data-lucide="calendar" class="w-4 h-4 text-error"></i>
                                        <span class="text-sm text-gray-900">{{ $reviewer->previousReviewer->reviewed_at->format('M d, Y \\a\\t h:i A') }}</span>
                                    </div>
                                </div>
                            @endif

                            {{-- Action Type --}}
                            @if ($reviewer->previousReviewer->action_type)
                                <div class="space-y-2">
                                    <div class="text-xs text-gray-500 font-semibold">ACTION TYPE</div>
                                    <div class="p-3 bg-white rounded-lg border border-red-100">
                                        <span class="badge badge-error badge-lg gap-2">
                                            <i data-lucide="x" class="w-4 h-4"></i>
                                            {{ ucwords(str_replace('_', ' ', $reviewer->previousReviewer->action_type)) }}
                                        </span>
                                    </div>
                                </div>
                            @endif

                            {{-- Rejection Reason --}}
                            @if ($reviewer->previousReviewer->rejection_reason)
                                <div class="space-y-2">
                                    @if ($reviewer->previousReviewer->rejection_reason_category)
                                        <div class="text-xs text-gray-500 font-semibold">REJECTION CATEGORY</div>
                                        <div class="p-3 bg-white rounded-lg border border-red-100 mb-3">
                                            <span class="badge badge-error gap-2">
                                                <i data-lucide="tag" class="w-3 h-3"></i>
                                                {{ ucwords(str_replace('_', ' ', $reviewer->previousReviewer->rejection_reason_category)) }}
                                            </span>
                                        </div>
                                    @endif
                                    <div class="text-xs text-gray-500 font-semibold">DETAILED REASON FOR REJECTION</div>
                                    <div class="p-3 bg-white rounded-lg border border-red-100">
                                        <p class="text-sm text-gray-900 leading-relaxed whitespace-pre-wrap">
                                            {{ $reviewer->previousReviewer->rejection_reason }}
                                        </p>
                                    </div>
                                </div>
                            @endif

                            {{-- Resubmission Deadline (if set) --}}
                            @if ($reviewer->previousReviewer->resubmission_deadline)
                                <div class="space-y-2">
                                    <div class="text-xs text-gray-500 font-semibold">RESUBMISSION DEADLINE</div>
                                    <div class="p-3 bg-yellow-50 rounded-lg border border-yellow-200 flex items-center gap-2">
                                        <i data-lucide="alert-circle" class="w-4 h-4 text-yellow-600"></i>
                                        <span class="text-sm text-yellow-900">{{ \Carbon\Carbon::parse($reviewer->previousReviewer->resubmission_deadline)->format('M d, Y') }}</span>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </x-card>
                @endif
            </div>
        </div>
    </x-container>

    {{-- Next Reviewer Receive Modal --}}
    <x-modal id="nextReviewerReceiveModal" title="Mark as Received (Next Reviewer)" size="md">
        <form id="nextReviewerReceiveForm" method="POST">
            @csrf
            <input type="hidden" name="received_status" value="received">

            <div class="space-y-4">
                <div class="flex items-center gap-3 p-4 bg-green-50 rounded-lg border border-green-200">
                    <i data-lucide="package-check" class="w-8 h-8 text-green-600"></i>
                    <div class="flex-1">
                        <p class="font-semibold text-green-900">Mark as Received</p>
                        <p class="text-sm text-green-700">Transaction: <span id="nextReviewerReceiveTransactionCode"
                                class="font-mono font-bold"></span></p>
                    </div>
                </div>

                <div class="p-4 bg-blue-50 rounded-lg border border-blue-200">
                    <div class="flex items-start gap-3">
                        <i data-lucide="info" class="w-5 h-5 text-blue-600 flex-shrink-0 mt-0.5"></i>
                        <div class="flex-1">
                            <p class="text-sm font-semibold text-blue-900 mb-2">Next Reviewer Confirmation</p>
                            <p class="text-sm text-blue-700">
                                You are confirming that the next reviewer has received this transaction. This will allow you to approve and forward the transaction.
                            </p>
                        </div>
                    </div>
                </div>

                <p class="text-sm text-gray-600">
                    By clicking "Confirm Receipt", you acknowledge that the next reviewer is ready to receive this transaction.
                </p>
            </div>

            <x-slot name="actions">
                <button type="button" class="btn btn-ghost close-next-reviewer-receive-modal">
                    Cancel
                </button>
                <button type="submit" form="nextReviewerReceiveForm" class="btn btn-success">
                    <i data-lucide="check" class="w-4 h-4 mr-1"></i>
                    Confirm Received
                </button>
            </x-slot>
        </form>
    </x-modal>

    {{-- Next Reviewer Not Received Modal --}}
    <x-modal id="nextReviewerNotReceivedModal" title="Mark as Not Received (Next Reviewer)" size="md">
        <form id="nextReviewerNotReceivedForm" method="POST">
            @csrf
            <input type="hidden" name="received_status" value="not_received">

            <div class="space-y-4">
                <div class="flex items-center gap-3 p-4 bg-red-50 rounded-lg border border-red-200">
                    <i data-lucide="package-x" class="w-8 h-8 text-red-600"></i>
                    <div class="flex-1">
                        <p class="font-semibold text-red-900">Mark as Not Received</p>
                        <p class="text-sm text-red-700">Transaction: <span id="nextReviewerNotReceivedTransactionCode"
                                class="font-mono font-bold"></span></p>
                    </div>
                </div>

                <div class="p-4 bg-yellow-50 rounded-lg border border-yellow-200">
                    <div class="flex items-start gap-3">
                        <i data-lucide="alert-triangle" class="w-5 h-5 text-yellow-600 flex-shrink-0 mt-0.5"></i>
                        <div class="flex-1">
                            <p class="text-sm font-semibold text-yellow-900 mb-2">Warning</p>
                            <p class="text-sm text-yellow-700">
                                By marking this as "Not Received", the next reviewer will not have access to this transaction until you approve it.
                            </p>
                        </div>
                    </div>
                </div>

                <p class="text-sm text-gray-600">
                    Are you sure you want to mark this as not received for the next reviewer?
                </p>
            </div>

            <x-slot name="actions">
                <button type="button" class="btn btn-ghost close-next-reviewer-not-received-modal">
                    Cancel
                </button>
                <button type="submit" form="nextReviewerNotReceivedForm" class="btn btn-error">
                    <i data-lucide="x" class="w-4 h-4 mr-1"></i>
                    Mark Not Received
                </button>
            </x-slot>
        </form>
    </x-modal>

    @php
        // Prepare reviewer attachments data for JavaScript
        $originReviewerData = $reviewer->transaction->reviewers
            ->where('iteration_number', 1)
            ->sortBy('id')
            ->first();

        $reviewerAttachmentsData = $reviewer->transaction->reviewers
            ->where('status', 'approved')
            ->where('id', '!=', $reviewer->id)
            ->where('id', '!=', $originReviewerData?->id ?? 0)
            ->map(function($rev) {
                return [
                    'id' => $rev->id,
                    'reviewer_name' => $rev->reviewer->name ?? 'Unknown',
                    'department_name' => $rev->department->name ?? 'N/A',
                    'attachments' => $rev->custom_document_attach ?? [],
                    'reviewed_at' => $rev->reviewed_at ? $rev->reviewed_at->format('M d, Y h:i A') : null
                ];
            })
            ->values();
    @endphp

    {{-- Confirmation Modals --}}
    <script>
        // Origin department documents
        const originDocuments = @json($originReviewerData?->custom_document_attach ?? []);

        // Reviewer attachments data - available for JavaScript
        const reviewerAttachments = @json($reviewerAttachmentsData);

        // Log attachments data to console for debugging
        console.log('Origin Department Documents:', originDocuments);
        console.log('Reviewer Attachments:', reviewerAttachments);

        // Function to get all attachments (including origin)
        function getAllAttachments() {
            const allAttachments = [];

            // Add origin documents
            if (Array.isArray(originDocuments) && originDocuments.length > 0) {
                originDocuments.forEach(doc => {
                    allAttachments.push({
                        document: doc,
                        addedBy: 'Origin Department',
                        department: '{{ $reviewer->transaction->originDepartment->name ?? "Origin Department" }}',
                        type: 'origin'
                    });
                });
            }

            // Add reviewer documents
            reviewerAttachments.forEach(reviewer => {
                if (Array.isArray(reviewer.attachments) && reviewer.attachments.length > 0) {
                    reviewer.attachments.forEach(doc => {
                        allAttachments.push({
                            document: doc,
                            addedBy: reviewer.reviewer_name,
                            department: reviewer.department_name,
                            reviewedAt: reviewer.reviewed_at,
                            type: 'reviewer'
                        });
                    });
                }
            });

            return allAttachments;
        }

        // Function to display attachments count
        function updateAttachmentCount() {
            const attachments = getAllAttachments();
            const originCount = attachments.filter(a => a.type === 'origin').length;
            const reviewerCount = attachments.filter(a => a.type === 'reviewer').length;
            console.log(`Total attachments: ${attachments.length} (Origin: ${originCount}, Reviewers: ${reviewerCount})`);
            return {
                total: attachments.length,
                origin: originCount,
                reviewer: reviewerCount
            };
        }

        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            const counts = updateAttachmentCount();
            console.log('Attachment documents loaded successfully');

            // If you need to display the count somewhere, you can do it here
            // For example: document.getElementById('attachment-count').textContent = counts.total;
        });

        // Action type descriptions
        const actionDescriptions = {
            'review': 'Checks correctness without assuming liability',
            'validate': 'Confirms compliance with rules, plans, or law',
            'approve': 'Exercises legal authority. This is a binding signature',
            'certify': 'Attests to a specific fact (funds, delivery, inspection)',
        };

        // Next Reviewer Modal Functions
        function showNextReviewerReceiveModal(reviewId, transactionCode) {
            const codeElement = document.getElementById('nextReviewerReceiveTransactionCode');
            const formElement = document.getElementById('nextReviewerReceiveForm');

            if (codeElement && formElement) {
                codeElement.textContent = transactionCode;
                formElement.action = `/transactions/reviews/${reviewId}/next-reviewer/receive`;
            }

            const modalElement = document.getElementById('nextReviewerReceiveModal');
            if (modalElement) {
                modalElement.classList.remove('hidden');
                document.body.style.overflow = 'hidden';
            }

            setTimeout(() => {
                if (typeof lucide !== 'undefined') {
                    lucide.createIcons();
                }
            }, 100);
        }

        function showNextReviewerNotReceivedModal(reviewId, transactionCode) {
            const codeElement = document.getElementById('nextReviewerNotReceivedTransactionCode');
            const formElement = document.getElementById('nextReviewerNotReceivedForm');

            if (codeElement && formElement) {
                codeElement.textContent = transactionCode;
                formElement.action = `/transactions/reviews/${reviewId}/next-reviewer/receive`;
            }

            const modalElement = document.getElementById('nextReviewerNotReceivedModal');
            if (modalElement) {
                modalElement.classList.remove('hidden');
                document.body.style.overflow = 'hidden';
            }

            setTimeout(() => {
                if (typeof lucide !== 'undefined') {
                    lucide.createIcons();
                }
            }, 100);
        }

        // Close modals
        document.addEventListener('DOMContentLoaded', function() {
            const closeNextReviewerReceiveBtn = document.querySelector('.close-next-reviewer-receive-modal');
            if (closeNextReviewerReceiveBtn) {
                closeNextReviewerReceiveBtn.addEventListener('click', function() {
                    const modalElement = document.getElementById('nextReviewerReceiveModal');
                    if (modalElement) {
                        modalElement.classList.add('hidden');
                        document.body.style.overflow = '';
                    }
                });
            }

            const closeNextReviewerNotReceivedBtn = document.querySelector('.close-next-reviewer-not-received-modal');
            if (closeNextReviewerNotReceivedBtn) {
                closeNextReviewerNotReceivedBtn.addEventListener('click', function() {
                    const modalElement = document.getElementById('nextReviewerNotReceivedModal');
                    if (modalElement) {
                        modalElement.classList.add('hidden');
                        document.body.style.overflow = '';
                    }
                });
            }
        });

        // Update action description on select change
        document.getElementById('action_type')?.addEventListener('change', function(e) {
            const description = actionDescriptions[e.target.value] ||
                'Choose the action that best describes your decision';
            document.getElementById('action_description').textContent = description;
        });

        // Countdown timer for reviewer due date
        @if ($reviewer->due_date && !$reviewer->isOverdue())
            function updateCountdown() {
                const dueDate = new Date('{{ $reviewer->due_date->toIso8601String() }}');
                const now = new Date();
                const diff = dueDate - now;

                if (diff <= 0) {
                    const countdownEl = document.getElementById('countdown');
                    const sidebarCountdownEl = document.getElementById('sidebar-countdown');
                    if (countdownEl) countdownEl.textContent = 'Due now';
                    if (sidebarCountdownEl) sidebarCountdownEl.textContent = 'Due now';
                    return;
                }

                const days = Math.floor(diff / (1000 * 60 * 60 * 24));
                const hours = Math.floor((diff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                const minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));

                let countdownText = '';
                if (days > 0) countdownText += `${days}d `;
                if (hours > 0) countdownText += `${hours}h `;
                countdownText += `${minutes}m remaining`;

                const countdownEl = document.getElementById('countdown');
                const sidebarCountdownEl = document.getElementById('sidebar-countdown');
                if (countdownEl) countdownEl.textContent = countdownText;
                if (sidebarCountdownEl) sidebarCountdownEl.textContent = countdownText;
            }

            // Update countdown every minute
            updateCountdown();
            setInterval(updateCountdown, 60000);
        @endif

        // Countdown timer for department processing time
        @if (isset($deadline) && !$isProcessOverdue)
            function updateProcessCountdown() {
                const processDeadline = new Date('{{ $deadline->toIso8601String() }}');
                const now = new Date();
                const diff = processDeadline - now;

                if (diff <= 0) {
                    const processCountdownEl = document.getElementById('process-countdown');
                    if (processCountdownEl) processCountdownEl.textContent = 'Time exceeded';
                    return;
                }

                const days = Math.floor(diff / (1000 * 60 * 60 * 24));
                const hours = Math.floor((diff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                const minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
                const seconds = Math.floor((diff % (1000 * 60)) / 1000);

                let countdownText = '';
                if (days > 0) countdownText += `${days}d `;
                if (hours > 0) countdownText += `${hours}h `;
                if (minutes > 0) countdownText += `${minutes}m `;
                if (days === 0 && hours === 0) countdownText += `${seconds}s `;
                countdownText += 'remaining';

                const processCountdownEl = document.getElementById('process-countdown');
                if (processCountdownEl) processCountdownEl.textContent = countdownText;
            }

            // Update process countdown every second for more accuracy
            updateProcessCountdown();
            setInterval(updateProcessCountdown, 1000);
        @endif

        document.getElementById('approve-form').addEventListener('submit', function(e) {
            const actionType = document.querySelector('#approve-form select[name="action_type"]').selectedOptions[0]
                .text;
            if (!confirm(`Are you sure you want to ${actionType.split(' - ')[0]}? This action cannot be undone.`)) {
                e.preventDefault();
            }
        });

        document.getElementById('reject-form').addEventListener('submit', function(e) {
            if (!confirm('Are you sure you want to RETURN this transaction? The submitter will be notified.')) {
                e.preventDefault();
            }
        });
    </script>
@endsection
