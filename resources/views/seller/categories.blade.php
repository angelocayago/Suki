@extends('layouts.seller')
@section('title', 'Store Categories')
@section('page-title', 'Store Categories')
@section('page-subtitle', 'One store, several main categories. Each new main category is reviewed by SUKI SHOP.')
@section('content')
<div class="mx-auto max-w-5xl space-y-6">
    @if(session('success'))
        <p class="rounded-xl border border-[#BFE3D1] bg-[#EEF8F3] px-4 py-3 text-sm text-[#155A47]" role="status">{{ session('success') }}</p>
    @endif
    @if($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700" role="alert">
            @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif

    <section class="rounded-2xl border border-[#DCE5E0] bg-white p-6 shadow-sm" aria-labelledby="approved-heading">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 id="approved-heading" class="text-lg font-bold text-[#173F35]">Approved main categories</h2>
                <p class="mt-1 text-sm text-slate-500">You can list products in any subcategory of these. {{ $approved->count() }} of {{ $maxRoots }} used.</p>
            </div>
        </div>
        @if($approved->isEmpty())
            <x-ui.empty-state icon="layers" title="No category assigned yet" message="An administrator assigns your first main category when your store is approved." class="mt-5" />
        @else
            <ul class="mt-5 grid gap-3 sm:grid-cols-2">
                @foreach($approved as $category)
                    <li class="flex items-center gap-3 rounded-xl border border-[#E3EAE6] p-4">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-[#E8F5EF] text-[#1F6F5B]" aria-hidden="true"><i data-lucide="layers" class="h-5 w-5"></i></span>
                        <div class="min-w-0">
                            <p class="font-semibold text-[#173F35]">{{ $category->name }}</p>
                            <p class="text-xs text-slate-500">
                                {{ $subcategoryCounts[$category->name] ?? 0 }} subcategories
                                @if((int) $category->id === (int) $seller->category_id) · <span class="font-semibold text-[#1F6F5B]">Primary</span>@endif
                            </p>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    <section class="rounded-2xl border border-[#DCE5E0] bg-white p-6 shadow-sm" aria-labelledby="request-heading">
        <h2 id="request-heading" class="text-lg font-bold text-[#173F35]">Request another main category</h2>
        @if(! $enabled)
            <p class="mt-2 text-sm text-slate-500">Requests open once the latest database update is applied by the SUKI SHOP team.</p>
        @elseif($approved->count() >= $maxRoots)
            <p class="mt-2 text-sm text-slate-500">Your store already uses the maximum of {{ $maxRoots }} main categories.</p>
        @elseif($requestable->isEmpty())
            <p class="mt-2 text-sm text-slate-500">There are no other main categories to request right now.</p>
        @else
            <form method="POST" action="{{ route('seller.categories.store') }}" class="mt-4 grid gap-4 sm:grid-cols-[1fr_2fr_auto] sm:items-end">
                @csrf
                <label class="block text-sm">
                    <span class="mb-1 block font-semibold text-[#28352E]">Main category</span>
                    <select name="category_id" required class="w-full rounded-xl border border-[#D9DFDC] px-3 py-2.5 focus:border-[#1F6F5B] focus:ring-[#1F6F5B]">
                        <option value="">Choose…</option>
                        @foreach($requestable as $category)
                            <option value="{{ $category->id }}" @selected((int) old('category_id') === (int) $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block text-sm">
                    <span class="mb-1 block font-semibold text-[#28352E]">What will you sell? <span class="font-normal text-slate-400">(optional)</span></span>
                    <input name="note" maxlength="500" value="{{ old('note') }}" placeholder="e.g. Phone cases and chargers from our partner supplier"
                           class="w-full rounded-xl border border-[#D9DFDC] px-3 py-2.5 focus:border-[#1F6F5B] focus:ring-[#1F6F5B]">
                </label>
                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#173F35] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#1F6F5B] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#1F6F5B]">
                    <i data-lucide="send" class="h-4 w-4" aria-hidden="true"></i> Send request
                </button>
            </form>
        @endif
    </section>

    @if($history->isNotEmpty())
        <section class="rounded-2xl border border-[#DCE5E0] bg-white p-6 shadow-sm" aria-labelledby="history-heading">
            <h2 id="history-heading" class="text-lg font-bold text-[#173F35]">Request history</h2>
            <ul class="mt-4 divide-y divide-[#EEF2EF]">
                @foreach($history as $row)
                    <li class="flex flex-wrap items-start justify-between gap-3 py-3">
                        <div>
                            <p class="font-semibold text-[#173F35]">{{ $row->name }}</p>
                            <p class="text-xs text-slate-500">Requested {{ \App\Support\ManilaTime::format(\Illuminate\Support\Carbon::parse($row->requested_at)) }}</p>
                            @if($row->decision_note)<p class="mt-1 text-sm text-slate-600">{{ $row->decision_note }}</p>@endif
                        </div>
                        <x-ui.status-badge :tone="match($row->status) { 'approved' => 'success', 'rejected', 'revoked' => 'danger', default => 'warning' }" size="sm">
                            {{ ucfirst($row->status) }}
                        </x-ui.status-badge>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</div>
@endsection
