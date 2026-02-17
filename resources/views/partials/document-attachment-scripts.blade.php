{{-- Document Attachment Modal Scripts - Reusable --}}
<script>
    // Global document attachments array (if not already defined)
    if (typeof window.documentAttachments === 'undefined') {
        window.documentAttachments = @json($documentTags ?? []);
    }

    /**
     * Open document attachment modal
     * @param {string} modalId - The modal ID to open
     * @param {number|null} attachmentId - The attachment ID to edit (null for create)
     * @param {function|null} onSuccess - Callback function on successful save
     */
    function openDocumentAttachmentModal(modalId = 'attachmentModal', attachmentId = null, onSuccess = null) {
        const modal = window[modalId];
        const form = document.getElementById(`${modalId}Form`);
        const title = document.getElementById(`${modalId}Title`);
        
        if (!modal || !form) {
            console.error('Modal or form not found:', modalId);
            return;
        }

        form.reset();
        document.getElementById(`${modalId}NameError`)?.classList.add('hidden');
        
        if (attachmentId) {
            // Edit mode
            const attachment = window.documentAttachments.find(t => t.id == attachmentId);
            if (attachment) {
                title.textContent = 'Edit Document Attachment';
                document.getElementById(`${modalId}Id`).value = attachment.id;
                document.getElementById(`${modalId}Name`).value = attachment.name;
                document.getElementById(`${modalId}Status`).checked = attachment.status;
                
                // Check departments
                document.querySelectorAll(`.${modalId}-dept-checkbox`).forEach(cb => {
                    cb.checked = attachment.departments && attachment.departments.some(d => d.id == cb.value);
                });
                updateDocumentAttachmentSelectAll(modalId);
            }
        } else {
            // Create mode
            title.textContent = 'Create Document Attachment';
            document.getElementById(`${modalId}Id`).value = '';
            document.getElementById(`${modalId}Status`).checked = true;
        }

        // Store callback
        modal._onSuccessCallback = onSuccess;
        
        modal.showModal();
    }

    /**
     * Close document attachment modal
     * @param {string} modalId - The modal ID to close
     */
    function closeDocumentAttachmentModal(modalId = 'attachmentModal') {
        const modal = window[modalId];
        if (modal) {
            modal.close();
        }
    }

    /**
     * Update select all checkbox state
     * @param {string} modalId - The modal ID
     */
    function updateDocumentAttachmentSelectAll(modalId = 'attachmentModal') {
        const checkboxes = document.querySelectorAll(`.${modalId}-dept-checkbox`);
        const checkedCount = document.querySelectorAll(`.${modalId}-dept-checkbox:checked`).length;
        const selectAll = document.getElementById(`${modalId}SelectAllDepts`);
        
        if (selectAll) {
            selectAll.checked = checkedCount === checkboxes.length && checkboxes.length > 0;
            selectAll.indeterminate = checkedCount > 0 && checkedCount < checkboxes.length;
        }
    }

    /**
     * Show notification
     * @param {string} type - success, error, or warning
     * @param {string} message - The notification message
     */
    function showDocumentAttachmentNotification(type, message) {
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

    /**
     * Submit document attachment form
     * @param {string} modalId - The modal ID
     */
    function submitDocumentAttachmentForm(modalId = 'attachmentModal') {
        const form = document.getElementById(`${modalId}Form`);
        const modal = window[modalId];
        
        if (!form || !form.checkValidity()) {
            form?.reportValidity();
            return;
        }
        
        const submitBtn = document.getElementById(`${modalId}SubmitBtn`);
        const originalBtnHtml = submitBtn.innerHTML;
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="loading loading-spinner loading-sm"></span> Saving...';
        
        const formData = new FormData(form);
        const attachmentId = document.getElementById(`${modalId}Id`).value;
        const nameInput = formData.get('name');
        const status = formData.get('status') === 'on';
        const departments = Array.from(formData.getAll('departments[]'));
        
        // Split names by comma and trim whitespace
        const names = nameInput.split(',').map(name => name.trim()).filter(name => name.length > 0);
        
        if (names.length === 0) {
            showDocumentAttachmentNotification('error', 'Please enter at least one attachment name');
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalBtnHtml;
            return;
        }
        
        // If editing, only allow single name
        if (attachmentId && names.length > 1) {
            showDocumentAttachmentNotification('error', 'Can only edit one attachment at a time');
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalBtnHtml;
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
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify(data)
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    const index = window.documentAttachments.findIndex(t => t.id == attachmentId);
                    if (index !== -1) {
                        window.documentAttachments[index] = result.tag;
                    }
                    
                    // Call success callback if provided
                    if (modal._onSuccessCallback) {
                        modal._onSuccessCallback(result.tag, 'update');
                    }
                    
                    // Trigger custom event
                    window.dispatchEvent(new CustomEvent('documentAttachmentUpdated', { 
                        detail: { tag: result.tag } 
                    }));
                    
                    showDocumentAttachmentNotification('success', result.message || 'Attachment updated successfully!');
                    closeDocumentAttachmentModal(modalId);
                } else {
                    showDocumentAttachmentNotification('error', result.message || 'Failed to update attachment');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showDocumentAttachmentNotification('error', 'An error occurred while updating the attachment');
            })
            .finally(() => {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalBtnHtml;
            });
            return;
        }
        
        // Creating multiple attachments
        submitBtn.innerHTML = `<span class="loading loading-spinner loading-sm"></span> Creating ${names.length} attachment${names.length > 1 ? 's' : ''}...`;
        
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
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}',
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
                const createdTags = [];
                
                results.forEach(result => {
                    if (result.success) {
                        window.documentAttachments.push(result.tag);
                        createdTags.push(result.tag);
                        successCount++;
                    } else {
                        failCount++;
                        console.error('Failed to create attachment:', result.message);
                    }
                });
                
                if (successCount > 0) {
                    // Call success callback if provided
                    if (modal._onSuccessCallback) {
                        modal._onSuccessCallback(createdTags, 'create');
                    }
                    
                    // Trigger custom event
                    window.dispatchEvent(new CustomEvent('documentAttachmentsCreated', { 
                        detail: { tags: createdTags } 
                    }));
                    
                    const message = failCount > 0 
                        ? `Created ${successCount} attachment${successCount > 1 ? 's' : ''}, ${failCount} failed`
                        : `Successfully created ${successCount} attachment${successCount > 1 ? 's' : ''}!`;
                    showDocumentAttachmentNotification(failCount > 0 ? 'warning' : 'success', message);
                } else {
                    showDocumentAttachmentNotification('error', 'Failed to create attachments');
                }
                
                if (successCount > 0) {
                    closeDocumentAttachmentModal(modalId);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showDocumentAttachmentNotification('error', 'An error occurred while creating attachments');
            })
            .finally(() => {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalBtnHtml;
            });
    }

    // Initialize modal event listeners when DOM is ready
    document.addEventListener('DOMContentLoaded', function() {
        // Find all attachment modals and initialize them
        document.querySelectorAll('[id$="attachmentModal"], [id*="AttachmentModal"]').forEach(modalElement => {
            const modalId = modalElement.id;
            
            // Select all departments toggle
            const selectAllCheckbox = document.getElementById(`${modalId}SelectAllDepts`);
            if (selectAllCheckbox) {
                selectAllCheckbox.addEventListener('change', function() {
                    const checked = this.checked;
                    document.querySelectorAll(`.${modalId}-dept-checkbox`).forEach(cb => {
                        cb.checked = checked;
                    });
                });
            }

            // Individual checkbox change
            document.querySelectorAll(`.${modalId}-dept-checkbox`).forEach(cb => {
                cb.addEventListener('change', () => updateDocumentAttachmentSelectAll(modalId));
            });
        });
    });

    // Legacy function names for backward compatibility
    window.openAttachmentModal = function(attachmentId = null) {
        return openDocumentAttachmentModal('attachmentModal', attachmentId);
    };
    
    window.closeAttachmentModal = function() {
        return closeDocumentAttachmentModal('attachmentModal');
    };
    
    window.submitAttachmentForm = function() {
        return submitDocumentAttachmentForm('attachmentModal');
    };
</script>
