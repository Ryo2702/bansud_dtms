{{-- Resubmission Iteration Badge --}}
{{-- Variables inherited from parent scope: $transaction, $isCompleted, $isCurrent --}}
@if(!$isOrigin && isset($step['iteration_number']) && $step['iteration_number'] > 1)
    @php
        $isActiveStep = $isCompleted || $isCurrent;
        $resubmissionNumber = max($transaction->revision_number, $step['iteration_number']);
        if (!$isActiveStep) {
            $resubmissionNumber -= 1;
        }
        $resubmissionIcon = $isActiveStep ? 'refresh-cw' : 'repeat';
    @endphp
    <div class="mt-1 flex items-center justify-center gap-1 text-xs font-semibold text-dtms-info">
        <i data-lucide="{{ $resubmissionIcon }}" class="w-3 h-3"></i>
        Resubmission #{{ $resubmissionNumber }}
    </div>
@endif
