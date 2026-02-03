{{-- Workflow Skip Settings Display Component --}}
@props(['workflow'])

@if($workflow->allowsSkipping())
    <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
        <div class="flex items-start gap-3">
            <i data-lucide="fast-forward" class="w-5 h-5 text-yellow-600 mt-0.5"></i>
            <div class="flex-1">
                <h4 class="font-semibold text-yellow-900 mb-2">Step Skipping Enabled</h4>
                <p class="text-sm text-yellow-800 mb-3">
                    This workflow allows certain steps to be skipped under specific conditions.
                </p>

                @if(!empty($workflow->skippable_steps))
                    <div class="space-y-2">
                        <p class="text-sm font-medium text-yellow-900">Skippable Steps:</p>
                        <div class="flex flex-wrap gap-2">
                            @foreach($workflow->skippable_steps as $stepNum)
                                <span class="inline-flex items-center px-3 py-1 bg-yellow-100 text-yellow-800 rounded-full text-xs font-medium">
                                    <i data-lucide="chevron-right" class="w-3 h-3 mr-1"></i>
                                    Step {{ $stepNum }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if(!empty($workflow->skip_conditions))
                    <div class="mt-3 pt-3 border-t border-yellow-200">
                        <p class="text-xs text-yellow-700">
                            <i data-lucide="info" class="w-3 h-3 inline mr-1"></i>
                            Conditions apply. Only authorized users (department heads/admins) can skip steps.
                        </p>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endif

@if($workflow->isCustomWorkflow())
    <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mt-3">
        <div class="flex items-start gap-3">
            <i data-lucide="settings" class="w-5 h-5 text-blue-600 mt-0.5"></i>
            <div class="flex-1">
                <h4 class="font-semibold text-blue-900 mb-1">Custom Workflow</h4>
                <p class="text-sm text-blue-800">
                    This workflow was customized by
                    @if($workflow->createdByHead)
                        <span class="font-medium">{{ $workflow->createdByHead->name }}</span>
                    @else
                        a department head
                    @endif
                    to meet specific departmental needs.
                </p>
            </div>
        </div>
    </div>
@endif
