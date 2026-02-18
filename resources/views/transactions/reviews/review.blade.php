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
                  {{-- Document Tracking --}}
                <x-card title="Document Tracking">
                    @include('transactions.reviews.partials._document_tracking', [
                        'reviewer' => $reviewer,
                        'workflowProgress' => $workflowProgress ?? []
                    ])
                </x-card>
                {{-- Transaction Summary --}}
                <x-card title="Transaction Details">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <dt class="text-sm text-gray-500">Document Tracking Number</dt>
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
                        @php
                            // Get current department's process time from workflow progress
                            $currentStep = collect($workflowProgress['steps'] ?? [])->firstWhere('status', 'current');
                            $expectedMinutes = $currentStep['expected_processing_minutes'] ?? null;
                            
                            // Check if processing is paused
                            $isPausedForNonWorkingDay = false;
                            $isPausedForReturn = $reviewer->is_processing_paused ?? false;
                            
                            if ($reviewer->received_status === 'received' && $reviewer->started_processing_at) {
                                $workflow = $reviewer->transaction->workflow;
                                $timeMethod = $workflow ? $workflow->time_calculation_method : 'calendar_days';
                                
                                // Check if paused for non-working day
                                if ($timeMethod === 'office_days' && isNonWorkingDay()) {
                                    $isPausedForNonWorkingDay = true;
                                }
                            }

                            // Only calculate processing time if transaction has been received and processing started
                            if ($expectedMinutes && $reviewer->received_status === 'received' && $reviewer->started_processing_at) {
                                // Calculate deadline based on workflow time calculation method (respects office_days)
                                $workflow = $reviewer->transaction->workflow;
                                $timeMethod = $workflow ? $workflow->time_calculation_method : 'calendar_days';
                                $holidays = $timeMethod === 'office_days' ? \App\Services\TimeCalculationService::getDefaultHolidays($reviewer->started_processing_at->year) : [];
                                
                                $deadline = \App\Services\TimeCalculationService::calculateExpectedCompletionTime(
                                    $expectedMinutes,
                                    $timeMethod,
                                    $holidays
                                );
                                
                                // For office_days, check effective processing time vs expected
                                if ($timeMethod === 'office_days') {
                                    $processingTimeService = app(\App\Services\ProcessingTimeService::class);
                                    $effectiveMinutes = $processingTimeService->getEffectiveProcessingMinutes($reviewer) ?? 0;
                                    $isProcessOverdue = $effectiveMinutes > $expectedMinutes;
                                } else {
                                    $isProcessOverdue = system_now()->greaterThan($deadline);
                                }
                            }
                        @endphp
                        @if (isset($deadline))
                            <div>
                                <dt class="text-sm text-gray-500">Department Processing Time</dt>
                                <dd class="space-y-1">
                                    <div class="font-medium text-sm">{{ $deadline->format('M d, Y h:i A') }}</div>
                                    <div class="text-xs text-gray-500 mb-1">Allocated: {{ \App\Services\TimeCalculationService::formatMinutes($expectedMinutes) }}</div>
                                    <div class="flex flex-wrap gap-2">
                                        @if ($isPausedForNonWorkingDay)
                                            <span class="badge badge-warning gap-1">
                                                <i data-lucide="pause-circle" class="w-3 h-3"></i>
                                                <span class="font-semibold">⏸️ Paused (Non-Working Day)</span>
                                            </span>
                                        @elseif ($isPausedForReturn)
                                            <span class="badge badge-warning gap-1">
                                                <i data-lucide="pause-circle" class="w-3 h-3"></i>
                                                <span class="font-semibold">⏸️ Paused (Returned)</span>
                                            </span>
                                        @elseif ($isProcessOverdue)
                                            <span class="badge badge-error gap-1">
                                                <i data-lucide="alert-triangle" class="w-3 h-3"></i>
                                                <span class="font-semibold">Processing time exceeded by <span id="process-countdown">{{ $deadline->diffForHumans(null, true) }}</span></span>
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
                        @elseif($reviewer->received_status === 'pending')
                            <div>
                                <dt class="text-sm text-gray-500">Department Processing Time</dt>
                                <dd class="space-y-1">
                                    <span class="badge badge-ghost gap-1">
                                        <i data-lucide="inbox" class="w-3 h-3"></i>
                                        <span>Awaiting Receipt</span>
                                    </span>
                                    <div class="text-xs text-gray-500 mt-1">Processing time will start when received</div>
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

                    @if ($reviewer->revision_number > 1 || $reviewer->iteration_number > 1)
                        @php $resubNo = max($reviewer->revision_number, $reviewer->iteration_number); @endphp
                        <div class="mt-4 p-3 bg-info/10 border border-info/30 rounded-lg">
                            <div class="flex items-center gap-2 text-info">
                                <i data-lucide="refresh-cw" class="w-5 h-5"></i>
                                <span class="font-medium">This is resubmission #{{ $resubNo }}</span>
                            </div>
                            <p class="text-sm text-gray-600 mt-1">This transaction was previously returned and has been
                                resubmitted for review.</p>
                        </div>
                    @endif
                </x-card>

                {{-- Processing Status Card - Prominent Status Display --}}
                {{-- @include('transactions.reviews.partials._processing_status_card', ['reviewer' => $reviewer, 'workflowProgress' => $workflowProgress ?? []]) --}}

                {{-- Processing Time Tracking --}}
                @include('transactions.reviews.partials._processing_time_details', ['reviewer' => $reviewer])

              

                {{-- Processing Time Alert --}}
                @if (isset($deadline) && isset($isProcessOverdue))
                    <div class="alert {{ $isProcessOverdue ? 'alert-error' : (is_today($deadline) ? 'alert-warning' : 'alert-info') }}">
                        <i data-lucide="clock" class="w-5 h-5"></i>
                        <div>
                            <div class="font-medium">
                                @if ($isProcessOverdue)
                                    Processing Time Exceeded
                                @elseif(is_today($deadline))
                                    Processing Deadline Today!
                                @else
                                    Expected Completion: {{ $deadline->format('M d, Y h:i A') }}
                                @endif
                            </div>
                            <div class="text-sm">
                                @if ($isProcessOverdue)
                                    Exceeded by {{ $deadline->diffForHumans(null, true) }}
                                @else
                                    {{ $deadline->diffForHumans() }}
                                @endif
                            </div>
                        </div>
                    </div>
                @elseif($reviewer->received_status === 'pending')
                    <div class="alert alert-info">
                        <i data-lucide="inbox" class="w-5 h-5"></i>
                        <div>
                            <div class="font-medium">Awaiting Receipt</div>
                            <div class="text-sm">Processing time will start when document is received</div>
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

                {{-- Review Actions (hidden for admin) --}}
                @if((!isset($isNonWorkingDay) || !$isNonWorkingDay) && !auth()->user()->isAdmin())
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
                        <div>
                            <dt class="text-sm text-gray-500">Revision Cycle</dt>
                            <dd>
                                @php $resubNo = max($reviewer->revision_number, $reviewer->iteration_number); @endphp
                                @if ($resubNo > 1)
                                    <span class="badge badge-info">Resubmission #{{ $resubNo }}</span>
                                @else
                                    <span class="badge badge-ghost">First Submission</span>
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
                                        @php $revNo = max($approval->revision_number, $approval->iteration_number, 1); @endphp
                                        <span class="font-semibold">Approved - Rev #{{ $revNo }}</span>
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

                {{-- Previous Return (if resubmission) --}}
                @php $resubNo = max($reviewer->revision_number, $reviewer->iteration_number); @endphp
                @if ($resubNo > 1 && $reviewer->previousReviewer)
                    <x-card title="Previous Review">
                        <div class="p-4 bg-red-50 rounded-lg border border-red-200 space-y-4">
                            <div class="flex items-center gap-2 text-error">
                                <i data-lucide="x-circle" class="w-5 h-5"></i>
                                <span class="font-semibold">Previously Returned - Rev #{{ $resubNo - 1 }}</span>
                            </div>

                            {{-- Returned By --}}
                            @if ($reviewer->previousReviewer->reviewer)
                                <div class="space-y-2">
                                    <div class="text-xs text-gray-500 font-semibold">RETURNED BY</div>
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

                            {{-- Return Timestamp --}}
                            @if ($reviewer->previousReviewer->reviewed_at)
                                <div class="space-y-2">
                                    <div class="text-xs text-gray-500 font-semibold">RETURN DATE & TIME</div>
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

                            {{-- Return Reason --}}
                            @if ($reviewer->previousReviewer->review_return_reason)
                                <div class="space-y-2">
                                    @if ($reviewer->previousReviewer->review_return_reason_category)
                                        <div class="text-xs text-gray-500 font-semibold">RETURN CATEGORY</div>
                                        <div class="p-3 bg-white rounded-lg border border-red-100 mb-3">
                                            <span class="badge badge-error gap-2">
                                                <i data-lucide="tag" class="w-3 h-3"></i>
                                                {{ ucwords(str_replace('_', ' ', $reviewer->previousReviewer->review_return_reason_category)) }}
                                            </span>
                                        </div>
                                    @endif
                                    <div class="text-xs text-gray-500 font-semibold">DETAILED REASON FOR RETURN</div>
                                    <div class="p-3 bg-white rounded-lg border border-red-100">
                                        <p class="text-sm text-gray-900 leading-relaxed whitespace-pre-wrap">
                                            {{ $reviewer->previousReviewer->review_return_reason }}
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

    {{-- Next Reviewer Modals --}}
    @include('transactions.reviews.partials._next_reviewer_modals')

    {{-- Include modals for receive/not received actions --}}
    @include('transactions.reviews.partials._modals')
    {{-- Include scripts for modal functionality --}}
    @include('transactions.reviews.partials._scripts')

    {{-- Page Configuration and JavaScript --}}
    <script>
        // Configure page data for JavaScript module
        window.reviewTransactionConfig = {
            @if ($reviewer->due_date && !$reviewer->isOverdue())
                reviewerDueDate: '{{ $reviewer->due_date->toIso8601String() }}',
                isOverdue: false,
            @else
                isOverdue: {{ $reviewer->isOverdue() ? 'true' : 'false' }},
            @endif
            @if (isset($deadline) && isset($isProcessOverdue))
                processDeadline: '{{ $deadline->toIso8601String() }}',
                isProcessOverdue: {{ $isProcessOverdue ? 'true' : 'false' }},
            @endif
        };
    </script>
    @vite(['resources/js/pages/review-transaction.js'])
@endsection
