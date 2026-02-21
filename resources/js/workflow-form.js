/**
 * Workflow Form Module
 *
 * Shared JS for workflows/create.blade.php and workflows/edit.blade.php.
 * Initialised via `window.initWorkflowForm(options)`.
 *
 * Options:
 *   mode            – 'create' | 'edit'
 *   departments     – array of department objects from server
 *   documentTags    – array of document-attachment objects from server
 *   currentConfig   – workflow config (classification, steps, …)
 *   previewRoute    – URL for the preview POST endpoint
 *   csrfToken       – CSRF token string
 *   submitLabel     – button text while saving ("Creating…" / "Saving…")
 */

// Ensure window object exists
if (typeof window === 'undefined') {
    console.error('workflow-form.js: window object not available');
}

// Storage for pending init calls
let initQueue = [];
let isInitialized = false;

(function () {
    'use strict';

    console.log('[WorkflowForm] Script loading...');

    /* ------------------------------------------------------------------ */
    /*  State                                                              */
    /* ------------------------------------------------------------------ */
    let departments = [];
    let documentAttachments = [];
    let currentConfig = {};
    let previewRoute = '';
    let csrfToken = '';
    let submitLabel = 'Saving...';
    let stepIndex = 0;

    /* ------------------------------------------------------------------ */
    /*  Utility helpers                                                     */
    /* ------------------------------------------------------------------ */

    function debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func.apply(this, args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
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

    function formatProcessTime(timeString) {
        if (!timeString) return '0m';
        const parts   = timeString.split(':');
        const days    = parseInt(parts[0], 10) || 0;
        const hours   = parseInt(parts[1], 10) || 0;
        const minutes = parseInt(parts[2], 10) || 0;
        const seconds = parseInt(parts[3], 10) || 0;

        const result = [];
        if (days > 0)    result.push(`${days}d`);
        if (hours > 0)   result.push(`${hours}h`);
        if (minutes > 0) result.push(`${minutes}m`);
        if (seconds > 0) result.push(`${seconds}s`);

        return result.length > 0 ? result.join(' ') : '0m';
    }

    /* ------------------------------------------------------------------ */
    /*  Step HTML builder                                                   */
    /* ------------------------------------------------------------------ */

    function createStepHtml(index, departmentId = '', processTime = '00:00:30:00',
        notes = '', selectedAttachments = []) {
        const deptOptions = departments.map(d =>
            `<option value="${d.id}" ${departmentId == d.id ? 'selected' : ''}>${d.name}</option>`
        ).join('');

        let attachmentsHtml = '';
        if (documentAttachments && documentAttachments.length > 0) {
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

    /* ------------------------------------------------------------------ */
    /*  Step attachment helpers                                             */
    /* ------------------------------------------------------------------ */

    function updateStepAttachmentCount(idx) {
        const checkboxes = document.querySelectorAll(`.step-attachment-checkbox[data-step-index="${idx}"]:checked`);
        const countElement = document.querySelector(`.step-attachment-count[data-step-index="${idx}"]`);
        if (countElement) {
            countElement.textContent = `${checkboxes.length} attachment${checkboxes.length !== 1 ? 's' : ''} selected`;
        }
    }

    function toggleCollapse(index) {
        const content = document.querySelector(`.collapse-content-${index}`);
        const chevron = document.querySelector(`.chevron-icon-${index}`);
        if (content && chevron) {
            content.classList.toggle('hidden');
            chevron.classList.toggle('rotate-180');
        }
    }

    function updateStepSelectAllState(idx) {
        const selectAllCheckbox = document.querySelector(`.select-all-attachments[data-step-index="${idx}"]`);
        const checkboxes = document.querySelectorAll(`.step-attachment-checkbox[data-step-index="${idx}"]`);
        const checkedCount = document.querySelectorAll(`.step-attachment-checkbox[data-step-index="${idx}"]:checked`).length;
        if (selectAllCheckbox) {
            selectAllCheckbox.checked = checkedCount === checkboxes.length && checkboxes.length > 0;
            selectAllCheckbox.indeterminate = checkedCount > 0 && checkedCount < checkboxes.length;
        }
    }

    /* ------------------------------------------------------------------ */
    /*  Connected departments                                               */
    /* ------------------------------------------------------------------ */

    function updateConnectedDepartments() {
        const selectedCheckboxes = document.querySelectorAll('.step-attachment-checkbox:checked');
        const container = document.getElementById('connectedDepartments');

        if (selectedCheckboxes.length === 0) {
            container.innerHTML = '<span class="text-gray-400 text-sm">Select document attachments to see connected departments</span>';
            return;
        }

        const departmentAttachmentMap = new Map();

        selectedCheckboxes.forEach(checkbox => {
            const attachmentId = checkbox.dataset.attachmentId;
            const si = checkbox.dataset.stepIndex;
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
                    info.steps.add(parseInt(si) + 1);
                    info.attachments.add(attachment.name);
                });
            }
        });

        let html = '';
        departmentAttachmentMap.forEach((info) => {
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

    /* ------------------------------------------------------------------ */
    /*  Difficulty / classification                                         */
    /* ------------------------------------------------------------------ */

    function calculateTotalDays() {
        let totalMinutes = 0;
        document.querySelectorAll('.step-item').forEach(item => {
            const days = parseInt(item.querySelector('.process-time-days')?.value) || 0;
            const hours = parseInt(item.querySelector('.process-time-hours')?.value) || 0;
            const minutes = parseInt(item.querySelector('.process-time-minutes')?.value) || 0;
            const seconds = parseInt(item.querySelector('.process-time-seconds')?.value) || 0;
            totalMinutes += (days * 24 * 60) + (hours * 60) + minutes + (seconds / 60);
        });
        const totalDays = totalMinutes / (24 * 60);
        return Math.round(totalDays * 10) / 10;
    }

    function calculateDifficulty(totalDays) {
        // Classification: Simple ≤ 3 days, Complex 4-7 days, Highly Technical > 7 days
        if (totalDays > 7) return 'highly_technical';
        if (totalDays > 3) return 'complex';
        return 'simple';
    }

    function getDifficultyLabel(difficulty) {
        switch (difficulty) {
            case 'highly_technical': return 'Highly Technical';
            case 'complex':          return 'Complex';
            default:                 return 'Simple';
        }
    }

    function getDifficultyBadgeClass(difficulty) {
        switch (difficulty) {
            case 'highly_technical': return 'badge-error';
            case 'complex':          return 'badge-warning';
            default:                 return 'badge-success';
        }
    }

    function getDifficultyBadgeClassForFlow() {
        const difficulty = document.getElementById('difficultyInput').value || 'simple';
        switch (difficulty) {
            case 'complex':          return 'badge-warning';
            case 'highly_technical': return 'badge-error';
            default:                 return 'badge-success';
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

    /* ------------------------------------------------------------------ */
    /*  Hidden time input                                                   */
    /* ------------------------------------------------------------------ */

    function updateHiddenTimeInput(stepItem) {
        const days    = (parseInt(stepItem.querySelector('.process-time-days')?.value) || 0).toString().padStart(2, '0');
        const hours   = (parseInt(stepItem.querySelector('.process-time-hours')?.value) || 0).toString().padStart(2, '0');
        const minutes = (parseInt(stepItem.querySelector('.process-time-minutes')?.value) || 0).toString().padStart(2, '0');
        const seconds = (parseInt(stepItem.querySelector('.process-time-seconds')?.value) || 0).toString().padStart(2, '0');

        const timeString = `${days}:${hours}:${minutes}:${seconds}`;
        stepItem.querySelector('.process-time-hidden').value = timeString;
    }

    /* ------------------------------------------------------------------ */
    /*  Step number management                                              */
    /* ------------------------------------------------------------------ */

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
            item.querySelectorAll('.step-attachment-checkbox').forEach(checkbox => {
                checkbox.name = `steps[${index}][document_tags][]`;
                checkbox.dataset.stepIndex = index;
            });

            const attachmentCount = item.querySelector('.step-attachment-count');
            if (attachmentCount) attachmentCount.dataset.stepIndex = index;

            const selectAllAttachments = item.querySelector('.select-all-attachments');
            if (selectAllAttachments) selectAllAttachments.dataset.stepIndex = index;

            const collapseInput = item.querySelector('input[id^="collapse-attachments-"]');
            if (collapseInput) collapseInput.id = `collapse-attachments-${index}`;

            updateStepAttachmentCount(index);
            updateStepSelectAllState(index);
        });
    }

    /* ------------------------------------------------------------------ */
    /*  Event listener wiring                                               */
    /* ------------------------------------------------------------------ */

    function attachEventListeners() {
        // Remove step
        document.querySelectorAll('.remove-step').forEach(btn => {
            btn.onclick = function () {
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
            btn.onclick = function () {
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
            btn.onclick = function () {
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
            select.onchange = function () {
                updatePreview();
                updateVisualFlow();
            };
        });

        // Process time and notes change
        document.querySelectorAll('.process-time-days, .process-time-hours, .process-time-minutes, .process-time-seconds, .step-notes').forEach(input => {
            input.onchange = function () {
                const stepItem = this.closest('.step-item');
                updateHiddenTimeInput(stepItem);
                updatePreview();
                updateStepCountAndDifficulty();
            };
            input.oninput = debounce(function () {
                const stepItem = this.closest('.step-item');
                updateHiddenTimeInput(stepItem);
                updatePreview();
                updateStepCountAndDifficulty();
            }, 500);
        });

        // Step attachment checkboxes
        document.querySelectorAll('.step-attachment-checkbox').forEach(checkbox => {
            checkbox.onchange = function () {
                const si = this.dataset.stepIndex;
                updateStepAttachmentCount(si);
                updateStepSelectAllState(si);
                updateConnectedDepartments();
                updateStepDetails();
            };
        });

        // Select all attachments per step
        document.querySelectorAll('.select-all-attachments').forEach(checkbox => {
            checkbox.onchange = function () {
                const si = this.dataset.stepIndex;
                document.querySelectorAll(`.step-attachment-checkbox[data-step-index="${si}"]`).forEach(cb => {
                    cb.checked = this.checked;
                });
                updateStepAttachmentCount(si);
                updateConnectedDepartments();
            };
        });

        // Re-initialise counts for every existing step
        document.querySelectorAll('.step-item').forEach(item => {
            const si = item.dataset.index;
            updateStepAttachmentCount(si);
            updateStepSelectAllState(si);
        });
    }

    /* ------------------------------------------------------------------ */
    /*  Form data / preview                                                 */
    /* ------------------------------------------------------------------ */

    function getFormData() {
        const steps = [];
        document.querySelectorAll('.step-item').forEach(item => {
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

        const difficulty = document.getElementById('difficultyInput').value || 'simple';
        return { steps, difficulty };
    }

    function updatePreview() {
        const data = getFormData();

        if (data.steps.length === 0) {
            updateVisualFlow();
            return;
        }

        fetch(previewRoute, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            },
            body: JSON.stringify(data)
        })
        .then(response => response.json())
        .then(() => {
            updateVisualFlow();
        })
        .catch(err => {
            console.error('Preview error:', err);
        });
    }

    /* ------------------------------------------------------------------ */
    /*  Visual flow + step details                                          */
    /* ------------------------------------------------------------------ */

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
        steps.forEach((step) => {
            const select = step.querySelector('.department-select');
            const deptValue = select?.value;
            const deptName = select?.options[select.selectedIndex]?.text || 'Not selected';
            const processTime = step.querySelector('.process-time-hidden')?.value || '00:00:30:00';
            const formattedTime = formatProcessTime(processTime);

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

            if (!deptValue || deptValue === '' || deptName === 'Select Department' || deptName === 'Not selected') {
                return;
            }

            hasValidSteps = true;

            const selectedAttachments = [];
            step.querySelectorAll('.step-attachment-checkbox:checked').forEach(checkbox => {
                const attachmentId = checkbox.dataset.attachmentId;
                const attachment = documentAttachments.find(t => t.id == attachmentId);
                if (attachment) selectedAttachments.push(attachment.name);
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
                                        ${selectedAttachments.map(a => `<span class="badge badge-xs badge-outline">${a}</span>`).join('')}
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

    /* ------------------------------------------------------------------ */
    /*  Init toggles                                                        */
    /* ------------------------------------------------------------------ */

    function initTimeCalculationToggle() {
        const businessHoursSection = document.getElementById('businessHoursSection');
        const allRadios = document.querySelectorAll('input[name="time_calculation_method"]');

        allRadios.forEach(radio => {
            radio.addEventListener('change', function () {
                if (this.value === 'office_days') {
                    businessHoursSection.classList.remove('hidden');
                } else {
                    businessHoursSection.classList.add('hidden');
                }
            });
        });
    }

    function initTransactionTypeToggle() {
        const select = document.getElementById('transactionTypeSelect');
        const container = document.getElementById('customTransactionTypeContainer');
        const input = document.getElementById('customTransactionTypeInput');

        if (select && container && input) {
            toggleCustom();
            select.addEventListener('change', toggleCustom);

            function toggleCustom() {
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

    /* ------------------------------------------------------------------ */
    /*  Origin departments                                                  */
    /* ------------------------------------------------------------------ */

    function initOriginDepartments() {
        document.querySelectorAll('.origin-dept-checkbox').forEach(checkbox => {
            checkbox.addEventListener('change', function () {
                updateOriginDeptSummary();
                updateSelectAllState();
            });
        });

        const selectAllCheckbox = document.getElementById('selectAllOriginDepts');
        if (selectAllCheckbox) {
            selectAllCheckbox.addEventListener('change', function () {
                document.querySelectorAll('.origin-dept-checkbox').forEach(checkbox => {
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

    /* ------------------------------------------------------------------ */
    /*  Document Attachment Modal                                            */
    /* ------------------------------------------------------------------ */

    function openAttachmentModal(attachmentId = null) {
        const modal = window['attachmentModal'];
        const form = document.getElementById('attachmentModalForm');
        const title = document.getElementById('attachmentModalTitle');
        const errorElement = document.getElementById('attachmentModalNameError');

        if (!form) {
            console.error('Attachment form not found.');
            alert('Error: Document attachment modal is not properly loaded. Please refresh the page.');
            return;
        }

        form.reset();

        if (errorElement) errorElement.classList.add('hidden');

        if (attachmentId) {
            const attachment = documentAttachments.find(t => t.id == attachmentId);
            if (attachment && title) {
                title.textContent = 'Edit Document Attachment';
                const idInput = document.getElementById('attachmentModalId');
                const nameInput = document.getElementById('attachmentModalName');
                const statusInput = document.getElementById('attachmentModalStatus');

                if (idInput) idInput.value = attachment.id;
                if (nameInput) nameInput.value = attachment.name;
                if (statusInput) statusInput.checked = attachment.status;

                document.querySelectorAll('.attachmentModal-dept-checkbox').forEach(cb => {
                    cb.checked = attachment.departments && attachment.departments.some(d => d.id == cb.value);
                });
                updateSelectAllDepts();
            }
        } else {
            if (title) title.textContent = 'Create Document Attachment';
            const idInput = document.getElementById('attachmentModalId');
            const statusInput = document.getElementById('attachmentModalStatus');
            if (idInput) idInput.value = '';
            if (statusInput) statusInput.checked = true;
        }

        if (modal) modal.showModal();
    }

    function closeAttachmentModal() {
        const modal = window['attachmentModal'];
        if (modal) modal.close();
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
        const deptValues = Array.from(formData.getAll('departments[]'));

        const names = nameInput.split(',').map(name => name.trim()).filter(name => name.length > 0);

        if (names.length === 0) {
            showNotification('error', 'Please enter at least one attachment name');
            if (submitBtn) { submitBtn.disabled = false; submitBtn.innerHTML = originalBtnHtml; }
            return;
        }

        if (attachmentId && names.length > 1) {
            showNotification('error', 'Can only edit one attachment at a time');
            if (submitBtn) { submitBtn.disabled = false; submitBtn.innerHTML = originalBtnHtml; }
            return;
        }

        // Edit existing
        if (attachmentId) {
            const url = `/admin/document-tags/${attachmentId}`;
            fetch(url, {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
                body: JSON.stringify({ name: names[0], status: status, departments: deptValues })
            })
            .then(r => r.json())
            .then(result => {
                if (result.success) {
                    const idx = documentAttachments.findIndex(t => t.id == attachmentId);
                    if (idx !== -1) documentAttachments[idx] = result.tag;
                    refreshAllStepAttachments();
                    showNotification('success', result.message || 'Attachment updated successfully!');
                    closeAttachmentModal();
                } else {
                    showNotification('error', result.message || 'Failed to update attachment');
                }
            })
            .catch(() => showNotification('error', 'An error occurred while updating the attachment'))
            .finally(() => { if (submitBtn) { submitBtn.disabled = false; submitBtn.innerHTML = originalBtnHtml; } });
            return;
        }

        // Create new
        if (submitBtn) {
            submitBtn.innerHTML = `<span class="loading loading-spinner loading-sm"></span> Creating ${names.length} attachment${names.length > 1 ? 's' : ''}...`;
        }

        const promises = names.map(name => {
            return fetch('/admin/document-tags', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
                body: JSON.stringify({ name: name, status: status, departments: deptValues })
            }).then(r => r.json());
        });

        Promise.all(promises)
            .then(results => {
                let successCount = 0, failCount = 0;
                results.forEach(result => {
                    if (result.success) { documentAttachments.push(result.tag); successCount++; }
                    else { failCount++; console.error('Failed to create attachment:', result.message); }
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
                if (successCount > 0) closeAttachmentModal();
            })
            .catch(() => showNotification('error', 'An error occurred while creating attachments'))
            .finally(() => { if (submitBtn) { submitBtn.disabled = false; submitBtn.innerHTML = originalBtnHtml; } });
    }

    function refreshAllStepAttachments() {
        document.querySelectorAll('.step-item').forEach(item => {
            const si = item.dataset.index;
            const attachmentsContainer = item.querySelector('.collapse-content');

            if (attachmentsContainer) {
                const selectedAttachmentIds = Array.from(item.querySelectorAll('.step-attachment-checkbox:checked'))
                    .map(cb => cb.dataset.attachmentId);

                let attachmentsHtml = '';
                if (documentAttachments && documentAttachments.length > 0) {
                    const checkboxes = documentAttachments.map(attachment => {
                        const isChecked = selectedAttachmentIds.includes(attachment.id.toString());
                        const deptNames = attachment.departments && attachment.departments.length > 0
                            ? attachment.departments.map(d => d.name).join(', ')
                            : 'No departments';

                        return `
                            <label class="flex items-start gap-2 p-2 hover:bg-base-200 rounded cursor-pointer">
                                <input type="checkbox"
                                       name="steps[${si}][document_tags][]"
                                       value="${attachment.id}"
                                       data-attachment-id="${attachment.id}"
                                       data-step-index="${si}"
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
                            <input type="checkbox" class="checkbox checkbox-sm select-all-attachments" data-step-index="${si}">
                            <span class="font-medium text-sm">Select All</span>
                        </label>
                        ${checkboxes}
                    `;
                } else {
                    attachmentsHtml = '<span class="text-gray-400 text-sm p-2 block">No document attachments available</span>';
                }

                attachmentsContainer.innerHTML = attachmentsHtml;

                attachEventListeners();
                updateStepAttachmentCount(si);
                updateStepSelectAllState(si);
            }
        });

        updateConnectedDepartments();
    }

    /* ------------------------------------------------------------------ */
    /*  Notifications                                                       */
    /* ------------------------------------------------------------------ */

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

        const el = document.createElement('div');
        el.className = `alert ${alertClass} mb-4 fixed top-4 right-4 w-auto max-w-md z-50 shadow-lg`;
        el.innerHTML = `
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="${iconPath}" />
            </svg>
            <span>${message}</span>
        `;
        document.body.appendChild(el);

        setTimeout(() => {
            el.style.transition = 'opacity 0.3s';
            el.style.opacity = '0';
            setTimeout(() => el.remove(), 300);
        }, 3000);
    }

    /* ------------------------------------------------------------------ */
    /*  Form submission handler                                             */
    /* ------------------------------------------------------------------ */

    function bindFormSubmit() {
        document.getElementById('workflowForm').addEventListener('submit', function (e) {
            const steps = document.querySelectorAll('.step-item');
            if (steps.length === 0) {
                e.preventDefault();
                alert('Please add at least one workflow step.');
                return;
            }

            let valid = true;
            steps.forEach((step, index) => {
                const dept = step.querySelector('.department-select')?.value;
                const days    = parseInt(step.querySelector('.process-time-days')?.value) || 0;
                const hours   = parseInt(step.querySelector('.process-time-hours')?.value) || 0;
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
            saveBtn.innerHTML = `<span class="loading loading-spinner loading-sm"></span> ${submitLabel}`;
        });
    }

    /* ------------------------------------------------------------------ */
    /*  Add-step button                                                     */
    /* ------------------------------------------------------------------ */

    function bindAddStep() {
        document.getElementById('addStepBtn').addEventListener('click', function () {
            try {
                const container = document.getElementById('stepsContainer');
                if (!container) {
                    console.error('Steps container not found');
                    showNotification('error', 'Error: Steps container not found');
                    return;
                }

                const noStepsMsg = document.getElementById('noStepsMessage');
                if (noStepsMsg) noStepsMsg.remove();

                container.insertAdjacentHTML('beforeend', createStepHtml(stepIndex));
                stepIndex++;

                updateStepNumbers();
                attachEventListeners();
                updatePreview();
                updateStepCountAndDifficulty();
            } catch (error) {
                console.error('Error adding step:', error);
                console.error('Stack trace:', error.stack);
                showNotification('error', `Error adding step: ${error.message}`);
            }
        });
    }

    /* ------------------------------------------------------------------ */
    /*  Load existing steps (edit mode)                                     */
    /* ------------------------------------------------------------------ */

    function loadExistingSteps() {
        const container = document.getElementById('stepsContainer');

        if (currentConfig.steps && currentConfig.steps.length > 0) {
            const noStepsMsg = document.getElementById('noStepsMessage');
            if (noStepsMsg) noStepsMsg.remove();

            currentConfig.steps.forEach((step, index) => {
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

            setTimeout(() => {
                updatePreview();
                updateStepCountAndDifficulty();
            }, 100);
        }
    }

    /* ------------------------------------------------------------------ */
    /*  Attachment-modal DOMContentLoaded wiring                            */
    /* ------------------------------------------------------------------ */

    function bindAttachmentModalEvents() {
        document.getElementById('attachmentModalSelectAllDepts')?.addEventListener('change', function () {
            const checked = this.checked;
            document.querySelectorAll('.attachmentModal-dept-checkbox').forEach(cb => {
                cb.checked = checked;
            });
        });

        document.querySelectorAll('.attachmentModal-dept-checkbox').forEach(cb => {
            cb.addEventListener('change', updateSelectAllDepts);
        });
    }

    /* ------------------------------------------------------------------ */
    /*  Required Documents Management (using document attachments)         */
    /* ------------------------------------------------------------------ */

    function updateRequiredDocsCount() {
        const checkboxes = document.querySelectorAll('.required-document-checkbox:checked');
        const countElement = document.getElementById('requiredDocsCount');
        const summary = document.getElementById('requiredDocsSummary');
        const docsList = document.getElementById('requiredDocsList');

        if (countElement) {
            countElement.textContent = `${checkboxes.length} selected`;
        }

        if (checkboxes.length > 0) {
            if (summary) summary.style.display = 'block';
            if (docsList) {
                docsList.innerHTML = Array.from(checkboxes).map(cb => {
                    const label = cb.closest('label');
                    const docName = label ? label.querySelector('span').textContent : '';
                    return `<span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800">${escapeHtml(docName)}</span>`;
                }).join('');
            }
        } else {
            if (summary) summary.style.display = 'none';
        }
    }

    function updateRequiredDocsSelectAll() {
        const selectAllCheckbox = document.getElementById('selectAllRequiredDocs');
        const checkboxes = document.querySelectorAll('.required-document-checkbox');
        const checkedCount = document.querySelectorAll('.required-document-checkbox:checked').length;
        
        if (selectAllCheckbox) {
            selectAllCheckbox.checked = checkedCount === checkboxes.length && checkboxes.length > 0;
            selectAllCheckbox.indeterminate = checkedCount > 0 && checkedCount < checkboxes.length;
        }
    }

    function bindRequiredDocuments() {
        const selectAllCheckbox = document.getElementById('selectAllRequiredDocs');
        const docCheckboxes = document.querySelectorAll('.required-document-checkbox');

        // Select all functionality
        if (selectAllCheckbox) {
            selectAllCheckbox.addEventListener('change', function () {
                docCheckboxes.forEach(cb => {
                    cb.checked = this.checked;
                });
                updateRequiredDocsCount();
                updateRequiredDocsSelectAll();
            });
        }

        // Individual checkbox listeners
        docCheckboxes.forEach(checkbox => {
            checkbox.addEventListener('change', function () {
                updateRequiredDocsCount();
                updateRequiredDocsSelectAll();
            });
        });

        // Initial state
        updateRequiredDocsCount();
        updateRequiredDocsSelectAll();
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    /* ------------------------------------------------------------------ */
    /*  Attachment modal helpers                                            */
    /* ------------------------------------------------------------------ */

    window.initWorkflowForm = function (opts) {
        try {
            console.log('[WorkflowForm] initWorkflowForm called with options:', opts);
            
            departments        = opts.departments        || [];
            documentAttachments = opts.documentTags       || [];
            currentConfig      = opts.currentConfig      || {};
            previewRoute       = opts.previewRoute       || '';
            csrfToken          = opts.csrfToken          || '';
            submitLabel        = opts.submitLabel        || 'Saving...';
            const mode         = opts.mode               || 'create';

            // Listen for document attachment events from the partial
            window.addEventListener('documentAttachmentsCreated', function () {
                documentAttachments = window.documentAttachments;
                refreshAllStepAttachments();
            });
            window.addEventListener('documentAttachmentUpdated', function () {
                documentAttachments = window.documentAttachments;
                refreshAllStepAttachments();
            });

            // Function to initialize all bindings
            function performInit() {
                try {
                    // In edit mode, load existing steps first
                    if (mode === 'edit') {
                        loadExistingSteps();
                    }

                    initOriginDepartments();
                    initTransactionTypeToggle();
                    initTimeCalculationToggle();
                    attachEventListeners();
                    updateStepCountAndDifficulty();
                    updateConnectedDepartments();
                    updateStepDetails();

                    bindAddStep();
                    bindFormSubmit();
                    bindAttachmentModalEvents();
                    bindRequiredDocuments();
                    
                    console.log('[WorkflowForm] Workflow form initialized successfully');
                    isInitialized = true;
                } catch (initError) {
                    console.error('[WorkflowForm] Error during workflow initialization:', initError);
                    console.error('[WorkflowForm] Stack trace:', initError.stack);
                }
            }

            // Run init immediately if DOM is ready, otherwise wait for DOMContentLoaded
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', performInit);
            } else {
                performInit();
            }

            // Expose functions that blade onclick handlers need
            window.openAttachmentModal  = openAttachmentModal;
            window.closeAttachmentModal = closeAttachmentModal;
            window.submitAttachmentForm = submitAttachmentForm;
            window.toggleCollapse       = toggleCollapse;
            window.removeOriginDept     = removeOriginDept;

            // Compatibility wrappers for the modal component
            window.closeDocumentAttachmentModal  = function () { closeAttachmentModal(); };
            window.submitDocumentAttachmentForm  = function () { submitAttachmentForm(); };
            
            console.log('[WorkflowForm] initWorkflowForm setup complete');
        } catch (error) {
            console.error('[WorkflowForm] Fatal error in initWorkflowForm:', error);
            console.error('[WorkflowForm] Stack trace:', error.stack);
        }
    };

})();

// CRITICAL: Ensure function is available globally OUTSIDE the IIFE
if (typeof window === 'undefined') {
    console.error('[WorkflowForm] window is not defined!');
} else {
    console.log('[WorkflowForm] Script loaded successfully');
    console.log('[WorkflowForm] window.initWorkflowForm is', typeof window.initWorkflowForm);
    
    // If called before module loaded, queue it
    if (window._workflowFormQueuedInit && typeof window.initWorkflowForm === 'function') {
        console.log('[WorkflowForm] Processing queued init...');
        window.initWorkflowForm(window._workflowFormQueuedInit);
        delete window._workflowFormQueuedInit;
    }
}
