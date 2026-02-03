{{-- Document Attachments Partial --}}
{{-- Required Attachment Documents --}}
@if ($review->transaction->workflow && $review->transaction->workflow->documentTags && $review->transaction->workflow->documentTags->count() > 0)
    <div class="mb-6">
        <h4 class="text-sm font-semibold text-gray-700 mb-3 flex items-center gap-2">
            <i data-lucide="paperclip" class="w-4 h-4 text-green-600"></i>
            Required Attachment Documents
        </h4>
        <div class="flex flex-wrap gap-2">
            @foreach ($review->transaction->workflow->documentTags as $tag)
                <span class="inline-flex items-center px-3 py-1.5 rounded-lg text-sm font-medium bg-green-100 text-green-800 border border-green-300">
                    <i data-lucide="file-check" class="w-4 h-4 mr-1.5"></i>
                    {{ $tag->name }}
                    @if ($tag->pivot && $tag->pivot->is_required)
                        <span class="ml-1.5 text-xs bg-green-600 text-white px-1.5 py-0.5 rounded">Required</span>
                    @endif
                </span>
            @endforeach
        </div>
    </div>
@endif

{{-- Additional Attachments by All Reviewers --}}
<div>
    <h4 class="text-sm font-semibold text-gray-700 mb-3 flex items-center gap-2">
        <i data-lucide="plus-circle" class="w-4 h-4 text-blue-600"></i>
        Additional Attachments (by Reviewers)
    </h4>
    @php
        // Get all reviewers' attachments including current reviewer
        $allReviewerAttachments = collect();
        $allReviewers = $review->transaction->reviewers->where('status', 'approved');

        foreach ($allReviewers as $rev) {
            if ($rev->custom_document_attach && is_array($rev->custom_document_attach)) {
                foreach ($rev->custom_document_attach as $doc) {
                    $allReviewerAttachments->push([
                        'name' => $doc,
                        'reviewer' => $rev->reviewer->name ?? 'Unknown',
                        'department' => $rev->department->name ?? 'N/A',
                        'reviewed_at' => $rev->reviewed_at ? $rev->reviewed_at->format('M d, Y h:i A') : 'N/A',
                    ]);
                }
            }
        }
    @endphp
    @if ($allReviewerAttachments->count() > 0)
        <div class="space-y-2">
            @foreach ($allReviewerAttachments as $attachment)
                <div class="p-3 bg-blue-50 rounded-lg border border-blue-200">
                    <div class="flex items-start gap-3">
                        <i data-lucide="file-plus" class="w-5 h-5 text-blue-600 flex-shrink-0 mt-0.5"></i>
                        <div class="flex-1">
                            <div class="font-medium text-gray-900">{{ $attachment['name'] }}</div>
                            <div class="text-xs text-gray-600 mt-1 space-y-0.5">
                                <div><span class="font-semibold">Added by:</span> {{ $attachment['reviewer'] }}</div>
                                <div><span class="font-semibold">Department:</span> {{ $attachment['department'] }}</div>
                                <div><span class="font-semibold">Date:</span> {{ $attachment['reviewed_at'] }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <div class="p-4 bg-gray-50 rounded-lg border border-gray-200 text-center">
            <i data-lucide="inbox" class="w-8 h-8 text-gray-400 mx-auto mb-2"></i>
            <p class="text-gray-500 text-sm">No attachment</p>
        </div>
    @endif
</div>
