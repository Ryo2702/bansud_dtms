# Required Documents Feature Implementation

## Overview
Added a "Required Documents" feature to the Workflow creation form. This allows administrators to specify documents that must be provided when creating transactions for a specific workflow.

## Changes Made

### 1. **Blade Template** (`resources/views/workflows/create.blade.php`)
- Added a new form section under the Description field
- Includes:
  - Text input field for adding documents
  - "Add" button to submit the document
  - Display list showing all added documents with delete functionality
  - Hidden input field that stores the JSON array of documents for form submission
- Documents are entered one at a time and displayed as a list with remove buttons

### 2. **Controller** (`app/Http/Controllers/Transaction/WorkflowConfigController.php`)
- Updated the `store()` method to handle the `required_documents` field
- Filters and normalizes the array:
  ```php
  'required_documents' => array_values(array_filter($request->input('required_documents', []))),
  ```
- Stores the required documents in the Workflow model

### 3. **Request Validation** (`app/Http/Requests/Transaction/WorkflowConfigRequest.php`)
- Added validation rules:
  ```php
  'required_documents' => 'nullable|array',
  'required_documents.*' => 'string|max:255',
  ```
- Added corresponding error messages for validation feedback

### 4. **Model** (`app/Models/Workflow.php`)
- Added `required_documents` to the `$fillable` array
- Added `'required_documents' => 'array'` to the `$casts` array
- This ensures the field is properly handled as an array in the database

### 5. **JavaScript** (`resources/js/workflow-form.js`)
- Added a complete "Required Documents Management" section with:
  - `requiredDocuments` array to track documents in memory
  - `renderRequiredDocuments()` - Renders the list of documents with delete buttons
  - `addRequiredDocument()` - Adds new document to the list with validation
  - `removeRequiredDocument()` - Removes document from the list
  - `bindRequiredDocuments()` - Sets up event listeners for the input and button
  - `showNotification()` - Displays feedback notifications (success, error, warning, info)
  - `escapeHtml()` - Sanitizes user input for safe display

#### Features:
- **Add Documents**: Type document name and click "Add" button or press Enter
- **Validation**: Prevents empty documents and duplicates
- **User Feedback**: Shows toast notifications for all actions
- **Automatic Sync**: Updates hidden form input whenever documents change
- **Persistence**: Loads existing documents on page load (for edit mode)
- **Delete**: Each document can be removed individually with a button click

### 6. **CSS** (`resources/css/app.css`)
- Added notification animation:
  ```css
  @keyframes fadeInNotification {
      from {
          opacity: 0;
          transform: translateY(-1rem) translateX(1rem);
      }
      to {
          opacity: 1;
          transform: translateY(0) translateX(0);
      }
  }
  
  .animate-fade-in {
      animation: fadeInNotification 0.3s ease-in-out forwards;
  }
  ```

## Usage

### For Users:
1. Navigate to the Workflow Create form
2. Fill in the Description field (if needed)
3. In the "Required Documents" section:
   - Type a document name (e.g., "Budget Proposal")
   - Click the "Add" button or press Enter
   - The document appears in the list below
   - Repeat to add more documents
   - Click the X button to remove any document
4. Submit the form normally

### For Developers:
The `required_documents` field is:
- Stored as a JSON array in the `workflows` table
- Accessible via `$workflow->required_documents` (returns array)
- Automatically cast to array by Laravel
- Fully validated before storage

## Database
The feature uses the existing `workflows` table. No new columns need to be added if one doesn't exist. However, ensure your migrations include:
```php
$table->json('required_documents')->nullable();
```

## Example Data
```json
{
  "required_documents": [
    "Budget Proposal",
    "Board Approval Letter",
    "Financial Statement",
    "Department Head Signature"
  ]
}
```

## Frontend Components

### Notification System
The implementation includes a notification system that:
- Shows success messages (green)
- Shows error messages (red)
- Shows warning messages (yellow)
- Shows info messages (blue)
- Auto-dismisses after 3 seconds
- Animates in from top-right corner

### Form Input
- Text input for entering document names
- Button to add documents
- Supports Enter key for submission
- Clears input after successful addition

### Document List
- Displays all documents in a scrollable list
- Shows document icon
- Includes remove button with X icon
- Shows count of documents added
- Empty state message when no documents exist

## Integration Notes

1. **Form Submission**: The hidden input `#requiredDocumentsInput` contains the JSON array that gets submitted with the form
2. **JavaScript Initialization**: The `bindRequiredDocuments()` function is called automatically during form initialization
3. **Edit Mode**: If editing, the function loads existing documents from the hidden input field
4. **Validation**: All validation happens both on the frontend (JS) and backend (Laravel)

## Error Handling

- Empty input: Shows warning notification "Please enter a document name"
- Duplicate documents: Shows warning notification "This document is already added"
- Backend validation: Form validation ensures array format and string lengths
- Sanitization: HTML entities are escaped to prevent XSS attacks

## Testing Checklist

- [ ] Create new workflow with required documents
- [ ] Add multiple documents
- [ ] Delete individual documents
- [ ] Use Enter key to add documents
- [ ] Verify JSON array is submitted correctly
- [ ] Test with special characters in document names
- [ ] Verify existing documents load in edit mode
- [ ] Test notification feedback system
- [ ] Clear view cache after changes: `php artisan view:clear`
- [ ] Check browser console for any JavaScript errors

## Future Enhancements

Possible improvements:
- Document type selection (e.g., PDF, Word, Image)
- Document description/notes field
- Required vs optional flag per document
- Document templates/presets
- Integration with document attachment system
- Validation that uploaded documents match required documents
