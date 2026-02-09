# Quick Reference: Transaction List Components

## How to Use Components

### 1. Tabs Component
Display transaction status tabs with counts:

```blade
<x-transactions.tabs :tab="$tab" :stats="$stats" />
```

**Props:**
- `tab` (string): Current active tab ('all', 'in_progress', etc.)
- `stats` (array): Count for each tab status

**Example:**
```php
$stats = [
    'all' => 150,
    'in_progress' => 45,
    'rejected' => 3,
    'pending_receipt' => 12,
    'completed' => 85,
    'cancelled' => 5,
];
```

---

### 2. Table Row Component
Render a transaction row in the table:

```blade
<x-transactions.table-row 
    :transaction="$transaction" 
    :tab="$tab"
    :classificationLabels="$classificationLabels"
    :timeCalculationLabels="$timeCalculationLabels"
/>
```

**Props:**
- `transaction` (Transaction): The transaction model instance
- `tab` (string): Current active tab
- `classificationLabels` (array): Labels for classification types
- `timeCalculationLabels` (array): Labels for time calculation methods

---

### 3. Modal Components

#### Confirm Receive Modal
```blade
<x-transactions.confirm-receive-modal />
```

Open from JavaScript:
```javascript
openConfirmReceiveModal(transactionId, transactionCode);
```

#### Reminder Modal
```blade
<x-transactions.reminder-modal />
```

Open from JavaScript:
```javascript
openReminderModal(transactionId, transactionCode, isOverdueAndReceived, isNotReceived);
```

---

## JavaScript Functions

### Global Functions (available in window scope)

#### openConfirmReceiveModal(transactionId, transactionCode)
Opens the confirm receive modal for a transaction.

**Parameters:**
- `transactionId` (string): Transaction hash ID
- `transactionCode` (string): Transaction code for display

**Example:**
```javascript
openConfirmReceiveModal('abc123', 'TXN-2024-001');
```

---

#### openReminderModal(transactionId, transactionCode, isOverdueAndReceived, isNotReceived)
Opens the reminder modal with appropriate reasons.

**Parameters:**
- `transactionId` (string): Transaction hash ID
- `transactionCode` (string): Transaction code for display
- `isOverdueAndReceived` (boolean): Whether transaction is overdue and received
- `isNotReceived` (string|boolean): Type of not received ('origin', 'reviewer', or false)

**Example:**
```javascript
openReminderModal('abc123', 'TXN-2024-001', false, 'reviewer');
```

---

### Internal Functions

#### sendReminder(transactionId, transactionCode)
Sends reminder via AJAX. Called internally by reminder modal.

#### showToast(title, message, type)
Displays a toast notification.

**Parameters:**
- `title` (string): Toast title
- `message` (string): Toast message (supports \n for line breaks)
- `type` (string): 'success', 'error', or 'warning'

**Example:**
```javascript
showToast('Success', 'Transaction updated', 'success');
```

#### initProcessTimeCountdowns()
Initializes and updates countdown timers. Called automatically on page load.

---

## Partials

### Process Time Status
Include in table cells to show process time status:

```blade
@include('transactions.partials.process-time-status', ['transaction' => $transaction])
```

**Output:**
- "Not Received" badge if reviewer hasn't received
- "Received - Awaiting Review" if received but not started
- "On Time" with countdown if within expected time
- "Overdue" with time past if beyond expected time

---

### Row Actions
Include in table cells to show action buttons:

```blade
@include('transactions.partials.row-actions', ['transaction' => $transaction, 'tab' => $tab])
```

**Output:**
- View button (always)
- Resubmit button (if returned)
- Confirm Received button (if on pending_receipt tab)
- Reminder button (if applicable)

---

## Adding the JavaScript

In your blade file:

```blade
@push('scripts')
    @vite('resources/js/transactions-list.js')
@endpush
```

---

## Building Assets

After making changes:

```bash
# Development (with watch mode)
npm run dev

# Production
npm run build
```

---

## Customization Examples

### Custom Tab
To add a new tab, edit `tabs.blade.php`:

```blade
<a href="{{ route('transactions.my', ['tab' => 'my_custom_tab']) }}"
    class="whitespace-nowrap px-4 py-3 text-sm font-medium border-b-2 transition-colors inline-flex items-center gap-2 
    {{ $tab === 'my_custom_tab' ? 'border-blue-600 text-blue-600' : 'border-transparent text-gray-500' }}">
    My Custom Tab
    <span class="inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold text-white bg-purple-500 rounded-full">
        {{ $stats['my_custom_tab'] ?? 0 }}
    </span>
</a>
```

### Custom Action Button
To add a custom action, edit `row-actions.blade.php`:

```blade
@if (someCondition($transaction))
    <button type="button"
            onclick="myCustomAction('{{ $transaction->hashId }}')"
            class="inline-flex items-center px-3 py-1 text-xs font-medium text-white bg-indigo-600 rounded-lg hover:bg-indigo-700">
        <i data-lucide="star" class="w-4 h-4 mr-1"></i>
        Custom Action
    </button>
@endif
```

Then add the JavaScript function in `transactions-list.js`:

```javascript
window.myCustomAction = function(transactionId) {
    // Your logic here
    console.log('Custom action for:', transactionId);
};
```

---

## Troubleshooting

### Icons not showing
Make sure Lucide icons are initialized:
```javascript
if (typeof lucide !== 'undefined') {
    lucide.createIcons();
}
```

### JavaScript functions not working
1. Check if the script is loaded: `npm run dev` or `npm run build`
2. Clear Laravel cache: `php artisan view:clear`
3. Check browser console for errors

### Components not found
Make sure component files are in the correct location:
- `resources/views/components/transactions/*.blade.php`

### Styles not applying
1. Run `npm run build`
2. Clear browser cache
3. Check Tailwind classes are valid

---

## Performance Tips

1. **Lazy load modals**: Modals are only loaded once when page loads
2. **Countdown optimization**: Updates every 1 second, but only for visible elements
3. **AJAX caching**: Browser caches the JavaScript file
4. **Component caching**: Laravel caches compiled Blade components

---

## Testing Checklist

- [ ] Tabs switch correctly and show accurate counts
- [ ] Table rows display all transaction information
- [ ] Process time countdown updates in real-time
- [ ] Confirm receive modal opens and submits correctly
- [ ] Reminder modal opens with correct reasons
- [ ] AJAX reminder sends successfully
- [ ] Toast notifications appear and dismiss
- [ ] All icons render properly
- [ ] Responsive design works on mobile
- [ ] Pagination works correctly
