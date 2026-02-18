@extends('layouts.app')

@section('content')
    <div class="p-4 sm:p-6">
        {{-- Header --}}
        <div class="flex items-center justify-between mb-6">
            <div>
                <nav class="text-sm breadcrumbs mb-2">
                    <ul>
                        <li><a href="{{ route('admin.workflows.index') }}" class="text-primary">Workflows</a></li>
                        <li>Edit</li>
                    </ul>
                </nav>
                <h1 class="text-2xl font-bold text-gray-900">Edit Workflow: <span
                        class="text-primary">{{ $workflow->transactionType->name ?? $workflow->transaction_name }}</span></h1>
            </div>
        </div>

        {{-- Flash Messages --}}
        @if (session('success'))
            <div class="alert alert-success mb-4">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                </svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-error mb-4">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        @if ($errors->has('workflow'))
            <div class="alert alert-error mb-4">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
                <ul class="list-disc list-inside">
                    @foreach ($errors->get('workflow') as $error)
                        @if (is_array($error))
                            @foreach ($error as $e)
                                <li>{{ $e }}</li>
                            @endforeach
                        @else
                            <li>{{ $error }}</li>
                        @endif
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($errors->any() && !$errors->has('workflow'))
            <div class="alert alert-error mb-4">
                <ul class="list-disc list-inside">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            {{-- Step Builder --}}
            <div class="bg-base-100 rounded-lg shadow-md p-6">
                <form action="{{ route('admin.workflows.update', $workflow) }}" method="POST" id="workflowForm">
                    @csrf
                    @method('PUT')

                    {{-- Transaction Type --}}
                    <div class="form-control mb-6">
                        <label class="label">
                            <span class="label-text font-medium">Transaction Type</span>
                            <span class="label-text-alt text-error">*</span>
                        </label>

                        <select name="transaction_type_id" id="transactionTypeSelect" required
                                class="select select-bordered @error('transaction_type_id') select-error @enderror">
                            <option value="">Select transaction type...</option>
                            @foreach($transactionTypes as $type)
                                <option value="{{ $type->id }}" {{ old('transaction_type_id', $workflow->transaction_type_id) == $type->id ? 'selected' : '' }}>
                                    {{ $type->name }}
                                </option>
                            @endforeach
                            <option value="other" {{ old('transaction_type_id') == 'other' ? 'selected' : '' }}>Other - Specify</option>
                        </select>

                        @error('transaction_type_id')
                            <label class="label">
                                <span class="label-text-alt text-error">{{ $message }}</span>
                            </label>
                        @enderror

                        {{-- Custom Transaction Type Input --}}
                        <div id="customTransactionTypeContainer" class="mt-3" style="display: none;">
                            <label class="label">
                                <span class="label-text font-medium">Specify Transaction Type</span>
                                <span class="label-text-alt text-error">*</span>
                            </label>
                            <input type="text"
                                   name="custom_transaction_type"
                                   id="customTransactionTypeInput"
                                   class="input input-bordered @error('custom_transaction_type') input-error @enderror"
                                   placeholder="Enter transaction type name..."
                                   value="{{ old('custom_transaction_type') }}">
                            @error('custom_transaction_type')
                                <label class="label">
                                    <span class="label-text-alt text-error">{{ $message }}</span>
                                </label>
                            @enderror
                        </div>
                    </div>

                    {{-- Description --}}
                    <div class="form-control mb-6">
                        <label class="label">
                            <span class="label-text font-medium">Description</span>
                            <span class="label-text-alt text-gray-400">Optional</span>
                        </label>
                        <textarea name="description" class="textarea textarea-bordered" rows="2" placeholder="Describe this workflow...">{{ old('description', $workflow->description) }}</textarea>
                    </div>

                    {{-- Return to Previous Step Configuration --}}
                    <div class="mb-6 p-4 bg-indigo-50 rounded-lg border border-indigo-200">
                        <div class="flex items-center gap-2 mb-3">
                            <i data-lucide="corner-up-left" class="w-4 h-4 text-indigo-600"></i>
                            <h4 class="text-sm font-semibold text-gray-900">Return Options</h4>
                        </div>

                        <div class="space-y-2">
                            <label class="label cursor-pointer justify-start gap-3">
                                <input type="checkbox" name="allow_return_to_originator" value="1" class="checkbox checkbox-sm checkbox-primary" {{ old('allow_return_to_originator', $workflow->allow_return_to_originator ?? true) ? 'checked' : '' }}>
                                <div>
                                    <span class="label-text font-medium text-sm">Allow Return to Originator</span>
                                    <p class="text-xs text-gray-500">Documents can be returned to the department that initiated them</p>
                                </div>
                            </label>

                            <label class="label cursor-pointer justify-start gap-3">
                                <input type="checkbox" name="allow_return_to_specific_step" value="1" class="checkbox checkbox-sm checkbox-primary" {{ old('allow_return_to_specific_step', $workflow->allow_return_to_specific_step ?? true) ? 'checked' : '' }}>
                                <div>
                                    <span class="label-text font-medium text-sm">Allow Return to Specific Step</span>
                                    <p class="text-xs text-gray-500">Reviewers can return documents to any previous step in the workflow</p>
                                </div>
                            </label>
                        </div>
                    </div>

                    {{-- Origin Departments Section --}}
                    <div class="mb-6 p-4 bg-blue-50 rounded-lg border border-blue-200">
                        <div class="flex items-center justify-between mb-3">
                            <div>
                                <h4 class="text-sm font-semibold text-gray-900 flex items-center gap-2">
                                    <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                                    </svg>
                                    Origin Departments
                                </h4>
                                <p class="text-xs text-gray-500 mt-1">Select departments where this transaction can originate. The workflow will be visible to all selected departments.</p>
                            </div>
                            <span id="originDeptCount" class="badge badge-info badge-sm">0 selected</span>
                        </div>

                        <div class="mb-2">
                            <label class="flex items-center gap-2 p-2 bg-blue-100 rounded border border-blue-300 hover:border-blue-500 transition-colors cursor-pointer">
                                <input type="checkbox" id="selectAllOriginDepts" class="checkbox checkbox-sm checkbox-info">
                                <span class="text-sm font-medium text-blue-900">Select All</span>
                            </label>
                        </div>

                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 max-h-48 overflow-y-auto">
                            @foreach($departments as $department)
                                <label class="flex items-center gap-2 p-2 bg-white rounded border border-gray-200 hover:border-blue-400 transition-colors cursor-pointer">
                                    <input type="checkbox"
                                           name="origin_departments[]"
                                           value="{{ $department->id }}"
                                           class="checkbox checkbox-sm checkbox-info origin-dept-checkbox"
                                           {{ in_array($department->id, old('origin_departments', $originDepartmentIds ?? [])) ? 'checked' : '' }}>
                                    <span class="text-sm truncate" title="{{ $department->name }}">{{ $department->name }}</span>
                                </label>
                            @endforeach
                        </div>

                        {{-- Selected Origin Departments Summary --}}
                        <div id="originDeptSummary" class="mt-3 p-2 bg-white rounded border border-blue-200" style="display: none;">
                            <h5 class="text-xs font-medium text-gray-600 mb-1">Selected Origin Departments:</h5>
                            <div id="originDeptList" class="flex flex-wrap gap-1">
                                {{-- Populated by JS --}}
                            </div>
                        </div>
                    </div>

                    {{-- Auto-calculated Difficulty Display --}}
                    <div class="mb-6 p-4 bg-gray-50 rounded-lg border border-gray-200">
                        <div class="flex items-center justify-between">
                            <div>
                                <h4 class="text-sm font-semibold text-gray-900">Workflow Classification</h4>
                                <p class="text-xs text-gray-500 mt-1">Auto-calculated based on total processing time</p>
                            </div>
                            <div class="flex items-center gap-3">
                                <div id="stepCountBadge" class="badge badge-ghost">
                                    departments: <span id="stepCount">0</span>
                                </div>
                                <span id="difficultyBadge" class="badge badge-ghost">-</span>
                            </div>
                        </div>
                        {{-- Hidden input for classification (auto-set by JS) --}}
                        <input type="hidden" name="classification" id="difficultyInput"
                            value="{{ $currentConfig['classification'] ?? 'simple' }}">
                    </div>

                    {{-- Workflow Steps Section --}}
                    <div class="flex items-center justify-between mb-2">
                        <h3 class="text-lg font-semibold text-gray-900">Workflow Steps</h3>
                        <button type="button" onclick="openAttachmentModal()" class="btn btn-sm btn-outline btn-secondary">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                            </svg>
                            Manage Attachments
                        </button>
                    </div>
                    <p class="text-sm text-gray-500 mb-4">Define the sequence of departments for document approval. The
                        order determines the routing flow.</p>

                    <div id="stepsContainer" class="space-y-4">
                        @if (empty($currentConfig['steps']))
                            <p class="text-gray-500 text-center py-8" id="noStepsMessage">
                                No steps configured. Add your first step below.
                            </p>
                        @endif
                    </div>

                    <button type="button" id="addStepBtn" class="btn btn-outline btn-primary w-full mt-4">
                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        Add Step
                    </button>

                    <div class="flex justify-end gap-3 pt-6 border-t border-gray-200 mt-6">
                        <a href="{{ route('admin.workflows.index') }}" class="btn btn-ghost">Cancel</a>
                        <button type="submit" class="btn btn-primary" id="saveBtn">
                            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                            Save Workflow
                        </button>
                    </div>
                </form>
            </div>

            {{-- Transition Map Preview --}}
            <div class="bg-base-100 rounded-lg shadow-md p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-2">Transition Map Preview</h3>
                <p class="text-sm text-gray-500 mb-4">Auto-generated state transitions based on your configuration</p>
                {{-- Visual Flow --}}
                <div class="mt-6">
                    <h4 class="text-sm font-medium text-gray-700 mb-3">Visual Flow</h4>
                    <div id="visualFlow" class="flex flex-wrap items-center gap-2">
                        <span class="text-gray-400 text-sm">Add steps to see the flow</span>
                    </div>
                </div>

                {{-- Step Details --}}
                <div class="mt-6">
                    <h4 class="text-sm font-medium text-gray-700 mb-3">Step Details</h4>
                    <div id="stepDetails" class="space-y-3">
                        <span class="text-gray-400 text-sm">Add steps to see details</span>
                    </div>
                </div>

                {{-- Difficulty Legend --}}
                <div class="mt-6 p-4 bg-gray-50 rounded-lg">
                    <h4 class="text-sm font-medium text-gray-700 mb-3">Classification Guide</h4>
                    <div class="space-y-2">
                        <div class="flex items-center gap-3">
                            <span class="badge badge-success">Simple</span>
                            <span class="text-xs text-gray-600">≤ 3 working days</span>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="badge badge-warning">Complex</span>
                            <span class="text-xs text-gray-600">4-7 working days</span>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="badge badge-error">Highly Technical</span>
                            <span class="text-xs text-gray-600">&gt; 7 working days (up to 20 days)</span>
                        </div>
                    </div>
                </div>

                {{-- Connected Departments via Tags --}}
                <div class="mt-6 p-4 bg-gray-50 rounded-lg">
                    <h4 class="text-sm font-medium text-gray-700 mb-3">Connected Departments</h4>
                    <p class="text-xs text-gray-500 mb-2">Departments linked through selected document attachments</p>
                    <div id="connectedDepartments" class="space-y-2">
                        <span class="text-gray-400 text-sm">Select document attachments to see connected departments</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Document Attachment Modal - Reusable Component --}}
    <x-document-attachment-modal :departments="$departments" modalId="attachmentModal" />

    @push('scripts')
        {{-- Include reusable document attachment scripts --}}
        @include('partials.document-attachment-scripts', ['documentTags' => $documentTags])

        <script>
            const departments = @json($departments);
            let documentAttachments = @json($documentTags);
            const currentConfig = @json($currentConfig);
            let stepIndex = 0;

            // Listen for document attachment events
            window.addEventListener('documentAttachmentsCreated', function(e) {
                documentAttachments = window.documentAttachments;
                refreshAllStepAttachments();
            });

            window.addEventListener('documentAttachmentUpdated', function(e) {
                documentAttachments = window.documentAttachments;
                refreshAllStepAttachments();
            });

            // Debug: Check if documentAttachments is loaded
            console.log('🔍 INITIAL CHECK - documentAttachments loaded from server:', documentAttachments);
            console.log('🔍 documentAttachments is array?', Array.isArray(documentAttachments));
            console.log('🔍 documentAttachments length:', documentAttachments.length);

            // Update step attachment count
            function updateStepAttachmentCount(stepIndex) {
                const checkboxes = document.querySelectorAll(`.step-attachment-checkbox[data-step-index="${stepIndex}"]:checked`);
                const countElement = document.querySelector(`.step-attachment-count[data-step-index="${stepIndex}"]`);
                if (countElement) {
                    countElement.textContent = `${checkboxes.length} attachment${checkboxes.length !== 1 ? 's' : ''} selected`;
                }
            }

            // Toggle collapse for document attachments
            function toggleCollapse(index) {
                const content = document.querySelector(`.collapse-content-${index}`);
                const chevron = document.querySelector(`.chevron-icon-${index}`);

                if (content && chevron) {
                    content.classList.toggle('hidden');
                    chevron.classList.toggle('rotate-180');
                }
            }

            // Update connected departments based on all selected attachments from all steps
            function updateConnectedDepartments() {
                const selectedCheckboxes = document.querySelectorAll('.step-attachment-checkbox:checked');
                const container = document.getElementById('connectedDepartments');

                if (selectedCheckboxes.length === 0) {
                    container.innerHTML = '<span class="text-gray-400 text-sm">Select document attachments to see connected departments</span>';
                    return;
                }

                const departmentAttachmentMap = new Map(); // Map of department ID to {dept, steps: Set, attachments: Set}

                selectedCheckboxes.forEach(checkbox => {
                    const attachmentId = checkbox.dataset.attachmentId;
                    const stepIndex = checkbox.dataset.stepIndex;
                    const attachment = documentAttachments.find(t => t.id == attachmentId);

                    if (attachment && attachment.departments && attachment.departments.length > 0) {
                        attachment.departments.forEach(dept => {
                            if (!departmentAttachmentMap.has(dept.id)) {
                                departmentAttachmentMap.set(dept.id, {
                                    dept: dept,
                                    steps: new Set(),
                                    attachments: new Set()
                                });
                            }
                            const info = departmentAttachmentMap.get(dept.id);
                            info.steps.add(parseInt(stepIndex) + 1);
                            info.attachments.add(attachment.name);
                        });
                    }
                });

                let html = '';
                departmentAttachmentMap.forEach((info, deptId) => {
                    const stepsArray = Array.from(info.steps).sort((a, b) => a - b);
                    const stepsText = stepsArray.map(s => `Step ${s}`).join(', ');

                    html += `
                        <div class="p-2 bg-white rounded border border-gray-200">
                            <div class="flex items-center justify-between">
                                <span class="text-sm font-medium">${info.dept.name}</span>
                                <span class="badge badge-sm badge-ghost">${info.attachments.size} attachment${info.attachments.size !== 1 ? 's' : ''}</span>
                            </div>
                            <span class="text-xs text-gray-500">${stepsText}</span>
                        </div>
                    `;
                });

                container.innerHTML = html || '<span class="text-gray-400 text-sm">No departments connected</span>';
            }

            function createStepHtml(index, departmentId = '', processTime = '00:00:30:00',
                notes = '', selectedAttachments = []) {
                const deptOptions = departments.map(d =>
                    `<option value="${d.id}" ${departmentId == d.id ? 'selected' : ''}>${d.name}</option>`
                ).join('');

                // Generate document attachments checkboxes
                console.log('🏗️ Creating step HTML - documentAttachments:', documentAttachments);
                console.log('🏗️ documentAttachments.length:', documentAttachments.length);
                console.log('🏗️ typeof documentAttachments:', typeof documentAttachments);

                let attachmentsHtml = '';
                if (documentAttachments && documentAttachments.length > 0) {
                    console.log('✅ Generating attachments HTML for', documentAttachments.length, 'attachments');
                    const attachmentCheckboxes = documentAttachments.map(attachment => {
                        const isChecked = selectedAttachments.includes(attachment.id);
                        const deptBadges = attachment.departments && attachment.departments.length > 0
                            ? attachment.departments.slice(0, 2).map(d => `<span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-200 text-gray-800">${d.name}</span>`).join('') +
                              (attachment.departments.length > 2 ? `<span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-200 text-gray-800">+${attachment.departments.length - 2}</span>` : '')
                            : '';

                        return `
                            <div class="flex items-center justify-between p-2 bg-white rounded border border-gray-200 hover:border-blue-400 transition-colors">
                                <label class="flex items-center gap-2 cursor-pointer flex-1">
                                    <input type="checkbox"
                                           name="steps[${index}][document_tags][]"
                                           value="${attachment.id}"
                                           class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500 step-attachment-checkbox"
                                           data-step-index="${index}"
                                           data-attachment-id="${attachment.id}"
                                           ${isChecked ? 'checked' : ''}>
                                    <div class="flex-1">
                                        <span class="text-sm text-gray-900">${attachment.name}</span>
                                        ${deptBadges ? `<div class="flex flex-wrap gap-1 mt-1">${deptBadges}</div>` : ''}
                                    </div>
                                </label>
                            </div>
                        `;
                    }).join('');

                    attachmentsHtml = `
                        <div class="mt-3 bg-gray-100 rounded-lg border border-gray-200">
                            <button type="button"
                                    class="w-full px-4 py-3 text-sm font-medium flex items-center justify-between cursor-pointer hover:bg-gray-200 transition-colors rounded-t-lg"
                                    onclick="toggleCollapse(${index})">
                                <div class="flex items-center gap-2">
                                    <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>
                                    </svg>
                                    <span>Required Document Attachments</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="text-xs text-gray-500 step-attachment-count" data-step-index="${index}">0 attachments selected</span>
                                    <svg class="w-5 h-5 text-gray-600 transform transition-transform duration-200 chevron-icon-${index}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                    </svg>
                                </div>
                            </button>
                            <div class="hidden px-4 pb-4 pt-2 collapse-content-${index}">
                                <div class="flex items-center justify-end mb-2">
                                    <label class="flex items-center gap-2 cursor-pointer">
                                        <input type="checkbox" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500 select-all-attachments" data-step-index="${index}">
                                        <span class="text-xs text-gray-600">Select All</span>
                                    </label>
                                </div>
                                <div class="max-h-48 overflow-y-auto space-y-1">
                                    ${attachmentCheckboxes}
                                </div>
                            </div>
                        </div>
                    `;
                } else {
                    console.log('⚠️ No document attachments - showing empty state');
                    attachmentsHtml = `
                        <div class="mt-3 p-4 bg-gray-100 rounded-lg border border-gray-300">
                            <div class="text-center py-4">
                                <svg class="w-10 h-10 mx-auto mb-2 text-gray-400 opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>
                                </svg>
                                <p class="text-sm text-gray-500 mb-2">No document attachments available</p>
                                <p class="text-xs text-gray-400">Create document attachments first to assign them to workflow steps</p>
                            </div>
                        </div>
                    `;
                }

                console.log('📦 attachmentsHtml generated, length:', attachmentsHtml.length);

                return `
                    <div class="step-item border rounded-lg p-4 bg-gray-50" data-index="${index}">
                        <div class="flex items-center justify-between mb-3">
                            <span class="badge badge-primary step-number">Step ${index + 1}</span>
                            <div class="flex gap-1">
                                <button type="button" class="btn btn-xs btn-ghost move-up" title="Move Up">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"/>
                                    </svg>
                                </button>
                                <button type="button" class="btn btn-xs btn-ghost move-down" title="Move Down">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                    </svg>
                                </button>
                                <button type="button" class="btn btn-xs btn-error remove-step" title="Remove">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <div class="form-control mb-3">
                            <label class="label">
                                <span class="label-text font-medium">Department</span>
                            </label>
                            <select name="steps[${index}][department_id]" class="select select-bordered department-select" required>
                                <option value="">Select Department</option>
                                ${deptOptions}
                            </select>
                        </div>

                        <div class="form-control mb-3">
                            <label class="label">
                                <span class="label-text font-medium">Process Time</span>
                                <span class="label-text-alt text-gray-500">DD:HH:MM:SS</span>
                            </label>
                            <div class="flex gap-2 items-center">
                                <div class="flex items-center gap-1 flex-1">
                                    <input type="number" min="0" max="365"
                                        class="input input-bordered input-sm w-16 text-center process-time-days"
                                        value="${processTime.split(':')[0]}"
                                        placeholder="00" title="Days">
                                    <span class="text-gray-500">:</span>
                                    <input type="number" min="0" max="23"
                                        class="input input-bordered input-sm w-16 text-center process-time-hours"
                                        value="${processTime.split(':')[1]}"
                                        placeholder="00" title="Hours">
                                    <span class="text-gray-500">:</span>
                                    <input type="number" min="0" max="59"
                                        class="input input-bordered input-sm w-16 text-center process-time-minutes"
                                        value="${processTime.split(':')[2]}"
                                        placeholder="00" title="Minutes">
                                    <span class="text-gray-500">:</span>
                                    <input type="number" min="0" max="59"
                                        class="input input-bordered input-sm w-16 text-center process-time-seconds"
                                        value="${processTime.split(':')[3]}"
                                        placeholder="00" title="Seconds">
                                </div>
                                <div class="text-xs text-gray-500">
                                    <div>Days:Hours</div>
                                    <div>Min:Sec</div>
                                </div>
                            </div>
                            <input type="hidden" name="steps[${index}][process_time]" class="process-time-hidden" value="${processTime}">
                        </div>

                        <div class="form-control mb-3">
                            <label class="label">
                                <span class="label-text font-medium">Instructions/Notes</span>
                                <span class="label-text-alt text-gray-400">Optional</span>
                            </label>
                            <textarea name="steps[${index}][notes]"
                                      class="textarea textarea-bordered textarea-sm step-notes"
                                      rows="2"
                                      placeholder="e.g., Review budget allocation and verify fund availability...">${notes}</textarea>
                        </div>

                        ${attachmentsHtml}
                    </div>
                `;
            }

            // Calculate total time in days from all steps
            function calculateTotalDays() {
                let totalMinutes = 0;
                document.querySelectorAll('.step-item').forEach(item => {
                    const days = parseInt(item.querySelector('.process-time-days')?.value) || 0;
                    const hours = parseInt(item.querySelector('.process-time-hours')?.value) || 0;
                    const minutes = parseInt(item.querySelector('.process-time-minutes')?.value) || 0;
                    const seconds = parseInt(item.querySelector('.process-time-seconds')?.value) || 0;

                    // Convert everything to minutes
                    totalMinutes += (days * 24 * 60) + (hours * 60) + minutes + (seconds / 60);
                });

                const totalDays = totalMinutes / (24 * 60);
                return Math.round(totalDays * 10) / 10;
            }

            function calculateDifficulty(totalDays) {
                if (totalDays > 7) return 'highly_technical';
                if (totalDays > 3) return 'complex';
                return 'simple';
            }

            function getDifficultyLabel(difficulty) {
                switch (difficulty) {
                    case 'highly_technical':
                        return 'Highly Technical';
                    case 'complex':
                        return 'Complex';
                    default:
                        return 'Simple';
                }
            }

            function getDifficultyBadgeClass(difficulty) {
                switch (difficulty) {
                    case 'highly_technical':
                        return 'badge-error';
                    case 'complex':
                        return 'badge-warning';
                    default:
                        return 'badge-success';
                }
            }

            function updateStepCountAndDifficulty() {
                const count = document.querySelectorAll('.step-item').length;
                const totalDays = calculateTotalDays();

                document.getElementById('stepCount').textContent = count;

                const difficulty = calculateDifficulty(totalDays);
                document.getElementById('difficultyInput').value = difficulty;

                const stepBadge = document.getElementById('stepCountBadge');
                stepBadge.classList.remove('badge-success', 'badge-warning', 'badge-error', 'badge-ghost', 'badge-info');

                const diffBadge = document.getElementById('difficultyBadge');
                diffBadge.classList.remove('badge-success', 'badge-warning', 'badge-error', 'badge-ghost');

                if (count === 0) {
                    stepBadge.classList.add('badge-ghost');
                    diffBadge.classList.add('badge-ghost');
                    diffBadge.textContent = '-';
                } else {
                    stepBadge.classList.add('badge-info');
                    diffBadge.classList.add(getDifficultyBadgeClass(difficulty));
                    diffBadge.textContent = `${getDifficultyLabel(difficulty)} (${totalDays} days)`;
                }
            }

            function minutesToDDHHMMSS(totalMinutes) {
                totalMinutes = parseInt(totalMinutes) || 0;
                const days = Math.floor(totalMinutes / (24 * 60));
                let remaining = totalMinutes % (24 * 60);
                const hours = Math.floor(remaining / 60);
                remaining = remaining % 60;
                const minutes = remaining;
                return `${String(days).padStart(2, '0')}:${String(hours).padStart(2, '0')}:${String(minutes).padStart(2, '0')}:00`;
            }

            // Initialize with existing config
            document.addEventListener('DOMContentLoaded', function() {
                const container = document.getElementById('stepsContainer');

                if (currentConfig.steps && currentConfig.steps.length > 0) {
                    const noStepsMsg = document.getElementById('noStepsMessage');
                    if (noStepsMsg) noStepsMsg.remove();

                    currentConfig.steps.forEach((step, index) => {
                        // Convert to DD:HH:MM:SS format
                        let processTime;
                        if (step.process_time) {
                            processTime = step.process_time;
                        } else if (step.expected_processing_minutes) {
                            processTime = minutesToDDHHMMSS(step.expected_processing_minutes);
                        } else {
                            processTime = '00:00:30:00';
                        }

                        container.insertAdjacentHTML('beforeend', createStepHtml(
                            index,
                            step.department_id,
                            processTime,
                            step.notes || '',
                            step.document_tags || []
                        ));
                        stepIndex = index + 1;
                    });

                    // Update preview after steps are loaded
                    setTimeout(() => {
                        updatePreview();
                        updateStepCountAndDifficulty();
                    }, 100);
                }

                initOriginDepartments();
                initTransactionTypeToggle();
                initTimeCalculationToggle();
                attachEventListeners();
                updateStepCountAndDifficulty();
                updateConnectedDepartments();
                updateStepDetails();

                // Add Step button
                document.getElementById('addStepBtn').addEventListener('click', function() {
                    console.log('➕ Add Step button clicked');
                    const container = document.getElementById('stepsContainer');
                    const noStepsMsg = document.getElementById('noStepsMessage');
                    if (noStepsMsg) noStepsMsg.remove();

                    const stepHtml = createStepHtml(stepIndex);
                    console.log('📝 Generated step HTML length:', stepHtml.length);
                    console.log('📝 Step HTML preview (first 500 chars):', stepHtml.substring(0, 500));

                    container.insertAdjacentHTML('beforeend', stepHtml);
                    console.log('✅ Step HTML inserted into container');

                    stepIndex++;

                    updateStepNumbers();
                    attachEventListeners();
                    updatePreview();
                    updateStepCountAndDifficulty();
                });
            });

            // Time calculation method toggle
            function initTimeCalculationToggle() {
                const businessDaysRadio = document.getElementById('businessDaysRadio');
                const businessHoursSection = document.getElementById('businessHoursSection');
                const allRadios = document.querySelectorAll('input[name="time_calculation_method"]');

                allRadios.forEach(radio => {
                    radio.addEventListener('change', function() {
                        if (this.value === 'office_days') {
                            businessHoursSection.classList.remove('hidden');
                        } else {
                            businessHoursSection.classList.add('hidden');
                        }
                    });
                });
            }

            // Transaction Type toggle functionality
            function initTransactionTypeToggle() {
                const select = document.getElementById('transactionTypeSelect');
                const container = document.getElementById('customTransactionTypeContainer');
                const input = document.getElementById('customTransactionTypeInput');

                if (select && container && input) {
                    // Check initial state
                    toggleCustomTransactionType();

                    // Add change listener
                    select.addEventListener('change', toggleCustomTransactionType);

                    function toggleCustomTransactionType() {
                        if (select.value === 'other') {
                            container.style.display = 'block';
                            input.required = true;
                        } else {
                            container.style.display = 'none';
                            input.required = false;
                            input.value = '';
                        }
                    }
                }
            }

            // Origin Departments functionality
            function initOriginDepartments() {
                // Handle individual checkboxes
                document.querySelectorAll('.origin-dept-checkbox').forEach(checkbox => {
                    checkbox.addEventListener('change', function() {
                        updateOriginDeptSummary();
                        updateSelectAllState();
                    });
                });

                // Handle select all checkbox
                const selectAllCheckbox = document.getElementById('selectAllOriginDepts');
                if (selectAllCheckbox) {
                    selectAllCheckbox.addEventListener('change', function() {
                        const checkboxes = document.querySelectorAll('.origin-dept-checkbox');
                        checkboxes.forEach(checkbox => {
                            checkbox.checked = this.checked;
                        });
                        updateOriginDeptSummary();
                    });
                }

                updateOriginDeptSummary();
                updateSelectAllState();
            }

            function updateSelectAllState() {
                const selectAllCheckbox = document.getElementById('selectAllOriginDepts');
                const checkboxes = document.querySelectorAll('.origin-dept-checkbox');
                const checkedCount = document.querySelectorAll('.origin-dept-checkbox:checked').length;

                if (selectAllCheckbox) {
                    selectAllCheckbox.checked = checkedCount === checkboxes.length && checkboxes.length > 0;
                    selectAllCheckbox.indeterminate = checkedCount > 0 && checkedCount < checkboxes.length;
                }
            }

            function updateOriginDeptSummary() {
                const selectedCheckboxes = document.querySelectorAll('.origin-dept-checkbox:checked');
                const countBadge = document.getElementById('originDeptCount');
                const summary = document.getElementById('originDeptSummary');
                const list = document.getElementById('originDeptList');

                countBadge.textContent = `${selectedCheckboxes.length} selected`;

                if (selectedCheckboxes.length === 0) {
                    summary.style.display = 'none';
                    return;
                }

                summary.style.display = 'block';
                list.innerHTML = '';

                selectedCheckboxes.forEach(checkbox => {
                    const deptId = checkbox.value;
                    const dept = departments.find(d => d.id == deptId);

                    if (dept) {
                        const badge = document.createElement('span');
                        badge.className = 'badge badge-info gap-1';
                        badge.innerHTML = `
                            ${dept.name}
                            <button type="button" class="hover:text-error" onclick="removeOriginDept(${deptId})">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </button>
                        `;
                        list.appendChild(badge);
                    }
                });
            }

            function removeOriginDept(deptId) {
                const checkbox = document.querySelector(`.origin-dept-checkbox[value="${deptId}"]`);
                if (checkbox) {
                    checkbox.checked = false;
                    updateOriginDeptSummary();
                    updateSelectAllState();
                }
            }

            function attachEventListeners() {
                // Remove step
                document.querySelectorAll('.remove-step').forEach(btn => {
                    btn.onclick = function() {
                        this.closest('.step-item').remove();
                        updateStepNumbers();
                        updatePreview();
                        updateVisualFlow();
                        updateStepCountAndDifficulty();
                        updateConnectedDepartments();
                    };
                });

                // Move up
                document.querySelectorAll('.move-up').forEach(btn => {
                    btn.onclick = function() {
                        const item = this.closest('.step-item');
                        const prev = item.previousElementSibling;
                        if (prev && prev.classList.contains('step-item')) {
                            item.parentNode.insertBefore(item, prev);
                            updateStepNumbers();
                            updatePreview();
                            updateVisualFlow();
                        }
                    };
                });

                // Move down
                document.querySelectorAll('.move-down').forEach(btn => {
                    btn.onclick = function() {
                        const item = this.closest('.step-item');
                        const next = item.nextElementSibling;
                        if (next && next.classList.contains('step-item')) {
                            item.parentNode.insertBefore(next, item);
                            updateStepNumbers();
                            updatePreview();
                            updateVisualFlow();
                        }
                    };
                });

                // Department change
                document.querySelectorAll('.department-select').forEach(select => {
                    select.onchange = function() {
                        updatePreview();
                        updateVisualFlow();
                    };
                });

                // Process time and notes change
                document.querySelectorAll('.process-time-days, .process-time-hours, .process-time-minutes, .process-time-seconds, .step-notes').forEach(input => {
                    input.onchange = function() {
                        // Update hidden input with combined value
                        const stepItem = this.closest('.step-item');
                        updateHiddenTimeInput(stepItem);
                        updatePreview();
                        updateStepCountAndDifficulty();
                    };
                    input.oninput = debounce(function() {
                        const stepItem = this.closest('.step-item');
                        updateHiddenTimeInput(stepItem);
                        updatePreview();
                        updateStepCountAndDifficulty();
                    }, 500);
                });

                // Step tag checkboxes
                document.querySelectorAll('.step-attachment-checkbox').forEach(checkbox => {
                    checkbox.onchange = function() {
                        const stepIndex = this.dataset.stepIndex;
                        updateStepAttachmentCount(stepIndex);
                        updateStepSelectAllState(stepIndex);
                        updateConnectedDepartments();
                        updateStepDetails();
                    };
                });

                // Select all attachments per step
                document.querySelectorAll('.select-all-attachments').forEach(checkbox => {
                    checkbox.onchange = function() {
                        const stepIndex = this.dataset.stepIndex;
                        const stepCheckboxes = document.querySelectorAll(`.step-attachment-checkbox[data-step-index="${stepIndex}"]`);
                        stepCheckboxes.forEach(cb => {
                            cb.checked = this.checked;
                        });
                        updateStepAttachmentCount(stepIndex);
                        updateConnectedDepartments();
                    };
                });

                // Initialize tag counts and select all states for existing steps
                document.querySelectorAll('.step-item').forEach(item => {
                    const stepIndex = item.dataset.index;
                    updateStepAttachmentCount(stepIndex);
                    updateStepSelectAllState(stepIndex);
                });
            }

            function updateStepSelectAllState(stepIndex) {
                const selectAllCheckbox = document.querySelector(`.select-all-attachments[data-step-index="${stepIndex}"]`);
                const checkboxes = document.querySelectorAll(`.step-attachment-checkbox[data-step-index="${stepIndex}"]`);
                const checkedCount = document.querySelectorAll(`.step-attachment-checkbox[data-step-index="${stepIndex}"]:checked`).length;

                if (selectAllCheckbox) {
                    selectAllCheckbox.checked = checkedCount === checkboxes.length && checkboxes.length > 0;
                    selectAllCheckbox.indeterminate = checkedCount > 0 && checkedCount < checkboxes.length;
                }
            }

            function updateHiddenTimeInput(stepItem) {
                const days = (parseInt(stepItem.querySelector('.process-time-days')?.value) || 0).toString().padStart(2, '0');
                const hours = (parseInt(stepItem.querySelector('.process-time-hours')?.value) || 0).toString().padStart(2, '0');
                const minutes = (parseInt(stepItem.querySelector('.process-time-minutes')?.value) || 0).toString().padStart(2, '0');
                const seconds = (parseInt(stepItem.querySelector('.process-time-seconds')?.value) || 0).toString().padStart(2, '0');

                const timeString = `${days}:${hours}:${minutes}:${seconds}`;
                stepItem.querySelector('.process-time-hidden').value = timeString;
            }

            function formatProcessTime(timeString) {
                const parts = timeString.split(':');
                const days = parseInt(parts[0]) || 0;
                const hours = parseInt(parts[1]) || 0;
                const minutes = parseInt(parts[2]) || 0;
                const seconds = parseInt(parts[3]) || 0;

                const timeParts = [];
                if (days > 0) timeParts.push(`${days}d`);
                if (hours > 0) timeParts.push(`${hours}h`);
                if (minutes > 0) timeParts.push(`${minutes}m`);
                if (seconds > 0) timeParts.push(`${seconds}s`);

                return timeParts.length > 0 ? timeParts.join(' ') : '0m';
            }

            function debounce(func, wait) {
                let timeout;
                return function executedFunction(...args) {
                    const later = () => {
                        clearTimeout(timeout);
                        func(...args);
                    };
                    clearTimeout(timeout);
                    timeout = setTimeout(later, wait);
                };
            }

            function updateStepNumbers() {
                document.querySelectorAll('.step-item').forEach((item, index) => {
                    item.querySelector('.step-number').textContent = `Step ${index + 1}`;
                    item.dataset.index = index;

                    const select = item.querySelector('.department-select');
                    if (select) select.name = `steps[${index}][department_id]`;

                    const timeHidden = item.querySelector('.process-time-hidden');
                    if (timeHidden) timeHidden.name = `steps[${index}][process_time]`;

                    const notes = item.querySelector('.step-notes');
                    if (notes) notes.name = `steps[${index}][notes]`;

                    // Update document attachment inputs
                    const attachmentCheckboxes = item.querySelectorAll('.step-attachment-checkbox');
                    attachmentCheckboxes.forEach(checkbox => {
                        checkbox.name = `steps[${index}][document_tags][]`;
                        checkbox.dataset.stepIndex = index;
                    });

                    // Update tag count element
                    const attachmentCount = item.querySelector('.step-attachment-count');
                    if (attachmentCount) {
                        attachmentCount.dataset.stepIndex = index;
                    }

                    // Update select all checkbox
                    const selectAllAttachments = item.querySelector('.select-all-attachments');
                    if (selectAllAttachments) {
                        selectAllAttachments.dataset.stepIndex = index;
                    }

                    // Update collapse ID
                    const collapseInput = item.querySelector(`input[id^="collapse-attachments-"]`);
                    if (collapseInput) {
                        collapseInput.id = `collapse-attachments-${index}`;
                    }

                    // Re-initialize tag count for this step
                    updateStepAttachmentCount(index);
                    updateStepSelectAllState(index);
                });
            }

            function getFormData() {
                const steps = [];
                document.querySelectorAll('.step-item').forEach((item) => {
                    const deptId = item.querySelector('.department-select')?.value;
                    const processTime = item.querySelector('.process-time-hidden')?.value || '00:00:30:00';
                    const notes = item.querySelector('.step-notes')?.value || '';

                    if (deptId) {
                        steps.push({
                            department_id: parseInt(deptId),
                            process_time: processTime,
                            notes: notes
                        });
                    }
                });

                // Get difficulty from hidden input
                const difficulty = document.getElementById('difficultyInput').value || 'simple';

                return {
                    steps,
                    difficulty
                };
            }

            function updatePreview() {
                const data = getFormData();

                if (data.steps.length === 0) {
                    updateVisualFlow();
                    return;
                }

                fetch('{{ route('admin.workflows.preview') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify(data)
                    })
                    .then(response => response.json())
                    .then(config => {
                        updateVisualFlow();
                    })
                    .catch(err => {
                        console.error('Preview error:', err);
                    });
            }

            function getDifficultyBadgeClassForFlow() {
                const difficulty = document.getElementById('difficultyInput').value || 'simple';
                switch (difficulty) {
                    case 'complex':
                        return 'badge-warning';
                    case 'highly_technical':
                        return 'badge-error';
                    default:
                        return 'badge-success';
                }
            }

            function updateVisualFlow() {
                const container = document.getElementById('visualFlow');
                const steps = document.querySelectorAll('.step-item');
                const badgeClass = getDifficultyBadgeClassForFlow();

                if (steps.length === 0) {
                    container.innerHTML = '<span class="text-gray-400 text-sm">Add steps to see the flow</span>';
                    return;
                }

                let html = '';
                let validStepCount = 0;
                steps.forEach((step, index) => {
                    const select = step.querySelector('.department-select');
                    const deptValue = select?.value;
                    const deptName = select?.options[select.selectedIndex]?.text || 'Not selected';
                    const processTime = step.querySelector('.process-time-hidden')?.value || '00:00:30:00';
                    const formattedTime = formatProcessTime(processTime);

                    // Only show steps with a selected department (non-empty value)
                    if (deptValue && deptValue !== '' && deptName !== 'Select Department' && deptName !== 'Not selected') {
                        if (validStepCount > 0) {
                            html += `
                                <svg class="w-6 h-6 text-gray-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                                </svg>
                        `;
                        }
                        html += `
                            <div class="flex flex-col items-center">
                                <span class="badge ${badgeClass}">${deptName}</span>
                                <span class="text-xs text-gray-500 mt-1">${formattedTime}</span>
                            </div>
                        `;
                        validStepCount++;
                    }
                });

                if (validStepCount > 0) {
                    html += `
                        <svg class="w-6 h-6 text-gray-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                        </svg>
                        <span class="badge badge-neutral">Completed</span>
                    `;
                }

                container.innerHTML = html || '<span class="text-gray-400 text-sm">Select departments to see the flow</span>';
                updateStepDetails();
            }

            function updateStepDetails() {
                const container = document.getElementById('stepDetails');
                const steps = document.querySelectorAll('.step-item');

                if (steps.length === 0) {
                    container.innerHTML = '<span class="text-gray-400 text-sm">Add steps to see details</span>';
                    return;
                }

                let html = '';
                let hasValidSteps = false;
                steps.forEach((step, index) => {
                    const select = step.querySelector('.department-select');
                    const deptValue = select?.value;
                    const deptName = select?.options[select.selectedIndex]?.text || 'Not selected';
                    const processTime = step.querySelector('.process-time-hidden')?.value || '00:00:30:00';
                    const formattedTime = formatProcessTime(processTime);
                    const notes = step.querySelector('.step-notes')?.value || '';

                    // Only show steps with a selected department (non-empty value)
                    if (!deptValue || deptValue === '' || deptName === 'Select Department' || deptName === 'Not selected') {
                        return; // Skip this step
                    }

                    hasValidSteps = true;

                    // Get selected attachments for this step
                    const selectedAttachments = [];
                    step.querySelectorAll('.step-attachment-checkbox:checked').forEach(checkbox => {
                        const attachmentId = checkbox.dataset.attachmentId;
                        const attachment = documentAttachments.find(t => t.id == attachmentId);
                        if (attachment) {
                            selectedAttachments.push(attachment.name);
                        }
                    });

                    html += `
                        <div class="p-3 bg-white rounded-lg border border-gray-200">
                            <div class="flex items-start justify-between">
                                <div class="flex-1">
                                    <div class="flex items-center gap-2 mb-1">
                                        <span class="badge badge-sm badge-primary">${index + 1}</span>
                                        <span class="font-medium text-gray-900">${deptName}</span>
                                    </div>
                                    <div class="text-sm text-gray-500 mb-1">
                                        <span class="inline-flex items-center gap-1">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                            </svg>
                                            ${formattedTime}
                                        </span>
                                    </div>
                                    ${notes ? `<p class="text-xs text-gray-600 italic mt-1">${notes}</p>` : ''}
                                    ${selectedAttachments.length > 0 ? `
                                        <div class="mt-2">
                                            <div class="text-xs text-gray-500 mb-1">Required documents:</div>
                                            <div class="flex flex-wrap gap-1">
                                                ${selectedAttachments.map(attachment => `<span class="badge badge-xs badge-outline">${attachment}</span>`).join('')}
                                            </div>
                                        </div>
                                    ` : ''}
                                </div>
                            </div>
                        </div>
                    `;
                });

                container.innerHTML = hasValidSteps ? html : '<span class="text-gray-400 text-sm">Select departments to see step details</span>';
            }

            // Form submission
            document.getElementById('workflowForm').addEventListener('submit', function(e) {
                const steps = document.querySelectorAll('.step-item');
                if (steps.length === 0) {
                    e.preventDefault();
                    alert('Please add at least one workflow step.');
                    return;
                }

                let valid = true;
                steps.forEach((step, index) => {
                    const dept = step.querySelector('.department-select')?.value;
                    const days = parseInt(step.querySelector('.process-time-days')?.value) || 0;
                    const hours = parseInt(step.querySelector('.process-time-hours')?.value) || 0;
                    const minutes = parseInt(step.querySelector('.process-time-minutes')?.value) || 0;
                    const seconds = parseInt(step.querySelector('.process-time-seconds')?.value) || 0;

                    if (!dept) {
                        alert(`Please select a department for Step ${index + 1}`);
                        valid = false;
                        return;
                    }

                    const totalSeconds = (days * 86400) + (hours * 3600) + (minutes * 60) + seconds;
                    if (totalSeconds < 1) {
                        alert(`Step ${index + 1}: Process time must be at least 1 second`);
                        valid = false;
                        return;
                    }
                });

                if (!valid) {
                    e.preventDefault();
                    return;
                }

                const saveBtn = document.getElementById('saveBtn');
                saveBtn.disabled = true;
                saveBtn.innerHTML = '<span class="loading loading-spinner loading-sm"></span> Saving...';
            });

            // ===== Document Attachment Modal Functions =====
            
            function openAttachmentModal(attachmentId = null) {
                const modal = window['attachmentModal'];
                const form = document.getElementById('attachmentModalForm');
                const title = document.getElementById('attachmentModalTitle');
                const errorElement = document.getElementById('attachmentModalNameError');
                
                // Check if form exists before trying to reset it
                if (!form) {
                    console.error('Attachment form not found. Make sure the x-document-attachment-modal component is properly loaded.');
                    alert('Error: Document attachment modal is not properly loaded. Please refresh the page.');
                    return;
                }
                
                form.reset();
                
                // Hide error message if element exists
                if (errorElement) {
                    errorElement.classList.add('hidden');
                }
                
                if (attachmentId) {
                    // Edit mode
                    const attachment = documentAttachments.find(t => t.id == attachmentId);
                    if (attachment && title) {
                        title.textContent = 'Edit Document Attachment';
                        const idInput = document.getElementById('attachmentModalId');
                        const nameInput = document.getElementById('attachmentModalName');
                        const statusInput = document.getElementById('attachmentModalStatus');
                        
                        if (idInput) idInput.value = attachment.id;
                        if (nameInput) nameInput.value = attachment.name;
                        if (statusInput) statusInput.checked = attachment.status;
                        
                        // Check departments
                        document.querySelectorAll('.attachmentModal-dept-checkbox').forEach(cb => {
                            cb.checked = attachment.departments && attachment.departments.some(d => d.id == cb.value);
                        });
                        updateSelectAllDepts();
                    }
                } else {
                    // Create mode
                    if (title) {
                        title.textContent = 'Create Document Attachment';
                    }
                    const idInput = document.getElementById('attachmentModalId');
                    const statusInput = document.getElementById('attachmentModalStatus');
                    
                    if (idInput) idInput.value = '';
                    if (statusInput) statusInput.checked = true;
                }
                
                if (modal) {
                    modal.showModal();
                }
            }

            function closeAttachmentModal() {
                const modal = window['attachmentModal'];
                if (modal) {
                    modal.close();
                }
            }

            function updateSelectAllDepts() {
                const checkboxes = document.querySelectorAll('.attachmentModal-dept-checkbox');
                const checkedCount = document.querySelectorAll('.attachmentModal-dept-checkbox:checked').length;
                const selectAll = document.getElementById('attachmentModalSelectAllDepts');
                
                if (selectAll) {
                    selectAll.checked = checkedCount === checkboxes.length && checkboxes.length > 0;
                    selectAll.indeterminate = checkedCount > 0 && checkedCount < checkboxes.length;
                }
            }

            // Select all departments toggle
            document.addEventListener('DOMContentLoaded', function() {
                document.getElementById('attachmentModalSelectAllDepts')?.addEventListener('change', function() {
                    const checked = this.checked;
                    document.querySelectorAll('.attachmentModal-dept-checkbox').forEach(cb => {
                        cb.checked = checked;
                    });
                });

                // Individual checkbox change
                document.querySelectorAll('.attachmentModal-dept-checkbox').forEach(cb => {
                    cb.addEventListener('change', updateSelectAllDepts);
                });
            });

            // Attachment form submission
            function submitAttachmentForm() {
                const form = document.getElementById('attachmentModalForm');
                
                if (!form) {
                    console.error('Attachment form not found');
                    return;
                }
                
                if (!form.checkValidity()) {
                    form.reportValidity();
                    return;
                }
                
                const submitBtn = document.getElementById('attachmentModalSubmitBtn');
                const originalBtnHtml = submitBtn ? submitBtn.innerHTML : '';
                
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<span class="loading loading-spinner loading-sm"></span> Saving...';
                }
                
                const formData = new FormData(form);
                const attachmentId = document.getElementById('attachmentModalId')?.value;
                const nameInput = formData.get('name');
                const status = formData.get('status') === 'on';
                const departments = Array.from(formData.getAll('departments[]'));
                
                // Split names by comma and trim whitespace
                const names = nameInput.split(',').map(name => name.trim()).filter(name => name.length > 0);
                
                if (names.length === 0) {
                    showNotification('error', 'Please enter at least one attachment name');
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = originalBtnHtml;
                    }
                    return;
                }
                
                // If editing, only allow single name
                if (attachmentId && names.length > 1) {
                    showNotification('error', 'Can only edit one attachment at a time');
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = originalBtnHtml;
                    }
                    return;
                }
                
                // If editing existing attachment
                if (attachmentId) {
                    const url = `/admin/document-tags/${attachmentId}`;
                    const data = {
                        name: names[0],
                        status: status,
                        departments: departments
                    };
                    
                    fetch(url, {
                        method: 'PUT',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify(data)
                    })
                    .then(response => response.json())
                    .then(result => {
                        if (result.success) {
                            const index = documentAttachments.findIndex(t => t.id == attachmentId);
                            if (index !== -1) {
                                documentAttachments[index] = result.tag;
                            }
                            refreshAllStepAttachments();
                            showNotification('success', result.message || 'Attachment updated successfully!');
                            closeAttachmentModal();
                        } else {
                            showNotification('error', result.message || 'Failed to update attachment');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        showNotification('error', 'An error occurred while updating the attachment');
                    })
                    .finally(() => {
                        if (submitBtn) {
                            submitBtn.disabled = false;
                            submitBtn.innerHTML = originalBtnHtml;
                        }
                    });
                    return;
                }
                
                // Creating multiple attachments
                if (submitBtn) {
                    submitBtn.innerHTML = `<span class="loading loading-spinner loading-sm"></span> Creating ${names.length} attachment${names.length > 1 ? 's' : ''}...`;
                }
                
                const promises = names.map(name => {
                    const data = {
                        name: name,
                        status: status,
                        departments: departments
                    };
                    
                    return fetch('/admin/document-tags', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify(data)
                    })
                    .then(response => response.json());
                });
                
                Promise.all(promises)
                    .then(results => {
                        let successCount = 0;
                        let failCount = 0;
                        
                        results.forEach(result => {
                            if (result.success) {
                                documentAttachments.push(result.tag);
                                successCount++;
                            } else {
                                failCount++;
                                console.error('Failed to create attachment:', result.message);
                            }
                        });
                        
                        if (successCount > 0) {
                            refreshAllStepAttachments();
                            const message = failCount > 0 
                                ? `Created ${successCount} attachment${successCount > 1 ? 's' : ''}, ${failCount} failed`
                                : `Successfully created ${successCount} attachment${successCount > 1 ? 's' : ''}!`;
                            showNotification(failCount > 0 ? 'warning' : 'success', message);
                        } else {
                            showNotification('error', 'Failed to create attachments');
                        }
                        
                        if (successCount > 0) {
                            closeAttachmentModal();
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        showNotification('error', 'An error occurred while creating attachments');
                    })
                    .finally(() => {
                        if (submitBtn) {
                            submitBtn.disabled = false;
                            submitBtn.innerHTML = originalBtnHtml;
                        }
                    });
            }

            function refreshAllStepAttachments() {
                document.querySelectorAll('.step-item').forEach(item => {
                    const stepIndex = item.dataset.index;
                    const attachmentsContainer = item.querySelector('.collapse-content');
                    
                    if (attachmentsContainer) {
                        // Get currently selected attachments for this step
                        const selectedAttachmentIds = Array.from(item.querySelectorAll('.step-attachment-checkbox:checked'))
                            .map(cb => cb.dataset.attachmentId);
                        
                        // Regenerate attachments HTML
                        let attachmentsHtml = '';
                        if (documentAttachments && documentAttachments.length > 0) {
                            const attachmentCheckboxes = documentAttachments.map(attachment => {
                                const isChecked = selectedAttachmentIds.includes(attachment.id.toString());
                                const deptNames = attachment.departments && attachment.departments.length > 0
                                    ? attachment.departments.map(d => d.name).join(', ')
                                    : 'No departments';
                                
                                return `
                                    <label class="flex items-start gap-2 p-2 hover:bg-base-200 rounded cursor-pointer">
                                        <input type="checkbox" 
                                               name="steps[${stepIndex}][document_tags][]" 
                                               value="${attachment.id}"
                                               data-attachment-id="${attachment.id}"
                                               data-step-index="${stepIndex}"
                                               class="checkbox checkbox-sm step-attachment-checkbox mt-1"
                                               ${isChecked ? 'checked' : ''}>
                                        <div class="flex-1">
                                            <div class="font-medium text-sm">${attachment.name}</div>
                                            <div class="text-xs text-gray-500">${deptNames}</div>
                                        </div>
                                    </label>
                                `;
                            }).join('');
                            
                            attachmentsHtml = `
                                <label class="flex items-center gap-2 mb-2 p-2 hover:bg-base-200 rounded cursor-pointer border-b">
                                    <input type="checkbox" class="checkbox checkbox-sm select-all-attachments" data-step-index="${stepIndex}">
                                    <span class="font-medium text-sm">Select All</span>
                                </label>
                                ${attachmentCheckboxes}
                            `;
                        } else {
                            attachmentsHtml = '<span class="text-gray-400 text-sm p-2 block">No document attachments available</span>';
                        }
                        
                        attachmentsContainer.innerHTML = attachmentsHtml;
                        
                        // Re-attach event listeners
                        attachEventListeners();
                        updateStepAttachmentCount(stepIndex);
                        updateStepSelectAllState(stepIndex);
                    }
                });
                
                // Update connected departments
                updateConnectedDepartments();
            }

            function showNotification(type, message) {
                let alertClass, iconPath;
                
                if (type === 'success') {
                    alertClass = 'alert-success';
                    iconPath = 'M5 13l4 4L19 7';
                } else if (type === 'warning') {
                    alertClass = 'alert-warning';
                    iconPath = 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z';
                } else {
                    alertClass = 'alert-error';
                    iconPath = 'M6 18L18 6M6 6l12 12';
                }
                
                const alert = document.createElement('div');
                alert.className = `alert ${alertClass} mb-4 fixed top-4 right-4 w-auto max-w-md z-50 shadow-lg`;
                alert.innerHTML = `
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="${iconPath}" />
                    </svg>
                    <span>${message}</span>
                `;
                
                document.body.appendChild(alert);
                
                setTimeout(() => {
                    alert.style.transition = 'opacity 0.3s';
                    alert.style.opacity = '0';
                    setTimeout(() => alert.remove(), 300);
                }, 3000);
            }

            // Make functions globally accessible
            window.openAttachmentModal = openAttachmentModal;
            window.closeAttachmentModal = closeAttachmentModal;
            window.submitAttachmentForm = submitAttachmentForm;
            
            // Wrapper functions for modal component compatibility
            window.closeDocumentAttachmentModal = function(modalId) {
                closeAttachmentModal();
            };
            
            window.submitDocumentAttachmentForm = function(modalId) {
                submitAttachmentForm();
            };
        </script>
    @endpush
@endsection
