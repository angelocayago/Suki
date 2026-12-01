{{--
    Progress stepper. `steps` is a list of ['label' => string, 'icon' => lucide name,
    'state' => done|current|failed|upcoming, 'note' => ?string].
    Vertical on mobile, horizontal from md up. State is also announced in text.
--}}
@props(['steps' => [], 'label' => 'Progress'])
@php
    $stateText = ['done' => 'Completed', 'current' => 'Current step', 'failed' => 'Stopped here', 'upcoming' => 'Not started'];
@endphp
<nav {{ $attributes->class(['rounded-2xl border border-[#DCE5E0] bg-white p-5 shadow-sm sm:p-6']) }} aria-label="{{ $label }}">
    <ol class="flex flex-col gap-0 md:flex-row md:items-start">
        @foreach($steps as $step)
            @php
                $state = $step['state'] ?? 'upcoming';
                $last = $loop->last;
                $lineDone = in_array($state, ['done'], true) && ! $last && in_array($steps[$loop->index + 1]['state'] ?? 'upcoming', ['done', 'current', 'failed'], true);
            @endphp
            <li class="relative flex gap-3 pb-6 last:pb-0 md:flex-1 md:flex-col md:items-center md:gap-2 md:pb-0 md:text-center" @if($state === 'current') aria-current="step" @endif>
                @unless($last)
                    <span aria-hidden="true" @class([
                        'absolute left-[19px] top-10 h-[calc(100%-2.5rem)] w-0.5 md:left-[calc(50%+1.5rem)] md:top-5 md:h-0.5 md:w-[calc(100%-3rem)]',
                        'bg-[#1F6F5B]' => $lineDone,
                        'bg-[#DCE5E0]' => ! $lineDone,
                    ])></span>
                @endunless
                <span @class([
                    'suki-step relative z-10 grid h-10 w-10 shrink-0 place-items-center rounded-full border-2 transition',
                    'border-[#1F6F5B] bg-[#1F6F5B] text-white' => $state === 'done',
                    'border-[#1F6F5B] bg-white text-[#1F6F5B] ring-4 ring-[#1F6F5B]/15' => $state === 'current',
                    'border-[#B42318] bg-[#FEECEB] text-[#B42318] ring-4 ring-[#B42318]/10' => $state === 'failed',
                    'border-[#DCE5E0] bg-white text-[#9AA9A1]' => $state === 'upcoming',
                ]) aria-hidden="true">
                    <i data-lucide="{{ $state === 'done' ? 'check' : ($state === 'failed' ? 'x' : ($step['icon'] ?? 'circle')) }}" class="h-[18px] w-[18px]"></i>
                </span>
                <span class="min-w-0 pt-1 md:px-1 md:pt-0">
                    <span @class([
                        'block text-sm font-semibold leading-5',
                        'text-[#173F35]' => in_array($state, ['done', 'current'], true),
                        'text-[#B42318]' => $state === 'failed',
                        'text-[#7A8A82]' => $state === 'upcoming',
                    ])>{{ $step['label'] }}</span>
                    <span class="block text-[11px] leading-4 text-[#6B7C74]">{{ $step['note'] ?? $stateText[$state] }}</span>
                </span>
            </li>
        @endforeach
    </ol>
</nav>
