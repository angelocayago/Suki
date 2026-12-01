{{-- Loading placeholder. Decorative: pair it with a visually-hidden "Loading…" status for screen readers. --}}
@props(['lines' => 1, 'height' => 'h-4'])
<span {{ $attributes->class(['block space-y-2']) }} aria-hidden="true">
    @for($i = 0; $i < $lines; $i++)
        <span class="suki-skeleton {{ $height }}" style="width: {{ $i === $lines - 1 && $lines > 1 ? 62 : 100 }}%"></span>
    @endfor
</span>
