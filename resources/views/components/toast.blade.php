@props([
    'type' => 'info', // success | error | warning | info
    'title' => null,
    'message' => null,
    'messages' => [],
    'timeout' => 5000, // ms
    'position' => 'top-right',
])

@php
    $positions = [
        'top-right' => 'fixed right-4 top-4',
        'top-left' => 'fixed left-4 top-4',
        'bottom-right' => 'fixed right-4 bottom-4',
        'bottom-left' => 'fixed left-4 bottom-4',
    ];
    $bg = match ($type) {
        'success' => 'bg-dtms-success text-dtms-secondary',
        'error' => 'bg-dtms-error text-white',
        'warning' => 'bg-dtms-warning text-dtms-secondary',
        default => 'bg-dtms-primary text-white',
    };
    $hasMessages = $message || (is_array($messages) && count($messages));
    $toastId = 'blade-toast-' . \Illuminate\Support\Str::random(6);
@endphp

@if ($hasMessages)
    <div class="{{ $positions[$position] ?? $positions['top-right'] }} z-[10000] transition-all duration-300 ease-out transform translate-x-full opacity-0"
        id="{{ $toastId }}" data-timeout="{{ $timeout }}">
        <div class="space-y-2">
            <div class="max-w-sm w-full {{ $bg }} rounded-lg shadow-lg p-4 flex items-start gap-3"
                role="alert">
                <div class="flex-1">
                    @if ($title)
                        <div class="font-semibold">{{ $title }}</div>
                    @endif

                    @if ($message)
                        <div class="text-sm mt-1">{{ $message }}</div>
                    @endif

                    @if (is_array($messages) && count($messages))
                        <div class="text-sm mt-1">
                            <ul class="list-disc list-inside space-y-1">
                                @foreach ($messages as $m)
                                    <li>{{ $m }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>

                <button type="button" class="text-white opacity-90 hover:opacity-100 text-xl leading-none px-2"
                    data-blade-toast-close>&times;</button>
            </div>
        </div>
    </div>

    <script>
        (function() {
            const container = document.getElementById('{{ $toastId }}');
            if (!container) return;

            // Slide in after a brief delay
            requestAnimationFrame(() => {
                requestAnimationFrame(() => {
                    container.classList.remove('translate-x-full', 'opacity-0');
                    container.classList.add('translate-x-0', 'opacity-100');
                });
            });

            const timeout = parseInt(container.getAttribute('data-timeout') || {{ $timeout }});

            function dismissToast() {
                container.classList.remove('translate-x-0', 'opacity-100');
                container.classList.add('translate-x-full', 'opacity-0');
                setTimeout(() => container.remove(), 300);
            }

            setTimeout(dismissToast, timeout);
            container.addEventListener('click', function(e) {
                if (e.target.matches('[data-blade-toast-close]')) dismissToast();
            });
        })();
    </script>
@endif
