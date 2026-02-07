@extends('layouts.app')

@section('title', 'Create Transaction')

@section('content')
    <x-container>
        <div class="mb-6">
            <div class="flex items-center gap-2 text-sm text-gray-500 mb-2">
                <a href="{{ route('transactions.list') }}" class="hover:text-primary">My Transactions</a>
                <i data-lucide="chevron-right" class="w-4 h-4"></i>
                <span>Create</span>
            </div>
            <h1 class="text-3xl font-bold">Create Transaction</h1>
            <p class="text-gray-600 mt-1" id="workflowDescription">Select a transaction type to begin</p>
        </div>

        {{-- Validation Errors --}}
        @if ($errors->any())
            <div class="bg-red-50 border-l-4 border-red-500 p-4 mb-6 rounded-lg">
                <div class="flex items-start">
                    <i data-lucide="alert-circle" class="w-5 h-5 text-red-500 mr-3 mt-0.5"></i>
                    <div class="flex-1">
                        <h3 class="text-red-800 font-semibold mb-2">Please correct the following errors:</h3>
                        <ul class="list-disc list-inside text-red-700 space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        @endif

        <form action="{{ route('transactions.store') }}" method="POST" enctype="multipart/form-data"
            id="createTransactionForm">
            @csrf
            <input type="hidden" name="workflow_id" id="selectedWorkflowId" value="{{ old('workflow_id') }}">

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                {{-- Main Form --}}
                <div class="lg:col-span-2 space-y-6">
                    {{-- Combined Workflow Information & Progress --}}
                    <x-card title="Workflow Information & Progress" id="workflowInfoProgressCard" style="display: none;">
                        <div class="space-y-4">
                            {{-- Workflow Details --}}
                            <div class="bg-gradient-to-r from-blue-50 to-indigo-50 p-4 rounded-lg border-2 border-blue-200">
                                <h3 class="text-lg font-bold text-blue-900 mb-3 flex items-center gap-2">
                                    <i data-lucide="info" class="w-5 h-5"></i>
                                    <span id="workflowName">Workflow Details</span>
                                </h3>
                                <div class="grid grid-cols-2 gap-4">
                                    <div id="classificationContainer" style="display: none;">
                                        <dt class="text-xs text-gray-600 mb-1">Classification</dt>
                                        <dd id="classificationBadge"></dd>
                                    </div>
                                    <div id="timeMethodContainer" style="display: none;">
                                        <dt class="text-xs text-gray-600 mb-1">Time Calculation</dt>
                                        <dd id="timeMethodBadge"></dd>
                                    </div>
                                    <div id="stepSkippingContainer" style="display: none;">
                                        <dt class="text-xs text-gray-600 mb-1">Step Skipping</dt>
                                        <dd id="stepSkippingBadge"></dd>
                                    </div>
                                    <div>
                                        <dt class="text-xs text-gray-600 mb-1">Total Steps</dt>
                                        <dd class="text-sm font-bold text-blue-900" id="sidebarStepCount">0</dd>
                                    </div>
                                    <div>
                                        <dt class="text-xs text-gray-600 mb-1">Estimated Time</dt>
                                        <dd class="text-sm font-bold text-blue-900" id="estimatedTime">-</dd>
                                    </div>
                                </div>
                                <div id="workflowDescriptionContainer" class="mt-3 pt-3 border-t border-blue-200" style="display: none;">
                                    <dt class="text-xs text-gray-600 mb-1">Description</dt>
                                    <dd class="text-sm text-gray-700" id="workflowDescriptionText"></dd>
                                </div>
                            </div>

                            {{-- Workflow Progress Timeline --}}
                            <div>
                                <h3 class="text-sm font-semibold text-gray-700 mb-3 flex items-center gap-2">
                                    <i data-lucide="route" class="w-4 h-4"></i>
                                    Workflow Route
                                </h3>
                                <div id="workflowStepsTimeline" class="space-y-3">
                                    <p class="text-sm text-gray-500 text-center py-4">
                                        Select a transaction type to view workflow progress
                                    </p>
                                </div>
                            </div>

                            {{-- Workflow Summary --}}
                            <div id="workflowSummary" class="bg-gray-50 p-4 rounded-lg border border-gray-200" style="display: none;">
                                <h3 class="text-sm font-semibold text-gray-700 mb-3">Summary</h3>
                                <dl class="grid grid-cols-2 gap-3">
                                    <div class="flex justify-between text-sm">
                                        <dt class="text-gray-600">Total Steps:</dt>
                                        <dd class="font-bold text-gray-900" id="totalStepsCount">0</dd>
                                    </div>
                                    <div class="flex justify-between text-sm">
                                        <dt class="text-gray-600">Departments:</dt>
                                        <dd class="font-bold text-gray-900" id="totalDepartments">0</dd>
                                    </div>
                                    <div class="flex justify-between text-sm">
                                        <dt class="text-gray-600">Estimated Time:</dt>
                                        <dd class="font-bold text-gray-900" id="totalEstimatedTime">-</dd>
                                    </div>
                                    <div class="flex justify-between text-sm">
                                        <dt class="text-gray-600">Document Tags:</dt>
                                        <dd class="font-bold text-gray-900" id="totalDocumentTags">0</dd>
                                    </div>
                                </dl>
                            </div>
                        </div>
                    </x-card>

                    {{-- Transaction Type Selection --}}
                    <x-card title="Transaction Type">
                        {{-- Debug Output --}}
                        @if(config('app.debug'))
                            <div class="mb-4 p-4 bg-yellow-50 border border-yellow-200 rounded text-xs">
                                <strong>Debug Info:</strong><br>
                                Workflows Count: {{ $workflows->count() }}<br>
                                WorkflowsData Count: {{ count($workflowsData) }}<br>
                                @if($workflows->count() > 0)
                                    <strong>First Workflow:</strong><br>
                                    ID: {{ $workflows->first()->id }}<br>
                                    Name: {{ $workflows->first()->transactionType?->name ?? 'N/A' }}<br>
                                    Has in WorkflowsData: {{ isset($workflowsData[$workflows->first()->id]) ? 'Yes' : 'No' }}
                                @endif
                            </div>
                        @endif

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Select Transaction Type <span class="text-red-500">*</span>
                            </label>
                            <select name="transaction_type" id="transactionTypeSelect"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                required onchange="handleTransactionTypeChange()">
                                <option value="">-- Select Transaction Type --</option>
                                @foreach($workflows as $workflow)
                                    <option value="{{ $workflow->id }}"
                                        data-workflow='@json($workflowsData[$workflow->id] ?? null)'>
                                        {{ $workflow->id }} - {{ $workflow->transactionType?->name ?? $workflow->display_transaction_name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('workflow_id')
                                <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </x-card>

                    {{-- Transaction Details --}}
                    <x-card title="Transaction Details" id="transactionDetailsCard" style="display: none;">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            {{-- Requested By (Who needs this transaction) --}}
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Requested By <span class="text-red-500">*</span>
                                    <span class="text-xs text-gray-500">(Who needs this)</span>
                                </label>
                                <select name="requested_by" id="requestedBySelect" required
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                    onchange="updateRequestedBySelect()">
                                    <option value="user_{{ auth()->id() }}" selected>
                                        Head ({{ auth()->user()->name }})
                                    </option>
                                    @foreach($assignStaff as $staff)
                                        <option value="staff_{{ $staff->id }}"
                                            data-staff-id="{{ $staff->id }}"
                                            data-department-id="{{ $staff->department_id }}"
                                            {{ old('requested_by') == 'staff_' . $staff->id ? 'selected' : '' }}>
                                            {{ $staff->full_name }} - {{ $staff->position ?? 'Staff' }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('requested_by')
                                    <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                                @enderror
                                <p class="text-xs text-gray-500 mt-1">
                                    Select who actually needs this transaction. You can create it on behalf of others.
                                </p>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Level of Urgency <span class="text-red-500">*</span>
                                </label>
                                <select name="level_of_urgency"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                    required>
                                    <option value="normal" {{ old('level_of_urgency') == 'normal' ? 'selected' : '' }}>
                                        Normal</option>
                                    <option value="urgent" {{ old('level_of_urgency') == 'urgent' ? 'selected' : '' }}>
                                        Urgent</option>
                                    <option value="highly_urgent"
                                        {{ old('level_of_urgency') == 'highly_urgent' ? 'selected' : '' }}>Highly Urgent
                                    </option>
                                </select>
                                @error('level_of_urgency')
                                    <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Assign Staff <span class="text-red-500">*</span> <span class="text-xs text-gray-500">(Who will handle this)</span>
                                </label>
                                <div class="flex gap-2">
                                    <select name="assign_staff_id" id="assignStaffSelect" required
                                        class="flex-1 px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                        <option value="">-- Select Staff --</option>
                                        @foreach ($assignStaff as $staff)
                                            <option value="{{ $staff->id }}"
                                                {{ old('assign_staff_id') == $staff->id ? 'selected' : '' }}>
                                                {{ $staff->full_name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <button type="button" onclick="openCreateStaffModal()"
                                        class="px-3 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 flex items-center gap-1 whitespace-nowrap"
                                        title="Add New Staff">
                                        <i data-lucide="user-plus" class="w-4 h-4"></i>
                                        <span class="hidden sm:inline">Add</span>
                                    </button>
                                </div>
                                @error('assign_staff_id')
                                    <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="mt-4" id="requiredDocumentsDisplay" style="display: none;">
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <i data-lucide="file-text" class="w-4 h-4 inline"></i>
                                Required Document Attachment:
                            </label>
                            <div class="border border-gray-300 rounded-lg p-4 bg-gray-50">
                                <div id="requiredDocumentsList" class="space-y-2">
                                    <p class="text-sm text-gray-500 text-center py-2">Select a transaction type to view required documents</p>
                                </div>
                            </div>
                        </div>
                    </x-card>
                </div>

                {{-- Sidebar --}}
                <div class="space-y-6">
                    {{-- Actions --}}
                    <x-card>
                        <div class="space-y-3">
                            <button type="submit"
                                class="w-full px-4 py-2 bg-blue-600 text-white font-medium rounded-lg hover:bg-blue-700 flex items-center justify-center gap-2">
                                <i data-lucide="send" class="w-4 h-4"></i>
                                Submit Transaction
                            </button>
                            <a href="{{ route('transactions.my') }}"
                                class="block w-full px-4 py-2 text-gray-700 font-medium rounded-lg hover:bg-gray-100 text-center">
                                Cancel
                            </a>
                        </div>
                    </x-card>
                </div>
            </div>
        </form>
    </x-container>


    {{-- Modal for Creating Staff --}}
    <x-modal id="createStaffModal" title="Add New Staff" size="md">
        <form id="createStaffForm">
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        First Name <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="staffFirstName" name="first_name"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                        placeholder="e.g., Juan" required>
                    <p id="staffFirstNameError" class="text-red-500 text-sm mt-1 hidden"></p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Last Name <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="staffLastName" name="last_name"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                        placeholder="e.g., Dela Cruz" required>
                    <p id="staffLastNameError" class="text-red-500 text-sm mt-1 hidden"></p>
                </div>
            </div>
        </form>
        <x-slot name="actions">
            <button type="button" onclick="createStaffModal.close()"
                class="px-4 py-2 text-gray-700 font-medium rounded-lg hover:bg-gray-100">
                Cancel
            </button>
            <button type="button" onclick="saveNewStaff()" id="saveStaffBtn"
                class="px-4 py-2 bg-green-600 text-white font-medium rounded-lg hover:bg-green-700">
                <span id="saveStaffBtnText">Create Staff</span>
            </button>
        </x-slot>
    </x-modal>
@endsection

@push('scripts')
        <script>
            // Workflows data from server
            const workflowsData = @json($workflowsData);
            const departments = @json($departments);
            const documentTags = @json($documentTags);

            let currentWorkflowData = null;
            let workflowId = null;

            console.log('=== Workflows Data ===', workflowsData);
            console.log('=== Departments ===', departments);

            // Handle transaction type selection change
            window.handleTransactionTypeChange = function() {
                const select = document.getElementById('transactionTypeSelect');
                const selectedOption = select.options[select.selectedIndex];

                if (!selectedOption.value) {
                    // No workflow selected
                    hideAllForms();
                    document.getElementById('workflowDescription').textContent = 'Select a transaction type to begin';
                    return;
                }

                // Get workflow data from the option's data attribute
                currentWorkflowData = JSON.parse(selectedOption.getAttribute('data-workflow'));
                console.log('Selected Workflow:', currentWorkflowData);

                // Update global variables
                workflowId = currentWorkflowData.id;

                // Update hidden input
                document.getElementById('selectedWorkflowId').value = workflowId;

                // Update page description
                document.getElementById('workflowDescription').textContent = currentWorkflowData.transaction_name;

                // Show forms
                showAllForms();

                // Update workflow progress visualization
                updateWorkflowProgress(currentWorkflowData);

                // Update workflow information sidebar
                updateWorkflowInformation(currentWorkflowData);

                // Update required documents display
                updateRequiredDocumentsDisplay(currentWorkflowData);
            };

            function hideAllForms() {
                document.getElementById('transactionDetailsCard').style.display = 'none';
                document.getElementById('workflowInfoProgressCard').style.display = 'none';
            }

            function showAllForms() {
                document.getElementById('transactionDetailsCard').style.display = 'block';
                document.getElementById('workflowInfoProgressCard').style.display = 'block';
            }

            function updateWorkflowProgress(workflow) {
                const timelineContainer = document.getElementById('workflowStepsTimeline');
                const summaryContainer = document.getElementById('workflowSummary');

                console.log('===== Workflow Progress Debug =====');
                console.log('Workflow:', workflow);
                console.log('Steps:', workflow.steps);

                if (!workflow.steps || workflow.steps.length === 0) {
                    timelineContainer.innerHTML = '<p class="text-sm text-gray-500 text-center py-4">No workflow steps available</p>';
                    summaryContainer.style.display = 'none';
                    return;
                }

                // Build timeline HTML with origin department as step 1
                let timelineHTML = '';
                let totalHours = 0;
                const departmentsSet = new Set();
                const documentTagsSet = new Set();

                // Add origin department as Step 1
                const originDept = '{{ auth()->user()->department->name ?? "Your Department" }}';
                departmentsSet.add(originDept);

                timelineHTML += `
                    <div class="flex gap-3">
                        <div class="flex flex-col items-center">
                            <div class="w-8 h-8 rounded-full bg-purple-500 text-white flex items-center justify-center text-sm font-bold flex-shrink-0">
                                <i data-lucide="home" class="w-4 h-4"></i>
                            </div>
                            <div class="w-0.5 h-full bg-purple-200 my-1"></div>
                        </div>
                        <div class="flex-1 pb-4">
                            <div class="bg-purple-50 rounded-lg p-3 border-2 border-purple-300">
                                <div class="flex items-center gap-2 mb-1">
                                    <span class="text-xs font-bold text-purple-700 bg-purple-200 px-2 py-0.5 rounded">STEP 1 - ORIGIN</span>
                                </div>
                                <div class="font-medium text-sm text-purple-900">${originDept}</div>
                                <div class="text-xs text-purple-700 mt-1">
                                    <i data-lucide="file-plus" class="w-3 h-3 inline"></i> Transaction Creation
                                </div>
                            </div>
                        </div>
                    </div>
                `;

                // Add workflow steps (starting from step 2)
                workflow.steps.forEach((step, index) => {
                    console.log(`Step ${index + 2}:`, step);
                    console.log(`- Time Value: ${step.process_time_value} (${typeof step.process_time_value})`);
                    console.log(`- Time Unit: ${step.process_time_unit}`);

                    const stepNumber = index + 2; // Origin is step 1
                    const isLast = index === workflow.steps.length - 1;

                    // Calculate time
                    const timeValue = parseInt(step.process_time_value) || 0;
                    const timeUnit = step.process_time_unit || 'days';
                    let stepHours = 0;

                    console.log(`- Parsed Time Value: ${timeValue}`);
                    console.log(`- Final Time Unit: ${timeUnit}`);

                    switch(timeUnit) {
                        case 'minutes': stepHours = timeValue / 60; break;
                        case 'hours': stepHours = timeValue; break;
                        case 'days': stepHours = timeValue * 24; break;
                        case 'weeks': stepHours = timeValue * 24 * 7; break;
                    }
                    totalHours += stepHours;
                    console.log(`- Step Hours: ${stepHours}, Total Hours: ${totalHours}`);

                    // Track unique departments
                    if (step.department_name) {
                        departmentsSet.add(step.department_name);
                    }

                    // Track document tags
                    if (step.document_tags && Array.isArray(step.document_tags)) {
                        step.document_tags.forEach(tag => {
                            const tagObj = documentTags.find(t => t.id === tag);
                            if (tagObj) documentTagsSet.add(tagObj.name);
                        });
                    }

                    const departmentName = step.department_name || 'Unknown Department';
                    const departmentHead = step.department_head || 'No head assigned';

                    // Format time display with minutes:seconds for values less than 1 day
                    let timeDisplay = '';
                    if (timeUnit === 'minutes') {
                        const mins = Math.floor(timeValue);
                        const secs = Math.round((timeValue - mins) * 60);
                        timeDisplay = `${mins}m ${secs}s`;
                    } else {
                        timeDisplay = `${timeValue} ${timeUnit}`;
                    }

                    // Build document tags HTML
                    let tagsHTML = '';
                    if (step.document_tags && step.document_tags.length > 0) {
                        tagsHTML = '<div class="mt-2"><div class="text-xs text-gray-500 mb-1"><i data-lucide="file-text" class="w-3 h-3 inline"></i> Required Documents:</div><div class="flex flex-wrap gap-1">';
                        step.document_tags.forEach(tagId => {
                            const tag = documentTags.find(t => t.id === tagId);
                            if (tag) {
                                tagsHTML += `<span class="inline-block px-2 py-1 text-xs rounded-full bg-green-100 text-green-800">${tag.name}</span>`;
                            }
                        });
                        tagsHTML += '</div></div>';
                    }

                    timelineHTML += `
                        <div class="flex gap-3">
                            <div class="flex flex-col items-center">
                                <div class="w-8 h-8 rounded-full bg-blue-500 text-white flex items-center justify-center text-sm font-bold flex-shrink-0">
                                    ${stepNumber}
                                </div>
                                ${!isLast ? '<div class="w-0.5 h-full bg-blue-200 my-1"></div>' : ''}
                            </div>
                            <div class="flex-1 pb-4">
                                <div class="bg-gray-50 rounded-lg p-3 border border-gray-200">
                                    <div class="font-medium text-sm text-gray-900">${departmentName}</div>
                                    <div class="text-xs text-gray-600 mt-1">
                                        <i data-lucide="user" class="w-3 h-3 inline"></i> ${departmentHead}
                                    </div>
                                    <div class="text-xs text-gray-500 mt-1">
                                        <i data-lucide="clock" class="w-3 h-3 inline"></i> ${timeDisplay}
                                    </div>
                                    ${tagsHTML}
                                    ${step.notes ? `<div class="text-xs text-gray-600 mt-2 italic">${step.notes}</div>` : ''}
                                </div>
                            </div>
                        </div>
                    `;
                });

                timelineContainer.innerHTML = timelineHTML;

                // Update summary (include origin in count)
                document.getElementById('totalStepsCount').textContent = workflow.steps.length + 1;
                document.getElementById('totalDepartments').textContent = departmentsSet.size;
                document.getElementById('totalEstimatedTime').textContent = formatTime(totalHours);
                document.getElementById('totalDocumentTags').textContent = documentTagsSet.size;
                summaryContainer.style.display = 'block';

                // Re-initialize lucide icons
                if (typeof lucide !== 'undefined') {
                    lucide.createIcons();
                }
            }

            function updateWorkflowInformation(workflow) {
                document.getElementById('workflowName').textContent = workflow.transaction_name;

                // Description
                if (workflow.description) {
                    document.getElementById('workflowDescriptionContainer').style.display = 'block';
                    document.getElementById('workflowDescriptionText').textContent = workflow.description;
                } else {
                    document.getElementById('workflowDescriptionContainer').style.display = 'none';
                }

                // Classification
                if (workflow.classification) {
                    const classificationLabels = @json($classificationLabels);
                    const classColors = {
                        'simple': 'bg-green-100 text-green-800 border-green-300',
                        'complex': 'bg-yellow-100 text-yellow-800 border-yellow-300',
                        'highly_technical': 'bg-red-100 text-red-800 border-red-300'
                    };
                    const color = classColors[workflow.classification] || 'bg-gray-100 text-gray-800 border-gray-300';
                    const label = classificationLabels[workflow.classification] || workflow.classification;

                    document.getElementById('classificationContainer').style.display = 'block';
                    document.getElementById('classificationBadge').innerHTML =
                        `<span class="inline-flex items-center px-2 py-1 text-xs font-semibold rounded-full border-2 ${color}">
                            <i data-lucide="layers" class="w-3 h-3 mr-1"></i>
                            ${label}
                        </span>`;
                } else {
                    document.getElementById('classificationContainer').style.display = 'none';
                }

                // Time Calculation Method
                if (workflow.time_calculation_method) {
                    const timeLabels = @json($timeCalculationLabels);
                    const timeColors = {
                        'office_days': 'bg-blue-100 text-blue-800 border-blue-300',
                        'calendar_days': 'bg-purple-100 text-purple-800 border-purple-300',
                        'working_hours': 'bg-indigo-100 text-indigo-800 border-indigo-300'
                    };
                    const timeIcons = {
                        'office_days': 'briefcase',
                        'calendar_days': 'calendar',
                        'working_hours': 'clock'
                    };
                    const color = timeColors[workflow.time_calculation_method] || 'bg-gray-100 text-gray-800 border-gray-300';
                    const icon = timeIcons[workflow.time_calculation_method] || 'clock';
                    const label = timeLabels[workflow.time_calculation_method] || workflow.time_calculation_method;

                    document.getElementById('timeMethodContainer').style.display = 'block';
                    document.getElementById('timeMethodBadge').innerHTML =
                        `<span class="inline-flex items-center px-2 py-1 text-xs font-semibold rounded-full border-2 ${color}">
                            <i data-lucide="${icon}" class="w-3 h-3 mr-1"></i>
                            ${label}
                        </span>`;
                } else {
                    document.getElementById('timeMethodContainer').style.display = 'none';
                }

                // Step Skipping
                if (workflow.allow_step_skipping) {
                    document.getElementById('stepSkippingContainer').style.display = 'block';
                    document.getElementById('stepSkippingBadge').innerHTML =
                        `<span class="inline-flex items-center px-2 py-1 text-xs font-semibold rounded-full border-2 bg-orange-100 text-orange-800 border-orange-300">
                            <i data-lucide="skip-forward" class="w-3 h-3 mr-1"></i>
                            Allowed
                        </span>`;
                } else {
                    document.getElementById('stepSkippingContainer').style.display = 'none';
                }

                // Steps count and estimated time (include origin as step 1)
                const stepCount = workflow.steps ? workflow.steps.length + 1 : 1;
                document.getElementById('sidebarStepCount').textContent = stepCount;

                // Calculate estimated time
                let totalHours = 0;
                if (workflow.steps) {
                    workflow.steps.forEach(step => {
                        const value = parseInt(step.process_time_value) || 0;
                        const unit = step.process_time_unit || 'days';
                        switch(unit) {
                            case 'minutes': totalHours += value / 60; break;
                            case 'hours': totalHours += value; break;
                            case 'days': totalHours += value * 24; break;
                            case 'weeks': totalHours += value * 24 * 7; break;
                        }
                    });
                }
                document.getElementById('estimatedTime').textContent = formatTime(totalHours);

                // Reinitialize lucide icons
                if (typeof lucide !== 'undefined') {
                    lucide.createIcons();
                }
            }

            function formatTime(hours) {
                if (hours === 0) return '0 seconds';

                const totalMinutes = hours * 60;
                const totalSeconds = totalMinutes * 60;

                const weeks = Math.floor(hours / (24 * 7));
                const days = Math.floor((hours % (24 * 7)) / 24);
                const remainingHours = Math.floor(hours % 24);
                const minutes = Math.floor((hours * 60) % 60);
                const seconds = Math.round((hours * 3600) % 60);

                // Cascading logic: show the most significant time unit
                if (days > 0) {
                    const parts = [];
                    if (weeks > 0) parts.push(`${weeks} week${weeks !== 1 ? 's' : ''}`);
                    const daysInWeek = days % 7;
                    if (daysInWeek > 0 || weeks === 0) parts.push(`${daysInWeek || days} day${(daysInWeek || days) !== 1 ? 's' : ''}`);
                    if (remainingHours > 0) parts.push(`${remainingHours} hour${remainingHours !== 1 ? 's' : ''}`);
                    return parts.join(', ');
                } else if (remainingHours > 0) {
                    const parts = [`${remainingHours} hour${remainingHours !== 1 ? 's' : ''}`];
                    if (minutes > 0) parts.push(`${minutes} minute${minutes !== 1 ? 's' : ''}`);
                    return parts.join(', ');
                } else if (minutes > 0) {
                    const parts = [`${minutes} minute${minutes !== 1 ? 's' : ''}`];
                    if (seconds > 0) parts.push(`${seconds} second${seconds !== 1 ? 's' : ''}`);
                    return parts.join(', ');
                } else {
                    return `${seconds} second${seconds !== 1 ? 's' : ''}`;
                }
            }

            // Update required documents display based on workflow
            function updateRequiredDocumentsDisplay(workflow) {
                const displayContainer = document.getElementById('requiredDocumentsDisplay');
                const docsList = document.getElementById('requiredDocumentsList');

                if (!workflow || !workflow.document_tags || workflow.document_tags.length === 0) {
                    displayContainer.style.display = 'none';
                    return;
                }

                displayContainer.style.display = 'block';
                docsList.innerHTML = workflow.document_tags.map(tag =>
                    `<div class="flex items-center gap-2">
                        <i data-lucide="check-circle" class="w-4 h-4 text-green-600"></i>
                        <span class="text-sm text-gray-700">${tag.name}</span>
                    </div>`
                ).join('');

                // Reinitialize lucide icons
                if (typeof lucide !== 'undefined') {
                    lucide.createIcons();
                }
            }

            // Modal functions for custom tag creation
            function openCreateTagModal() {
                document.getElementById('tagName').value = '';
                document.getElementById('tagDescription').value = '';
                document.getElementById('tagNameError').classList.add('hidden');
                createTagModal.showModal();
            }

            // Modal functions for creating staff
            function openCreateStaffModal() {
                document.getElementById('staffFirstName').value = '';
                document.getElementById('staffLastName').value = '';
                document.getElementById('staffFirstNameError').classList.add('hidden');
                document.getElementById('staffLastNameError').classList.add('hidden');
                createStaffModal.showModal();
            }

            async function saveNewStaff() {
                const firstName = document.getElementById('staffFirstName').value.trim();
                const lastName = document.getElementById('staffLastName').value.trim();
                const firstNameErrorEl = document.getElementById('staffFirstNameError');
                const lastNameErrorEl = document.getElementById('staffLastNameError');
                const saveBtn = document.getElementById('saveStaffBtn');
                const saveBtnText = document.getElementById('saveStaffBtnText');

                // Clear errors
                firstNameErrorEl.classList.add('hidden');
                lastNameErrorEl.classList.add('hidden');

                // Validate
                if (!firstName) {
                    firstNameErrorEl.textContent = 'First name is required';
                    firstNameErrorEl.classList.remove('hidden');
                    return;
                }

                if (!lastName) {
                    lastNameErrorEl.textContent = 'Last name is required';
                    lastNameErrorEl.classList.remove('hidden');
                    return;
                }

                // Show loading state
                saveBtn.disabled = true;
                saveBtnText.textContent = 'Creating...';

                try {
                    const response = await fetch('{{ route('staff.store') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: JSON.stringify({
                            first_name: firstName,
                            last_name: lastName
                        })
                    });

                    const data = await response.json();

                    if (response.ok) {
                        // Add the new staff to the dropdown
                        const staffSelect = document.getElementById('assignStaffSelect');
                        const newOption = document.createElement('option');
                        newOption.value = data.staff.id;
                        newOption.textContent = data.staff.full_name;
                        newOption.selected = true;
                        staffSelect.appendChild(newOption);

                        // Close modal
                        createStaffModal.close();

                        // Show success message
                        alert('Staff created successfully!');
                    } else {
                        if (data.errors) {
                            if (data.errors.first_name) {
                                firstNameErrorEl.textContent = data.errors.first_name[0];
                                firstNameErrorEl.classList.remove('hidden');
                            }
                            if (data.errors.last_name) {
                                lastNameErrorEl.textContent = data.errors.last_name[0];
                                lastNameErrorEl.classList.remove('hidden');
                            }
                        } else {
                            alert(data.message || 'Failed to create staff');
                        }
                    }
                } catch (error) {
                    console.error('Error creating staff:', error);
                    alert('An error occurred. Please try again.');
                } finally {
                    // Reset button state
                    saveBtn.disabled = false;
                    saveBtnText.textContent = 'Create Staff';
                }
            }

            async function saveCustomTag() {
                const tagName = document.getElementById('tagName').value.trim();
                const tagDescription = document.getElementById('tagDescription').value.trim();
                const errorEl = document.getElementById('tagNameError');
                const saveBtn = document.getElementById('saveTagBtn');
                const saveBtnText = document.getElementById('saveTagBtnText');

                if (!tagName) {
                    errorEl.textContent = 'Tag name is required';
                    errorEl.classList.remove('hidden');
                    return;
                }

                // Show loading state
                saveBtn.disabled = true;
                saveBtnText.textContent = 'Creating...';

                try {
                    const response = await fetch('{{ route('admin.document-tags.store') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: JSON.stringify({
                            name: tagName,
                            description: tagDescription,
                            status: true,
                            created_by_head: true
                        })
                    });

                    const data = await response.json();

                    if (response.ok) {
                        // Add the new tag to the documentTags array
                        documentTags.push(data.tag);

                        // Add the new tag to the UI
                        const container = document.getElementById('documentTagsContainer');
                        const noTagsMsg = container.querySelector('p.text-gray-400');
                        if (noTagsMsg) {
                            noTagsMsg.remove();
                            const newDiv = document.createElement('div');
                            newDiv.className = 'space-y-2';
                            container.appendChild(newDiv);
                        }

                        const tagsDiv = container.querySelector('div.space-y-2');
                        const newTagLabel = document.createElement('label');
                        newTagLabel.className = 'flex items-center gap-2 cursor-pointer hover:bg-gray-50 p-2 rounded';
                        newTagLabel.innerHTML = `
                        <input type="checkbox"
                               name="document_tag_ids[]"
                               value="${data.tag.id}"
                               class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500"
                               onchange="updateSelectedDocumentTags()"
                               checked>
                        <span class="text-sm">${data.tag.name}</span>
                    `;
                        tagsDiv.appendChild(newTagLabel);

                        // Update selected tags display
                        updateSelectedDocumentTags();

                        // Reinitialize Lucide icons in the new tag
                        if (typeof lucide !== 'undefined') {
                            lucide.createIcons();
                        }

                        // Close modal
                        createTagModal.close();

                        // Show success message
                        alert('Custom tag created successfully!');
                    } else {
                        errorEl.textContent = data.message || 'Failed to create tag';
                        errorEl.classList.remove('hidden');
                    }
                } catch (error) {
                    console.error('Error creating tag:', error);
                    errorEl.textContent = 'An error occurred. Please try again.';
                    errorEl.classList.remove('hidden');
                } finally {
                    // Reset button state
                    saveBtn.disabled = false;
                    saveBtnText.textContent = 'Create Tag';
                }
            }

            // Before form submission
            document.getElementById('createTransactionForm').addEventListener('submit', function(e) {
                // Validate required fields
                const workflowSelect = document.getElementById('transactionTypeSelect');
                const assignStaffSelect = document.getElementById('assignStaffSelect');
                const requestedBySelect = document.getElementById('requestedBySelect');

                let errorMessages = [];

                if (!workflowSelect || !workflowSelect.value) {
                    errorMessages.push('Please select a transaction type.');
                }

                if (!assignStaffSelect || !assignStaffSelect.value) {
                    errorMessages.push('Please assign a staff member.');
                }

                if (!requestedBySelect || !requestedBySelect.value) {
                    errorMessages.push('Please select who requested this transaction.');
                }

                if (errorMessages.length > 0) {
                    e.preventDefault();
                    alert('Please fix the following errors:\n\n' + errorMessages.join('\n'));
                    return false;
                }
            });

            // Handle requested by select change
            window.updateRequestedBySelect = function() {
                const select = document.getElementById('requestedBySelect');
                const selectedOption = select.options[select.selectedIndex];
                console.log('Requested By changed:', selectedOption.value, selectedOption.text);
            };

            // Initialize on page load - check if transaction type is already selected (from old input on validation error)
            document.addEventListener('DOMContentLoaded', function() {
                const select = document.getElementById('transactionTypeSelect');
                const hiddenWorkflowInput = document.getElementById('selectedWorkflowId');

                // If there's an old workflow_id value (from validation error), restore the selection
                if (hiddenWorkflowInput && hiddenWorkflowInput.value) {
                    select.value = hiddenWorkflowInput.value;
                    handleTransactionTypeChange();
                } else if (select && select.value) {
                    // Trigger the change handler to load all the details
                    handleTransactionTypeChange();
                }
            });
        </script>
@endpush
