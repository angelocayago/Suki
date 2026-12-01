{{--
    Vertical timeline. `items` is a list of ['title' => string, 'time' => ?string,
    'code' => ?string (shown as a small reference chip), 'note' => ?string, 'tone' => success|danger|warning|brand].
--}}
@props(['items' => [], 'empty' => 'No history recorded.'])
@php
    $dots = [
        'success' => 'bg-[#1F6F5B] ring-[#E8F5EF]',
        'danger' => 'bg-[#B42318] ring-[#FEECEB]',
        'warning' => 'bg-[#B7791F] ring-[#FEF6E4]',
        'brand' => 'bg-[#2E8B6F] ring-[#E8F5EF]',
    ];
@endphp
@if(count($items))
    <ol {{ $attributes->class(['relative space-y-5']) }}>
        @foreach($items as $item)
            <li class="relative flex gap-4">
                @unless($loop->last)<span aria-hidden="true" class="absolute left-[7px] top-5 h-[calc(100%+0.5rem)] w-0.5 bg-[#DCE5E0]"></span>@endunless
                <span aria-hidden="true" class="relative z-10 mt-1 h-4 w-4 shrink-0 rounded-full ring-4 {{ $dots[$item['tone'] ?? 'brand'] ?? $dots['brand'] }}"></span>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                        <p class="text-sm font-semibold text-[#173F35]">{{ $item['title'] }}</p>
                        @if(!empty($item['code']))<code class="rounded-md bg-[#F6F9F7] px-1.5 py-0.5 text-[10px] font-medium text-[#52635B] ring-1 ring-inset ring-[#DCE5E0]">{{ $item['code'] }}</code>@endif
                    </div>
                    @if(!empty($item['time']))<p class="mt-0.5 text-xs text-[#6B7C74]">{{ $item['time'] }}</p>@endif
                    @if(!empty($item['note']))<p class="mt-1 whitespace-pre-line text-sm text-[#52635B]">{{ $item['note'] }}</p>@endif
                </div>
            </li>
        @endforeach
    </ol>
@else
    <p class="text-sm text-[#6B7C74]">{{ $empty }}</p>
@endif
