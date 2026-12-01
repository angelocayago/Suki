{{-- Decorative Lucide icon. Rendered by the layout's single lucide.createIcons() call. --}}
@props(['name', 'size' => 'h-4 w-4'])
<i data-lucide="{{ $name }}" aria-hidden="true" {{ $attributes->class([$size, 'shrink-0']) }}></i>
