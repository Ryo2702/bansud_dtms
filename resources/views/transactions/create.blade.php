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

            <div class="lg:grid-cols-3 gap-6">
                {{-- Main Form --}}
                <div class="space-y-6">
                    {{-- Transaction Type Selection --}}
                    <x-card title="Transaction Type">
                        {{-- Debug Output --}}
                        @if (config('app.debug'))
                            <div class="mb-4 p-4 bg-yellow-50 border border-yellow-200 rounded text-xs">
                                <strong>Debug Info:</strong><br>
                                Workflows Count: {{ $workflows->count() }}<br>
                                WorkflowsData Count: {{ count($workflowsData) }}<br>
                                @if ($workflows->count() > 0)
                                    <strong>First Workflow:</strong><br>
                                    ID: {{ $workflows->first()->id }}<br>
                                    Name: {{ $workflows->first()->transactionType?->name ?? 'N/A' }}<br>
                                    Has in WorkflowsData:
                                    {{ isset($workflowsData[$workflows->first()->id]) ? 'Yes' : 'No' }}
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
                                @foreach ($workflows as $workflow)
                                    <option value="{{ $workflow->id }}" data-workflow='@json($workflowsData[$workflow->id] ?? null)'>
                                        {{ $workflow->id }} -
                                        {{ $workflow->transactionType?->name ?? $workflow->display_transaction_name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('workflow_id')
                                <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </x-card>
                    {{-- Combined Workflow Information & Progress --}}
                    <x-card title="Workflow Information & Progress" id="workflowInfoProgressCard" style="display: none;">
                        <div class="space-y-4">
                            {{-- Daily Hour Limit Progress --}}
                            @if($dailyLimitInfo['enabled'])
                            <div class="bg-gradient-to-r from-orange-50 to-yellow-50 p-4 rounded-lg border-2 border-orange-200">
                                <h3 class="text-sm font-bold text-orange-900 mb-2 flex items-center gap-2">
                                    <i data-lucide="timer" class="w-4 h-4"></i>
                                    Daily Hour Limit Status
                                </h3>
                                <div class="space-y-2">
                                    <div class="flex justify-between text-xs text-gray-700">
                                        <span>Used Today:</span>
                                        <span class="font-bold" id="dailyUsedTime">
                                            {{ floor($dailyLimitInfo['accumulated_minutes'] / 60) }}h {{ floor($dailyLimitInfo['accumulated_minutes'] % 60) }}m
                                        </span>
                                    </div>
                                    <div class="w-full bg-gray-200 rounded-full h-3 overflow-hidden">
                                        <div class="bg-gradient-to-r from-blue-500 to-blue-600 h-3 transition-all duration-300" 
                                             id="dailyLimitProgressBar"
                                             style="width: {{ min(100, ($dailyLimitInfo['accumulated_minutes'] / $dailyLimitInfo['max_minutes']) * 100) }}%">
                                        </div>
                                    </div>
                                    <div class="flex justify-between text-xs text-gray-700">
                                        <span>Remaining:</span>
                                        <span class="font-bold text-green-700" id="dailyRemainingTime">
                                            {{ floor($dailyLimitInfo['remaining_minutes'] / 60) }}h {{ floor($dailyLimitInfo['remaining_minutes'] % 60) }}m
                                        </span>
                                    </div>
                                    @if($dailyLimitInfo['session_start'])
                                    <div class="text-xs text-gray-600 mt-2 pt-2 border-t border-orange-200">
                                        <i data-lucide="log-in" class="w-3 h-3 inline"></i>
                                        Session started: {{ \Carbon\Carbon::parse($dailyLimitInfo['session_start'])->format('h:i A') }}
                                    </div>
                                    @endif
                                </div>
                            </div>
                            @endif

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
                                    <div>
                                        <dt class="text-xs text-gray-600 mb-1">Total Steps</dt>
                                        <dd class="text-sm font-bold text-blue-900" id="sidebarStepCount">0</dd>
                                    </div>
                                    <div>
                                        <dt class="text-xs text-gray-600 mb-1">Total Processing Time</dt>
                                        <dd class="text-sm font-bold text-blue-900" id="estimatedTime">-</dd>
                                    </div>
                                </div>
                                <div id="workflowDescriptionContainer" class="mt-3 pt-3 border-t border-blue-200"
                                    style="display: none;">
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
                            <div id="workflowSummary" class="bg-gray-50 p-4 rounded-lg border border-gray-200"
                                style="display: none;">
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
                                        <dt class="text-gray-600">Total Processing Time:</dt>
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
                                    @foreach ($assignStaff as $staff)
                                        <option value="staff_{{ $staff->id }}" data-staff-id="{{ $staff->id }}"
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
                                    Assign Staff <span class="text-red-500">*</span> <span
                                        class="text-xs text-gray-500">(Who will handle this)</span>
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
                                    <p class="text-sm text-gray-500 text-center py-2">Select a transaction type to view
                                        required documents</p>
                                </div>
                            </div>
                        </div>
                    </x-card>
                </div>
                <x-card>
                    <div class="space-y-3">
                        <button type="submit" id="submitTransactionBtn"
                            class="w-full px-4 py-2 bg-blue-600 text-white font-medium rounded-lg hover:bg-blue-700 flex items-center justify-center gap-2 disabled:bg-gray-400 disabled:cursor-not-allowed">
                            <i data-lucide="send" class="w-4 h-4"></i>
                            Submit Transaction
                        </button>
                        <div id="hourLimitWarning" class="hidden bg-red-50 border border-red-300 rounded-lg p-3">
                            <div class="flex items-start gap-2">
                                <i data-lucide="alert-triangle" class="w-5 h-5 text-red-600 flex-shrink-0 mt-0.5"></i>
                                <div class="text-sm text-red-800">
                                    <strong>Daily Hour Limit Reached</strong>
                                    <p class="mt-1">Cannot create transaction. The total processing time exceeds the 9-hour daily limit.</p>
                                </div>
                            </div>
                        </div>
                        <a href="{{ route('transactions.my') }}"
                            class="block w-full px-4 py-2 text-gray-700 font-medium rounded-lg hover:bg-gray-100 text-center">
                            Cancel
                        </a>
                    </div>
                </x-card>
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
        const dailyLimitInfo = @json($dailyLimitInfo);

        let currentWorkflowData = null;
        let workflowId = null;

        console.log('=== Workflows Data ===', workflowsData);
        console.log('=== Departments ===', departments);
        console.log('=== Daily Limit Info ===', dailyLimitInfo);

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
                timelineContainer.innerHTML =
                    '<p class="text-sm text-gray-500 text-center py-4">No workflow steps available</p>';
                summaryContainer.style.display = 'none';
                return;
            }

            // Build timeline HTML with origin department as step 1
            let timelineHTML = '';
            let totalHours = 0;
            const departmentsSet = new Set();
            const documentTagsSet = new Set();

            // Add origin department as Step 1
            const originDept = '{{ auth()->user()->department->name ?? 'Your Department' }}';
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
                const stepNumber = index + 2; // Origin is step 1
                const isLast = index === workflow.steps.length - 1;

                // Calculate time from expected_processing_minutes
                const expectedMinutes = parseInt(step.expected_processing_minutes) || 0;
                let stepHours = expectedMinutes / 60;

                totalHours += stepHours;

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

                // Format time display from expected_processing_minutes
                let timeDisplay = formatMinutesDisplay(expectedMinutes);

                // Build document tags HTML
                let tagsHTML = '';
                if (step.document_tags && step.document_tags.length > 0) {
                    tagsHTML =
                        '<div class="mt-2"><div class="text-xs text-gray-500 mb-1"><i data-lucide="file-text" class="w-3 h-3 inline"></i> Required Documents:</div><div class="flex flex-wrap gap-1">';
                    step.document_tags.forEach(tagId => {
                        const tag = documentTags.find(t => t.id === tagId);
                        if (tag) {
                            tagsHTML +=
                                `<span class="inline-block px-2 py-1 text-xs rounded-full bg-green-100 text-green-800">${tag.name}</span>`;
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
            
            // Use workflow's expected_processing_time directly (no recalculation)
            const totalMinutesForSummary = currentWorkflowData.expected_processing_time || 0;
            document.getElementById('totalEstimatedTime').textContent = formatExactTime(totalMinutesForSummary);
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

            // Update sidebar step count and estimated time
            const totalSteps = workflow.steps ? workflow.steps.length + 1 : 1; // +1 for origin
            document.getElementById('sidebarStepCount').textContent = totalSteps;

            // Use the workflow's expected_processing_time directly (no recalculation)
            const totalMinutes = workflow.expected_processing_time || 0;
            document.getElementById('estimatedTime').textContent = formatExactTime(totalMinutes);
            
            // Check 9-hour limit
            const totalHours = totalMinutes / 60;
            checkHourLimit(totalHours);

            // Re-initialize lucide icons
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        }

        function checkHourLimit(totalHours) {
            const submitBtn = document.getElementById('submitTransactionBtn');
            const warningDiv = document.getElementById('hourLimitWarning');
            const warningMessage = warningDiv.querySelector('p');
            
            // Check if hour limit is enabled
            if (!dailyLimitInfo.enabled) {
                // Enable submit button
                submitBtn.disabled = false;
                submitBtn.classList.remove('bg-gray-400', 'cursor-not-allowed');
                submitBtn.classList.add('bg-blue-600', 'hover:bg-blue-700');
                warningDiv.classList.add('hidden');
                return;
            }
            
            // Calculate total minutes if this transaction is created
            const workflowMinutes = currentWorkflowData?.expected_processing_time || 0;
            const accumulatedMinutes = dailyLimitInfo.accumulated_minutes || 0;
            const maxMinutes = dailyLimitInfo.max_minutes || 540; // 9 hours

            // Multi-day workflows should not count against the daily cap
            const isMultiDayWorkflow = workflowMinutes > maxMinutes;
            const totalAfterMinutes = isMultiDayWorkflow
                ? accumulatedMinutes
                : accumulatedMinutes + workflowMinutes;
            
            console.log('Hour Limit Check:', {
                workflowMinutes,
                accumulatedMinutes,
                totalAfterMinutes,
                maxMinutes,
                exceeds: totalAfterMinutes > maxMinutes
            });
            
            // Allow first transaction of the day regardless of size (multi-day workflows)
            // Only enforce limit when there's already accumulated time
            const shouldBlock = !isMultiDayWorkflow && totalAfterMinutes > maxMinutes && accumulatedMinutes > 0;
            
            if (shouldBlock) {
                // Disable submit button
                submitBtn.disabled = true;
                submitBtn.classList.add('bg-gray-400', 'cursor-not-allowed');
                submitBtn.classList.remove('bg-blue-600', 'hover:bg-blue-700');
                
                // Update warning message with details
                const accumulated = formatMinutes(accumulatedMinutes);
                const totalAfter = formatMinutes(totalAfterMinutes);
                const maxLimit = formatMinutes(maxMinutes);
                
                warningMessage.innerHTML = `You have already used <strong>${accumulated}</strong> today, ` +
                    `and this would total <strong>${totalAfter}</strong>. The daily limit is <strong>${maxLimit}</strong>.`;
                
                // Show warning
                warningDiv.classList.remove('hidden');
                
                // Update daily limit display
                updateDailyLimitDisplay(totalAfterMinutes, maxMinutes, false);
                
                // Re-initialize lucide icons for warning
                if (typeof lucide !== 'undefined') {
                    lucide.createIcons();
                }
            } else {
                // Enable submit button
                submitBtn.disabled = false;
                submitBtn.classList.remove('bg-gray-400', 'cursor-not-allowed');
                submitBtn.classList.add('bg-blue-600', 'hover:bg-blue-700');
                
                // Hide warning
                warningDiv.classList.add('hidden');
                
                // Update daily limit display
                updateDailyLimitDisplay(totalAfterMinutes, maxMinutes, true);
            }
        }
        
        function updateDailyLimitDisplay(totalAfterMinutes, maxMinutes, allowed) {
            if (!dailyLimitInfo.enabled) return;
            
            const progressBar = document.getElementById('dailyLimitProgressBar');
            const remainingTimeEl = document.getElementById('dailyRemainingTime');
            
            if (progressBar) {
                const percentage = Math.min(100, (totalAfterMinutes / maxMinutes) * 100);
                progressBar.style.width = percentage + '%';
                
                // Change color based on usage
                if (percentage > 100) {
                    progressBar.className = 'bg-gradient-to-r from-red-500 to-red-600 h-3 transition-all duration-300';
                } else if (percentage > 80) {
                    progressBar.className = 'bg-gradient-to-r from-orange-500 to-orange-600 h-3 transition-all duration-300';
                } else {
                    progressBar.className = 'bg-gradient-to-r from-blue-500 to-blue-600 h-3 transition-all duration-300';
                }
            }
            
            if (remainingTimeEl) {
                const remaining = Math.max(0, maxMinutes - totalAfterMinutes);
                const hours = Math.floor(remaining / 60);
                const mins = Math.floor(remaining % 60);
                remainingTimeEl.textContent = `${hours}h ${mins}m`;
                
                if (!allowed) {
                    remainingTimeEl.classList.remove('text-green-700');
                    remainingTimeEl.classList.add('text-red-700');
                } else {
                    remainingTimeEl.classList.remove('text-red-700');
                    remainingTimeEl.classList.add('text-green-700');
                }
            }
        }
        
        function formatMinutes(minutes) {
            if (!minutes || minutes === 0) return '0m';
            
            const hours = Math.floor(minutes / 60);
            const mins = Math.floor(minutes % 60);
            
            let result = '';
            if (hours > 0) {
                result += `${hours}h`;
            }
            if (mins > 0) {
                result += (result ? ' ' : '') + `${mins}m`;
            }
            
            return result || '0m';
        }

        function updateRequiredDocumentsDisplay(workflow) {
            const container = document.getElementById('requiredDocumentsDisplay');
            const listContainer = document.getElementById('requiredDocumentsList');

            // Collect all unique document tags from all steps
            const allDocumentTags = new Set();

            if (workflow.steps && workflow.steps.length > 0) {
                workflow.steps.forEach(step => {
                    if (step.document_tags && Array.isArray(step.document_tags)) {
                        step.document_tags.forEach(tagId => allDocumentTags.add(tagId));
                    }
                });
            }

            if (allDocumentTags.size > 0) {
                let html = '<div class="space-y-2">';
                allDocumentTags.forEach(tagId => {
                    const tag = documentTags.find(t => t.id === tagId);
                    if (tag) {
                        html += `
                                <div class="flex items-center gap-2 p-2 bg-white rounded border border-gray-200">
                                    <i data-lucide="file-text" class="w-4 h-4 text-blue-600"></i>
                                    <span class="text-sm font-medium text-gray-700">${tag.name}</span>
                                </div>
                            `;
                    }
                });
                html += '</div>';
                listContainer.innerHTML = html;
                container.style.display = 'block';

                // Re-initialize lucide icons
                if (typeof lucide !== 'undefined') {
                    lucide.createIcons();
                }
            } else {
                listContainer.innerHTML =
                    '<p class="text-sm text-gray-500 text-center py-2">No required documents for this workflow</p>';
                container.style.display = 'block';
            }
        }

        function formatExactTime(minutes) {
            if (!minutes || minutes === 0) return '-';

            const totalSeconds = minutes * 60;
            const hours = Math.floor(minutes / 60);
            const mins = Math.floor(minutes % 60);
            const secs = Math.floor(totalSeconds % 60);
            
            const days = Math.floor(hours / 24);
            const remainingHours = hours % 24;

            let result = '';
            if (days > 0) {
                result += `${days}d`;
            }
            if (remainingHours > 0) {
                result += (result ? ' ' : '') + `${remainingHours}h`;
            }
            if (mins > 0) {
                result += (result ? ' ' : '') + `${mins}m`;
            }
            if (secs > 0) {
                result += (result ? ' ' : '') + `${secs}s`;
            }

            return result || '-';
        }

        function formatTime(hours) {
            if (!hours || hours === 0) return '-';

            // Use 9 hours per office day (configurable business hours)
            const days = Math.floor(hours / 9);
            const remainingHours = hours % 9;

            if (days > 0 && remainingHours > 0) {
                return `${days}d ${remainingHours.toFixed(1)}h`;
            } else if (days > 0) {
                return `${days}d`;
            } else {
                return `${remainingHours.toFixed(1)}h`;
            }
        }

        function formatMinutesDisplay(minutes) {
            if (!minutes || minutes === 0) return 'Not specified';

            const totalSeconds = minutes * 60;
            const hours = Math.floor(minutes / 60);
            const remainingMinutes = Math.floor(minutes % 60);
            const seconds = Math.floor(totalSeconds % 60);
            
            const days = Math.floor(hours / 24);
            const remainingHours = hours % 24;

            let display = '';
            if (days > 0) {
                display += `${days} day${days > 1 ? 's' : ''}`;
            }
            if (remainingHours > 0) {
                display += (display ? ' ' : '') + `${remainingHours} hour${remainingHours > 1 ? 's' : ''}`;
            }
            if (remainingMinutes > 0) {
                display += (display ? ' ' : '') + `${remainingMinutes} min${remainingMinutes > 1 ? 's' : ''}`;
            }
            if (seconds > 0) {
                display += (display ? ' ' : '') + `${seconds} sec${seconds > 1 ? 's' : ''}`;
            }

            return display || 'Not specified';
        }

        function updateRequestedBySelect() {
            // This function can be used to handle any logic when requested_by changes
            console.log('Requested by changed');
        }

        // Staff Modal Functions
        function openCreateStaffModal() {
            const modal = window['createStaffModal'];
            if (modal) {
                modal.showModal();
            }
        }

        async function saveNewStaff() {
            const firstName = document.getElementById('staffFirstName').value.trim();
            const lastName = document.getElementById('staffLastName').value.trim();
            const saveBtn = document.getElementById('saveStaffBtn');
            const saveBtnText = document.getElementById('saveStaffBtnText');

            // Clear previous errors
            document.getElementById('staffFirstNameError').classList.add('hidden');
            document.getElementById('staffLastNameError').classList.add('hidden');

            // Validate
            let hasError = false;
            if (!firstName) {
                document.getElementById('staffFirstNameError').textContent = 'First name is required';
                document.getElementById('staffFirstNameError').classList.remove('hidden');
                hasError = true;
            }
            if (!lastName) {
                document.getElementById('staffLastNameError').textContent = 'Last name is required';
                document.getElementById('staffLastNameError').classList.remove('hidden');
                hasError = true;
            }

            if (hasError) return;

            // Show loading state
            saveBtn.disabled = true;
            saveBtnText.textContent = 'Creating...';

            try {
                const response = await fetch('{{ route('staff.store') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        first_name: firstName,
                        last_name: lastName,
                        department_id: {{ auth()->user()->department_id ?? 'null' }}
                    })
                });

                const data = await response.json();
                console.log('Response:', data);

                if (response.ok && data.success) {
                    // Add new staff to "Assign Staff" dropdown
                    const assignStaffSelect = document.getElementById('assignStaffSelect');
                    const assignOption = document.createElement('option');
                    assignOption.value = data.staff.id;
                    assignOption.textContent = data.staff.full_name;
                    assignOption.selected = true;
                    assignStaffSelect.appendChild(assignOption);

                    // Add new staff to "Requested By" dropdown
                    const requestedBySelect = document.getElementById('requestedBySelect');
                    const requestedByOption = document.createElement('option');
                    requestedByOption.value = `staff_${data.staff.id}`;
                    requestedByOption.setAttribute('data-staff-id', data.staff.id);
                    requestedByOption.setAttribute('data-department-id', data.staff.department_id || '');
                    requestedByOption.textContent = `${data.staff.full_name} - ${data.staff.position || 'Staff'}`;
                    requestedBySelect.appendChild(requestedByOption);

                    // Close modal
                    window['createStaffModal'].close();

                    // Reset form
                    document.getElementById('createStaffForm').reset();

                    // Show success message (optional)
                    alert('Staff created successfully!');
                } else {
                    // Handle validation errors
                    if (data.errors) {
                        let errorMessages = Object.values(data.errors).flat().join('\n');
                        alert('Validation Error:\n' + errorMessages);
                    } else {
                        alert(data.message || 'Failed to create staff');
                    }
                }
            } catch (error) {
                console.error('Error details:', error);
                alert('An error occurred while creating staff. Check console for details.');
            } finally {
                saveBtn.disabled = false;
                saveBtnText.textContent = 'Create Staff';
            }
        }

        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            // If there's an old value, trigger the change
            const select = document.getElementById('transactionTypeSelect');
            if (select.value) {
                handleTransactionTypeChange();
            }
        });
    </script>
@endpush
