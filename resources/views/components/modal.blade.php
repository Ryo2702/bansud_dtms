@props([
    'id' => 'modal',
    'title' => '',
    'size' => 'md',
    'actions' => null
])

@php
    $sizeClasses = [
        'sm' => 'max-w-sm',
        'md' => 'max-w-md',
        'lg' => 'max-w-2xl',
        'xl' => 'max-w-4xl',
        'full' => 'max-w-7xl'
    ];
    
    $modalSize = $sizeClasses[$size] ?? $sizeClasses['md'];
@endphp

<div id="{{ $id }}" class="fixed inset-0 z-[9999] hidden overflow-y-auto" aria-labelledby="{{ $id }}-title" role="dialog" aria-modal="true">

    <div class="fixed inset-0 bg-black/30 transition-opacity" onclick="window['{{ $id }}'].close()"></div>
    
    {{-- Modal container - centered --}}
    <div class="flex min-h-full items-center justify-center p-4">
        <div class="relative max-h-[calc(100vh-2rem)] w-full transform overflow-y-auto rounded-lg bg-white shadow-xl transition-all {{ $modalSize }}">
            <button type="button" 
                    class="absolute right-4 top-4 z-10 rounded-full p-1 hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-gray-400"
                    onclick="window['{{ $id }}'].close()">
                <svg class="h-6 w-6 text-gray-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
            
            @if($title)
                <div class="border-b border-gray-200 px-4 py-4 sm:px-6">
                    <h3 id="{{ $id }}-title" class="text-lg font-semibold text-gray-900">
                        {{ $title }}
                    </h3>
                </div>
            @endif

            <div class="px-4 py-4 sm:px-6">
                {{ $slot }}
            </div>

            @if($actions)
                <div class="flex flex-wrap justify-end gap-3 border-t border-gray-200 px-4 py-4 sm:px-6">
                    {{ $actions }}
                </div>
            @endif
        </div>
    </div>
</div>

@once
<script>
    // Global escape key handler for all modals
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            // Find all visible modals and close them
            document.querySelectorAll('[role="dialog"]:not(.hidden)').forEach(function(modal) {
                const modalId = modal.id;
                if (window[modalId] && typeof window[modalId].close === 'function') {
                    window[modalId].close();
                }
            });
        }
    });
</script>
@endonce

<script>
    // Create modal instance
    (function() {
        const modalElement = document.getElementById('{{ $id }}');
        const modalAPI = {
            showModal: function() {
                modalElement.classList.remove('hidden');
                document.body.style.overflow = 'hidden';
            },
            close: function() {
                modalElement.classList.add('hidden');
                document.body.style.overflow = '';
            }
        };
        
        // Make available via window object
        window['{{ $id }}'] = modalAPI;
        
        // Also attach methods directly to the DOM element
        modalElement.showModal = modalAPI.showModal;
        modalElement.close = modalAPI.close;
    })();
</script>
