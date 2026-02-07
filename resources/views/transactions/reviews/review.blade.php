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
                            <dt class="text-sm text-gray-500">Requester</dt>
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

                {{-- Processing Time Tracking --}}
                @include('transactions.reviews.partials._processing_time_details', ['reviewer' => $reviewer])

                {{-- Document Tracking --}}
                <x-card title="Document Tracking">
                    @include('transactions._document_tracking', [
                        'transaction' => $reviewer->transaction,
                        'allSteps' => $workflowProgress['steps'] ?? []
                    ])
                </x-card>

                {{-- Review Due Date --}}
                @if ($reviewer->due_date)
                    <div
                        class="alert {{ $reviewer->isOverdue() ? 'alert-error' : ($reviewer->due_date->isToday() ? 'alert-warning' : 'alert-info') }}">
                        <i data-lucide="clock" class="w-5 h-5"></i>
                        <div>
                            <div class="font-medium">
                                @if ($reviewer->isOverdue())
                                  Overdue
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

                {{-- Non-Working Day Alert (Office Days Only) --}}
                @if(isset($isNonWorkingDay) && $isNonWorkingDay)
                    <div class="alert alert-warning shadow-lg">
                        <div class="flex items-start gap-3">
                            <i data-lucide="calendar-off" class="w-6 h-6 flex-shrink-0"></i>
                            <div class="flex-1">
                                <h3 class="font-bold text-lg">Non-Working Day - Review Actions Paused</h3>
                                <div class="text-sm mt-2 space-y-1">
                                    <p>Review actions are currently paused because today is {{ now()->isWeekend() ? 'a weekend' : 'a holiday' }}.</p>
                                    <p class="font-medium">Office Days Policy:</p>
                                    <ul class="list-disc list-inside ml-2 space-y-1">
                                        <li>Saturdays and Sundays are non-working days</li>
                                        <li>Official holidays are excluded from processing time</li>
                                        <li>Review actions can only be performed on regular office days</li>
                                    </ul>
                                    <p class="mt-2 text-yellow-800 font-semibold">
                                        <i data-lucide="clock" class="w-4 h-4 inline mr-1"></i>
                                        Please come back on the next working day to perform your review.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif

                {{-- Review Actions --}}
                @if(!isset($isNonWorkingDay) || !$isNonWorkingDay)
                    @include('transactions.reviews.partials._review_actions', [
                        'reviewer' => $reviewer,
                        'documentTags' => $documentTags ?? collect()
                    ])
                @endif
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
                                    @if ($approval->approve_type)
                                        <div class="space-y-2">
                                            <div class="text-xs text-gray-500 font-semibold">ACTION TYPE</div>
                                            <div class="p-3 bg-white rounded-lg border border-green-100">
                                                <span class="badge badge-success gap-2">
                                                    <i data-lucide="check" class="w-3 h-3"></i>
                                                    {{ ucwords(str_replace('_', ' ', $approval->approve_type)) }}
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
                            @if ($reviewer->previousReviewer->approve_type)
                                <div class="space-y-2">
                                    <div class="text-xs text-gray-500 font-semibold">ACTION TYPE</div>
                                    <div class="p-3 bg-white rounded-lg border border-red-100">
                                        <span class="badge badge-error badge-lg gap-2">
                                            <i data-lucide="x" class="w-4 h-4"></i>
                                            {{ ucwords(str_replace('_', ' ', $reviewer->previousReviewer->approve_type)) }}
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
        // No custom document attachments needed
    @endphp

    {{-- Include modals for receive/not received actions --}}
    @include('transactions.reviews.partials._modals')

    {{-- Confirmation Modals --}}
    <script>
        // Inline modal functions for receive/not received on review page
        function showReceiveModalInline(reviewId, transactionCode) {
            const modal = document.getElementById('receiveModal');
            if (modal) {
                document.getElementById('receiveTransactionCode').textContent = transactionCode;
                document.getElementById('receiveForm').action = `/transactions/reviews/${reviewId}/receive`;
                modal.showModal();
            }
        }

        function showNotReceivedModalInline(reviewId, transactionCode) {
            const modal = document.getElementById('notReceivedModal');
            if (modal) {
                document.getElementById('notReceivedTransactionCode').textContent = transactionCode;
                document.getElementById('notReceivedForm').action = `/transactions/reviews/${reviewId}/receive`;
                modal.showModal();
            }
        }

        function showResubmitModal(reviewId, transactionCode, iterationNumber, receiverName, receiverEmail, receiverType, receivedBy) {
            const modal = document.getElementById('resubmitModal');
            if (modal) {
                document.getElementById('resubmitTransactionCode').textContent = transactionCode;
                document.getElementById('resubmitIterationNumber').textContent = iterationNumber;
                document.getElementById('resubmitReceiverName').textContent = receiverName;
                document.getElementById('resubmitReceiverEmail').textContent = receiverEmail || 'N/A';
                document.getElementById('resubmitReceiverType').textContent = receiverType;

                const form = document.getElementById('resubmitForm');
                form.action = `/transactions/reviews/${reviewId}/resubmit`;

                const receivedByInput = document.getElementById('resubmitReceivedBy');
                if (receivedByInput) {
                    receivedByInput.value = receivedBy || '';
                }

                modal.showModal();
            }
        }
    </script>

    {{-- Confirmation Modals --}}
    <script>
        // Decision type dropdown handler
        document.addEventListener('DOMContentLoaded', function() {
            const decisionDropdown = document.getElementById('decisionType');
            const decisionForms = document.querySelectorAll('.decision-form');

            if (decisionDropdown) {
                decisionDropdown.addEventListener('change', function() {
                    // Hide all forms
                    decisionForms.forEach(form => {
                        form.classList.add('hidden');
                    });

                    // Show selected form
                    const selectedValue = this.value;
                    if (selectedValue) {
                        const formMap = {
                            'approve': 'approveForm',
                            'skip': 'skipForm',
                            'return': 'returnForm'
                        };

                        const formId = formMap[selectedValue];
                        if (formId) {
                            const selectedForm = document.getElementById(formId);
                            if (selectedForm) {
                                selectedForm.classList.remove('hidden');
                                // Scroll to form
                                selectedForm.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                            } else {
                                console.warn('Form not found:', formId);
                            }
                        } else {
                            console.warn('No form mapped for:', selectedValue);
                        }
                    }

                    // Re-initialize lucide icons
                    if (typeof lucide !== 'undefined') {
                        lucide.createIcons();
                    }
                });
            }
        });

        // Handle return form submission
        const returnForm = document.getElementById('return-form');
        if (returnForm) {
            // Toggle action type field based on return type selection
            const returnTypeRadios = document.querySelectorAll('input[name="return_type"]');
            const actionTypeField = document.getElementById('actionTypeField');

            returnTypeRadios.forEach(radio => {
                radio.addEventListener('change', function() {
                    if (this.value === 'origin') {
                        actionTypeField.style.display = 'block';
                        actionTypeField.querySelector('select').setAttribute('required', 'required');
                    } else {
                        actionTypeField.style.display = 'none';
                        actionTypeField.querySelector('select').removeAttribute('required');
                    }
                });
            });

            // Handle form submission
            returnForm.addEventListener('submit', function(e) {
                e.preventDefault();

                const returnType = document.querySelector('input[name="return_type"]:checked');
                if (!returnType) {
                    alert('Please select where to return the transaction.');
                    return;
                }

                const formData = new FormData(returnForm);
                let actionUrl = '';
                let confirmMessage = '';

                if (returnType.value === 'previous') {
                    // Return to previous step
                    actionUrl = '{{ route('transactions.reviews.return-previous', $reviewer) }}';
                    confirmMessage = 'Are you sure you want to RETURN this transaction to the previous step? The previous reviewer will need to receive and process it again.';

                    // Create a new form with the correct field names
                    const previousForm = document.createElement('form');
                    previousForm.method = 'POST';
                    previousForm.action = actionUrl;

                    // Add CSRF token
                    const csrfInput = document.createElement('input');
                    csrfInput.type = 'hidden';
                    csrfInput.name = '_token';
                    csrfInput.value = '{{ csrf_token() }}';
                    previousForm.appendChild(csrfInput);

                    // Add return_reason_category
                    const categoryInput = document.createElement('input');
                    categoryInput.type = 'hidden';
                    categoryInput.name = 'return_reason_category';
                    categoryInput.value = formData.get('reason_category');
                    previousForm.appendChild(categoryInput);

                    // Add return_reason
                    const reasonInput = document.createElement('input');
                    reasonInput.type = 'hidden';
                    reasonInput.name = 'return_reason';
                    reasonInput.value = formData.get('reason');
                    previousForm.appendChild(reasonInput);

                    if (confirm(confirmMessage)) {
                        document.body.appendChild(previousForm);
                        previousForm.submit();
                    }
                } else {
                    // Return to origin
                    actionUrl = '{{ route('transactions.reviews.reject', $reviewer) }}';
                    confirmMessage = 'Are you sure you want to RETURN this transaction to origin? The submitter will be notified.';

                    // Create a new form with the correct field names
                    const originForm = document.createElement('form');
                    originForm.method = 'POST';
                    originForm.action = actionUrl;

                    // Add CSRF token
                    const csrfInput = document.createElement('input');
                    csrfInput.type = 'hidden';
                    csrfInput.name = '_token';
                    csrfInput.value = '{{ csrf_token() }}';
                    originForm.appendChild(csrfInput);

                    // Add approve_type
                    const approveTypeInput = document.createElement('input');
                    approveTypeInput.type = 'hidden';
                    approveTypeInput.name = 'approve_type';
                    approveTypeInput.value = formData.get('approve_type');
                    originForm.appendChild(approveTypeInput);

                    // Add rejection_reason_category
                    const categoryInput = document.createElement('input');
                    categoryInput.type = 'hidden';
                    categoryInput.name = 'rejection_reason_category';
                    categoryInput.value = formData.get('reason_category');
                    originForm.appendChild(categoryInput);

                    // Add rejection_reason
                    const reasonInput = document.createElement('input');
                    reasonInput.type = 'hidden';
                    reasonInput.name = 'rejection_reason';
                    reasonInput.value = formData.get('reason');
                    originForm.appendChild(reasonInput);

                    if (confirm(confirmMessage)) {
                        document.body.appendChild(originForm);
                        originForm.submit();
                    }
                }
            });
        }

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
        document.getElementById('approve_type')?.addEventListener('change', function(e) {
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
            const actionType = document.querySelector('#approve-form select[name="approve_type"]').selectedOptions[0]
                .text;
            if (!confirm(`Are you sure you want to ${actionType.split(' - ')[0]}? This action cannot be undone.`)) {
                e.preventDefault();
            }
        });
    </script>
@endsection
