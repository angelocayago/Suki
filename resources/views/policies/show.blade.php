@extends('layouts.app')

@push('head')
<style>
    .suki-policy { color: #52635B; font-size: .9375rem; line-height: 1.8; }
    .suki-policy section { scroll-margin-top: 6rem; }
    .suki-policy section + section { margin-top: 2.25rem; padding-top: 2.25rem; border-top: 1px solid #DCE5E0; }
    .suki-policy h2 { color: #173F35; font-size: 1.25rem; font-weight: 700; line-height: 1.4; margin: 0 0 .75rem; }
    .suki-policy h3 { color: #173F35; font-size: 1rem; font-weight: 600; margin: 1.25rem 0 .5rem; }
    .suki-policy p { margin: 0 0 .85rem; }
    .suki-policy ul, .suki-policy ol { margin: 0 0 1rem; padding-left: 1.35rem; }
    .suki-policy ul { list-style: disc; }
    .suki-policy ol { list-style: decimal; }
    .suki-policy li { margin: .3rem 0; }
    .suki-policy li::marker { color: #1F6F5B; }
    .suki-policy strong { color: #173F35; font-weight: 600; }
    .suki-policy a, .suki-policy-links a { color: #1F6F5B; font-weight: 500; text-decoration: underline; text-underline-offset: 2px; }
    .suki-policy a:hover, .suki-policy-links a:hover { color: #173F35; }
    .suki-policy a:focus-visible, .suki-policy-links a:focus-visible, .suki-policy-links button:focus-visible {
        outline: 2px solid #1F6F5B; outline-offset: 2px; border-radius: 4px;
    }
    .suki-policy-links a.suki-toc-link { font-weight: 400; text-decoration: none; }
    .suki-policy-links a.suki-toc-link:hover { text-decoration: underline; }
    .suki-policy dl { margin: 0 0 1rem; }
    .suki-policy dt { color: #173F35; font-weight: 600; margin-top: .6rem; }
    .suki-policy dd { margin: 0 0 0 1rem; }
    @media print {
        nav, header, footer, .suki-no-print, [data-shopping-assistant], #shopping-assistant { display: none !important; }
        body { background: #fff !important; }
        .suki-policy-card { border: 0 !important; box-shadow: none !important; padding: 0 !important; }
        .suki-policy section { break-inside: avoid-page; }
        .suki-policy a { color: #000; text-decoration: none; }
    }
</style>
@endpush

@section('content')
<div id="top" class="mx-auto max-w-6xl px-4 py-10 sm:px-8 sm:py-12">
    <div class="suki-policy-header mb-6">
        <p class="text-xs font-semibold uppercase tracking-[.18em] text-[#1F6F5B]">SUKI policies</p>
        <h1 class="mt-2 text-3xl font-bold text-[#173F35] sm:text-4xl">{{ $title }}</h1>
        <dl class="mt-3 flex flex-wrap gap-x-6 gap-y-1 text-sm text-[#52635B]">
            @if ($effective)
                <div class="flex gap-1"><dt class="font-medium text-[#173F35]">Effective date:</dt><dd>{{ $effective }}</dd></div>
            @endif
            <div class="flex gap-1"><dt class="font-medium text-[#173F35]">Last updated:</dt><dd>{{ $lastUpdated }}</dd></div>
        </dl>
        <div class="suki-policy-links suki-no-print mt-4">
            <button type="button" onclick="window.print()" class="inline-flex items-center gap-2 rounded-lg border border-[#DCE5E0] bg-white px-3 py-1.5 text-sm font-medium text-[#173F35] hover:bg-[#F2FBF6]">
                Print this policy
            </button>
        </div>
    </div>

    <div class="mb-8 rounded-xl border border-[#B9D8CC] bg-[#F2FBF6] px-4 py-3 text-sm leading-6 text-[#173F35]" role="note">
        <strong class="font-semibold">Academic project notice.</strong>
        SUKI SHOP is an academic project. Suki Wallet balances are virtual and for demonstration only. They have no cash value and cannot be withdrawn, transferred or exchanged for money.
    </div>

    <div @class(['grid gap-8', 'lg:grid-cols-[16rem_minmax(0,1fr)]' => count($sections) > 0])>
        @if (count($sections) > 0)
            <aside class="suki-no-print lg:sticky lg:top-24 lg:self-start" aria-label="Table of contents">
                <details class="rounded-xl border border-[#DCE5E0] bg-white p-4 lg:hidden">
                    <summary class="cursor-pointer text-sm font-semibold text-[#173F35]">On this page</summary>
                    <ol class="suki-policy-links mt-3 space-y-2 text-sm">
                        @foreach ($sections as $id => $heading)
                            <li><a href="#{{ $id }}">{{ $heading }}</a></li>
                        @endforeach
                    </ol>
                </details>
                <nav class="hidden rounded-xl border border-[#DCE5E0] bg-white p-4 lg:block lg:max-h-[calc(100vh-8rem)] lg:overflow-y-auto" aria-label="Policy sections">
                    <p class="text-xs font-semibold uppercase tracking-[.14em] text-[#1F6F5B]">On this page</p>
                    <ol class="suki-policy-links mt-3 space-y-2 text-sm leading-5">
                        @foreach ($sections as $id => $heading)
                            <li><a href="#{{ $id }}" class="suki-toc-link">{{ $heading }}</a></li>
                        @endforeach
                    </ol>
                </nav>
            </aside>
        @endif

        <article class="suki-policy-card min-w-0 rounded-2xl border border-[#DCE5E0] bg-white p-6 shadow-sm sm:p-10">
            @if ($content !== null)
                <p class="mb-5 rounded-lg bg-[#F8FAF8] px-3 py-2 text-xs text-[#52635B]">Custom policy text set by SUKI SHOP administrators.</p>
                <div class="max-w-3xl whitespace-pre-line text-sm leading-7 text-[#52635B]">{{ $content }}</div>
            @else
                <div class="suki-policy max-w-3xl">
                    {!! $body !!}
                </div>
            @endif

            <div class="suki-policy-links mt-10 max-w-3xl rounded-xl border border-[#DCE5E0] bg-[#F8FAF8] p-5 text-sm leading-6 text-[#52635B]">
                <h2 class="text-base font-semibold text-[#173F35]">Questions or concerns?</h2>
                <p class="mt-1">
                    @auth
                        @if (auth()->user()->isBuyer())
                            @if (Route::has('buyer.help'))
                                Visit the <a href="{{ route('buyer.help') }}">Help page</a> for guidance on orders, deliveries and returns.
                            @endif
                            @if (Route::has('complaints.mine.index'))
                                To raise an issue about an order, open <a href="{{ route('complaints.mine.index') }}">My Complaints</a>.
                            @endif
                        @elseif (Route::has('complaints.mine.index') && collect(['seller', 'rider', 'logistics'])->contains(fn ($role) => auth()->user()->hasRole($role)))
                            To raise an issue about an order, open <a href="{{ route('complaints.mine.index') }}">My Complaints</a>.
                        @else
                            Please contact the SUKI SHOP team through your account dashboard.
                        @endif
                    @else
                        @if (Route::has('buyer.help'))
                            Signed-in Buyers can visit the <a href="{{ route('buyer.help') }}">Help page</a> and file complaints about their orders.
                        @else
                            Signed-in users can contact the SUKI SHOP team from their account.
                        @endif
                    @endauth
                </p>
            </div>
        </article>
    </div>

    <nav class="suki-policy-links suki-no-print mt-10 border-t border-[#DCE5E0] pt-6" aria-label="Related policies">
        <h2 class="text-sm font-semibold uppercase tracking-[.14em] text-[#1F6F5B]">Related policies</h2>
        <ul class="mt-3 flex flex-wrap gap-x-6 gap-y-2 text-sm">
            @foreach ($related as $relatedSlug => $relatedTitle)
                <li><a href="{{ route('policies.show', $relatedSlug) }}">{{ $relatedTitle }}</a></li>
            @endforeach
        </ul>
        <p class="mt-6 text-sm"><a href="#top">Back to top &uarr;</a></p>
    </nav>
</div>
@endsection
