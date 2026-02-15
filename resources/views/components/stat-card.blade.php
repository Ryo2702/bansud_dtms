@props(['title', 'value', 'icon', 'color' => 'blue', 'description' => ''])

<div class="bg-white rounded-lg shadow-md hover:shadow-xl hover:scale-105 transition-all duration-300 overflow-hidden cursor-pointer">
    <div class="p-6">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm font-medium text-gray-600">{{ $title }}</p>
                <p class="text-3xl font-bold text-gray-900 mt-2">{{ $value }}</p>
            </div>
            <div class="w-12 h-12 bg-{{ $color }}-50 rounded-lg flex items-center justify-center">
                <i data-lucide="{{ $icon }}" class="w-6 h-6 text-{{ $color }}-500"></i>
            </div>
        </div>
        @if($description)
            <div class="mt-4">
                <span class="text-xs text-gray-500">{{ $description }}</span>
            </div>
        @endif
    </div>
</div>
