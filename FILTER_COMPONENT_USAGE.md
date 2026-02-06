# Filter Section Component Usage Guide

## Overview
The `filter-section` component is a reusable Blade component for creating consistent filter interfaces across your application.

## Location
`resources/views/components/filter-section.blade.php`

## Basic Usage

```blade
<x-filter-section
    title="Filters"
    :filters="[
        [
            'id' => 'searchInput',
            'label' => 'Search',
            'type' => 'text',
            'placeholder' => 'Search...',
        ],
        [
            'id' => 'statusFilter',
            'label' => 'Status',
            'type' => 'select',
            'placeholder' => 'All Status',
            'options' => [
                'active' => 'Active',
                'inactive' => 'Inactive',
            ],
        ],
    ]"
    onFilterChange="applyFilters"
/>
```

## Props

### `title` (string, optional)
- Default: `'Filters'`
- The heading text for the filter section

### `filters` (array, required)
- An array of filter configuration objects
- Each filter must have: `id`, `label`, `type`

### `onFilterChange` (string, optional)
- Default: `'applyFilters'`
- JavaScript function name to call when filters change
- Do not include parentheses

### `showActiveFilters` (boolean, optional)
- Default: `true`
- Show/hide the active filters summary section

### `showResultsCount` (boolean, optional)
- Default: `true`
- Show/hide the results count text

### `resultsText` (string, optional)
- Default: `'Showing all items'`
- Initial text for the results count

## Filter Types

### Text/Search Input
```php
[
    'id' => 'searchInput',
    'label' => 'Search',
    'type' => 'text', // or 'search'
    'placeholder' => 'Search by name...',
    'onkeyup' => 'customFunction()', // optional, overrides onFilterChange
]
```

### Select Dropdown
```php
[
    'id' => 'statusFilter',
    'label' => 'Status',
    'type' => 'select',
    'placeholder' => 'All Status', // First option text
    'options' => [
        'value1' => 'Label 1',
        'value2' => 'Label 2',
    ],
    'onchange' => 'customFunction()', // optional, overrides onFilterChange
]
```

### Date Input
```php
[
    'id' => 'dateFilter',
    'label' => 'Date',
    'type' => 'date',
    'onchange' => 'customFunction()', // optional
]
```

### Number Input
```php
[
    'id' => 'amountFilter',
    'label' => 'Amount',
    'type' => 'number',
    'placeholder' => 'Enter amount...',
    'onchange' => 'customFunction()', // optional
]
```

## Complete Example

```blade
{{-- In your blade view --}}
@php
    $departments = \App\Models\Department::where('status', 1)->get();
    $departmentOptions = $departments->pluck('name', 'id')->toArray();
@endphp

<x-filter-section
    title="Transaction Filters"
    :filters="[
        [
            'id' => 'searchInput',
            'label' => 'Search',
            'type' => 'text',
            'placeholder' => 'Search transactions...',
        ],
        [
            'id' => 'statusFilter',
            'label' => 'Status',
            'type' => 'select',
            'placeholder' => 'All Status',
            'options' => [
                'pending' => 'Pending',
                'approved' => 'Approved',
                'rejected' => 'Rejected',
            ],
        ],
        [
            'id' => 'departmentFilter',
            'label' => 'Department',
            'type' => 'select',
            'placeholder' => 'All Departments',
            'options' => $departmentOptions,
        ],
        [
            'id' => 'dateFromFilter',
            'label' => 'From Date',
            'type' => 'date',
        ],
        [
            'id' => 'dateToFilter',
            'label' => 'To Date',
            'type' => 'date',
        ],
    ]"
    onFilterChange="applyTransactionFilters"
    :showActiveFilters="true"
    :showResultsCount="true"
    resultsText="Showing all transactions"
/>

<script>
    function applyTransactionFilters() {
        const search = document.getElementById('searchInput').value.toLowerCase();
        const status = document.getElementById('statusFilter').value;
        const department = document.getElementById('departmentFilter').value;
        const dateFrom = document.getElementById('dateFromFilter').value;
        const dateTo = document.getElementById('dateToFilter').value;

        // Your filtering logic here
        const rows = document.querySelectorAll('.transaction-row');
        let visibleCount = 0;

        rows.forEach(row => {
            let show = true;

            // Apply your filter conditions
            if (search && !row.dataset.name.toLowerCase().includes(search)) {
                show = false;
            }
            if (status && row.dataset.status !== status) {
                show = false;
            }
            if (department && row.dataset.department !== department) {
                show = false;
            }

            row.style.display = show ? '' : 'none';
            if (show) visibleCount++;
        });

        // Update results count
        document.getElementById('resultsCount').textContent = 
            `Showing ${visibleCount} of ${rows.length} transactions`;

        // Update active filters summary
        updateActiveFiltersSummary({
            search,
            status,
            department,
            dateFrom,
            dateTo
        });
    }

    function updateActiveFiltersSummary(filters) {
        const container = document.getElementById('activeFiltersContainer');
        const summary = document.getElementById('activeFiltersSummary');
        const badges = [];

        if (filters.search) {
            badges.push(`<span class="inline-flex items-center px-2 py-1 text-xs bg-blue-100 text-blue-800 rounded gap-1">
                Search: "${filters.search}"
                <button onclick="clearFilter('searchInput')" class="hover:text-red-600">×</button>
            </span>`);
        }

        if (filters.status) {
            const select = document.getElementById('statusFilter');
            const label = select.options[select.selectedIndex].text;
            badges.push(`<span class="inline-flex items-center px-2 py-1 text-xs bg-blue-100 text-blue-800 rounded gap-1">
                Status: ${label}
                <button onclick="clearFilter('statusFilter')" class="hover:text-red-600">×</button>
            </span>`);
        }

        // Add more filter badges as needed

        if (badges.length > 0) {
            container.innerHTML = badges.join('');
            summary.classList.remove('hidden');
        } else {
            summary.classList.add('hidden');
        }
    }

    function clearFilter(filterId) {
        document.getElementById(filterId).value = '';
        applyTransactionFilters();
    }

    function clearFilters() {
        document.getElementById('searchInput').value = '';
        document.getElementById('statusFilter').value = '';
        document.getElementById('departmentFilter').value = '';
        document.getElementById('dateFromFilter').value = '';
        document.getElementById('dateToFilter').value = '';
        applyTransactionFilters();
    }
</script>
```

## Required JavaScript Functions

Your page must implement these functions:

1. **Filter Function** (name specified in `onFilterChange` prop)
   - Applies filter logic to your data
   - Updates results count
   - Updates active filters summary

2. **clearFilter(filterId)** 
   - Clears a single filter by ID
   - Calls your filter function

3. **clearFilters()**
   - Clears all filters
   - Calls your filter function

4. **updateActiveFiltersSummary(filters)** (optional)
   - Updates the active filters badge display
   - Shows which filters are currently active

## Styling

The component uses pure Tailwind CSS classes:
- `bg-white rounded-lg shadow-md` - Card styling
- `focus:ring-2 focus:ring-blue-500` - Focus states
- `hover:bg-gray-100` - Hover states
- Responsive grid: `grid-cols-1 md:grid-cols-2 lg:grid-cols-4`

## Benefits

1. **Consistency** - Same filter UI across all pages
2. **Maintainability** - Update once, apply everywhere
3. **Flexibility** - Easy to customize per page
4. **Responsive** - Built-in responsive grid layout
5. **Accessible** - Proper labels and focus states
6. **Pure Tailwind** - No DaisyUI dependencies

## Examples in Codebase

See `resources/views/workflows/index.blade.php` for a complete working example with 8 different filters.
