@props([
    'title' => 'Filters',
    'filters' => [],
    'onFilterChange' => 'applyFilters',
    'showActiveFilters' => true,
    'showResultsCount' => true,
    'resultsText' => 'Showing all items',
])

<div class="card mb-6">
    <div class="p-4 sm:p-5">
        {{-- Header --}}
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold text-gray-900 flex items-center gap-2">
                <i data-lucide="filter" class="w-5 h-5"></i>
                {{ $title }}
            </h3>
            <button type="button"
                    onclick="clearFilters()"
                    class="btn btn-ghost btn-sm">
                <i data-lucide="x" class="w-4 h-4 mr-1"></i>
                Clear All
            </button>
        </div>

        {{-- Filter Grid --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach($filters as $filter)
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        {{ $filter['label'] }}
                    </label>

                    @if($filter['type'] === 'text' || $filter['type'] === 'search')
                        <input type="text"
                               id="{{ $filter['id'] }}"
                               placeholder="{{ $filter['placeholder'] ?? '' }}"
                               class="input text-sm"
                               @if(isset($filter['onkeyup']))
                                   onkeyup="{{ $filter['onkeyup'] }}"
                               @else
                                   onkeyup="{{ $onFilterChange }}()"
                               @endif>

                    @elseif($filter['type'] === 'select')
                        <select id="{{ $filter['id'] }}"
                                class="select text-sm"
                                @if(isset($filter['onchange']))
                                    onchange="{{ $filter['onchange'] }}"
                                @else
                                    onchange="{{ $onFilterChange }}()"
                                @endif>
                            <option value="">{{ $filter['placeholder'] ?? 'All' }}</option>
                            @foreach($filter['options'] as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>

                    @elseif($filter['type'] === 'date')
                        <input type="date"
                               id="{{ $filter['id'] }}"
                               class="input text-sm"
                               @if(isset($filter['onchange']))
                                   onchange="{{ $filter['onchange'] }}"
                               @else
                                   onchange="{{ $onFilterChange }}()"
                               @endif>

                    @elseif($filter['type'] === 'number')
                        <input type="number"
                               id="{{ $filter['id'] }}"
                               placeholder="{{ $filter['placeholder'] ?? '' }}"
                               class="input text-sm"
                               @if(isset($filter['onchange']))
                                   onchange="{{ $filter['onchange'] }}"
                               @else
                                   onchange="{{ $onFilterChange }}()"
                               @endif>
                    @endif
                </div>
            @endforeach
        </div>

        {{-- Active Filters Summary --}}
        @if($showActiveFilters)
            <div id="activeFiltersSummary" class="mt-4 hidden">
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="text-sm text-gray-600">Active filters:</span>
                    <div id="activeFiltersContainer" class="flex flex-wrap gap-2"></div>
                </div>
            </div>
        @endif

        {{-- Results Count --}}
        @if($showResultsCount)
            <div class="mt-4 text-sm text-gray-600">
                <span id="resultsCount">{{ $resultsText }}</span>
            </div>
        @endif
    </div>
</div>
