@props([
    'headers' => [],
    'variant' => 'default', // 'default', 'info', 'success'
    'emptyMessage' => 'No data available',
    'emptyIcon' => 'inbox',
])

@php
    $headerClass = match($variant) {
        'info' => 'bg-info text-white',
        'success' => 'bg-success text-white',
        default => 'bg-gray-100 text-gray-700',
    };

    $hoverClass = match($variant) {
        'info' => 'hover:text-cyan-200',
        'success' => 'hover:text-green-200',
        default => 'hover:text-blue-600',
    };
@endphp

<div class="overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200">
        <thead class="{{ $headerClass }}">
            <tr>
                @foreach($headers as $header)
                    <th class="px-4 py-3 text-left">
                        @if(is_array($header))
                            @if($header['sortable'] ?? false)
                                <div data-sort="{{ $header['key'] }}" class="flex items-center gap-2 cursor-pointer select-none {{ $hoverClass }}">
                                    <span>{{ $header['label'] }}</span>
                                    <div class="flex flex-col -space-y-1">
                                        <i data-lucide="chevron-up" class="w-4 h-4 {{ $variant === 'default' ? 'text-gray-500 hover:text-blue-600' : 'opacity-70 hover:opacity-100' }}"></i>
                                        <i data-lucide="chevron-down" class="w-4 h-4 {{ $variant === 'default' ? 'text-gray-500 hover:text-blue-600' : 'opacity-70 hover:opacity-100' }}"></i>
                                    </div>
                                </div>
                            @else
                                <div class="flex items-center gap-2">
                                    <span>{{ $header['label'] }}</span>
                                </div>
                            @endif
                        @else
                            <div class="flex items-center gap-2">
                                <span>{{ $header }}</span>
                            </div>
                        @endif
                    </th>
                @endforeach
            </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
            {{ $slot }}
        </tbody>
    </table>

    @if($slot->isEmpty())
        <div class="p-8 text-center text-gray-500">
            <i data-lucide="{{ $emptyIcon }}" class="w-12 h-12 mx-auto mb-4"></i>
            <p class="text-lg font-medium">{{ $emptyMessage }}</p>
        </div>
    @endif
</div>

@once
    @push('scripts')
        <script>
            // Table sorting functionality
            let sortState = {};

            function sortTable(column, tableElement) {
                // Assign a stable ID to the table if it doesn't have one
                if (!tableElement.id) {
                    tableElement.id = 'table-' + Math.random().toString(36).substr(2, 9);
                }
                const tableId = tableElement.id;

                if (!sortState[tableId]) {
                    sortState[tableId] = { column: null, order: 'asc' };
                }

                // Toggle order if clicking the same column, otherwise default to asc
                if (sortState[tableId].column === column) {
                    sortState[tableId].order = sortState[tableId].order === 'asc' ? 'desc' : 'asc';
                } else {
                    sortState[tableId].column = column;
                    sortState[tableId].order = 'asc';
                }

                const tbody = tableElement.querySelector('tbody');
                const rows = Array.from(tbody.querySelectorAll('tr'));

                rows.sort((a, b) => {
                    let aValue, bValue;

                    switch(column) {
                        case 'id':
                            aValue = parseInt(a.cells[0].textContent.replace('#', '').trim());
                            bValue = parseInt(b.cells[0].textContent.replace('#', '').trim());
                            break;
                        case 'workflow_id':
                            aValue = a.cells[1].textContent.trim();
                            bValue = b.cells[1].textContent.trim();
                            break;
                        case 'transaction_code':
                            aValue = a.cells[2].textContent.trim();
                            bValue = b.cells[2].textContent.trim();
                            break;
                        case 'urgency':
                            // Use data-priority attribute (1 = Highly Urgent, 2 = Urgent, 3 = Normal)
                            // Lower number = higher priority should appear first
                            aValue = parseInt(a.querySelector('[data-priority]')?.dataset.priority || 999);
                            bValue = parseInt(b.querySelector('[data-priority]')?.dataset.priority || 999);
                            break;
                        case 'due_date':
                        case 'reviewed_at':
                        case 'created_at':
                            aValue = new Date(a.querySelector(`[data-${column}]`)?.dataset[column] || a.cells[8]?.textContent.trim() || 0);
                            bValue = new Date(b.querySelector(`[data-${column}]`)?.dataset[column] || b.cells[8]?.textContent.trim() || 0);
                            break;
                        case 'status':
                        case 'received_status':
                            aValue = a.querySelector('[data-status]')?.dataset.status || a.cells[10]?.textContent.trim() || '';
                            bValue = b.querySelector('[data-status]')?.dataset.status || b.cells[10]?.textContent.trim() || '';
                            break;
                        case 'iteration':
                            aValue = parseInt(a.querySelector('[data-iteration]')?.dataset.iteration || 0);
                            bValue = parseInt(b.querySelector('[data-iteration]')?.dataset.iteration || 0);
                            break;
                        default:
                            aValue = a.cells[0]?.textContent.trim() || '';
                            bValue = b.cells[0]?.textContent.trim() || '';
                    }

                    if (aValue === bValue) return 0;

                    let comparison = 0;
                    if (aValue instanceof Date && bValue instanceof Date) {
                        comparison = aValue - bValue;
                    } else if (typeof aValue === 'number' && typeof bValue === 'number') {
                        comparison = aValue - bValue;
                    } else {
                        comparison = String(aValue).localeCompare(String(bValue));
                    }

                    return sortState[tableId].order === 'asc' ? comparison : -comparison;
                });

                tbody.innerHTML = '';
                rows.forEach(row => tbody.appendChild(row));

                updateSortIndicators(column, sortState[tableId].order, tableElement);
            }

            function updateSortIndicators(column, order, tableElement) {
                const thead = tableElement.querySelector('thead');
                const isDefaultVariant = thead.classList.contains('bg-gray-100');
                const isInfoVariant = thead.classList.contains('bg-info');
                const isSuccessVariant = thead.classList.contains('bg-success');

                // Reset all headers and arrows
                tableElement.querySelectorAll('[data-sort]').forEach(header => {
                    header.classList.remove('text-blue-600', 'text-cyan-200', 'text-green-200');
                    const arrows = header.querySelectorAll('i[data-lucide]');
                    arrows.forEach(arrow => {
                        arrow.classList.remove('text-blue-600', 'text-cyan-200', 'text-green-200', 'opacity-100');
                        if (isDefaultVariant) {
                            arrow.classList.add('text-gray-500');
                        }
                        arrow.classList.add('opacity-70');
                    });
                });

                // Highlight active column
                const activeHeaders = tableElement.querySelectorAll(`[data-sort="${column}"]`);
                activeHeaders.forEach(header => {
                    if (isDefaultVariant) {
                        header.classList.add('text-blue-600');
                    } else if (isInfoVariant) {
                        header.classList.add('text-cyan-200');
                    } else if (isSuccessVariant) {
                        header.classList.add('text-green-200');
                    }

                    const arrows = header.querySelectorAll('i[data-lucide]');
                    arrows.forEach(arrow => {
                        const isUp = arrow.getAttribute('data-lucide') === 'chevron-up';
                        if ((isUp && order === 'asc') || (!isUp && order === 'desc')) {
                            arrow.classList.remove('text-gray-500', 'opacity-70');
                            if (isDefaultVariant) {
                                arrow.classList.add('text-blue-600');
                            } else if (isInfoVariant) {
                                arrow.classList.add('text-cyan-200');
                            } else if (isSuccessVariant) {
                                arrow.classList.add('text-green-200');
                            }
                            arrow.classList.add('opacity-100');
                        }
                    });
                });
            }

            document.addEventListener('DOMContentLoaded', function() {
                document.querySelectorAll('table').forEach(table => {
                    const headers = table.querySelectorAll('[data-sort]');
                    headers.forEach(header => {
                        header.addEventListener('click', function() {
                            const column = this.getAttribute('data-sort');
                            sortTable(column, table);
                        });
                    });
                });
            });
        </script>
    @endpush
@endonce
