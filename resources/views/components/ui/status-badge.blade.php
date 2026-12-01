{{--
    Status pill: tinted background + icon (or dot) + text, so status never relies on colour alone.
    Pass an explicit `tone`, or a `status` code that is mapped below. The visible text is the
    slot when given, otherwise `label`, otherwise the humanised status code.
    `lucide=false` renders a dot instead of an icon (pages that do not load Lucide).
--}}
@props(['status' => null, 'tone' => null, 'label' => null, 'icon' => null, 'lucide' => true, 'size' => 'md'])
@php
    $code = strtoupper((string) $status);
    $tone ??= match (true) {
        in_array($code, ['ADMIN_APPROVED', 'APPROVED', 'COMPLETED', 'RESOLVED', 'POSTED', 'CREDITED', 'PAID', 'ACTIVE', 'CLAIMED', 'AVAILABLE'], true) => 'success',
        in_array($code, ['ADMIN_REJECTED', 'REJECTED', 'FAILED', 'REVERSED', 'CANCELLED', 'EXPIRED'], true) => 'danger',
        in_array($code, ['SUBMITTED', 'SELLER_RESPONDED', 'UNDER_REVIEW', 'RETURN_AUTHORIZED', 'PENDING', 'OPEN', 'IN_PROGRESS', 'WAITING_RESPONSE', 'AWAITING', 'AWAITING_FUNDING', 'HELD', 'ESCALATED'], true) => 'warning',
        in_array($code, ['CLOSED', 'HISTORICAL', 'ARCHIVED', 'DISMISSED'], true) => 'neutral',
        default => 'neutral',
    };
    $styles = [
        'success' => ['bg-[#E8F5EF] text-[#1F6F5B] ring-[#1F6F5B]/15', 'circle-check'],
        'warning' => ['bg-[#FEF6E4] text-[#8A5A12] ring-[#B7791F]/20', 'clock'],
        'danger' => ['bg-[#FEECEB] text-[#B42318] ring-[#B42318]/15', 'circle-x'],
        'info' => ['bg-[#E8F0FB] text-[#1D4E89] ring-[#1D4E89]/15', 'info'],
        'neutral' => ['bg-slate-100 text-slate-700 ring-slate-400/20', 'archive'],
    ];
    [$classes, $defaultIcon] = $styles[$tone] ?? $styles['neutral'];
    $text = trim((string) $slot) !== '' ? $slot : ($label ?? str($code)->lower()->replace('_', ' ')->headline());
@endphp
<span {{ $attributes->class([
    'suki-tone suki-tone-'.$tone,
    'inline-flex items-center gap-1.5 rounded-full font-semibold ring-1 ring-inset',
    'px-3 py-1 text-xs' => $size === 'md',
    'px-2.5 py-0.5 text-[11px]' => $size === 'sm',
    'px-4 py-1.5 text-sm' => $size === 'lg',
    $classes,
]) }}>
    @if($lucide)
        <i data-lucide="{{ $icon ?? $defaultIcon }}" aria-hidden="true" class="h-3.5 w-3.5 shrink-0"></i>
    @else
        <span aria-hidden="true" class="h-1.5 w-1.5 shrink-0 rounded-full bg-current"></span>
    @endif
    <span>{{ $text }}</span>
</span>
