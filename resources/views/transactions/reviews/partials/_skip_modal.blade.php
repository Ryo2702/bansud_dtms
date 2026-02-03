{{-- Skip Step Modal --}}
<div id="skipModal{{ $review->id }}" class="modal">
    <div class="modal-box max-w-2xl">
        <h3 class="font-bold text-lg mb-4">
            <i data-lucide="fast-forward" class="w-5 h-5 inline mr-2 text-warning"></i>
            Skip Review Step
        </h3>

        <form action="{{ route('transactions.reviews.skip', $review) }}" method="POST">
            @csrf

            <div class="space-y-4">
                {{-- Warning Alert --}}
                <div class="alert alert-warning">
                    <i data-lucide="alert-triangle" class="w-5 h-5"></i>
                    <div>
                        <p class="font-semibold">You are about to skip this review step</p>
                        <p class="text-sm">This action will move the transaction to the next step without review. Make sure you have proper authorization.</p>
                    </div>
                </div>

                {{-- Transaction Info --}}
                <div class="bg-gray-50 p-4 rounded-lg">
                    <div class="grid grid-cols-2 gap-3 text-sm">
                        <div>
                            <span class="text-gray-600">Transaction:</span>
                            <span class="font-mono font-bold">{{ $review->transaction->transaction_code }}</span>
                        </div>
                        <div>
                            <span class="text-gray-600">Current Step:</span>
                            <span class="font-semibold">{{ $review->transaction->current_workflow_step }} of {{ $review->transaction->total_workflow_steps }}</span>
                        </div>
                        <div>
                            <span class="text-gray-600">Department:</span>
                            <span class="font-semibold">{{ $review->department->name }}</span>
                        </div>
                        <div>
                            <span class="text-gray-600">Reviewer:</span>
                            <span class="font-semibold">{{ $review->reviewer->name }}</span>
                        </div>
                    </div>
                </div>

                {{-- Skip Category --}}
                <div class="form-control">
                    <label class="label">
                        <span class="label-text font-semibold">Skip Category <span class="text-error">*</span></span>
                    </label>
                    <select name="skip_category" class="select select-bordered" required>
                        <option value="">Select reason category</option>
                        <option value="urgent_priority">🚨 Urgent Priority - Expedite processing</option>
                        <option value="reviewer_unavailable">👤 Reviewer Unavailable - On leave/meeting</option>
                        <option value="not_applicable">➖ Not Applicable - Step not needed</option>
                        <option value="emergency_bypass">⚡ Emergency Bypass - Critical situation</option>
                        <option value="delegated_authority">🔐 Delegated Authority - Authority delegated</option>
                        <option value="technical_issue">🔧 Technical Issue - System problem</option>
                        <option value="pre_approved">✅ Pre-approved - Management approval</option>
                        <option value="duplicate_review">📋 Duplicate Review - Already reviewed</option>
                        <option value="temporary_skip">⏭️ Temporary Skip - Will return later</option>
                        <option value="other">📝 Other - Specify in reason</option>
                    </select>
                </div>

                {{-- Skip Reason --}}
                <div class="form-control">
                    <label class="label">
                        <span class="label-text font-semibold">Detailed Reason <span class="text-error">*</span></span>
                    </label>
                    <textarea
                        name="skip_reason"
                        class="textarea textarea-bordered h-24"
                        placeholder="Provide a detailed explanation for skipping this step..."
                        required
                    ></textarea>
                    <label class="label">
                        <span class="label-text-alt text-gray-500">This will be recorded in the audit trail</span>
                    </label>
                </div>

                {{-- Authorization Notice --}}
                <div class="bg-blue-50 border border-blue-200 rounded-lg p-3">
                    <div class="flex items-start gap-2">
                        <i data-lucide="shield-check" class="w-5 h-5 text-blue-600 mt-0.5"></i>
                        <div class="text-sm text-blue-900">
                            <p class="font-semibold">Authorization Required</p>
                            <p>Only department heads and administrators can skip review steps. Your action will be logged and auditable.</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-action">
                <button type="button" class="btn btn-ghost" onclick="document.getElementById('skipModal{{ $review->id }}').close()">
                    Cancel
                </button>
                <button type="submit" class="btn btn-warning">
                    <i data-lucide="fast-forward" class="w-4 h-4 mr-2"></i>
                    Skip Step
                </button>
            </div>
        </form>
    </div>
    <form method="dialog" class="modal-backdrop">
        <button>close</button>
    </form>
</div>
