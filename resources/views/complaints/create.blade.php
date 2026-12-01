<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submit Complaint - SUKI</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-[#F6F9F7] text-gray-800">
@php
    $action = $contextType === 'buyer'
        ? route('buyer.complaints.store', $order)
        : route($contextType.'.complaints.store', $sellerOrder);
@endphp
<main class="mx-auto max-w-3xl space-y-6 px-4 py-8 sm:px-6">
    <a href="{{ route('complaints.mine.index') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-[#1F6F5B] hover:text-[#173F35] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#1F6F5B]">&larr; My complaints</a>
    <x-ui.page-hero eyebrow="Support" title="Submit a complaint" :lucide="false">
        <x-slot:meta><span>Order {{ $order->order_number }}@if($sellerOrder) &middot; Seller order #{{ $sellerOrder->id }}@endif</span></x-slot:meta>
    </x-ui.page-hero>
    <div class="rounded-2xl border border-[#DCE5E0] bg-white p-6 shadow-sm">
        <p class="flex items-start gap-3 text-sm text-gray-600"><span aria-hidden="true" class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-[#E8F5EF] text-sm font-bold text-[#1F6F5B]">i</span>Describe what happened. SUKI Admin reviews every complaint and may contact you or the other party for more details.</p>

        @if($errors->any())<div class="mt-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">{{ $errors->first() }}</div>@endif

        <form method="POST" action="{{ $action }}" class="mt-6 space-y-5">
            @csrf
            <div><label class="text-sm font-semibold text-gray-700">Category</label><select name="category" required class="mt-2 w-full rounded-xl border border-[#DCE5E0] bg-white px-3 py-2.5 text-sm focus:border-[#1F6F5B] focus:outline-none focus:ring-2 focus:ring-[#1F6F5B]/20"><option value="">Select category</option>@foreach(\App\Enums\ComplaintCategory::cases() as $category)<option value="{{ $category->value }}" @selected(old('category', $prefill['category'] ?? null) === $category->value)>{{ str(strtolower($category->value))->replace('_', ' ')->headline() }}</option>@endforeach</select></div>

            @if($contextType === 'buyer')
                <div><label class="text-sm font-semibold text-gray-700">Affected seller order <span class="font-normal text-gray-500">(required for seller or product-specific complaints)</span></label><select name="seller_order_id" class="mt-2 w-full rounded-xl border border-[#DCE5E0] bg-white px-3 py-2.5 text-sm focus:border-[#1F6F5B] focus:outline-none focus:ring-2 focus:ring-[#1F6F5B]/20"><option value="">General order complaint</option>@foreach($sellerOrders as $option)<option value="{{ $option->id }}" @selected((string) old('seller_order_id', $prefill['seller_order_id'] ?? '') === (string) $option->id)>#{{ $option->id }} &mdash; {{ $option->seller->name }}</option>@endforeach</select></div>
                <div><label class="text-sm font-semibold text-gray-700">Affected product <span class="font-normal text-gray-500">(optional)</span></label><select name="product_id" class="mt-2 w-full rounded-xl border border-[#DCE5E0] bg-white px-3 py-2.5 text-sm focus:border-[#1F6F5B] focus:outline-none focus:ring-2 focus:ring-[#1F6F5B]/20"><option value="">No specific product</option>@foreach($sellerOrders as $option)@foreach($option->items->pluck('product')->filter()->unique('id') as $product)<option value="{{ $product->id }}" @selected((string) old('product_id', $prefill['product_id'] ?? '') === (string) $product->id)>{{ $option->seller->name }} &mdash; {{ $product->name }}</option>@endforeach @endforeach</select></div>
            @elseif($products->isNotEmpty())
                <div><label class="text-sm font-semibold text-gray-700">Affected product <span class="font-normal text-gray-500">(optional)</span></label><select name="product_id" class="mt-2 w-full rounded-xl border border-[#DCE5E0] bg-white px-3 py-2.5 text-sm focus:border-[#1F6F5B] focus:outline-none focus:ring-2 focus:ring-[#1F6F5B]/20"><option value="">No specific product</option>@foreach($products as $product)<option value="{{ $product->id }}" @selected((string) old('product_id', $prefill['product_id'] ?? '') === (string) $product->id)>{{ $product->name }}</option>@endforeach</select></div>
            @endif

            <div><label class="text-sm font-semibold text-gray-700">Subject</label><input name="subject" value="{{ old('subject') }}" required maxlength="200" class="mt-2 w-full rounded-xl border border-[#DCE5E0] bg-white px-3 py-2.5 text-sm focus:border-[#1F6F5B] focus:outline-none focus:ring-2 focus:ring-[#1F6F5B]/20"></div>
            <div><label class="text-sm font-semibold text-gray-700">Description</label><textarea name="description" required maxlength="10000" rows="6" class="mt-2 w-full rounded-xl border border-[#DCE5E0] bg-white p-3 text-sm focus:border-[#1F6F5B] focus:outline-none focus:ring-2 focus:ring-[#1F6F5B]/20">{{ old('description') }}</textarea></div>
            <p class="rounded-xl bg-[#F6F9F7] p-4 text-xs text-gray-600">Submitting a complaint records a review case only. It does not change order, payment, shipment, or inventory status.</p>
            <button class="inline-flex w-full items-center justify-center rounded-xl bg-[#173F35] px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:-translate-y-0.5 hover:bg-[#10302A] hover:shadow-md focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#173F35] sm:w-auto">Submit complaint</button>
        </form>
    </div>
</main>
</body>
</html>
