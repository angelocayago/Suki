<?php

namespace Tests\Feature;

use App\Models\{Complaint, ReturnPickupAssignment, ReturnRefundRequest, ReturnRefundWorkflow};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{DB, Http, Mail, Notification, Storage};
use Tests\Support\{IsolatedStorageTestCase, SellerReturnFixtures};

/**
 * Drives the Seller-review Return/Refund feature through the real HTTP routes as the real actors
 * (Buyer, Seller, Logistics, Rider, Admin), with the checked-in default flags (wallet credit off).
 * Disposable in-memory SQLite only.
 */
class ReturnRefundEndToEndHttpTest extends IsolatedStorageTestCase
{
    use RefreshDatabase, SellerReturnFixtures;

    protected function setUp(): void
    {
        if (getenv('DB_CONNECTION') !== 'sqlite' || getenv('DB_DATABASE') !== ':memory:' || getenv('DB_URL')) throw new \RuntimeException('Disposable SQLite required.');
        parent::setUp(); $this->assertStoragePathIsIsolated();
        Http::preventStrayRequests(); Mail::fake(); Notification::fake(); Storage::fake('local'); Storage::fake('public');
        config(['returns.backend_enabled'=>false, 'returns.admin_review_enabled'=>true, 'returns.earning_release_enabled'=>false]);
    }

    private function purchase(): array
    {
        $f = $this->withReturnLogistics((new DirectAdminReturnRefundTest('test_direct_approval_is_private_idempotent_and_records_one_wallet_adjustment_without_payment_or_restock'))->purchase(true));
        // Mirrors OrderWorkflowService pickup assignment, which stamps the provider on the Seller order.
        $f['so']->update(['logistics_provider_id'=>$f['provider']->id]);
        return $f;
    }

    private function submit(array $f, string $type): ReturnRefundRequest
    {
        $this->actingAs($f['buyer'])->get(route('buyer.return-refunds.create', $f['item']))->assertOk()
            ->assertSee('Confirm and Submit Return / Refund')->assertSee('value="'.$type.'"', false);
        $this->actingAs($f['buyer'])->post(route('buyer.return-refunds.store', $f['item']), [
            'type'=>$type, 'quantity'=>$f['item']->quantity, 'reason'=>'Damaged item', 'description'=>'Box arrived crushed.',
            'confirmed'=>1, 'file'=>UploadedFile::fake()->image('proof.png', 10, 10),
        ])->assertSessionHasNoErrors()->assertSessionHas('success', 'Return / Refund request submitted.');
        $r = ReturnRefundRequest::sole();
        $this->assertSame(['SUBMITTED', $type, ReturnRefundRequest::SELLER_REVIEW], [$r->status, $r->type, $r->workflow_mode]);
        $this->assertSame(1, $r->evidence()->count());
        $this->assertNotified($f['sellerUser']->id, 'Return/refund request');
        return $r;
    }

    private function financial(int $id): array
    {
        return [
            'accounting'=>DB::table('return_refund_accounting')->where('return_refund_request_id', $id)->count(),
            'adjustment'=>DB::table('seller_wallet_entries')->where('return_refund_request_id', $id)->where('type', 'REFUND_ADJUSTMENT')->count(),
            'funding'=>DB::table('buyer_refund_fundings')->where('return_refund_request_id', $id)->count(),
            'credit'=>DB::table('buyer_wallet_entries')->where('return_refund_request_id', $id)->where('type', 'REFUND_CREDIT')->count(),
        ];
    }

    private function state(ReturnRefundRequest $r): ?string
    {
        return ReturnRefundWorkflow::where('return_refund_request_id', $r->id)->value('logistics_state');
    }

    private function assertNotified(int $userId, string $title): void
    {
        $this->assertTrue(DB::table('notification_outbox')->where('user_id', $userId)->where('title', $title)->exists(), "Missing '$title' notification for user $userId.");
    }

    /** Seller approve → Logistics assign → Rider accept + scan → hub receipt → dispatch → Rider deliver → Seller receipt. */
    private function approveAndMoveToSeller(array $f, ReturnRefundRequest $r): string
    {
        $show = route('seller.return-refunds.show', $r);
        $this->actingAs($f['sellerUser'])->get($show)->assertOk()->assertSee('Finalize Seller decision')->assertSee('Select Decision');
        $this->actingAs($f['sellerUser'])->from($show)->patch(route('seller.return-refunds.decide', $r), ['decision'=>'APPROVED','reason'=>'Send it back for inspection.'])
            ->assertRedirect($show)->assertSessionHasNoErrors()->assertSessionHas('success');
        $r->refresh();
        $reference = ReturnRefundWorkflow::where('return_refund_request_id', $r->id)->value('return_reference');
        $this->assertSame(['RETURN_AUTHORIZED', 'FOR_PICKUP'], [$r->status, $this->state($r)]);
        $this->assertStringStartsWith('RR-', (string) $reference);
        $this->assertNotified($f['buyer']->id, 'Physical return authorized');
        $this->assertSame(['accounting'=>0,'adjustment'=>0,'funding'=>0,'credit'=>0], $this->financial($r->id));

        // Buyer: waybill + pickup label are reachable.
        $buyerShow = route('buyer.return-refunds.show', $r);
        $this->actingAs($f['buyer'])->get($buyerShow)->assertOk()->assertSee('Print Return Waybill')->assertSee('View pickup label')->assertSee($reference)->assertSee('Return in progress');
        $this->actingAs($f['buyer'])->post(route('buyer.return-refunds.waybill.store', $r))->assertRedirect(route('buyer.return-refunds.waybill.show', $r));
        $this->actingAs($f['buyer'])->get(route('buyer.return-refunds.waybill.show', $r))->assertOk()->assertSee('RET-', false)->assertSee('RETURN WAYBILL');
        $this->actingAs($f['buyer'])->get(route('return-refunds.waybill', $r))->assertOk()->assertSee($reference);

        // Logistics assigns the pickup rider from the return hub page.
        $hubPage = route('logistics.return-refunds.index');
        $this->actingAs($f['providerUser'])->get($hubPage)->assertOk()->assertSee('RR-'.$r->id)->assertSee('Assign return pickup')->assertSee('value="'.$f['returnRider']->id.'"', false);
        $this->actingAs($f['providerUser'])->from($hubPage)->post(route('logistics.return-refunds.pickup.assign', $r), ['rider_id'=>$f['returnRider']->id])
            ->assertRedirect($hubPage)->assertSessionHas('success', 'Return pickup rider assigned.');
        $assignment = ReturnPickupAssignment::where('return_refund_request_id', $r->id)->sole();
        $this->assertSame('ASSIGNED', $assignment->status);

        // Rider accepts, then a wrong reference is refused before the real pickup scan.
        $riderPage = route('rider.deliveries');
        $this->actingAs($f['returnRiderUser'])->get($riderPage)->assertOk()->assertSee('RETURN PICKUP')->assertSee($reference)->assertSee('Accept');
        $this->actingAs($f['returnRiderUser'])->from($riderPage)->patch(route('rider.return-pickups.respond', $assignment), ['decision'=>'ACCEPT'])
            ->assertRedirect($riderPage)->assertSessionHas('success', 'Return pickup assignment updated.');
        $this->assertSame('ACCEPTED', $assignment->fresh()->status);
        $this->actingAs($f['returnRiderUser'])->get($riderPage)->assertOk()->assertSee('Verify pickup');
        $this->actingAs($f['returnRiderUser'])->from($riderPage)->post(route('rider.return-refunds.pickup', $r), ['return_reference'=>'RR-WRONG'])->assertSessionHasErrors();
        $this->assertSame('FOR_PICKUP', $this->state($r));
        $this->actingAs($f['returnRiderUser'])->from($riderPage)->post(route('rider.return-refunds.pickup', $r), ['return_reference'=>$reference])
            ->assertRedirect($riderPage)->assertSessionHas('success', 'Return pickup verified.');
        $this->assertSame('PICKED_UP', $this->state($r));

        // Logistics hub receipt and dispatch.
        $this->actingAs($f['providerUser'])->get($hubPage)->assertOk()->assertSee('Receive at return hub');
        $this->actingAs($f['providerUser'])->from($hubPage)->post(route('logistics.return-refunds.hub-receipt', $r), ['hub_id'=>$f['hub']->id, 'return_reference'=>$reference])
            ->assertRedirect($hubPage)->assertSessionHasNoErrors();
        $this->assertSame('RECEIVED_AT_RETURN_HUB', $this->state($r));
        $this->actingAs($f['providerUser'])->get($hubPage)->assertOk()->assertSee('Dispatch to seller');
        $this->actingAs($f['providerUser'])->from($hubPage)->post(route('logistics.return-refunds.dispatch', $r), ['hub_id'=>$f['hub']->id])
            ->assertRedirect($hubPage)->assertSessionHasNoErrors();
        $this->assertSame('IN_TRANSIT_TO_SELLER', $this->state($r));

        // Rider delivers to the Seller.
        $this->actingAs($f['returnRiderUser'])->get($riderPage)->assertOk()->assertSee('Deliver to seller');
        $this->actingAs($f['returnRiderUser'])->from($riderPage)->post(route('rider.return-refunds.deliver', $r))
            ->assertRedirect($riderPage)->assertSessionHas('success', 'Return delivered to seller.');
        $this->assertSame('DELIVERED_TO_SELLER', $this->state($r));

        // Seller confirms receipt; the inspection form becomes available.
        $this->actingAs($f['sellerUser'])->get($show)->assertOk()->assertSee('Confirm physical receipt');
        $this->actingAs($f['sellerUser'])->from($show)->post(route('seller.return-refunds.physical-receipt', $r))
            ->assertRedirect($show)->assertSessionHas('success', 'Returned item received.');
        $this->assertSame('RECEIVED_BY_SELLER', $this->state($r));
        $this->actingAs($f['sellerUser'])->get($show)->assertOk()->assertSee('Record inspection and decide refund');
        $this->assertSame(['accounting'=>0,'adjustment'=>0,'funding'=>0,'credit'=>0], $this->financial($r->id));
        return $reference;
    }

    public function test_return_approve_path_runs_through_every_role_and_records_the_cod_refund(): void
    {
        $f = $this->purchase(); $stock = (int) $f['variant']->fresh()->stock;
        $r = $this->submit($f, 'RETURN');
        $this->actingAs($f['admin'])->get(route('admin.return-refunds.show', $r))->assertOk()->assertSee('Admin monitoring is read-only')->assertDontSee('Finalize Seller decision');

        $this->approveAndMoveToSeller($f, $r);

        $show = route('seller.return-refunds.show', $r);
        $this->actingAs($f['sellerUser'])->from($show)->post(route('seller.return-refunds.inspection', $r), ['outcome'=>'RESTOCKABLE','note'=>'Complete and resellable.'])
            ->assertRedirect($show)->assertSessionHasNoErrors()->assertSessionHas('success');
        $r->refresh();
        $this->assertSame(['ADMIN_APPROVED', 'INSPECTED'], [$r->status, $this->state($r)]);
        $this->assertSame($stock + (int) $f['item']->quantity, (int) $f['variant']->fresh()->stock, 'RESTOCKABLE returns the item to stock once.');
        $this->assertSame(['accounting'=>1,'adjustment'=>1,'funding'=>1,'credit'=>0], $this->financial($r->id), 'Wallet credit is off by default.');
        $this->assertLessThan(0, (int) DB::table('seller_wallet_entries')->where('return_refund_request_id', $r->id)->value('amount_minor'));
        $this->assertNotified($f['buyer']->id, 'Return/refund decision');

        $this->actingAs($f['buyer'])->get(route('buyer.return-refunds.show', $r))->assertOk()->assertSee('Approved by Seller')->assertSee('data-progress-variant="full"', false)->assertDontSee('File a complaint');
        $this->actingAs($f['admin'])->get(route('admin.return-refunds.show', $r))->assertOk()->assertSee('Approved by Seller');

        // Logistics records the offline COD refund.
        $codPage = route('logistics.cod-remittances');
        $this->actingAs($f['providerUser'])->get($codPage)->assertOk()->assertSee('Approved COD refunds')->assertSee('RR-'.$r->id);
        $this->actingAs($f['providerUser'])->from($codPage)->post(route('logistics.cod-refunds.paid', $r), ['reference'=>'OR-1001','note'=>'Cash handed to Buyer at hub.'])
            ->assertRedirect($codPage)->assertSessionHas('success', 'Offline COD refund payment recorded.');
        $this->assertSame('PAID', DB::table('return_refund_accounting')->where('return_refund_request_id', $r->id)->value('refund_status'));
        $this->assertSame(1, $r->events()->where('action', 'COD_REFUND_PAID')->count());
        $this->assertSame((int) $f['variant']->fresh()->stock, $stock + (int) $f['item']->quantity);
    }

    public function test_return_reject_at_inspection_changes_no_money_or_stock_and_offers_a_complaint(): void
    {
        $f = $this->purchase(); $stock = (int) $f['variant']->fresh()->stock;
        $r = $this->submit($f, 'RETURN');
        $this->approveAndMoveToSeller($f, $r);

        $show = route('seller.return-refunds.show', $r);
        $this->actingAs($f['sellerUser'])->from($show)->post(route('seller.return-refunds.inspection', $r), ['outcome'=>'WRONG_ITEM','note'=>'A different product was returned.'])
            ->assertRedirect($show)->assertSessionHasNoErrors();
        $r->refresh();
        $this->assertSame(['ADMIN_REJECTED', 'INSPECTED'], [$r->status, $this->state($r)]);
        $this->assertSame($stock, (int) $f['variant']->fresh()->stock);
        $this->assertSame(['accounting'=>0,'adjustment'=>0,'funding'=>0,'credit'=>0], $this->financial($r->id));
        $this->assertNotified($f['buyer']->id, 'Return/refund decision');

        $this->actingAs($f['buyer'])->get(route('buyer.return-refunds.show', $r))->assertOk()
            ->assertSee('Rejected by Seller')->assertSee('A different product was returned.')->assertSee('File a complaint')->assertSee('category=WRONG_ITEM', false);
        $this->actingAs($f['providerUser'])->get(route('logistics.cod-remittances'))->assertOk()->assertDontSee('RR-'.$r->id);
        $this->actingAs($f['providerUser'])->post(route('logistics.cod-refunds.paid', $r), ['reference'=>'X','note'=>'Y'])->assertSessionHasErrors();
    }

    public function test_refund_only_approval_records_the_obligation_without_pickup(): void
    {
        $f = $this->purchase();
        $r = $this->submit($f, 'REFUND');
        $show = route('seller.return-refunds.show', $r);
        $this->actingAs($f['sellerUser'])->from($show)->patch(route('seller.return-refunds.decide', $r), ['decision'=>'APPROVED','reason'=>'Refund approved without return.'])
            ->assertRedirect($show)->assertSessionHas('success');
        $r->refresh();
        $this->assertSame('ADMIN_APPROVED', $r->status);
        $this->assertDatabaseCount('return_refund_workflows', 0);
        $this->assertSame(['accounting'=>1,'adjustment'=>1,'funding'=>1,'credit'=>0], $this->financial($r->id));
        $this->assertNotified($f['buyer']->id, 'Return/refund decision');
        $this->actingAs($f['buyer'])->get(route('buyer.return-refunds.show', $r))->assertOk()->assertSee('Approved by Seller')->assertSee('Refund only')
            ->assertSee('data-progress-variant="compact"', false)->assertDontSee('Print Return Waybill')->assertDontSee('View pickup label');
        $this->actingAs($f['providerUser'])->get(route('logistics.return-refunds.index'))->assertOk()->assertDontSee('RR-'.$r->id);
        $this->actingAs($f['providerUser'])->get(route('logistics.cod-remittances'))->assertOk()->assertSee('RR-'.$r->id);
    }

    public function test_refund_only_rejection_leads_to_a_prefilled_complaint_and_then_view_complaint(): void
    {
        $f = $this->purchase();
        $r = $this->submit($f, 'REFUND');
        $this->actingAs($f['sellerUser'])->patch(route('seller.return-refunds.decide', $r), ['decision'=>'REJECTED','reason'=>'Photos do not show damage.'])->assertSessionHasNoErrors();
        $r->refresh();
        $this->assertSame('ADMIN_REJECTED', $r->status);
        $this->assertSame(['accounting'=>0,'adjustment'=>0,'funding'=>0,'credit'=>0], $this->financial($r->id));

        $buyerShow = route('buyer.return-refunds.show', $r);
        $link = route('buyer.complaints.create', ['order'=>$f['order']->order_number,'seller_order_id'=>$f['so']->id,'product_id'=>$f['item']->product_id,'category'=>'SELLER_CONDUCT']);
        $this->actingAs($f['buyer'])->get($buyerShow)->assertOk()->assertSee('Rejected by Seller')->assertSee('Photos do not show damage.')->assertSee('File a complaint')->assertSee(e($link), false);
        $this->actingAs($f['buyer'])->get($link)->assertOk()->assertSee('value="SELLER_CONDUCT" selected', false)->assertSee('value="'.$f['so']->id.'" selected', false);
        $this->actingAs($f['buyer'])->post(route('buyer.complaints.store', $f['order']->order_number), [
            'category'=>'SELLER_CONDUCT','seller_order_id'=>$f['so']->id,'product_id'=>$f['item']->product_id,'subject'=>'Refund rejected','description'=>'The item was damaged on arrival.',
        ])->assertSessionHasNoErrors()->assertRedirect(route('complaints.mine.show', Complaint::sole()));

        $this->actingAs($f['buyer'])->get($buyerShow)->assertOk()->assertSee('View complaint')->assertSee(route('complaints.mine.show', Complaint::sole()), false)->assertDontSee('File a complaint');
        $this->actingAs($f['admin'])->get(route('admin.return-refunds.show', $r))->assertOk()->assertSee('Rejected by Seller');
    }

    public function test_seller_rejection_at_review_never_reaches_logistics(): void
    {
        $f = $this->purchase();
        $r = $this->submit($f, 'RETURN');
        $this->actingAs($f['sellerUser'])->patch(route('seller.return-refunds.decide', $r), ['decision'=>'REJECTED','reason'=>'Outside the return policy.'])->assertSessionHasNoErrors();
        $this->assertSame('ADMIN_REJECTED', $r->fresh()->status);
        $this->assertNull($this->state($r));
        $this->actingAs($f['providerUser'])->get(route('logistics.return-refunds.index'))->assertOk()->assertDontSee('RR-'.$r->id);
        $this->actingAs($f['providerUser'])->post(route('logistics.return-refunds.pickup.assign', $r), ['rider_id'=>$f['returnRider']->id])->assertSessionHasErrors();
        $this->assertDatabaseCount('return_pickup_assignments', 0);
        $this->actingAs($f['buyer'])->get(route('buyer.return-refunds.show', $r))->assertOk()->assertSee('data-progress-variant="compact"', false)->assertSee('File a complaint');
    }

    public function test_requests_after_the_configured_window_are_refused(): void
    {
        $g = $this->purchase();
        $g['shipment']->update(['proof_delivered_at'=>now()->subDays((int) config('returns.request_window_days') + 1)]);
        $this->actingAs($g['buyer'])->post(route('buyer.return-refunds.store', $g['item']), ['type'=>'RETURN','quantity'=>$g['item']->quantity,'reason'=>'Damaged item','description'=>'Late.','confirmed'=>1])
            ->assertSessionHasErrors();
        $this->assertSame(0, ReturnRefundRequest::where('order_item_id', $g['item']->id)->count());
    }
}
