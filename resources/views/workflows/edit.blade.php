@extends('layouts.app')

@section('content')
    <div class="p-4 sm:p-6">
        {{-- Header --}}
        <div class="flex items-center justify-between mb-6">
            <div>
                <nav class="text-sm breadcrumbs mb-2">
                    <ul>
                        <li><a href="{{ route('admin.workflows.index') }}" class="text-primary">Workflows</a></li>
                        <li>Configure</li>
                    </ul>
                </nav>
                <h1 class="text-2xl font-bold text-gray-900">Edit Workflow: <span
                        class="text-primary">{{ $workflow->id }}</span></h1>
                <p class="text-gray-600 mt-1">{{ $workflow->transaction_name }}</p>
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

                    {{-- Transaction Name --}}
                    <div class="form-control mb-6">
                        <label class="label">
                            <span class="label-text font-medium">Transaction Type</span>
                            <span class="label-text-alt text-error">*</span>
                        </label>
                        <select name="transaction_type_id" required
                            class="select select-bordered @error('transaction_type_id') select-error @enderror">
                            <option value="">Select transaction type...</option>
                            @foreach ($transactionTypes as $type)
                                <option value="{{ $type->id }}"
                                    {{ old('transaction_type_id', $workflow->transaction_type_id) == $type->id ? 'selected' : '' }}>
                                    {{ $type->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('transaction_type_id')
                            <label class="label">
                                <span class="label-text-alt text-error">{{ $message }}</span>
                            </label>
                        @enderror
                    </div>

                    {{-- Description --}}
                    <div class="form-control mb-6">
                        <label class="label">
                            <span class="label-text font-medium">Description</span>
                            <span class="label-text-alt text-gray-400">Optional</span>
                        </label>
                        <textarea name="description" class="textarea textarea-bordered" rows="2" placeholder="Describe this workflow...">{{ old('description', $workflow->description) }}</textarea>
                    </div>

                    {{-- Time Calculation Settings --}}
                    <div class="mb-6 p-4 bg-purple-50 rounded-lg border border-purple-200">
                        <div class="flex items-center gap-2 mb-3">
                            <i data-lucide="clock" class="w-4 h-4 text-purple-600"></i>
                            <h4 class="text-sm font-semibold text-gray-900">Time Calculation Method</h4>
                        </div>

                        <div class="form-control">
                            <label class="label cursor-pointer justify-start gap-3">
                                <input type="radio" name="time_calculation_method" value="calendar_days" class="radio radio-sm radio-primary" {{ old('time_calculation_method', $workflow->time_calculation_method ?? 'calendar_days') == 'calendar_days' ? 'checked' : '' }}>
                                <div>
                                    <span class="label-text font-medium">Calendar Days</span>
                                    <p class="text-xs text-gray-500">Count all days including weekends and holidays</p>
                                </div>
                            </label>
                        </div>

                        <div class="form-control mt-2">
                            <label class="label cursor-pointer justify-start gap-3">
                                <input type="radio" name="time_calculation_method" value="business_days" class="radio radio-sm radio-primary" {{ old('time_calculation_method', $workflow->time_calculation_method) == 'business_days' ? 'checked' : '' }} id="businessDaysRadio">
                                <div>
                                    <span class="label-text font-medium">Business Days</span>
                                    <p class="text-xs text-gray-500">Exclude weekends and holidays</p>
                                </div>
                            </label>
                        </div>

                        <div id="businessHoursSection" class="mt-4 pl-8 {{ old('time_calculation_method', $workflow->time_calculation_method) == 'business_days' ? '' : 'hidden' }}">
                            <div class="grid grid-cols-2 gap-3">
                                <div class="form-control">
                                    <label class="label">
                                        <span class="label-text-alt">Business Hours Start</span>
                                    </label>
                                    <input type="time" name="business_hours_start" value="{{ old('business_hours_start', $workflow->business_hours_start ? $workflow->business_hours_start->format('H:i') : '08:00') }}" class="input input-sm input-bordered">
                                </div>
                                <div class="form-control">
                                    <label class="label">
                                        <span class="label-text-alt">Business Hours End</span>
                                    </label>
                                    <input type="time" name="business_hours_end" value="{{ old('business_hours_end', $workflow->business_hours_end ? $workflow->business_hours_end->format('H:i') : '17:00') }}" class="input input-sm input-bordered">
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Step Skipping Configuration --}}
                    <div class="mb-6 p-4 bg-yellow-50 rounded-lg border border-yellow-200">
                        <div class="flex items-center justify-between mb-3">
                            <div class="flex items-center gap-2">
                                <i data-lucide="zap" class="w-4 h-4 text-yellow-600"></i>
                                <h4 class="text-sm font-semibold text-gray-900">Step Skipping</h4>
                            </div>
                            <label class="label cursor-pointer gap-2">
                                <input type="checkbox" name="allow_step_skipping" value="1" class="toggle toggle-sm toggle-warning" {{ old('allow_step_skipping', $workflow->allow_step_skipping) ? 'checked' : '' }} id="allowStepSkipping">
                            </label>
                        </div>
                        <p class="text-xs text-gray-500 mb-3">Allow certain steps to be skipped under specific conditions</p>

                        <div id="skippingOptions" class="{{ old('allow_step_skipping', $workflow->allow_step_skipping) ? '' : 'hidden' }}">
                            <div class="alert alert-warning alert-sm">
                                <i data-lucide="info" class="w-4 h-4"></i>
                                <span class="text-xs">Configure skippable steps after adding workflow steps below</span>
                            </div>
                        </div>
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
                                    <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                    </svg>
                                    Origin Departments
                                </h4>
                                <p class="text-xs text-gray-500 mt-1">Select departments where this transaction can
                                    originate. The workflow will be visible to all selected departments.</p>
                            </div>
                            <span id="originDeptCount" class="badge badge-info badge-sm">0 selected</span>
                        </div>

                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 max-h-48 overflow-y-auto">
                            @foreach ($departments as $department)
                                <label
                                    class="flex items-center gap-2 p-2 bg-white rounded border border-gray-200 hover:border-blue-400 transition-colors cursor-pointer">
                                    <input type="checkbox" name="origin_departments[]" value="{{ $department->id }}"
                                        class="checkbox checkbox-sm checkbox-info origin-dept-checkbox"
                                        {{ in_array($department->id, old('origin_departments', $originDepartmentIds ?? [])) ? 'checked' : '' }}>
                                    <span class="text-sm truncate"
                                        title="{{ $department->name }}">{{ $department->name }}</span>
                                </label>
                            @endforeach
                        </div>

                        {{-- Selected Origin Departments Summary --}}
                        <div id="originDeptSummary" class="mt-3 p-2 bg-white rounded border border-blue-200"
                            style="display: none;">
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
                                <h4 class="text-sm font-semibold text-gray-900">Workflow Complexity</h4>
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
                    <h3 class="text-lg font-semibold text-gray-900 mb-2">Workflow Steps</h3>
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

                    {{-- Document Tags Section --}}
                    <div class="mt-6 pt-6 border-t border-gray-200">
                        <h3 class="text-lg font-semibold text-gray-900 mb-2">Document Tags</h3>
                        <p class="text-sm text-gray-500 mb-4">Select document tags required for this workflow.</p>

                        <div id="documentTagsContainer" class="space-y-4">
                            @if ($documentTags->count() > 0)
                                <div class="border rounded-lg p-4 bg-gray-50">
                                    <div class="flex items-center justify-between mb-3">
                                        <h4 class="font-medium text-gray-900 flex items-center gap-2">
                                            <svg class="w-4 h-4 text-primary" fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                                            </svg>
                                            Available Document Tags
                                        </h4>
                                        <span class="badge badge-ghost badge-sm">{{ $documentTags->count() }} tags</span>
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                        @foreach ($documentTags as $tag)
                                            @php
                                                $isSelected = $selectedTags->contains('id', $tag->id);
                                                $isRequired =
                                                    $selectedTags->where('id', $tag->id)->first()['is_required'] ??
                                                    false;
                                            @endphp
                                            <div
                                                class="flex items-center justify-between p-2 bg-white rounded border border-gray-200 hover:border-primary transition-colors">
                                                <label class="flex items-center gap-2 cursor-pointer flex-1">
                                                    <input type="checkbox" name="document_tags[{{ $loop->index }}][id]"
                                                        value="{{ $tag->id }}"
                                                        class="checkbox checkbox-sm checkbox-primary document-tag-checkbox"
                                                        data-tag-id="{{ $tag->id }}"
                                                        data-department-ids="{{ $tag->departments->pluck('id')->join(',') }}"
                                                        {{ $isSelected ? 'checked' : '' }}>
                                                    <div>
                                                        <span class="text-sm">{{ $tag->name }}</span>
                                                        @if ($tag->departments->count() > 0)
                                                            <div class="flex flex-wrap gap-1 mt-1">
                                                                @foreach ($tag->departments->take(2) as $dept)
                                                                    <span
                                                                        class="badge badge-ghost badge-xs">{{ $dept->name }}</span>
                                                                @endforeach
                                                                @if ($tag->departments->count() > 2)
                                                                    <span
                                                                        class="badge badge-ghost badge-xs">+{{ $tag->departments->count() - 2 }}</span>
                                                                @endif
                                                            </div>
                                                        @endif
                                                    </div>
                                                </label>
                                                <label class="flex items-center gap-1 cursor-pointer"
                                                    title="Mark as required">
                                                    <input type="checkbox"
                                                        name="document_tags[{{ $loop->index }}][is_required]"
                                                        value="1"
                                                        class="checkbox checkbox-xs checkbox-warning required-checkbox"
                                                        data-tag-id="{{ $tag->id }}"
                                                        {{ $isSelected ? '' : 'disabled' }}
                                                        {{ $isRequired ? 'checked' : '' }}>
                                                    <span class="text-xs text-gray-500">Required</span>
                                                </label>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @else
                                <div class="text-center py-6 text-gray-500">
                                    <svg class="w-12 h-12 mx-auto mb-2 opacity-50" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                                    </svg>
                                    <p>No document tags available.</p>
                                    <a href="{{ route('admin.document-tags.index') }}"
                                        class="btn btn-sm btn-primary mt-2">
                                        Manage Document Tags
                                    </a>
                                </div>
                            @endif
                        </div>

                        {{-- Selected Tags Summary --}}
                        <div id="selectedTagsSummary" class="mt-4 p-3 bg-primary/5 rounded-lg border border-primary/20"
                            style="{{ $selectedTags->count() > 0 ? '' : 'display: none;' }}">
                            <h5 class="text-sm font-medium text-gray-700 mb-2">Selected Tags:</h5>
                            <div id="selectedTagsList" class="flex flex-wrap gap-2">
                                {{-- Populated by JS --}}
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end gap-3 pt-6 border-t border-gray-200 mt-6">
                        <a href="{{ route('admin.workflows.index') }}" class="btn btn-ghost">Cancel</a>
                        <button type="submit" class="btn btn-primary" id="saveBtn">
                            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M5 13l4 4L19 7" />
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
                    <h4 class="text-sm font-medium text-gray-700 mb-3">Complexity Level Guide</h4>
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
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            const departments = @json($departments);
            const documentTags = @json($documentTags);
            const selectedTagsData = @json($selectedTags);
            const currentConfig = @json($currentConfig);
            let stepIndex = 0;

            // Update step tag count
            function updateStepTagCount(stepIndex) {
                const checkboxes = document.querySelectorAll(`.step-tag-checkbox[data-step-index="${stepIndex}"]:checked`);
                const countElement = document.querySelector(`.step-tag-count[data-step-index="${stepIndex}"]`);
                if (countElement) {
                    countElement.textContent = `${checkboxes.length} tag${checkboxes.length !== 1 ? 's' : ''} selected`;
                }
            }

            // Toggle collapse for document tags
            function toggleCollapse(index) {
                const content = document.querySelector(`.collapse-content-${index}`);
                const chevron = document.querySelector(`.chevron-icon-${index}`);

                if (content && chevron) {
                    content.classList.toggle('hidden');
                    chevron.classList.toggle('rotate-180');
                }
            }

            // Update connected departments based on all selected tags from all steps
            function updateConnectedDepartments() {
                const selectedCheckboxes = document.querySelectorAll('.step-tag-checkbox:checked');
                const container = document.getElementById('connectedDepartments');

                if (!container || selectedCheckboxes.length === 0) {
                    if (container) container.innerHTML =
                        '<span class="text-gray-400 text-sm">Select document tags to see connected departments</span>';
                    return;
                }

                const departmentTagMap = new Map();

                selectedCheckboxes.forEach(checkbox => {
                    const tagId = checkbox.dataset.tagId;
                    const stepIndex = checkbox.dataset.stepIndex;
                    const tag = documentTags.find(t => t.id == tagId);

                    if (tag && tag.departments && tag.departments.length > 0) {
                        tag.departments.forEach(dept => {
                            if (!departmentTagMap.has(dept.id)) {
                                departmentTagMap.set(dept.id, {
                                    dept: dept,
                                    steps: new Set(),
                                    tags: new Set()
                                });
                            }
                            const info = departmentTagMap.get(dept.id);
                            info.steps.add(parseInt(stepIndex) + 1);
                            info.tags.add(tag.name);
                        });
                    }
                });

                let html = '';
                departmentTagMap.forEach((info, deptId) => {
                    const stepsArray = Array.from(info.steps).sort((a, b) => a - b);
                    const stepsText = stepsArray.map(s => `Step ${s}`).join(', ');

                    html += `
                        <div class="p-2 bg-white rounded border border-gray-200">
                            <div class="flex items-center justify-between">
                                <span class="text-sm font-medium">${info.dept.name}</span>
                                <span class="badge badge-sm badge-ghost">${info.tags.size} tag${info.tags.size !== 1 ? 's' : ''}</span>
                            </div>
                            <span class="text-xs text-gray-500">${stepsText}</span>
                        </div>
                    `;
                });

                container.innerHTML = html || '<span class="text-gray-400 text-sm">No departments connected</span>';
            }

            // Document Tags functionality
            function initDocumentTags() {
                document.querySelectorAll('.document-tag-checkbox').forEach(checkbox => {
                    checkbox.addEventListener('change', function() {
                        const tagId = this.dataset.tagId;
                        const requiredCheckbox = document.querySelector(
                            `.required-checkbox[data-tag-id="${tagId}"]`);

                        if (requiredCheckbox) {
                            requiredCheckbox.disabled = !this.checked;
                            if (!this.checked) {
                                requiredCheckbox.checked = false;
                            }
                        }

                        updateSelectedTagsSummary();
                    });
                });

                // Initialize summary on page load
                updateSelectedTagsSummary();
            }

            function updateSelectedTagsSummary() {
                const selectedCheckboxes = document.querySelectorAll('.document-tag-checkbox:checked');
                const summary = document.getElementById('selectedTagsSummary');
                const list = document.getElementById('selectedTagsList');

                if (selectedCheckboxes.length === 0) {
                    summary.style.display = 'none';
                    return;
                }

                summary.style.display = 'block';
                list.innerHTML = '';

                selectedCheckboxes.forEach(checkbox => {
                    const tagId = checkbox.dataset.tagId;
                    const tag = documentTags.find(t => t.id == tagId);
                    const isRequired = document.querySelector(`.required-checkbox[data-tag-id="${tagId}"]`)?.checked;

                    if (tag) {
                        const badge = document.createElement('span');
                        badge.className = `badge ${isRequired ? 'badge-warning' : 'badge-primary'} gap-1`;
                        badge.innerHTML = `
                            ${tag.name}
                            ${isRequired ? '<svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>' : ''}
                            <button type="button" class="hover:text-error" onclick="removeTag(${tagId})">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </button>
                        `;
                        list.appendChild(badge);
                    }
                });
            }

            function removeTag(tagId) {
                const checkbox = document.querySelector(`.document-tag-checkbox[data-tag-id="${tagId}"]`);
                if (checkbox) {
                    checkbox.checked = false;
                    checkbox.dispatchEvent(new Event('change'));
                }
            }

            function createStepHtml(index, departmentId = '', processTime = '00:00:30:00',
                notes = '', selectedTags = []) {
                const deptOptions = departments.map(d =>
                    `<option value="${d.id}" ${departmentId == d.id ? 'selected' : ''}>${d.name}</option>`
                ).join('');

                // Generate document tags checkboxes
                let tagsHtml = '';
                if (documentTags && documentTags.length > 0) {
                    const tagCheckboxes = documentTags.map(tag => {
                        const isChecked = selectedTags.includes(tag.id);
                        const deptBadges = tag.departments && tag.departments.length > 0 ?
                            tag.departments.slice(0, 2).map(d =>
                                `<span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-200 text-gray-800">${d.name}</span>`
                                ).join('') +
                            (tag.departments.length > 2 ?
                                `<span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-200 text-gray-800">+${tag.departments.length - 2}</span>` :
                                '') :
                            '';

                        return `
                            <div class="flex items-center justify-between p-2 bg-white rounded border border-gray-200 hover:border-blue-400 transition-colors">
                                <label class="flex items-center gap-2 cursor-pointer flex-1">
                                    <input type="checkbox"
                                           name="steps[${index}][document_tags][]"
                                           value="${tag.id}"
                                           class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500 step-tag-checkbox"
                                           data-step-index="${index}"
                                           data-tag-id="${tag.id}"
                                           ${isChecked ? 'checked' : ''}>
                                    <div class="flex-1">
                                        <span class="text-sm text-gray-900">${tag.name}</span>
                                        ${deptBadges ? `<div class="flex flex-wrap gap-1 mt-1">${deptBadges}</div>` : ''}
                                    </div>
                                </label>
                            </div>
                        `;
                    }).join('');

                    tagsHtml = `
                        <div class="mt-3 bg-gray-100 rounded-lg border border-gray-200">
                            <button type="button"
                                    class="w-full px-4 py-3 text-sm font-medium flex items-center justify-between cursor-pointer hover:bg-gray-200 transition-colors rounded-t-lg"
                                    onclick="toggleCollapse(${index})">
                                <div class="flex items-center gap-2">
                                    <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>
                                    </svg>
                                    <span>Required Document Tags</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="text-xs text-gray-500 step-tag-count" data-step-index="${index}">0 tags selected</span>
                                    <svg class="w-5 h-5 text-gray-600 transform transition-transform duration-200 chevron-icon-${index}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                    </svg>
                                </div>
                            </button>
                            <div class="hidden px-4 pb-4 pt-2 collapse-content-${index}">
                                <div class="flex items-center justify-end mb-2">
                                    <label class="flex items-center gap-2 cursor-pointer">
                                        <input type="checkbox" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500 select-all-tags" data-step-index="${index}">
                                        <span class="text-xs text-gray-600">Select All</span>
                                    </label>
                                </div>
                                <div class="max-h-48 overflow-y-auto space-y-1">
                                    ${tagCheckboxes}
                                </div>
                            </div>
                        </div>
                    `;
                } else {
                    tagsHtml = `
                        <div class="mt-3 p-4 bg-gray-100 rounded-lg border border-gray-300">
                            <div class="text-center py-4">
                                <svg class="w-10 h-10 mx-auto mb-2 text-gray-400 opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>
                                </svg>
                                <p class="text-sm text-gray-500 mb-2">No document tags available</p>
                                <p class="text-xs text-gray-400">Create document tags first to assign them to workflow steps</p>
                            </div>
                        </div>
                    `;
                }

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

                        ${tagsHtml}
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

            // Update step count and suggest difficulty
            function updateStepCount() {
                const count = document.querySelectorAll('.step-item').length;
                document.getElementById('stepCount').textContent = count;

                // Update badge color based on count
                const badge = document.getElementById('stepCountBadge');
                badge.classList.remove('badge-success', 'badge-warning', 'badge-error', 'badge-ghost');

                if (count >= 5) {
                    badge.classList.add('badge-error');
                } else if (count >= 3) {
                    badge.classList.add('badge-warning');
                } else if (count >= 1) {
                    badge.classList.add('badge-success');
                } else {
                    badge.classList.add('badge-ghost');
                }

                // Update difficulty badge
                const difficultyBadge = document.getElementById('difficultyBadge');
                difficultyBadge.classList.remove('badge-success', 'badge-warning', 'badge-error', 'badge-ghost');

                if (count >= 5) {
                    difficultyBadge.classList.add('badge-error');
                    difficultyBadge.textContent = 'Highly Technical';
                } else if (count >= 3) {
                    difficultyBadge.classList.add('badge-warning');
                    difficultyBadge.textContent = 'Complex';
                } else if (count >= 1) {
                    difficultyBadge.classList.add('badge-success');
                    difficultyBadge.textContent = 'Simple';
                } else {
                    difficultyBadge.classList.add('badge-ghost');
                    difficultyBadge.textContent = '-';
                }

                // Update hidden difficulty input
                document.getElementById('difficultyInput').value = count >= 5 ? 'highly_technical' : count >= 3 ? 'complex' :
                    'simple';
            }

            // Initialize with existing config
            document.addEventListener('DOMContentLoaded', function() {
                const container = document.getElementById('stepsContainer');

                if (currentConfig.steps && currentConfig.steps.length > 0) {
                    const noStepsMsg = document.getElementById('noStepsMessage');
                    if (noStepsMsg) noStepsMsg.remove();

                    currentConfig.steps.forEach((step, index) => {
                        // Convert old format to new DD:HH:MM:SS format if needed
                        let processTime;
                        if (step.process_time) {
                            processTime = step.process_time;
                        } else if (step.process_time_value && step.process_time_unit) {
                            processTime = convertOldFormatToNew(step.process_time_value, step.process_time_unit);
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

                initDocumentTags();
                initOriginDepartments();
                initTimeCalculationToggle();
                initStepSkippingToggle();
                attachEventListeners();
                attachDifficultyListeners();
                updateStepCountAndDifficulty();
                if (typeof updateConnectedDepartments === 'function') {
                    updateConnectedDepartments();
                }
                updateStepDetails();
            });

            // Time calculation method toggle
            function initTimeCalculationToggle() {
                const businessDaysRadio = document.getElementById('businessDaysRadio');
                const businessHoursSection = document.getElementById('businessHoursSection');
                const allRadios = document.querySelectorAll('input[name="time_calculation_method"]');

                allRadios.forEach(radio => {
                    radio.addEventListener('change', function() {
                        if (this.value === 'business_days') {
                            businessHoursSection.classList.remove('hidden');
                        } else {
                            businessHoursSection.classList.add('hidden');
                        }
                    });
                });
            }

            // Step skipping toggle
            function initStepSkippingToggle() {
                const allowSkippingCheckbox = document.getElementById('allowStepSkipping');
                const skippingOptions = document.getElementById('skippingOptions');

                if (allowSkippingCheckbox) {
                    allowSkippingCheckbox.addEventListener('change', function() {
                        if (this.checked) {
                            skippingOptions.classList.remove('hidden');
                        } else {
                            skippingOptions.classList.add('hidden');
                        }
                    });
                }
            }

            // Origin Departments functionality
            function initOriginDepartments() {
                document.querySelectorAll('.origin-dept-checkbox').forEach(checkbox => {
                    checkbox.addEventListener('change', updateOriginDeptSummary);
                });
                updateOriginDeptSummary();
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
                }
            }

            // Difficulty radio button listeners
            function attachDifficultyListeners() {
                document.querySelectorAll('input[name="difficulty"]').forEach(radio => {
                    radio.onchange = function() {
                        // Update visual styling
                        document.querySelectorAll('.difficulty-option').forEach(opt => {
                            opt.classList.remove('border-success', 'bg-success/10', 'border-warning',
                                'bg-warning/10', 'border-error', 'bg-error/10');
                            opt.classList.add('border-gray-200');
                        });

                        const selected = this.closest('.difficulty-option');
                        const value = this.value;

                        if (value === 'simple') {
                            selected.classList.add('border-success', 'bg-success/10');
                        } else if (value === 'complex') {
                            selected.classList.add('border-warning', 'bg-warning/10');
                        } else if (value === 'highly_technical') {
                            selected.classList.add('border-error', 'bg-error/10');
                        }
                        selected.classList.remove('border-gray-200');

                        updatePreview();
                        updateVisualFlow();
                    };
                });
            }

            // Add Step button
            document.getElementById('addStepBtn').addEventListener('click', function() {
                const container = document.getElementById('stepsContainer');
                const noStepsMsg = document.getElementById('noStepsMessage');
                if (noStepsMsg) noStepsMsg.remove();

                container.insertAdjacentHTML('beforeend', createStepHtml(stepIndex));
                stepIndex++;

                updateStepNumbers();
                attachEventListeners();
                updatePreview();
                updateStepCountAndDifficulty();
            });

            function attachEventListeners() {
                // Remove step
                document.querySelectorAll('.remove-step').forEach(btn => {
                    btn.onclick = function() {
                        this.closest('.step-item').remove();
                        updateStepNumbers();
                        updatePreview();
                        updateVisualFlow();
                        updateStepCountAndDifficulty();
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
                document.querySelectorAll('.step-tag-checkbox').forEach(checkbox => {
                    checkbox.onchange = function() {
                        const stepIndex = this.dataset.stepIndex;
                        updateStepTagCount(stepIndex);
                        updateStepSelectAllState(stepIndex);
                        if (typeof updateConnectedDepartments === 'function') {
                            updateConnectedDepartments();
                        }
                        updateStepDetails();
                    };
                });

                // Select all tags per step
                document.querySelectorAll('.select-all-tags').forEach(checkbox => {
                    checkbox.onchange = function() {
                        const stepIndex = this.dataset.stepIndex;
                        const stepCheckboxes = document.querySelectorAll(
                            `.step-tag-checkbox[data-step-index="${stepIndex}"]`);
                        stepCheckboxes.forEach(cb => {
                            cb.checked = this.checked;
                        });
                        updateStepTagCount(stepIndex);
                        if (typeof updateConnectedDepartments === 'function') {
                            updateConnectedDepartments();
                        }
                    };
                });

                // Initialize tag counts and select all states for existing steps
                document.querySelectorAll('.step-item').forEach(item => {
                    const stepIndex = item.dataset.index;
                    updateStepTagCount(stepIndex);
                    updateStepSelectAllState(stepIndex);
                });
            }

            function updateStepSelectAllState(stepIndex) {
                const selectAllCheckbox = document.querySelector(`.select-all-tags[data-step-index="${stepIndex}"]`);
                const checkboxes = document.querySelectorAll(`.step-tag-checkbox[data-step-index="${stepIndex}"]`);
                const checkedCount = document.querySelectorAll(`.step-tag-checkbox[data-step-index="${stepIndex}"]:checked`)
                    .length;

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

            function convertOldFormatToNew(value, unit) {
                let totalMinutes = 0;
                const val = parseInt(value) || 0;

                switch(unit) {
                    case 'minutes':
                        totalMinutes = val;
                        break;
                    case 'hours':
                        totalMinutes = val * 60;
                        break;
                    case 'days':
                        totalMinutes = val * 24 * 60;
                        break;
                    case 'weeks':
                        totalMinutes = val * 7 * 24 * 60;
                        break;
                }

                const days = Math.floor(totalMinutes / (24 * 60));
                totalMinutes %= (24 * 60);
                const hours = Math.floor(totalMinutes / 60);
                totalMinutes %= 60;
                const minutes = totalMinutes;

                return `${String(days).padStart(2, '0')}:${String(hours).padStart(2, '0')}:${String(minutes).padStart(2, '0')}:00`;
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

                    // Update document tag inputs
                    const tagCheckboxes = item.querySelectorAll('.step-tag-checkbox');
                    tagCheckboxes.forEach(checkbox => {
                        checkbox.name = `steps[${index}][document_tags][]`;
                        checkbox.dataset.stepIndex = index;
                    });

                    // Update tag count element
                    const tagCount = item.querySelector('.step-tag-count');
                    if (tagCount) {
                        tagCount.dataset.stepIndex = index;
                    }

                    // Update select all checkbox
                    const selectAllTags = item.querySelector('.select-all-tags');
                    if (selectAllTags) {
                        selectAllTags.dataset.stepIndex = index;
                    }

                    // Re-initialize tag count for this step
                    updateStepTagCount(index);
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

                // Get difficulty from hidden input (not radio button)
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

            function getDifficultyBadgeClass() {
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
                const badgeClass = getDifficultyBadgeClass();

                if (steps.length === 0) {
                    container.innerHTML = '<span class="text-gray-400 text-sm">Add steps to see the flow</span>';
                    return;
                }

                let html = '';
                steps.forEach((step, index) => {
                    const select = step.querySelector('.department-select');
                    const deptName = select?.options[select.selectedIndex]?.text || 'Not selected';
                    const processTime = step.querySelector('.process-time-hidden')?.value || '00:00:30:00';
                    const formattedTime = formatProcessTime(processTime);

                    if (deptName !== 'Select Department') {
                        if (index > 0) {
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
                    }
                });

                html += `
                    <svg class="w-6 h-6 text-gray-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                    </svg>
                    <span class="badge badge-neutral">Completed</span>
                `;

                container.innerHTML = html || '<span class="text-gray-400 text-sm">Add steps to see the flow</span>';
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
                steps.forEach((step, index) => {
                    const select = step.querySelector('.department-select');
                    const deptName = select?.options[select.selectedIndex]?.text || 'Not selected';
                    const processTime = step.querySelector('.process-time-hidden')?.value || '00:00:30:00';
                    const formattedTime = formatProcessTime(processTime);
                    const notes = step.querySelector('.step-notes')?.value || '';

                    // Get selected tags for this step
                    const selectedTags = [];
                    step.querySelectorAll('.step-tag-checkbox:checked').forEach(checkbox => {
                        const tagId = checkbox.dataset.tagId;
                        const tag = documentTags.find(t => t.id == tagId);
                        if (tag) {
                            selectedTags.push(tag.name);
                        }
                    });

                    html += `
                        <div class="p-3 bg-gray-50 rounded-lg border border-gray-200">
                            <div class="flex items-center gap-2 mb-2">
                                <span class="badge badge-sm badge-primary">Step ${index + 1}</span>
                                <span class="font-medium text-gray-700">${deptName}</span>
                                <span class="text-xs text-gray-500">(${formattedTime})</span>
                            </div>

                            ${selectedTags.length > 0 ? `
                                        <div class="mb-2">
                                            <p class="text-xs font-medium text-gray-600 mb-1">Document Tags:</p>
                                            <div class="flex flex-wrap gap-1">
                                                ${selectedTags.map(tag => `
                                            <span class="badge badge-xs badge-outline badge-info">${tag}</span>
                                        `).join('')}
                                            </div>
                                        </div>
                                    ` : '<p class="text-xs text-gray-400 mb-2">No tags selected</p>'}

                            ${notes ? `
                                        <div class="mt-2">
                                            <p class="text-xs font-medium text-gray-600 mb-1">Notes:</p>
                                            <p class="text-xs text-gray-500 italic">${notes}</p>
                                        </div>
                                    ` : ''}
                        </div>
                    `;
                });

                container.innerHTML = html;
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
        </script>
    @endpush
@endsection
