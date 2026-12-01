{{-- Label / value pair for use inside a <dl>. The slot overrides `value`. --}}
@props(['label', 'value' => null, 'mono' => false, 'wide' => false])
<div {{ $attributes->class(['min-w-0', 'sm:col-span-2' => $wide]) }}>
    <dt class="text-[11px] font-semibold uppercase tracking-wide text-[#6B7C74]">{{ $label }}</dt>
    <dd @class(['mt-1 break-words text-sm font-medium text-[#173F35]', 'font-mono' => $mono])>{{ trim((string) $slot) !== '' ? $slot : $value }}</dd>
</div>
