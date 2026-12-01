{{--
    Page header banner: deep-green gradient, icon, eyebrow, title, and optional
    `meta` (small facts row), `badges`, and `actions` slots.
    `lucide=false` hides the icon on pages that do not load Lucide.
--}}
@props(['title', 'eyebrow' => null, 'icon' => null, 'subtitle' => null, 'lucide' => true])
<header {{ $attributes->class(['suki-hero relative overflow-hidden rounded-2xl bg-gradient-to-br from-[#173F35] via-[#1B5446] to-[#1F6F5B] p-5 text-white shadow-md sm:p-7']) }}>
    <div aria-hidden="true" class="pointer-events-none absolute -right-16 -top-20 h-56 w-56 rounded-full bg-white/5"></div>
    <div aria-hidden="true" class="pointer-events-none absolute -bottom-24 right-24 h-48 w-48 rounded-full bg-[#2E8B6F]/30"></div>
    <div class="relative flex flex-col gap-5 sm:flex-row sm:items-start sm:justify-between">
        <div class="flex min-w-0 items-start gap-4">
            @if($icon && $lucide)
                <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-white/15 text-white ring-1 ring-white/20" aria-hidden="true">
                    <i data-lucide="{{ $icon }}" class="h-6 w-6"></i>
                </span>
            @endif
            <div class="min-w-0">
                @if($eyebrow)<p class="text-[11px] font-semibold uppercase tracking-[.18em] text-white/70">{{ $eyebrow }}</p>@endif
                <h1 class="mt-1 break-words text-2xl font-bold leading-tight text-white sm:text-3xl">{{ $title }}</h1>
                @if($subtitle)<p class="mt-1 text-sm text-white/80">{{ $subtitle }}</p>@endif
                @isset($badges)<div class="mt-3 flex flex-wrap items-center gap-2">{{ $badges }}</div>@endisset
                @isset($meta)<div class="mt-3 flex flex-wrap gap-x-5 gap-y-1 text-xs text-white/80">{{ $meta }}</div>@endisset
            </div>
        </div>
        @isset($actions)<div class="flex shrink-0 flex-col gap-2 sm:flex-row sm:items-center">{{ $actions }}</div>@endisset
    </div>
    {{ $slot }}
</header>
