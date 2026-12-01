@php($returnWindow = (int) config('returns.request_window_days', 7))
<section id="overview">
    <h2>1. Overview</h2>
    <p>If an item you bought on SUKI SHOP arrives damaged, incorrect, incomplete or not as described, you may ask the Seller for a return and refund or a refund only. Each request is reviewed and decided by the <strong>Seller</strong>. SUKI SHOP Admin monitors requests but does not approve or reject them; if you disagree with a Seller's decision, you can file a complaint (see section 10).</p>
</section>

<section id="eligibility">
    <h2>2. When you can make a request</h2>
    <ul>
        <li>Submit your request within <strong>{{ $returnWindow }} days of verified delivery</strong>, counted from the time the Rider recorded proof of delivery.</li>
        <li>The order must be Delivered or Completed, with delivery and payment recorded on the Platform. Requests currently apply to cash-on-delivery orders.</li>
        <li>Each request covers the full purchased quantity of one item. Partial returns are not available.</li>
        <li>Only one request can be made for each purchased item. Once it has been decided, it cannot be resubmitted.</li>
    </ul>
</section>

<section id="request-types">
    <h2>3. Choose the right request type</h2>
    <dl>
        <dt>Return &amp; Refund (send the item back)</dt>
        <dd>Use this when the item should go back to the Seller. If the Seller approves, a Logistics Rider collects the item, and the refund is decided after the Seller inspects it.</dd>
        <dt>Refund only (keep the item)</dt>
        <dd>Use this when returning the item is not needed. No pickup is arranged, and the Seller's approval is the refund decision.</dd>
    </dl>
</section>

<section id="how-to-request">
    <h2>4. How to submit a request</h2>
    <ol>
        <li>Open the delivered order in your account and choose to request a return or refund for the item.</li>
        <li>Select <strong>Return &amp; Refund</strong> or <strong>Refund only</strong>.</li>
        <li>Choose a reason (damaged item, incorrect item, missing parts, not as described, or other) and describe the problem clearly.</li>
        <li>Attach a photo or video if you can. Evidence is optional but strongly recommended; requests without clear evidence are more likely to be rejected.</li>
        <li>Review the item, quantity and refund amount shown, confirm, and submit.</li>
    </ol>
    <p>Your evidence is stored privately and is visible only to the people handling your request.</p>
</section>

<section id="seller-review">
    <h2>5. Seller review</h2>
    <p>The Seller is notified and reviews your request, your description and any evidence. The Seller then either:</p>
    <ul>
        <li><strong>approves</strong> the request, with a note; or</li>
        <li><strong>rejects</strong> the request, with a reason you can see on the request page.</li>
    </ul>
    <p>You can chat with the Seller while the request is open.</p>
</section>

<section id="return-and-refund">
    <h2>6. Return &amp; Refund: pickup, hub and inspection</h2>
    <ol>
        <li><strong>Return authorized.</strong> After the Seller approves, your request page shows a return reference. You can print a return waybill from the request page.</li>
        <li><strong>Pickup.</strong> The Logistics Partner assigns a Rider to collect the item from you.</li>
        <li><strong>Hub.</strong> The parcel is received at the designated return hub and sent on to the Seller.</li>
        <li><strong>Delivered to Seller.</strong> The Seller confirms receipt of the returned parcel.</li>
        <li><strong>Inspection.</strong> The Seller inspects the item and records one outcome with a note.</li>
    </ol>
    <h3>Inspection outcomes</h3>
    <ul>
        <li><strong>Restockable</strong> or <strong>Damaged</strong> &ndash; the refund is <strong>approved</strong>. A restockable item is returned to the Seller's stock.</li>
        <li><strong>Incomplete</strong>, <strong>Wrong item</strong> or <strong>Rejected under policy</strong> &ndash; the refund is <strong>rejected</strong>, and the Seller's inspection note is shown to you.</li>
    </ul>
    <h3>Packing tips</h3>
    <ul>
        <li>Return the item with all parts, accessories, manuals and freebies that came with it.</li>
        <li>Use sturdy packaging and protect fragile items.</li>
        <li>Attach or include the return waybill and keep a photo of the packed parcel.</li>
        <li>Hand the parcel only to the assigned Rider, and only for the return reference on your request.</li>
    </ul>
</section>

<section id="refund-only">
    <h2>7. Refund only</h2>
    <p>For a Refund only request, there is no pickup or inspection. When the Seller approves, the refund is recorded straight away. If the Seller rejects it, you will see the Seller's reason on the request page.</p>
</section>

<section id="refund-amount">
    <h2>8. How much is refunded</h2>
    <ul>
        <li>The refund is the amount you actually paid for the item: its price multiplied by the purchased quantity, less any voucher discounts applied to it (whether funded by the Seller or by SUKI SHOP).</li>
        <li>The refund amount is shown on the request form before you submit.</li>
        <li>The original shipping fee is not included in the item refund.</li>
        <li>You are not charged a fee for the return pickup. Return shipping is the Seller's responsibility.</li>
    </ul>
</section>

<section id="refund-method">
    <h2>9. Where your refund goes</h2>
    <ul>
        <li><strong>Suki Wallet credit:</strong> where SUKI SHOP has enabled refund credits for an eligible purchase, an approved refund may be credited to your Suki Wallet. This is a virtual academic balance with no cash value; it cannot be withdrawn, transferred or exchanged for money.</li>
        <li><strong>Cash-on-delivery refund:</strong> otherwise, the approved refund is recorded as due, and the Logistics Partner that handled your delivery records the cash refund on the Platform with a reference once it has been paid to you.</li>
        <li>SUKI SHOP does not ask for GCash, Maya, bank or other payout details. Never share these with anyone claiming to process your refund.</li>
        <li>An approved refund reduces the Seller's earnings for that order.</li>
    </ul>
</section>

<section id="disagree">
    <h2>10. If you disagree with a decision</h2>
    <p>If your request is rejected, or you believe the Seller's inspection is wrong, use <strong>File a complaint</strong> on the request page. Your complaint is reviewed by Admin, who may ask for more information. Admin does not change the return or refund decision itself, but can take action against a Seller who breaks SUKI SHOP policies, such as a warning, a recorded violation or suspension.</p>
</section>

<section id="not-eligible">
    <h2>11. When a request may be rejected or is not available</h2>
    <ul>
        <li>The request is made more than {{ $returnWindow }} days after verified delivery.</li>
        <li>The order was not delivered, was cancelled, or its delivery and payment records cannot be verified.</li>
        <li>A request already exists for the same item.</li>
        <li>The description or evidence does not support the claim, or no evidence is given where it is needed.</li>
        <li>The item was used, altered or damaged by the Buyer after delivery.</li>
        <li>The returned parcel contains a different item, or missing parts or accessories.</li>
        <li>The claim is false, or the request is part of an attempt to abuse refunds, vouchers or Suki Wallet.</li>
    </ul>
</section>
