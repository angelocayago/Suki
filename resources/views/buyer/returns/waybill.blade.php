<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Return Waybill {{ $waybill->tracking_number }}</title>
<style>
    *{box-sizing:border-box}
    body{font:14px/1.5 Arial,Helvetica,sans-serif;margin:28px;color:#173f35;background:#f6f9f7}
    .actions{max-width:760px;margin:0 auto 18px;display:flex;gap:12px;align-items:center;flex-wrap:wrap}
    .actions button{background:#1f6f5b;color:#fff;border:0;border-radius:10px;padding:11px 20px;font:600 14px Arial,sans-serif;cursor:pointer;box-shadow:0 1px 2px rgba(23,63,53,.2)}
    .actions button:hover{background:#155244}
    .actions a{color:#1f6f5b;font-weight:600;text-decoration:none;padding:10px 4px}
    .actions a:hover{text-decoration:underline}
    .box{max-width:760px;margin:auto;border:2px solid #173f35;border-radius:12px;background:#fff;overflow:hidden}
    .head{display:flex;justify-content:space-between;align-items:flex-end;gap:16px;padding:18px 24px;border-bottom:2px solid #173f35}
    .brand{font-size:13px;font-weight:700;letter-spacing:.18em}
    h1{margin:2px 0 0;font-size:26px;letter-spacing:.04em}
    .ref{text-align:right;font-size:12px}
    .ref strong{display:block;font-size:16px}
    .body{padding:22px 24px}
    .label{display:block;font-size:10px;font-weight:700;letter-spacing:.14em;text-transform:uppercase;color:#52635b}
    .tracking-box{border:2px dashed #173f35;border-radius:8px;padding:14px 16px;margin-bottom:20px}
    .tracking{display:block;margin-top:4px;font:700 19px/1.3 "Courier New",monospace;overflow-wrap:anywhere}
    dl.meta{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin:0 0 20px}
    dl.meta div{border:1px solid #c9d8d2;border-radius:8px;padding:10px 12px}
    dl.meta dt{font-size:10px;font-weight:700;letter-spacing:.14em;text-transform:uppercase;color:#52635b}
    dl.meta dd{margin:4px 0 0;font-weight:700;overflow-wrap:anywhere}
    .addresses{display:grid;grid-template-columns:1fr 1fr;gap:16px;margin:0 0 20px}
    .address{border:1px solid #c9d8d2;border-radius:8px;padding:14px 16px;overflow-wrap:anywhere}
    .address.to{border:2px solid #173f35}
    h2{font-size:11px;letter-spacing:.14em;text-transform:uppercase;margin:0 0 8px;color:#52635b}
    .address strong{font-size:16px}
    p{margin:6px 0}
    table{width:100%;border-collapse:collapse}
    th,td{border:1px solid #c9d8d2;padding:10px 12px;text-align:left;overflow-wrap:anywhere}
    th{font-size:10px;letter-spacing:.12em;text-transform:uppercase;background:#f6f9f7;color:#52635b}
    .foot{display:flex;justify-content:space-between;gap:16px;align-items:flex-start;border-top:1px solid #c9d8d2;padding:14px 24px}
    .payer{font-weight:bold;margin:0}
    .note{font-size:12px;color:#52635b;margin:0;max-width:420px}
    button:focus-visible,a:focus-visible{outline:3px solid #1f6f5b;outline-offset:3px}
    @media(max-width:560px){body{margin:12px}.head,.foot{flex-direction:column;align-items:flex-start}.ref{text-align:left}.body{padding:16px}.addresses,dl.meta{grid-template-columns:1fr}}
    @media print{@page{size:A4;margin:12mm}body{margin:0;background:#fff;color:#000}.actions{display:none}.box{border:2px solid #000;border-radius:0;max-width:none;margin:0}.head{border-color:#000}.tracking-box,.address.to{border-color:#000}.address,dl.meta div,th,td{border-color:#777}th{background:#fff;color:#000}.label,h2,dl.meta dt,.note{color:#000}.addresses,dl.meta{grid-template-columns:repeat(2,1fr)}dl.meta{grid-template-columns:repeat(3,1fr)}table,.address,.tracking-box{break-inside:avoid}a{color:inherit}}
</style></head><body>
<nav class="actions" aria-label="Waybill actions"><button type="button" onclick="window.print()">Print Return Waybill</button><a href="{{ route('buyer.return-refunds.show',$return) }}">&larr; Back to request</a></nav>
<main class="box">
    <div class="head">
        <div><strong class="brand">SUKI SHOP</strong><h1>RETURN WAYBILL</h1></div>
        <div class="ref"><span class="label">Return Request</span><strong>RR-{{ $return->id }}</strong></div>
    </div>
    <div class="body">
        <p class="tracking-box"><span class="label">Return Tracking Number</span><br><span class="tracking">{{ $waybill->tracking_number }}</span></p>
        <dl class="meta"><div><dt>Original Order</dt><dd>{{ $return->order->order_number ?: $return->order->reference ?: '#'.$return->order_id }}</dd></div><div><dt>Return Request</dt><dd>RR-{{ $return->id }}</dd></div><div><dt>Seller approval</dt><dd>{{ \App\Support\ManilaTime::format($return->decided_at) }} PHT</dd></div>@if($hub = $return->workflow?->returnHub)<div><dt>Return hub</dt><dd>{{ $hub->name }}{{ collect([$hub->barangay,$hub->city,$hub->province])->filter()->isNotEmpty() ? ' — '.collect([$hub->barangay,$hub->city,$hub->province])->filter()->implode(', ') : '' }}</dd></div>@endif</dl>
        <div class="addresses">
            <section class="address"><h2>FROM — Buyer pickup</h2><strong>{{ $waybill->buyer_pickup['recipient_name'] }}</strong><p>{{ collect($waybill->buyer_pickup)->only(['house_number','street_address','barangay','municipality','province','postal_code'])->filter(fn($value)=>filled($value))->implode(', ') }}</p></section>
            <section class="address to"><h2>TO — Seller return</h2><strong>{{ $waybill->seller_return['store_name'] }}</strong><p>{{ collect($waybill->seller_return)->only(['line1','barangay','city','province','postal_code'])->filter(fn($value)=>filled($value))->implode(', ') }}</p></section>
        </div>
        <table><thead><tr><th>Purchased product</th><th>Purchased variant</th><th>Approved quantity</th></tr></thead><tbody><tr><td>{{ $return->item->product_name }}</td><td>{{ $return->item->variant_name ?: 'Not specified' }}</td><td>{{ $return->quantity }}</td></tr></tbody></table>
    </div>
    <div class="foot">
        <p class="payer">Shipping Fee Payer: Seller</p>
        <p class="note">Attach this waybill to the return parcel. Printing does not confirm pickup, delivery or refund payment.</p>
    </div>
</main></body></html>
