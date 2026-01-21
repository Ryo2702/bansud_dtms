@props(['user', 'size' => 'w-4 h-4', 'class' => ''])

<div class="{{ $class }}">
    <div class="{{ $size }} rounded-full">
        <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" class="rounded-full object-cover" />
    </div>
</div>
