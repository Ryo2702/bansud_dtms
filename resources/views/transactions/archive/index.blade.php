@extends('layouts.app')
@section('title', 'Archive')

@section('content')
    <x-container>
        {{-- Header --}}
        <div class="mb-6">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="text-3xl font-bold">Archive</h1>
                    <p class="text-gray-600 mt-1">View completed and cancelled transactions</p>
                </div>
            </div>
        </div>

        {{-- Status Tabs --}}
        <div class="bg-white rounded-lg shadow mb-6 border border-gray-200">
            <div class="flex border-b border-gray-200">
                <a href="{{ route('transactions.archive.index', array_merge(request()->except('status'), ['status' => 'all'])) }}"
                    class="flex items-center gap-2 px-6 py-3 text-sm font-medium border-b-2 transition-colors {{ request('status', 'all') === 'all' ? 'border-blue-600 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
                    <i data-lucide="list" class="w-4 h-4"></i>
                    <span>All</span>
                    <span class="inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold leading-none text-white bg-gray-400 rounded-full">{{ $stats['all'] }}</span>
                </a>
                <a href="{{ route('transactions.archive.index', array_merge(request()->except('status'), ['status' => 'completed'])) }}"
                    class="flex items-center gap-2 px-6 py-3 text-sm font-medium border-b-2 transition-colors {{ request('status') === 'completed' ? 'border-blue-600 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
                    <i data-lucide="check-circle" class="w-4 h-4"></i>
                    <span>Completed</span>
                    <span class="inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold leading-none text-white {{ ($stats['completed'] ?? 0) > 0 ? 'bg-green-500' : 'bg-gray-400' }} rounded-full">{{ $stats['completed'] }}</span>
                </a>
                <a href="{{ route('transactions.archive.index', array_merge(request()->except('status'), ['status' => 'cancelled'])) }}"
                    class="flex items-center gap-2 px-6 py-3 text-sm font-medium border-b-2 transition-colors {{ request('status') === 'cancelled' ? 'border-blue-600 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
                    <i data-lucide="x-circle" class="w-4 h-4"></i>
                    <span>Cancelled</span>
                    <span class="inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold leading-none text-white {{ ($stats['cancelled'] ?? 0) > 0 ? 'bg-red-500' : 'bg-gray-400' }} rounded-full">{{ $stats['cancelled'] }}</span>
                </a>
                <a href="{{ route('transactions.archive.index', array_merge(request()->except('status'), ['status' => 'returned'])) }}"
                    class="flex items-center gap-2 px-6 py-3 text-sm font-medium border-b-2 transition-colors {{ request('status') === 'returned' ? 'border-blue-600 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
                    <i data-lucide="corner-down-left" class="w-4 h-4"></i>
                    <span>Returned</span>
                    <span class="inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold leading-none text-white {{ ($stats['returned'] ?? 0) > 0 ? 'bg-purple-500' : 'bg-gray-400' }} rounded-full">{{ $stats['returned'] }}</span>
                </a>
            </div>
        </div>

        {{-- Filter Section --}}
        <x-filter-section
            title="Filter Archive"
            :filters="[
                [
                    'id' => 'search',
                    'label' => 'Search',
                    'type' => 'text',
                    'placeholder' => 'Document tracking number, purpose, subject...'
                ],
                [
                    'id' => 'date_from',
                    'label' => 'From Date',
                    'type' => 'date',
                ],
                [
                    'id' => 'date_to',
                    'label' => 'To Date',
                    'type' => 'date',
                ],
            ]"
            :showActiveFilters="true"
            :showResultsCount="false"
        />

        {{-- Transactions Table --}}
        <x-card class="overflow-hidden">
            @if ($transactions->isEmpty())
                <div class="text-center py-12">
                    <i data-lucide="archive" class="w-16 h-16 mx-auto text-gray-400 mb-4"></i>
                    <h3 class="text-lg font-semibold text-gray-900 mb-2">No archived transactions found</h3>
                    <p class="text-gray-600">There are no transactions matching your current filters.</p>
                </div>
            @else
                <x-data-table
                    :headers="[
                        [ 'label' => 'ID', 'key' => 'id', 'sortable' => true ],
                        ['label' => 'Document Tracking Number', 'key' => 'transaction_code', 'sortable' => true], 
                        ['label' => 'Transaction Type', 'key' => 'transaction_type', 'sortable' => true], 
                        'Purpose', 
                        'Department', 
                        ['label' => 'Created By', 'key' => 'creator', 'sortable' => true], 
                        'Status', 
                        'Completed/Cancelled At', 
                        'Actions']"
                >
                    @foreach ($transactions as $transaction)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3">
                                <span class="font-mono text-sm text-gray-500">{{ ($transaction->id) }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <span class="font-mono font-bold text-primary">{{ $transaction->transaction_code }}</span>
                            </td>
                            <td class="px-4 py-3">
                                {{ $transaction->workflow->transactionType?->name ?? 'N/A' }}
                            </td>
                            <td class="px-4 py-3 max-w-xs truncate">
                                {{ $transaction->purpose ?? 'N/A' }}
                            </td>
                            <td class="px-4 py-3">
                                {{ $transaction->department->name ?? 'N/A' }}
                            </td>
                            <td class="px-4 py-3">
                                {{ $transaction->creator->name ?? 'N/A' }}
                            </td>
                            <td class="px-4 py-3">
                                @if ($transaction->transaction_status === 'completed')
                                    <span class="badge badge-success">Completed</span>
                                @elseif ($transaction->transaction_status === 'cancelled')
                                    <span class="badge badge-error">Cancelled</span>
                                @elseif (str_starts_with($transaction->current_state ?? '', 'returned_to_'))
                                    <span class="badge badge-warning">Returned</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-600">
                                @if ($transaction->completed_at)
                                    {{ $transaction->completed_at->format('M d, Y h:i A') }}
                                @elseif ($transaction->updated_at)
                                    {{ $transaction->updated_at->format('M d, Y h:i A') }}
                                @else
                                    N/A
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex gap-2">
                                    <a href="{{ route('transactions.show', encodeId($transaction->id)) }}"
                                        class="btn btn-sm btn-ghost"
                                        title="View Details">
                                        <i data-lucide="eye" class="w-4 h-4"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </x-data-table>
            @endif

            {{-- Pagination --}}
            <div class="mt-4">
                {{ $transactions->links() }}
            </div>
        </x-card>
    </x-container>
@endsection
