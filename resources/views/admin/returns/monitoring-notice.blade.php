{{-- Admin Return/Refund pages are read-only monitoring; disputes go through Complaints. --}}
@php($relatedComplaints = !\Illuminate\Support\Facades\Schema::hasTable('complaints') ? collect() : \App\Models\Complaint::where('order_id', $returnRefundRequest->order_id)->where(fn ($q) => $q->whereNull('seller_order_id')->orWhere('seller_order_id', $returnRefundRequest->seller_order_id))->latest('id')->get(['id', 'reference', 'status']))
<div class="mx-auto mb-4 max-w-5xl space-y-1 rounded-xl border border-[#DCE5E0] bg-[#F6F9F7] p-4 text-sm" role="note">
    <p class="font-semibold text-[#173F35]">Return/refund decisions are made by the Seller. Admin handles disputes through Complaints.</p>
    <p><a class="font-semibold text-[#1F6F5B] underline" href="{{ route('admin.complaints.index') }}">Open Complaints</a></p>
    @foreach($relatedComplaints as $complaint)
        <p>Related complaint: <a class="font-semibold text-[#1F6F5B] underline" href="{{ route('admin.complaints.show', $complaint) }}">{{ $complaint->reference }}</a> · {{ str_replace('_', ' ', $complaint->status->value) }}</p>
    @endforeach
    @unless($returnRefundRequest->isSellerReview())
        <p>This older request was created under a previous review process and is now read-only. Contact SUKI support through Complaints if you need help.</p>
    @endunless
</div>
