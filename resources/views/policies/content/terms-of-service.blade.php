@php($returnWindow = (int) config('returns.request_window_days', 7))
<section id="about">
    <h2>1. About SUKI SHOP and acceptance of these terms</h2>
    <p>SUKI SHOP is an online marketplace that connects Buyers with independent Sellers in the Philippines, with deliveries handled by Logistics Partners and their Riders. These Terms of Service ("Terms") set out the rules for using the SUKI SHOP website and related services (together, the "Platform").</p>
    <p>By creating an account, ticking the agreement box during registration, or otherwise using the Platform, you confirm that you have read and agree to these Terms, the <a href="{{ route('policies.show', 'privacy-policy') }}">Privacy Policy</a>, the <a href="{{ route('policies.show', 'shipping-policy') }}">Shipping Policy</a> and the <a href="{{ route('policies.show', 'returns-refund-policy') }}">Returns &amp; Refund Policy</a>. If you do not agree, please do not use the Platform.</p>
    <p><strong>Academic project.</strong> SUKI SHOP is developed as an academic project. Some features are demonstrations and may be limited, switched off or reset. Suki Wallet balances are virtual and have no cash value.</p>
</section>

<section id="definitions">
    <h2>2. Definitions</h2>
    <dl>
        <dt>Platform</dt>
        <dd>The SUKI SHOP website, accounts, tools and related services.</dd>
        <dt>Buyer</dt>
        <dd>A registered user who browses, orders and receives products.</dd>
        <dt>Seller</dt>
        <dd>A user whose seller application has been approved and who lists and sells products on the Platform.</dd>
        <dt>Rider</dt>
        <dd>A verified delivery rider working under a Logistics Partner who picks up and delivers parcels.</dd>
        <dt>Logistics Partner</dt>
        <dd>An approved delivery provider that operates hubs, assigns Riders and manages shipments, cash-on-delivery collections and return pickups.</dd>
        <dt>Admin</dt>
        <dd>SUKI SHOP personnel who review applications, moderate listings, monitor activity and handle complaints.</dd>
        <dt>Order</dt>
        <dd>A purchase placed by a Buyer. An Order that includes products from several Sellers is split into one shipment per Seller.</dd>
        <dt>Suki Wallet</dt>
        <dd>A virtual, demonstration-only balance shown in a Buyer's account. It is not money, not an e-wallet and not a deposit.</dd>
        <dt>Voucher</dt>
        <dd>A discount code issued by SUKI SHOP or by a Seller that can be applied at checkout subject to its conditions.</dd>
    </dl>
</section>

<section id="accounts">
    <h2>3. Eligibility and accounts</h2>
    <ul>
        <li>You must be at least 18 years old, or use the Platform with the consent and supervision of a parent or legal guardian. Seller accounts are only available to applicants who are at least 18.</li>
        <li>Each account must belong to one real person or business. Do not share your account or create accounts on behalf of others without authority.</li>
        <li>Provide accurate, current and complete information, and update it when it changes.</li>
        <li>Keep your password confidential. You are responsible for activity under your account. Tell us through the Help page if you believe your account has been misused.</li>
        <li>We may ask you to verify your email address and mobile number with a one-time code (OTP). You may also be able to sign in with a Google account where that option is shown.</li>
        <li>Seller, Rider and Logistics Partner accounts are reviewed before activation and may require supporting documents.</li>
        <li>We may restrict, suspend or close accounts that break these Terms, provide false information, or put other users at risk.</li>
    </ul>
</section>

<section id="responsibilities">
    <h2>4. Responsibilities by role</h2>
    <h3>Buyers</h3>
    <ul>
        <li>Give a complete and correct delivery address and a reachable mobile number.</li>
        <li>Be available to receive deliveries and, for cash on delivery, prepare the amount due.</li>
        <li>Check parcels on receipt and confirm receipt in your orders once you are satisfied.</li>
        <li>Submit return or refund requests honestly and within the allowed period.</li>
    </ul>
    <h3>Sellers</h3>
    <ul>
        <li>Sell only after your application is approved, and keep your business details and documents current.</li>
        <li>List products accurately, including photos, descriptions, variants, prices and stock levels, and keep stock up to date.</li>
        <li>Confirm, prepare and hand over orders for pickup promptly.</li>
        <li>Maintain a valid return address and respond to return and refund requests on time. Sellers review and decide return and refund requests under the <a href="{{ route('policies.show', 'returns-refund-policy') }}">Returns &amp; Refund Policy</a>.</li>
        <li>Accept that SUKI SHOP deducts a commission from each sale. The default commission rate is 10% of the item price; Admin may set a different rate for a Seller or product, and the applicable rate is recorded on each order.</li>
    </ul>
    <h3>Riders and Logistics Partners</h3>
    <ul>
        <li>Pick up, transport and deliver parcels with care, and update shipment statuses truthfully.</li>
        <li>Take a proof-of-delivery photo when a parcel is handed over.</li>
        <li>Collect the exact cash-on-delivery amount, record the collection, and remit collections through the Platform's remittance process.</li>
        <li>Handle return pickups and record refunds where the Returns &amp; Refund Policy assigns that step to the Logistics Partner.</li>
    </ul>
</section>

<section id="orders">
    <h2>5. Listings, prices and orders</h2>
    <ul>
        <li>Sellers are responsible for their listings. SUKI SHOP does not manufacture or own the products sold on the Platform, but Admin may review and remove listings.</li>
        <li>Prices are shown in Philippine pesos (PHP). If a listing contains an obvious pricing or description error, please contact the Seller through chat or file a complaint. Admin may correct the situation by moderating or removing the listing.</li>
        <li>An Order is placed when you complete checkout and receive an order number. Each Seller then confirms and prepares its part of the Order.</li>
        <li>You may cancel an Order from your orders page while it is still in the "Placed" stage and before any processing has started. After a Seller confirms or prepares it, cancellation is no longer available from your account.</li>
    </ul>
</section>

<section id="payments">
    <h2>6. Payments, Suki Wallet and vouchers</h2>
    <h3>Cash on delivery</h3>
    <p>Cash on delivery (COD) is the standard payment method. You pay the Rider the amount shown at checkout when the parcel arrives.</p>
    <h3>Suki Wallet</h3>
    <ul>
        <li>Suki Wallet is a virtual academic balance used to demonstrate refund credits. It has no cash value.</li>
        <li>It cannot be withdrawn, cashed out, transferred to another user or exchanged for money, goods outside the Platform or any other value.</li>
        <li>Paying with Suki Wallet at checkout is only available when SUKI SHOP turns that option on; if it is not shown at checkout, it is not available.</li>
        <li>We may correct, reverse or reset wallet entries that result from errors, misuse or the end of a demonstration.</li>
    </ul>
    <h3>Vouchers and discounts</h3>
    <ul>
        <li>Vouchers may have a minimum spend, an expiry date, a usage limit, or apply only to a specific Seller's products.</li>
        <li>Unless stated otherwise, a voucher is used up once its discount is applied to an Order.</li>
        <li>Vouchers have no cash value, cannot be exchanged for cash and cannot be sold or transferred.</li>
        <li>If an item is refunded, the refund reflects the price you actually paid after voucher discounts.</li>
    </ul>
</section>

<section id="shipping">
    <h2>7. Shipping and delivery</h2>
    <p>Orders are delivered within the Philippines by Logistics Partners and their Riders. A shipping fee is shown at checkout for each Seller shipment. You can follow each shipment's status in your orders. Full details are in the <a href="{{ route('policies.show', 'shipping-policy') }}">Shipping Policy</a>.</p>
</section>

<section id="returns">
    <h2>8. Returns and refunds</h2>
    <p>You may request a "Return &amp; Refund" or a "Refund only" for an eligible delivered item within {{ $returnWindow }} days of verified delivery. The Seller reviews and decides each request. Full details are in the <a href="{{ route('policies.show', 'returns-refund-policy') }}">Returns &amp; Refund Policy</a>.</p>
</section>

<section id="seller-earnings">
    <h2>9. Seller earnings and payouts</h2>
    <ul>
        <li>A Seller's earning for an order is the item price less the applicable commission and any Seller-funded voucher discount.</li>
        <li>Earnings are shown as <strong>held</strong> until the order is completed and is not affected by an open return, refund or complaint. Only then may they become <strong>available</strong>.</li>
        <li>An approved refund reduces the Seller's earnings for that order.</li>
        <li>Cash collected on delivery is remitted by Riders to their Logistics Partner and recorded on the Platform. In this academic version, Sellers cannot request withdrawals from the Platform; any settlement is recorded offline by the Logistics Partner.</li>
    </ul>
</section>

<section id="user-content">
    <h2>10. Reviews, chat and user content</h2>
    <ul>
        <li>You may post reviews, send chat messages and upload photos, videos or documents where the Platform allows it.</li>
        <li>Your content must be honest and relevant. Do not post content that is false, misleading, abusive, hateful, sexually explicit, defamatory, illegal, or that shares someone else's personal information.</li>
        <li>You keep ownership of your content, but you allow SUKI SHOP to store, display and use it on the Platform for operating the marketplace, resolving disputes and keeping users safe.</li>
        <li>We may hide or remove content that breaks these Terms.</li>
    </ul>
</section>

<section id="prohibited">
    <h2>11. Prohibited items and conduct</h2>
    <p>You must not use the Platform to:</p>
    <ul>
        <li>sell counterfeit, stolen, illegal, dangerous or regulated items, or items that infringe someone else's rights;</li>
        <li>commit fraud, place fake orders, submit false return or refund claims, or misuse evidence;</li>
        <li>pressure other users to pay or transact outside the Platform;</li>
        <li>harass, threaten or discriminate against any Buyer, Seller, Rider, Logistics Partner or Admin;</li>
        <li>abuse vouchers or Suki Wallet, or exploit errors in prices, discounts or balances;</li>
        <li>create multiple accounts to abuse promotions, avoid restrictions or manipulate reviews;</li>
        <li>interfere with the Platform's security or normal operation, or access data you are not permitted to see.</li>
    </ul>
</section>

<section id="complaints">
    <h2>12. Complaints and disputes</h2>
    <ul>
        <li>Please try to resolve order issues with the other party first, for example through chat.</li>
        <li>If that does not work, signed-in users can file a complaint through the Complaints section, with supporting evidence.</li>
        <li>Admin reviews complaints and may ask both sides for information. Depending on the outcome, Admin may issue warnings, record violations against a Seller, or restrict or suspend an account.</li>
        <li>Admin does not approve or reject return or refund requests directly; those decisions belong to the Seller, but a Buyer who disagrees may file a complaint.</li>
    </ul>
</section>

<section id="termination">
    <h2>13. Suspension and termination</h2>
    <p>We may suspend or close an account, remove listings, or limit features if a user breaks these Terms, creates risk for others, or if required by law. Where reasonable, we will explain the reason. You may stop using the Platform at any time. Records of completed orders, refunds and complaints may be kept after an account closes, as described in the Privacy Policy.</p>
</section>

<section id="intellectual-property">
    <h2>14. Intellectual property</h2>
    <p>The SUKI SHOP name, logo, design and software belong to the SUKI SHOP project team. Sellers must own or have permission to use the photos, brand names and descriptions in their listings. Do not copy, scrape or reuse Platform content except as the Platform allows.</p>
</section>

<section id="liability">
    <h2>15. Disclaimers and limitation of liability</h2>
    <ul>
        <li>The Platform is provided "as is" as an academic project. We try to keep it accurate and available, but we do not guarantee that it will always be error-free or uninterrupted.</li>
        <li>Sellers are responsible for their products and listings. Riders and Logistics Partners are responsible for handling parcels in their care.</li>
        <li>To the extent allowed by law, SUKI SHOP is not liable for indirect or consequential losses arising from use of the Platform. Nothing in these Terms limits rights that cannot be limited under Philippine law, including consumer protection rights.</li>
    </ul>
</section>

<section id="changes">
    <h2>16. Changes to these terms</h2>
    <p>We may update these Terms to reflect changes to the Platform or the law. The "Last updated" date at the top of this page shows the latest version. Continuing to use the Platform after an update means you accept the revised Terms.</p>
</section>

<section id="governing-law">
    <h2>17. Governing law</h2>
    <p>These Terms are governed by the laws of the Republic of the Philippines.</p>
</section>

<section id="contact">
    <h2>18. Contact and help</h2>
    <p>For questions about these Terms, use the Help page or, for an issue with a specific order, the Complaints section of your account.</p>
</section>
