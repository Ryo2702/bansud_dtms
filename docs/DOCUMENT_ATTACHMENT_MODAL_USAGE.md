# Document Attachment Modal - Reusable Component

The document attachment modal has been extracted into reusable components that can be used anywhere in the application.

## Components Created

### 1. Modal Component
**File**: `resources/views/components/document-attachment-modal.blade.php`

### 2. Scripts Partial  
**File**: `resources/views/partials/document-attachment-scripts.blade.php`

## Usage

### Basic Setup

1. **Include the modal in your Blade view:**

```blade
{{-- Include the modal component --}}
<x-document-attachment-modal 
    :departments="$departments" 
    modalId="attachmentModal" 
/>
```

2. **Include the scripts:**

```blade
@push('scripts')
    @include('partials.document-attachment-scripts', ['documentTags' => $documentTags])
@endpush
```

3. **Open the modal from anywhere:**

```html
<!-- Button to open modal -->
<button onclick="openDocumentAttachmentModal('attachmentModal')">
    Create Attachment
</button>

<!-- Or with callback -->
<button onclick="openDocumentAttachmentModal('attachmentModal', null, function(tags, action) {
    console.log('Created:', tags);
    // Your custom logic here
})">
    Create Attachment with Callback
</button>
```

## API Reference

### Functions

#### `openDocumentAttachmentModal(modalId, attachmentId, onSuccess)`
Opens the document attachment modal.

**Parameters:**
- `modalId` (string): The ID of the modal element (default: 'attachmentModal')
- `attachmentId` (number|null): ID of attachment to edit, or null to create new
- `onSuccess` (function|null): Callback function called after successful save

**Example:**
```javascript
// Create new
openDocumentAttachmentModal('attachmentModal');

// Edit existing
openDocumentAttachmentModal('attachmentModal', 123);

// With callback
openDocumentAttachmentModal('attachmentModal', null, function(tags, action) {
    if (action === 'create') {
        console.log('Created tags:', tags);
    } else if (action === 'update') {
        console.log('Updated tag:', tags);
    }
});
```

#### `closeDocumentAttachmentModal(modalId)`
Closes the modal.

**Parameters:**
- `modalId` (string): The ID of the modal element

**Example:**
```javascript
closeDocumentAttachmentModal('attachmentModal');
```

#### `submitDocumentAttachmentForm(modalId)`
Submits the form (usually called automatically by the modal's save button).

### Events

The component dispatches custom events that you can listen to:

#### `documentAttachmentsCreated`
Fired when new attachment(s) are created.

```javascript
window.addEventListener('documentAttachmentsCreated', function(e) {
    console.log('New tags created:', e.detail.tags);
    // Refresh your UI
});
```

#### `documentAttachmentUpdated`
Fired when an attachment is updated.

```javascript
window.addEventListener('documentAttachmentUpdated', function(e) {
    console.log('Tag updated:', e.detail.tag);
    // Refresh your UI
});
```

### Global Variable

`window.documentAttachments` - Array containing all document attachments. Automatically synced when attachments are created/updated.

## Features

### Multiple Attachments Creation
Enter comma-separated names to create multiple attachments at once:

```
Purchase Request, Budget Proposal, Approval Form
```

This will create 3 separate attachments with the same department connections and status.

### Department Selection
- Select individual departments or use "Select All"
- Selected departments will be linked to the attachment

### Active Status Toggle
Toggle to activate/deactivate the attachment.

## Advanced Usage

### Multiple Modals on Same Page

You can have multiple attachment modals with different IDs:

```blade
{{-- First modal --}}
<x-document-attachment-modal 
    :departments="$departments" 
    modalId="mainAttachmentModal" 
/>

{{-- Second modal for different context --}}
<x-document-attachment-modal 
    :departments="$departments" 
    modalId="secondaryAttachmentModal" 
/>
```

```javascript
// Open different modals
openDocumentAttachmentModal('mainAttachmentModal');
openDocumentAttachmentModal('secondaryAttachmentModal');
```

### Custom Callbacks

Use callbacks to perform actions after successful save:

```javascript
openDocumentAttachmentModal('attachmentModal', null, function(tags, action) {
    if (action === 'create') {
        // Refresh a specific section
        refreshAttachmentList();
        
        // Update UI counter
        updateAttachmentCount(tags.length);
        
        // Show custom notification
        alert(`Created ${tags.length} attachment(s)`);
    }
});
```

### Integration with Existing Code

If you have existing code that uses the old function names, they're still supported:

```javascript
// These legacy functions still work
openAttachmentModal();          // Maps to openDocumentAttachmentModal('attachmentModal')
closeAttachmentModal();         // Maps to closeDocumentAttachmentModal('attachmentModal')
submitAttachmentForm();         // Maps to submitDocumentAttachmentForm('attachmentModal')
```

## Migration Guide

### From Old Implementation

**Before:**
```blade
{{-- Modal HTML was embedded directly in the page --}}
<x-modal id="attachmentModal">
    <!-- ... long HTML ... -->
</x-modal>

@push('scripts')
<script>
    // ... all functions defined here ...
</script>
@endpush
```

**After:**
```blade
{{-- Use reusable component --}}
<x-document-attachment-modal :departments="$departments" />

@push('scripts')
    @include('partials.document-attachment-scripts', ['documentTags' => $documentTags])
    
    {{-- Your page-specific code --}}
    <script>
        // Listen for events
        window.addEventListener('documentAttachmentsCreated', function(e) {
            refreshYourUI();
        });
    </script>
@endpush
```

## Requirements

- Laravel Blade components enabled
- jQuery not required (pure JavaScript)
- DaisyUI or compatible modal component
- `/admin/document-tags` API endpoints must exist

## Controller Requirements

The backend should have these routes:

```php
// Store new attachment
POST /admin/document-tags
// Body: { name, status, departments: [] }

// Update existing attachment
PUT /admin/document-tags/{id}
// Body: { name, status, departments: [] }
```

Both should return:
```json
{
    "success": true,
    "message": "...",
    "tag": { /* attachment object with departments loaded */ }
}
```
