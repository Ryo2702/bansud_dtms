@extends('layouts.app')

@section('title', 'Workflow Management')

@section('content')
    <div class="container mx-auto px-4 py-6">
        {{-- Header --}}
        <div class="flex justify-between items-center mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Transaction</h1>
                <p class="text-gray-600 mt-1">Configure document routing workflows</p>
            </div>
            <a href="{{ route('admin.workflows.create') }}" class="inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-lg transition-colors">
                <i data-lucide="plus" class="w-5 h-5 mr-2"></i>
                Create Workflow
            </a>
        </div>

        {{-- Filter Section --}}
        @php
            $departments = \App\Models\Department::where('status', 1)->orderBy('name')->get();
            $departmentOptions = $departments->pluck('name', 'id')->toArray();
        @endphp

        <x-filter-section
            title="Filters"
            :filters="[
                [
                    'id' => 'searchInput',
                    'label' => 'Search',
                    'type' => 'text',
                    'placeholder' => 'Search by TS# or name...',
                    'onkeyup' => 'applyFilters()',
                ],
                [
                    'id' => 'classificationFilter',
                    'label' => 'Classification',
                    'type' => 'select',
                    'placeholder' => 'All Classifications',
                    'options' => [
                        'simple' => 'Simple',
                        'complex' => 'Complex',
                        'highly_technical' => 'Highly Technical',
                    ],
                ],
                [
                    'id' => 'statusFilter',
                    'label' => 'Status',
                    'type' => 'select',
                    'placeholder' => 'All Status',
                    'options' => [
                        '1' => 'Active',
                        '0' => 'Inactive',
                    ],
                ],
                [
                    'id' => 'timeMethodFilter',
                    'label' => 'Time Method',
                    'type' => 'select',
                    'placeholder' => 'All Methods',
                    'options' => [
                        'calendar_days' => 'Calendar Days',
                        'business_days' => 'Business Days',
                    ],
                ],
                [
                    'id' => 'skipFilter',
                    'label' => 'Step Skipping',
                    'type' => 'select',
                    'placeholder' => 'All Workflows',
                    'options' => [
                        'enabled' => 'Skipping Enabled',
                        'disabled' => 'Skipping Disabled',
                    ],
                ],
                [
                    'id' => 'timeRangeFilter',
                    'label' => 'Processing Time',
                    'type' => 'select',
                    'placeholder' => 'All Durations',
                    'options' => [
                        '0-3' => '0-3 days',
                        '4-7' => '4-7 days',
                        '8+' => '8+ days',
                    ],
                ],
                [
                    'id' => 'originDeptFilter',
                    'label' => 'Origin Department',
                    'type' => 'select',
                    'placeholder' => 'All Departments',
                    'options' => $departmentOptions,
                ],
                [
                    'id' => 'customFilter',
                    'label' => 'Workflow Type',
                    'type' => 'select',
                    'placeholder' => 'All Types',
                    'options' => [
                        'standard' => 'Standard',
                        'custom' => 'Custom',
                    ],
                ],
            ]"
            onFilterChange="applyFilters"
            :showActiveFilters="true"
            :showResultsCount="true"
            resultsText="Showing all workflows"
        />

        {{-- Workflows Table --}}
        <div class="bg-white rounded-lg shadow-md">
            <div class="p-6">
                <x-data-table
                    :headers="[
                        ['label' => 'TS#', 'key' => 'id', 'sortable' => true],
                        ['label' => 'Transaction Name', 'key' => 'name', 'sortable' => true],
                        'Origin Departments',
                        'Steps',
                        'Document',
                        ['label' => 'Classification', 'key' => 'classification', 'sortable' => true],
                        ['label' => 'Estimated Time', 'key' => 'estimated_time', 'sortable' => true],
                        ['label' => 'Status', 'key' => 'status', 'sortable' => true],
                        'Actions'
                    ]"
                    emptyMessage="No workflows found. Create your first workflow to get started."
                    emptyIcon="git-branch">
                    @foreach ($workflows as $workflow)
                        @if(!$workflow->is_archived)
                                    @php
                                        $steps = $workflow->getWorkflowSteps();
                                        $totalMinutes = 0;
                                        foreach ($steps as $step) {
                                            $totalMinutes += $step['expected_processing_minutes'] ?? 0;
                                        }
                                        // Convert to total days for sorting
                                        $totalDays = round($totalMinutes / 1440, 1);

                                        // Calculate classification dynamically
                                        $calculatedClassification = $workflow->getCalculatedClassification();
                                    @endphp
                                    <tr class="hover workflow-row"
                                        data-id="{{ $workflow->id }}"
                                        data-name="{{ strtolower($workflow->transactionType->name ?? $workflow->transaction_name) }}"
                                        data-classification="{{ $calculatedClassification }}"
                                        data-status="{{ $workflow->status ? '1' : '0' }}"
                                        data-time-method="{{ $workflow->time_calculation_method ?? 'calendar_days' }}"
                                        data-skip-enabled="{{ $workflow->allowsSkipping() ? 'enabled' : 'disabled' }}"
                                        data-estimated-days="{{ $totalDays }}"
                                        data-origin-depts="{{ json_encode($workflow->origin_departments ?? []) }}"
                                        data-is-custom="{{ $workflow->isCustomWorkflow() ? 'custom' : 'standard' }}">
                                        {{-- TS# Column --}}
                                        <td class="px-6 py-4 whitespace-nowrap" data-id="{{ $workflow->id }}">
                                            <span class="font-mono font-bold text-primary">{{ $workflow->id }}</span>
                                        </td>
                                        {{-- Transaction Name Column --}}
                                        <td class="px-6 py-4" data-name="{{ $workflow->transactionType->name ?? $workflow->transaction_name }}">
                                            <div>
                                                <div class="flex items-center gap-2">
                                                    <span class="font-medium">{{ $workflow->transactionType->name ?? $workflow->transaction_name }}</span>
                                                    @if ($workflow->isCustomWorkflow())
                                                        <span class="inline-flex items-center px-2 py-0.5 text-xs font-medium bg-blue-100 text-blue-800 rounded" title="Custom workflow created by department head">Custom</span>
                                                    @endif
                                                </div>
                                                @if ($workflow->description)
                                                    <div class="text-xs text-gray-500 mt-1">
                                                        {{ Str::limit($workflow->description, 50) }}</div>
                                                @endif
                                                {{-- Additional info badges --}}
                                                <div class="flex gap-1 mt-2">
                                                    @if ($workflow->allow_return_to_originator)
                                                        <span class="inline-flex items-center p-1 bg-gray-100 text-gray-600 rounded" title="Return to originator enabled">
                                                            <i data-lucide="corner-up-left" class="w-3 h-3"></i>
                                                        </span>
                                                    @endif
                                                    @if ($workflow->allow_return_to_specific_step)
                                                        <span class="inline-flex items-center p-1 bg-gray-100 text-gray-600 rounded" title="Return to specific step enabled">
                                                            <i data-lucide="git-branch" class="w-3 h-3"></i>
                                                        </span>
                                                    @endif
                                                </div>
                                            </div>
                                        </td>
                                        {{-- Origin Departments Column --}}
                                        <td class="px-6 py-4">
                                            @php
                                                $originDeptIds = $workflow->origin_departments ?? [];
                                                $originDepts = \App\Models\Department::whereIn(
                                                    'id',
                                                    $originDeptIds,
                                                )->get();
                                            @endphp
                                            @if ($originDepts->count() > 0)
                                                <button type="button"
                                                    onclick="showOriginDepartmentsModal('{{ $workflow->id }}', {{ json_encode($originDepts->pluck('name')) }})"
                                                    class="flex items-center gap-2 hover:bg-gray-100 px-2 py-1 rounded transition-colors">
                                                    <div class="flex flex-wrap gap-1 max-w-[200px]">
                                                        @foreach ($originDepts->take(2) as $dept)
                                                            <span class="inline-flex items-center px-2 py-1 text-xs font-medium bg-blue-100 text-blue-800 rounded" title="{{ $dept->name }}">
                                                                {{ Str::limit($dept->name, 12) }}
                                                            </span>
                                                        @endforeach
                                                        @if ($originDepts->count() > 2)
                                                            <span class="inline-flex items-center px-2 py-1 text-xs font-medium bg-gray-100 text-gray-600 rounded">+{{ $originDepts->count() - 2 }} more</span>
                                                        @endif
                                                    </div>
                                                    <i data-lucide="external-link" class="w-3 h-3 text-gray-400"></i>
                                                </button>
                                            @else
                                                <span class="text-gray-400 text-sm">All departments</span>
                                            @endif
                                        </td>
                                        {{-- Steps Column --}}
                                        <td class="px-6 py-4">
                                            <button type="button"
                                                onclick="showStepsModal('{{ $workflow->id }}', {{ json_encode($steps) }}, {{ $workflow->allowsSkipping() ? 'true' : 'false' }}, {{ json_encode($workflow->skippable_steps ?? []) }})"
                                                class="hover:bg-gray-100 px-2 py-1 rounded transition-colors w-full text-left">
                                            {{-- Arrow-based Step Flow Design --}}
                                            <div class="flex flex-wrap items-center gap-1">
                                                @foreach ($steps as $index => $step)
                                                    <div class="group relative">
                                                        <div class="flex items-center">
                                                            <div
                                                                class="flex items-center bg-gray-100 rounded-lg px-2 py-1 border border-gray-200 hover:bg-blue-600 hover:text-white transition-colors cursor-pointer">
                                                                <span
                                                                    class="flex items-center justify-center w-5 h-5 rounded-full bg-blue-600 text-white text-xs font-bold mr-1.5">
                                                                    {{ $index + 1 }}
                                                                </span>
                                                                <span
                                                                    class="text-xs font-medium">{{ $step['department_name'] ?? 'Unknown' }}</span>
                                                            </div>
                                                            @if ($index < count($steps) - 1)
                                                                <i data-lucide="arrow-right"
                                                                    class="w-4 h-4 text-blue-600 mx-1 flex-shrink-0"></i>
                                                            @else
                                                                <i data-lucide="check-circle"
                                                                    class="w-4 h-4 text-green-600 ml-1 flex-shrink-0"></i>
                                                            @endif
                                                        </div>

                                                        {{-- Tooltip --}}
                                                        <div
                                                            class="absolute bottom-full left-1/2 transform -translate-x-1/2 mb-2 hidden group-hover:block z-50">
                                                            <div
                                                                class="bg-gray-800 text-white text-xs rounded-lg px-3 py-2 shadow-lg min-w-[180px] max-w-[250px]">
                                                                <div class="font-semibold mb-1">
                                                                    {{ $step['department_name'] ?? 'Unknown' }}</div>
                                                                <div
                                                                    class="flex items-center gap-1 text-gray-300">
                                                                    <i data-lucide="clock" class="w-3 h-3"></i>
                                                                    <span class="time-display" data-minutes="{{ $step['expected_processing_minutes'] ?? 0 }}"></span>
                                                                </div>
                                                                @if (!empty($step['notes']))
                                                                    <div
                                                                        class="mt-1 pt-1 border-t border-gray-600">
                                                                        <div class="text-gray-400 italic">
                                                                            {{ $step['notes'] }}</div>
                                                                    </div>
                                                                @endif
                                                                <div
                                                                    class="absolute top-full left-1/2 transform -translate-x-1/2 -mt-1">
                                                                    <div
                                                                        class="border-8 border-transparent border-t-gray-800">
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                            </button>
                                        </td>
                                        @php
                                            // Get workflow's document tags directly
$workflowTags = $workflow->documentTags()->where('status', true)->get();
                                        @endphp
                                        <td class="px-6 py-4">
                                            @if ($workflowTags->count() > 0)
                                                <div class="flex flex-wrap gap-1 max-w-[200px]">
                                                    @foreach ($workflowTags->take(3) as $tag)
                                                        <span class="badge badge-sm badge-ghost"
                                                            style="background-color: #10b981; color: white;"
                                                            title="{{ $tag->description }}">
                                                            {{ Str::limit($tag->name, 15) }}
                                                        </span>
                                                    @endforeach
                                                    @if ($workflowTags->count() > 3)
                                                        <span class="badge badge-sm badge-ghost">
                                                            +{{ $workflowTags->count() - 3 }} more
                                                        </span>
                                                    @endif
                                                </div>
                                            @else
                                                <span class="text-gray-400 text-sm">No tags</span>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap" data-classification="{{ $calculatedClassification }}">
                                            <div class="flex flex-col gap-1">
                                                <span class="badge {{ $workflow->getCalculatedClassificationBadgeClass() }}"
                                                      title="Total processing time: {{ $totalDays }} days">
                                                    {{ ucfirst(str_replace('_', ' ', $calculatedClassification)) }}
                                                </span>
                                                @if ($workflow->useBusinessDays())
                                                    <span class="badge badge-xs badge-outline" title="Business days calculation ({{ $workflow->getBusinessHoursStart() }} - {{ $workflow->getBusinessHoursEnd() }})">
                                                        <i data-lucide="briefcase" class="w-3 h-3 mr-1"></i>
                                                        <span class="text-xs">Business</span>
                                                    </span>
                                                @else
                                                    <span class="badge badge-xs badge-ghost" title="Calendar days calculation">
                                                        <i data-lucide="calendar" class="w-3 h-3 mr-1"></i>
                                                        <span class="text-xs">Calendar</span>
                                                    </span>
                                                @endif
                                                @if ($workflow->allowsSkipping())
                                                    <span class="badge badge-xs badge-warning" title="{{ count($workflow->skippable_steps ?? []) }} skippable step(s)">
                                                        <i data-lucide="zap" class="w-3 h-3 mr-1"></i>
                                                        <span class="text-xs">Skip</span>
                                                    </span>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap" data-estimated_time="{{ $totalDays }}">
                                            <div class="flex items-center gap-1">
                                                <i data-lucide="clock" class="w-4 h-4 text-gray-500"></i>
                                                <span class="font-medium time-display" data-minutes="{{ $totalMinutes }}"></span>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap" data-status="{{ $workflow->status ? '1' : '0' }}">
                                            <label class="swap">
                                                <input type="checkbox" {{ $workflow->status ? 'checked' : '' }}
                                                    onchange="toggleStatus('{{ $workflow->id }}')">
                                                <span class="swap-on badge badge-success">Active</span>
                                                <span class="swap-off badge badge-ghost">Inactive</span>
                                            </label>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-right">
                                            <div class="flex gap-1 justify-end">
                                                <div class="relative">
                                                    <button type="button"
                                                        class="group inline-flex items-center justify-center w-8 h-8 rounded-md text-gray-600 hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-primary"
                                                        aria-haspopup="true" aria-expanded="false"
                                                        aria-controls="workflow-actions-{{ $workflow->id }}"
                                                        onclick="toggleDropdown(event, 'workflow-actions-{{ $workflow->id }}')">
                                                        <i data-lucide="ellipsis-vertical"
                                                            class="w-4 h-4 text-gray-600 group-hover:text-gray-800"></i>
                                                    </button>

                                                    <ul id="workflow-actions-{{ $workflow->id }}"
                                                        class="hidden absolute right-0 mt-2 w-52 bg-white rounded-md shadow-lg border border-gray-200 p-2 z-50"
                                                        role="menu" aria-hidden="true">
                                                        <li role="none">
                                                            <a href="{{ route('admin.workflows.edit', $workflow) }}"
                                                                class="flex items-center gap-2 px-3 py-2 rounded hover:bg-gray-100"
                                                                role="menuitem">
                                                                <i data-lucide="edit" class="w-4 h-4 text-gray-600"></i>
                                                                <span>Edit</span>
                                                            </a>
                                                        </li>
                                                        <li role="none">
                                                            @if ($workflow->is_archived)
                                                                <button type="button"
                                                                    onclick="unarchiveWorkflow('{{ $workflow->id }}')"
                                                                    class="w-full text-left flex items-center gap-2 px-3 py-2 rounded hover:bg-gray-100"
                                                                    role="menuitem">
                                                                    <i data-lucide="archive-restore"
                                                                        class="w-4 h-4 text-gray-600"></i>
                                                                    <span>Unarchive</span>
                                                                </button>
                                                            @else
                                                                <button type="button"
                                                                    onclick="archiveWorkflow('{{ $workflow->id }}')"
                                                                    class="w-full text-left flex items-center gap-2 px-3 py-2 rounded hover:bg-gray-100"
                                                                    role="menuitem">
                                                                    <i data-lucide="archive"
                                                                        class="w-4 h-4 text-gray-600"></i>
                                                                    <span>Archive</span>
                                                                </button>
                                                            @endif
                                                        </li>
                                                    </ul>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                        @endif
                                @endforeach
                </x-data-table>
            </div>
        </div>
    </div>
    <script>
        // Helper function to convert minutes to readable format
        function formatTimeFromMinutes(totalMinutes) {
            const days = Math.floor(totalMinutes / 1440);
            const remainingAfterDays = totalMinutes % 1440;
            const hours = Math.floor(remainingAfterDays / 60);
            const remainingAfterHours = remainingAfterDays % 60;
            const minutes = Math.floor(remainingAfterHours);
            const seconds = Math.round((remainingAfterHours - minutes) * 60);

            const parts = [];
            if (days > 0) parts.push(`${days}d`);
            if (hours > 0) parts.push(`${hours}h`);
            if (minutes > 0) parts.push(`${minutes}m`);
            if (seconds > 0) parts.push(`${seconds}s`);

            return parts.length > 0 ? parts.join(' ') : '0m';
        }

        function toggleStatus(workflowId) {
            fetch(`{{ url('admin/workflows') }}/${workflowId}/toggle-status`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                }
            }).then(r => r.json()).then(data => {
                if (!data.success) alert(data.message || 'Error updating status');
            });
        }

        function archiveWorkflow(workflowId) {
            if (confirm('Are you sure you want to archive this workflow?')) {
                fetch(`{{ url('admin/workflows') }}/${workflowId}/archive`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                }).then(r => r.json()).then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert(data.message || 'Error archiving workflow');
                    }
                });
            }
        }

        function unarchiveWorkflow(workflowId) {
            if (confirm('Are you sure you want to unarchive this workflow?')) {
                fetch(`{{ url('admin/workflows') }}/${workflowId}/unarchive`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                }).then(r => r.json()).then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert(data.message || 'Error unarchiving workflow');
                    }
                });
            }
        }

        function toggleDropdown(event, id) {
            event.stopPropagation();
            const el = document.getElementById(id);
            // Close other dropdowns
            document.querySelectorAll('[id^="workflow-actions-"]').forEach(other => {
                if (other.id !== id) other.classList.add('hidden');
            });
            const isHidden = el.classList.contains('hidden');
            if (isHidden) {
                el.classList.remove('hidden');
                el.setAttribute('aria-hidden', 'false');
            } else {
                el.classList.add('hidden');
                el.setAttribute('aria-hidden', 'true');
            }
            event.currentTarget.setAttribute('aria-expanded', String(!isHidden));
        }

        document.addEventListener('click', () => {
            document.querySelectorAll('[id^="workflow-actions-"]').forEach(el => {
                el.classList.add('hidden');
                el.setAttribute('aria-hidden', 'true');
            });
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                document.querySelectorAll('[id^="workflow-actions-"]').forEach(el => {
                    el.classList.add('hidden');
                    el.setAttribute('aria-hidden', 'true');
                });
            }
        });

        // Show Origin Departments Modal
        function showOriginDepartmentsModal(workflowId, departments) {
            const modal = document.getElementById('originDepartmentsModal');
            const title = document.getElementById('originDepartmentsModalTitle');
            const content = document.getElementById('originDepartmentsModalContent');

            title.textContent = `Origin Departments (TS#${workflowId})`;

            let html = '<div class="grid grid-cols-1 md:grid-cols-2 gap-2">';
            departments.forEach(dept => {
                html += `
                    <div class="flex items-center gap-2 p-3 bg-blue-50 border border-blue-200 rounded-lg">
                        <i data-lucide="building-2" class="w-5 h-5 text-blue-600"></i>
                        <span class="font-medium text-gray-900">${dept}</span>
                    </div>
                `;
            });
            html += '</div>';

            content.innerHTML = html;
            modal.showModal();

            // Reinitialize Lucide icons
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        }

        // Show Steps Modal
        function showStepsModal(workflowId, steps, allowsSkipping = false, skippableSteps = []) {
            const modal = document.getElementById('stepsModal');
            const title = document.getElementById('stepsModalTitle');
            const content = document.getElementById('stepsModalContent');

            title.textContent = `Workflow Steps (TS#${workflowId})`;

            let html = '';

            // Add skipping info if enabled
            if (allowsSkipping && skippableSteps.length > 0) {
                html += `
                    <div class="alert alert-info mb-4">
                        <i data-lucide="zap" class="w-5 h-5"></i>
                        <span>Step skipping is enabled for this workflow</span>
                    </div>
                `;
            }

            html += '<div class="space-y-4">';
            steps.forEach((step, index) => {
                const timeFormatted = formatTimeFromMinutes(step.expected_processing_minutes || 0);
                const isLast = index === steps.length - 1;
                const stepNumber = index + 1;
                const isSkippable = skippableSteps.includes(stepNumber);

                html += `
                    <div class="relative">
                        <div class="flex items-start gap-4 p-4 bg-gray-50 border border-gray-200 rounded-lg hover:bg-gray-100 transition-colors ${isSkippable ? 'border-l-4 border-l-warning' : ''}">
                            <div class="flex-shrink-0">
                                <div class="flex items-center justify-center w-8 h-8 rounded-full bg-primary text-primary-content font-bold">
                                    ${stepNumber}
                                </div>
                            </div>
                            <div class="flex-grow">
                                <div class="flex items-center gap-2 mb-1">
                                    <h4 class="font-semibold text-gray-900">${step.department_name || 'Unknown Department'}</h4>
                                    ${isSkippable ? '<span class="badge badge-xs badge-warning">Skippable</span>' : ''}
                                </div>
                                <div class="flex items-center gap-4 text-sm text-gray-600 mb-2">
                                    <div class="flex items-center gap-1">
                                        <i data-lucide="clock" class="w-4 h-4"></i>
                                        <span class="font-medium">${timeFormatted}</span>
                                    </div>
                                </div>
                                ${step.notes ? `<p class="text-sm text-gray-600 mt-2">${step.notes}</p>` : ''}
                            </div>
                            <div class="flex-shrink-0">
                                ${isLast ? '<i data-lucide="check-circle" class="w-6 h-6 text-success"></i>' : '<i data-lucide="arrow-down" class="w-6 h-6 text-primary"></i>'}
                            </div>
                        </div>
                    </div>
                `;
            });
            html += '</div>';

            content.innerHTML = html;
            modal.showModal();

            // Reinitialize Lucide icons
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        }

        // Initialize Lucide icons and format time displays
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }

            // Format all time displays
            document.querySelectorAll('.time-display').forEach(function(element) {
                const minutes = parseInt(element.getAttribute('data-minutes')) || 0;
                element.textContent = formatTimeFromMinutes(minutes);
            });
        });

        // Filter functionality
        function applyFilters() {
            const searchTerm = document.getElementById('searchInput').value.toLowerCase();
            const classificationFilter = document.getElementById('classificationFilter').value;
            const statusFilter = document.getElementById('statusFilter').value;
            const timeMethodFilter = document.getElementById('timeMethodFilter').value;
            const skipFilter = document.getElementById('skipFilter').value;
            const timeRangeFilter = document.getElementById('timeRangeFilter').value;
            const originDeptFilter = document.getElementById('originDeptFilter').value;
            const customFilter = document.getElementById('customFilter').value;

            const rows = document.querySelectorAll('.workflow-row');
            let visibleCount = 0;
            const activeFilters = [];

            rows.forEach(row => {
                let show = true;

                // Search filter
                if (searchTerm) {
                    const id = row.dataset.id.toLowerCase();
                    const name = row.dataset.name;
                    if (!id.includes(searchTerm) && !name.includes(searchTerm)) {
                        show = false;
                    }
                }

                // Classification filter
                if (classificationFilter && row.dataset.classification !== classificationFilter) {
                    show = false;
                }

                // Status filter
                if (statusFilter && row.dataset.status !== statusFilter) {
                    show = false;
                }

                // Time method filter
                if (timeMethodFilter && row.dataset.timeMethod !== timeMethodFilter) {
                    show = false;
                }

                // Skip filter
                if (skipFilter && row.dataset.skipEnabled !== skipFilter) {
                    show = false;
                }

                // Time range filter
                if (timeRangeFilter) {
                    const days = parseFloat(row.dataset.estimatedDays);
                    if (timeRangeFilter === '0-3' && (days < 0 || days > 3)) {
                        show = false;
                    } else if (timeRangeFilter === '4-7' && (days < 4 || days > 7)) {
                        show = false;
                    } else if (timeRangeFilter === '8+' && days < 8) {
                        show = false;
                    }
                }

                // Origin department filter
                if (originDeptFilter) {
                    const originDepts = JSON.parse(row.dataset.originDepts || '[]');
                    if (originDepts.length > 0 && !originDepts.includes(parseInt(originDeptFilter))) {
                        show = false;
                    }
                }

                // Custom workflow filter
                if (customFilter && row.dataset.isCustom !== customFilter) {
                    show = false;
                }

                // Show/hide row
                if (show) {
                    row.style.display = '';
                    visibleCount++;
                } else {
                    row.style.display = 'none';
                }
            });

            // Update results count
            const totalCount = rows.length;
            const resultsCount = document.getElementById('resultsCount');
            if (visibleCount === totalCount) {
                resultsCount.textContent = `Showing all ${totalCount} workflows`;
            } else {
                resultsCount.textContent = `Showing ${visibleCount} of ${totalCount} workflows`;
            }

            // Update active filters summary
            updateActiveFiltersSummary({
                search: searchTerm,
                classification: classificationFilter,
                status: statusFilter,
                timeMethod: timeMethodFilter,
                skip: skipFilter,
                timeRange: timeRangeFilter,
                originDept: originDeptFilter,
                custom: customFilter
            });

            // Reinitialize Lucide icons for visible rows
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        }

        function updateActiveFiltersSummary(filters) {
            const container = document.getElementById('activeFiltersContainer');
            const summary = document.getElementById('activeFiltersSummary');
            const badges = [];

            if (filters.search) {
                badges.push(`<span class="badge badge-sm badge-primary gap-1">
                    Search: "${filters.search}"
                    <button onclick="clearFilter('searchInput')" class="hover:text-error">×</button>
                </span>`);
            }

            if (filters.classification) {
                const label = filters.classification.replace('_', ' ');
                badges.push(`<span class="badge badge-sm badge-primary gap-1">
                    ${label.charAt(0).toUpperCase() + label.slice(1)}
                    <button onclick="clearFilter('classificationFilter')" class="hover:text-error">×</button>
                </span>`);
            }

            if (filters.status) {
                const label = filters.status === '1' ? 'Active' : 'Inactive';
                badges.push(`<span class="badge badge-sm badge-primary gap-1">
                    ${label}
                    <button onclick="clearFilter('statusFilter')" class="hover:text-error">×</button>
                </span>`);
            }

            if (filters.timeMethod) {
                const label = filters.timeMethod === 'business_days' ? 'Business Days' : 'Calendar Days';
                badges.push(`<span class="badge badge-sm badge-primary gap-1">
                    ${label}
                    <button onclick="clearFilter('timeMethodFilter')" class="hover:text-error">×</button>
                </span>`);
            }

            if (filters.skip) {
                const label = filters.skip === 'enabled' ? 'Skipping Enabled' : 'Skipping Disabled';
                badges.push(`<span class="badge badge-sm badge-primary gap-1">
                    ${label}
                    <button onclick="clearFilter('skipFilter')" class="hover:text-error">×</button>
                </span>`);
            }

            if (filters.timeRange) {
                badges.push(`<span class="badge badge-sm badge-primary gap-1">
                    ${filters.timeRange} days
                    <button onclick="clearFilter('timeRangeFilter')" class="hover:text-error">×</button>
                </span>`);
            }

            if (filters.originDept) {
                const select = document.getElementById('originDeptFilter');
                const label = select.options[select.selectedIndex].text;
                badges.push(`<span class="badge badge-sm badge-primary gap-1">
                    Dept: ${label}
                    <button onclick="clearFilter('originDeptFilter')" class="hover:text-error">×</button>
                </span>`);
            }

            if (filters.custom) {
                const label = filters.custom === 'custom' ? 'Custom' : 'Standard';
                badges.push(`<span class="badge badge-sm badge-primary gap-1">
                    ${label}
                    <button onclick="clearFilter('customFilter')" class="hover:text-error">×</button>
                </span>`);
            }

            if (badges.length > 0) {
                container.innerHTML = badges.join('');
                summary.classList.remove('hidden');
            } else {
                summary.classList.add('hidden');
            }
        }

        function clearFilter(filterId) {
            const element = document.getElementById(filterId);
            if (element) {
                element.value = '';
                applyFilters();
            }
        }

        function clearFilters() {
            document.getElementById('searchInput').value = '';
            document.getElementById('classificationFilter').value = '';
            document.getElementById('statusFilter').value = '';
            document.getElementById('timeMethodFilter').value = '';
            document.getElementById('skipFilter').value = '';
            document.getElementById('timeRangeFilter').value = '';
            document.getElementById('originDeptFilter').value = '';
            document.getElementById('customFilter').value = '';
            applyFilters();
        }
    </script>

    {{-- Origin Departments Modal --}}
    <x-modal id="originDepartmentsModal" size="lg">
        <div class="p-2">
            <h3 id="originDepartmentsModalTitle" class="text-xl font-bold text-gray-900 mb-4">Origin Departments</h3>
            <div id="originDepartmentsModalContent" class="min-h-[200px]">
                <!-- Content will be populated by JavaScript -->
            </div>
        </div>
        <x-slot name="actions">
            <button type="button" onclick="window.originDepartmentsModal.close()" class="btn btn-ghost">Close</button>
        </x-slot>
    </x-modal>

    {{-- Steps Modal --}}
    <x-modal id="stepsModal" size="xl">
        <div class="p-2">
            <h3 id="stepsModalTitle" class="text-xl font-bold text-gray-900 mb-4">Workflow Steps</h3>
            <div id="stepsModalContent" class="min-h-[300px]">
                <!-- Content will be populated by JavaScript -->
            </div>
        </div>
        <x-slot name="actions">
            <button type="button" onclick="window.stepsModal.close()" class="btn btn-ghost">Close</button>
        </x-slot>
    </x-modal>
@endsection
