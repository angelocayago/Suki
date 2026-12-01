@extends('layouts.app')
@section('content')
@php
    $stepBadge = 'grid h-7 w-7 shrink-0 place-items-center rounded-full bg-[#1F6F5B] text-xs font-bold text-white';
    $control = 'mt-1.5 block w-full rounded-xl border border-[#DCE5E0] bg-white px-3 py-2.5 text-sm font-normal text-[#173F35] focus:border-[#1F6F5B] focus:outline-none focus:ring-2 focus:ring-[#1F6F5B]/20';
@endphp
<div class="mx-auto max-w-5xl scroll-mt-32 space-y-6 px-4 pb-10 pt-8 sm:pt-10">
    <a class="inline-flex items-center gap-2 text-sm font-semibold text-[#1F6F5B] transition hover:text-[#173F35]" href="{{ route('buyer.my-orders') }}"><x-ui.icon name="arrow-left" />My Orders</a>
    <x-ui.page-hero eyebrow="New request" icon="rotate-ccw" title="Return / Refund" subtitle="Tell the Seller what went wrong. The Seller reviews and decides your request." />

    <x-ui.card title="Item & refund" icon="package">
        <div class="flex flex-col gap-5 sm:flex-row sm:items-center">
            <x-ui.item-thumb :path="$item->image" :name="$item->product_name" size="h-24 w-24" />
            <div class="min-w-0 flex-1">
                <h2 class="text-lg font-semibold text-[#173F35]">{{ $item->product_name }}</h2>
                <p class="mt-1 text-sm text-[#52635B]">Purchased variant: {{ $item->variant_name ?? $item->product_variant_id }} · Full quantity: {{ $item->quantity }}</p>
                <p class="mt-1 text-sm text-[#52635B]">Original merchandise: ₱{{ number_format(($item->unit_price_minor * $item->quantity)/100,2) }}</p>
            </div>
        </div>
        @if($calculation)
            <div class="suki-tint mt-5 rounded-2xl bg-gradient-to-br from-[#E8F5EF] to-[#F6F9F7] p-5 ring-1 ring-inset ring-[#1F6F5B]/15">
                <p class="text-sm text-[#33443D]">Eligible refund: <strong class="text-2xl font-bold text-[#173F35]">₱{{ number_format($calculation['buyer_refund_due_minor']/100,2) }}</strong> (original discounts applied; shipping excluded)</p>
            </div>
        @endif
    </x-ui.card>

    @if(!$available)<p role="status" class="suki-tint flex items-start gap-3 rounded-xl border border-[#B7791F]/25 bg-[#FEF6E4] px-4 py-3 text-sm text-[#7A4F0E]"><x-ui.icon name="triangle-alert" class="mt-0.5 h-5 w-5" />Return/refund submission is temporarily disabled pending schema and financial activation review. Existing requests remain available in My Returns &amp; Refunds.</p>@endif
    @if($eligibility)<p role="alert" class="suki-tint flex items-start gap-3 rounded-xl border border-[#B42318]/20 bg-[#FEECEB] px-4 py-3 text-sm text-[#B42318]"><x-ui.icon name="circle-alert" class="mt-0.5 h-5 w-5" />{{ $eligibility }}</p>@endif
    @if($errors->any())<div role="alert" class="suki-tint space-y-1 rounded-xl border border-[#B42318]/20 bg-[#FEECEB] px-4 py-3 text-sm text-[#B42318]">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif

    <form method="POST" enctype="multipart/form-data" action="{{ route('buyer.return-refunds.store',$item) }}" class="space-y-6">
        @csrf <input type="hidden" name="quantity" value="{{ $item->quantity }}">
        <p class="flex items-start gap-2 text-sm text-[#52635B]"><x-ui.icon name="info" class="mt-0.5 text-[#1F6F5B]" />The Seller will review your request. Approval records a refund due; it does not confirm payment.</p>
        <fieldset @disabled(!$available || $eligibility) class="space-y-6 disabled:opacity-70">
            <section class="rounded-2xl border border-[#DCE5E0] bg-white p-5 shadow-sm sm:p-6">
                <fieldset class="space-y-3"><legend class="mb-3 flex items-center gap-3 text-base font-semibold text-[#173F35]"><span class="{{ $stepBadge }}" aria-hidden="true">1</span>Resolution</legend>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <label class="flex cursor-pointer items-start gap-3 rounded-2xl border-2 border-[#DCE5E0] bg-white p-4 transition hover:border-[#1F6F5B]/50 has-[:checked]:border-[#1F6F5B] has-[:checked]:bg-[#F2FBF6] has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-[#1F6F5B]/30"><input type="radio" name="type" value="RETURN" required @checked(old('type','RETURN')==='RETURN') class="mt-1 h-4 w-4 accent-[#1F6F5B]"><span class="suki-tint grid h-10 w-10 shrink-0 place-items-center rounded-full bg-[#E8F5EF] text-[#1F6F5B]" aria-hidden="true"><i data-lucide="package-open" class="h-5 w-5"></i></span><span><strong class="text-[#173F35]">Return &amp; Refund (send the item back)</strong><br><span class="text-sm text-[#52635B]">If the Seller approves, Logistics picks up the item. The refund is decided when the Seller inspects it.</span></span></label>
                        <label class="flex cursor-pointer items-start gap-3 rounded-2xl border-2 border-[#DCE5E0] bg-white p-4 transition hover:border-[#1F6F5B]/50 has-[:checked]:border-[#1F6F5B] has-[:checked]:bg-[#F2FBF6] has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-[#1F6F5B]/30"><input type="radio" name="type" value="REFUND" required @checked(old('type')==='REFUND') class="mt-1 h-4 w-4 accent-[#1F6F5B]"><span class="suki-tint grid h-10 w-10 shrink-0 place-items-center rounded-full bg-[#E8F5EF] text-[#1F6F5B]" aria-hidden="true"><i data-lucide="hand-coins" class="h-5 w-5"></i></span><span><strong class="text-[#173F35]">Refund only (keep the item)</strong><br><span class="text-sm text-[#52635B]">The Seller's approval is the refund decision; no pickup is arranged.</span></span></label>
                    </div>
                </fieldset>
            </section>

            <section class="rounded-2xl border border-[#DCE5E0] bg-white p-5 shadow-sm sm:p-6">
                <h2 class="mb-3 flex items-center gap-3 text-base font-semibold text-[#173F35]"><span class="{{ $stepBadge }}" aria-hidden="true">2</span>Reason</h2>
                <label class="block text-sm font-semibold text-[#173F35]">Reason<select name="reason" required class="{{ $control }}">@foreach(['Damaged item','Incorrect item','Missing parts','Not as described','Other'] as $reason)<option @selected(old('reason')===$reason)>{{ $reason }}</option>@endforeach</select></label>
            </section>

            <section class="rounded-2xl border border-[#DCE5E0] bg-white p-5 shadow-sm sm:p-6">
                <h2 class="mb-3 flex items-center gap-3 text-base font-semibold text-[#173F35]"><span class="{{ $stepBadge }}" aria-hidden="true">3</span>Details &amp; proof</h2>
                <label class="block text-sm font-semibold text-[#173F35]">Description<textarea name="description" required maxlength="5000" rows="4" class="{{ $control }}" placeholder="Describe the problem with the item">{{ old('description') }}</textarea></label>
                <div class="mt-4 rounded-2xl border-2 border-dashed border-[#C9D8D0] bg-[#F6F9F7] p-5 text-center transition has-[:focus-visible]:border-[#1F6F5B] has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-[#1F6F5B]/30" data-proof-upload>
                    <span class="suki-tint mx-auto grid h-12 w-12 place-items-center rounded-full bg-[#E8F5EF] text-[#1F6F5B]" aria-hidden="true"><i data-lucide="cloud-upload" class="h-6 w-6"></i></span>
                    <label class="mt-3 block text-sm font-semibold text-[#173F35]" for="returnProofFile">Optional private photo or video (JPG/PNG/MP4/WebM, up to 25 MiB)<input id="returnProofFile" type="file" name="file" accept="image/jpeg,image/png,video/mp4,video/webm" class="mx-auto mt-3 block w-full max-w-sm text-sm font-normal file:mr-3 file:rounded-lg file:border-0 file:bg-[#1F6F5B] file:px-3 file:py-2 file:text-sm file:font-semibold file:text-white"></label>
                    <p id="return-proof-help" class="mt-1 text-xs text-[#6B7C74]">Clear photos of the item, label and packaging help the Seller decide faster.</p>
                    <div class="mt-3 flex flex-wrap items-center justify-center gap-2">
                        <label for="returnProofFile" data-proof-choose hidden class="inline-flex cursor-pointer items-center gap-2 rounded-xl bg-[#1F6F5B] px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-[#155244]"><i data-lucide="image-plus" aria-hidden="true" class="h-4 w-4"></i>Choose file</label>
                        <span id="return-proof-filename" data-proof-filename hidden class="max-w-full truncate rounded-lg bg-white px-3 py-1.5 text-xs font-medium text-[#33443D] ring-1 ring-inset ring-[#DCE5E0]"></span>
                        <button type="button" data-proof-remove hidden class="inline-flex items-center gap-1 rounded-lg px-2 py-1.5 text-xs font-semibold text-[#B42318] hover:bg-[#FEECEB]"><i data-lucide="x" aria-hidden="true" class="h-3.5 w-3.5"></i>Remove</button>
                    </div>
                </div>
            </section>

            <section class="rounded-2xl border border-[#DCE5E0] bg-white p-5 shadow-sm sm:p-6">
                <h2 class="mb-3 flex items-center gap-3 text-base font-semibold text-[#173F35]"><span class="{{ $stepBadge }}" aria-hidden="true">4</span>Review &amp; confirm</h2>
                @if($calculation)
                    <x-ui.money-panel label="Refund amount" :amount="'₱'.number_format($calculation['buyer_refund_due_minor']/100,2)" class="mb-4"><p>Original discounts applied; shipping excluded.</p></x-ui.money-panel>
                @endif
                <label class="flex items-start gap-3 rounded-xl border border-[#DCE5E0] p-4 text-sm text-[#33443D]"><input type="checkbox" name="confirmed" value="1" required class="mt-0.5 h-4 w-4 accent-[#1F6F5B]"> I confirm the purchased item, full quantity and refund amount above and want to submit this request.</label>
                <button class="mt-4 inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-[#173F35] px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:-translate-y-0.5 hover:bg-[#10302A] hover:shadow-md focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#173F35] disabled:pointer-events-none disabled:opacity-60 sm:w-auto"><i data-lucide="send" aria-hidden="true" class="h-4 w-4"></i>Confirm and Submit Return / Refund</button>
            </section>
        </fieldset>
    </form>
    <a class="inline-flex items-center gap-2 text-sm font-semibold text-[#1F6F5B] underline-offset-2 hover:underline" href="{{ route('buyer.return-refunds.index') }}"><x-ui.icon name="list" />My Returns &amp; Refunds</a>
</div>
<script>
(() => {
    const section = document.querySelector('[data-proof-upload]');
    if (!section) return;
    const input = section.querySelector('input[type="file"]');
    const choose = section.querySelector('[data-proof-choose]');
    const filename = section.querySelector('[data-proof-filename]');
    const remove = section.querySelector('[data-proof-remove]');
    if (!input || !choose || !filename || !remove) return;

    const refresh = () => {
        const file = input.files && input.files[0];
        filename.textContent = file ? file.name : 'No file selected';
        remove.hidden = !file;
    };
    // Enhance only after controls are available; the native input is the fallback.
    input.classList.add('sr-only', 'peer');
    input.setAttribute('aria-describedby', 'return-proof-help return-proof-filename');
    choose.hidden = false;
    filename.hidden = false;
    refresh();
    input.addEventListener('change', refresh);
    // Native cancellation preserves the selection; do not reset on picker open/cancel.
    remove.addEventListener('click', () => {
        input.value = '';
        refresh();
        input.focus();
    });
})();
</script>
@endsection
