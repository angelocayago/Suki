<?php

namespace Tests\Feature;

use App\Models\{BuyerRefundFunding, ReturnRefundRequest, ReturnRefundWorkflow, User};
use App\Services\{BuyerWalletService, ReturnRefundService, ReturnWaybillService};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{DB, Http, Mail, Notification, Storage};
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\{IsolatedStorageTestCase, SellerReturnFixtures};

/** SELLER_REVIEW: Refund only is decided at Seller approval; Return & Refund at Seller inspection. */
class SellerReturnRefundFlowTest extends IsolatedStorageTestCase
{
    use RefreshDatabase, SellerReturnFixtures;

    protected function setUp(): void
    {
        if (getenv('DB_CONNECTION') !== 'sqlite' || getenv('DB_DATABASE') !== ':memory:' || getenv('DB_URL')) throw new \RuntimeException('Disposable SQLite required.');
        parent::setUp(); $this->assertStoragePathIsIsolated();
        Http::preventStrayRequests(); Mail::fake(); Notification::fake(); Storage::fake('local'); Storage::fake('public');
        config(['returns.backend_enabled'=>false,'returns.admin_review_enabled'=>true,'returns.earning_release_enabled'=>false,
            'simulation_settlement.enabled'=>true,'simulation_settlement.max_scenario_minor'=>100000,
            'academic_wallet.seller_approval_credit_enabled'=>true,'suki_wallet.enabled'=>true,'suki_wallet.refund_credit_enabled'=>true,'suki_wallet.checkout_enabled'=>false]);
    }

    /** Historical, non-enrolled verified COD purchase. */
    private function purchase(bool $discounted = false): array
    {
        return $this->withReturnLogistics((new DirectAdminReturnRefundTest('test_direct_approval_is_private_idempotent_and_records_one_wallet_adjustment_without_payment_or_restock'))->purchase($discounted));
    }

    /** Issued academic simulation scenario (enrolled purchase). */
    private function enrolled(): array
    {
        return $this->withReturnLogistics((new SimulationSettlementTest('test_exact_discounted_source_is_conserved_and_reverse_shipping_is_explicitly_no_charge'))->fixture(true));
    }

    private function submit(array $f, string $type): ReturnRefundRequest
    {
        $this->actingAs($f['buyer'])->postJson(route('buyer.return-refunds.store', $f['item']), ['type'=>$type,'quantity'=>2,'reason'=>'Damaged item','description'=>'Synthetic damaged purchase.','confirmed'=>1])->assertCreated();
        return ReturnRefundRequest::sole();
    }

    private function authorizeAndDeliver(array $f, ReturnRefundRequest $r): ReturnRefundRequest
    {
        $this->actingAs($f['sellerUser'])->patchJson(route('seller.return-refunds.decide', $r), ['decision'=>'APPROVED','reason'=>'Return accepted for inspection.'])->assertOk()->assertJsonPath('status', 'RETURN_AUTHORIZED');
        $this->moveReturnToSeller($f, $r);
        $this->assertSame('RECEIVED_BY_SELLER', ReturnRefundWorkflow::where('return_refund_request_id', $r->id)->value('logistics_state'));
        return $r->fresh();
    }

    private function inspect(array $f, ReturnRefundRequest $r, string $outcome)
    {
        return $this->actingAs($f['sellerUser'])->postJson(route('seller.return-refunds.inspection', $r), ['outcome'=>$outcome,'note'=>'Inspected: '.$outcome]);
    }

    private function financialCounts(int $requestId): array
    {
        return ['accounting'=>DB::table('return_refund_accounting')->where('return_refund_request_id', $requestId)->count(),
            'adjustment'=>DB::table('seller_wallet_entries')->where('return_refund_request_id', $requestId)->where('type', 'REFUND_ADJUSTMENT')->count(),
            'funding'=>DB::table('buyer_refund_fundings')->where('return_refund_request_id', $requestId)->count(),
            'credit'=>DB::table('buyer_wallet_entries')->where('return_refund_request_id', $requestId)->where('type', 'REFUND_CREDIT')->count()];
    }

    private function stock(array $f): int { return (int) $f['variant']->fresh()->stock; }

    // a. Refund only (historical COD purchase): approval is the refund decision.
    public function test_refund_only_seller_approval_records_one_obligation_and_replay_creates_nothing(): void
    {
        $f = $this->purchase(true); $r = $this->submit($f, 'REFUND');
        $this->assertDatabaseCount('return_refund_workflows', 0);
        $this->actingAs($f['sellerUser'])->patchJson(route('seller.return-refunds.decide', $r), ['decision'=>'APPROVED','reason'=>'Refund approved.'])->assertOk()->assertJsonPath('status', 'ADMIN_APPROVED');
        $r->refresh();
        $this->assertSame('APPROVE', $r->seller_recommendation); $this->assertSame($f['sellerUser']->id, (int) $r->reviewed_by); $this->assertNotNull($r->decided_at);
        $this->assertSame(['SUBMITTED','SELLER_APPROVED'], $r->events()->orderBy('id')->pluck('action')->all());
        $this->assertSame(['accounting'=>1,'adjustment'=>1,'funding'=>1,'credit'=>0], $this->financialCounts($r->id));
        $this->assertSame(BuyerRefundFunding::AWAITING, BuyerRefundFunding::findOrFail($r->id)->status);
        $this->actingAs($f['sellerUser'])->patch(route('seller.return-refunds.decide', $r), ['decision'=>'APPROVED','reason'=>'Replay'])->assertSessionHas('success', 'Refund approved.');
        $this->actingAs($f['sellerUser'])->patchJson(route('seller.return-refunds.decide', $r), ['decision'=>'REJECTED','reason'=>'Conflict'])->assertUnprocessable();
        $this->assertSame(['accounting'=>1,'adjustment'=>1,'funding'=>1,'credit'=>0], $this->financialCounts($r->id));
        $this->assertFalse(app(ReturnWaybillService::class)->canPrint($r->fresh()));
    }

    // a. Refund only, enrolled + all flags on: exactly one Buyer Wallet credit.
    public function test_enrolled_refund_only_approval_posts_one_wallet_credit_and_replay_creates_nothing(): void
    {
        $f = $this->enrolled(); $r = $this->submit($f, 'REFUND');
        $this->actingAs($f['sellerUser'])->patchJson(route('seller.return-refunds.decide', $r), ['decision'=>'APPROVED','reason'=>'Refund approved.'])->assertOk()->assertJsonPath('status', 'ADMIN_APPROVED');
        $this->assertSame(['accounting'=>1,'adjustment'=>1,'funding'=>1,'credit'=>1], $this->financialCounts($r->id));
        $this->assertSame(BuyerRefundFunding::CREDITED, BuyerRefundFunding::findOrFail($r->id)->status);
        // The credit is backed by the canonical merged COD flow (no Admin acceptance).
        $this->assertSame(['VERIFIED'], DB::table('rider_cod_remittances')->pluck('status')->unique()->values()->all());
        $this->assertSame(['VERIFIED'], DB::table('logistics_cod_remittances')->pluck('status')->unique()->values()->all());
        app(ReturnRefundService::class)->sellerDecide($r, $f['sellerUser'], 'APPROVED', 'Replay');
        $this->assertSame(['accounting'=>1,'adjustment'=>1,'funding'=>1,'credit'=>1], $this->financialCounts($r->id));
    }

    // b + g. Full RETURN pipeline, historical COD purchase; offline COD refund becomes reachable.
    public function test_return_end_to_end_restockable_approves_refund_restocks_once_and_allows_offline_cod_refund(): void
    {
        $f = $this->purchase(true); $r = $this->submit($f, 'RETURN'); $stock = $this->stock($f);
        $this->assertSame(['accounting'=>0,'adjustment'=>0,'funding'=>0,'credit'=>0], $this->financialCounts($r->id));
        $r = $this->authorizeAndDeliver($f, $r);
        $this->assertSame('Return in progress', $r->statusLabel());
        $this->assertSame(['accounting'=>0,'adjustment'=>0,'funding'=>0,'credit'=>0], $this->financialCounts($r->id));
        $this->inspect($f, $r, 'RESTOCKABLE')->assertOk();
        $r->refresh(); $w = ReturnRefundWorkflow::where('return_refund_request_id', $r->id)->sole();
        $this->assertSame('ADMIN_APPROVED', $r->status); $this->assertSame($f['sellerUser']->id, (int) $r->reviewed_by); $this->assertSame(19698, (int) $r->refund_minor);
        $this->assertSame('INSPECTED', $w->logistics_state); $this->assertTrue((bool) $w->stock_restored); $this->assertSame($stock + 2, $this->stock($f));
        $this->assertSame(['INSPECTED','SELLER_APPROVED'], array_slice($r->events()->orderBy('id')->pluck('action')->all(), -2));
        $this->assertSame(['accounting'=>1,'adjustment'=>1,'funding'=>1,'credit'=>0], $this->financialCounts($r->id));
        $this->inspect($f, $r, 'RESTOCKABLE')->assertOk();
        $this->assertSame($stock + 2, $this->stock($f)); $this->assertSame(1, $r->events()->where('action', 'SELLER_APPROVED')->count());
        $this->assertTrue(app(ReturnWaybillService::class)->canPrint($r->fresh()), 'Approved returns remain reprintable.');
        // g. recordOfflineCodRefund was unreachable without ADMIN_APPROVED.
        app(ReturnRefundService::class)->recordOfflineCodRefund($r, $f['providerUser'], 'OFFLINE-REF-1', 'Cash returned to Buyer at hub.');
        $this->assertSame('PAID', DB::table('return_refund_accounting')->where('return_refund_request_id', $r->id)->value('refund_status'));
        $this->assertSame(1, $r->events()->where('action', 'COD_REFUND_PAID')->count());
    }

    // b. Enrolled RETURN pipeline with all flags on: one wallet credit at inspection.
    public function test_enrolled_return_inspection_approval_posts_one_wallet_credit(): void
    {
        $f = $this->enrolled(); $r = $this->submit($f, 'RETURN'); $stock = $this->stock($f);
        $r = $this->authorizeAndDeliver($f, $r);
        $this->assertSame(['accounting'=>0,'adjustment'=>0,'funding'=>0,'credit'=>0], $this->financialCounts($r->id));
        $this->inspect($f, $r, 'RESTOCKABLE')->assertOk();
        $this->assertSame('ADMIN_APPROVED', $r->fresh()->status); $this->assertSame($stock + 2, $this->stock($f));
        $this->assertSame(['accounting'=>1,'adjustment'=>1,'funding'=>1,'credit'=>1], $this->financialCounts($r->id));
        $this->assertSame(19698, app(BuyerWalletService::class)->summary($f['buyer'])['balance_minor']);
        $this->inspect($f, $r, 'RESTOCKABLE')->assertOk();
        $this->assertSame(['accounting'=>1,'adjustment'=>1,'funding'=>1,'credit'=>1], $this->financialCounts($r->id));
        $this->assertSame($stock + 2, $this->stock($f));
    }

    // c. DAMAGED approves without restock; WRONG_ITEM rejects with no financial or stock change.
    public function test_damaged_approves_without_restock_and_wrong_item_rejects_without_financial_rows(): void
    {
        $f = $this->purchase(); $r = $this->authorizeAndDeliver($f, $this->submit($f, 'RETURN')); $stock = $this->stock($f);
        $this->inspect($f, $r, 'DAMAGED')->assertOk();
        $this->assertSame('ADMIN_APPROVED', $r->fresh()->status); $this->assertSame($stock, $this->stock($f));
        $this->assertFalse((bool) ReturnRefundWorkflow::where('return_refund_request_id', $r->id)->value('stock_restored'));
        $this->assertSame(['accounting'=>1,'adjustment'=>1,'funding'=>1,'credit'=>0], $this->financialCounts($r->id));

        $g = $this->purchaseForSecondSeller(); $s = $this->authorizeAndDeliver($g, $this->submitFor($g, 'RETURN')); $before = $this->stock($g);
        $this->actingAs($g['sellerUser'])->post(route('seller.return-refunds.inspection', $s), ['outcome'=>'WRONG_ITEM','note'=>'A different product was returned.'])->assertSessionHas('success', 'Inspection recorded. Refund rejected.');
        $s->refresh();
        $this->assertSame('ADMIN_REJECTED', $s->status); $this->assertSame('Rejected by Seller', $s->statusLabel()); $this->assertSame($g['sellerUser']->id, (int) $s->reviewed_by); $this->assertNotNull($s->decided_at);
        $this->assertSame(['accounting'=>0,'adjustment'=>0,'funding'=>0,'credit'=>0], $this->financialCounts($s->id));
        $this->assertSame($before, $this->stock($g));
        $this->assertSame('A different product was returned.', ReturnRefundWorkflow::where('return_refund_request_id', $s->id)->value('inspection_note'));
        $this->assertSame(['INSPECTED','SELLER_REJECTED'], array_slice($s->events()->orderBy('id')->pluck('action')->all(), -2));
        $this->assertFalse(app(ReturnWaybillService::class)->canPrint($s));
    }

    // d. Replays never duplicate; conflicting outcomes never overwrite.
    public function test_inspection_replay_and_conflicting_outcomes_never_duplicate_or_overwrite(): void
    {
        $f = $this->purchase(); $r = $this->authorizeAndDeliver($f, $this->submit($f, 'RETURN'));
        $this->inspect($f, $r, 'RESTOCKABLE')->assertOk(); $stock = $this->stock($f); $events = $r->events()->count();
        foreach (['WRONG_ITEM', 'DAMAGED', 'INCOMPLETE'] as $conflict) $this->inspect($f, $r, $conflict)->assertUnprocessable();
        $this->actingAs($f['sellerUser'])->patchJson(route('seller.return-refunds.decide', $r), ['decision'=>'REJECTED','reason'=>'Late rejection'])->assertUnprocessable();
        $this->assertSame('ADMIN_APPROVED', $r->fresh()->status); $this->assertSame('RESTOCKABLE', ReturnRefundWorkflow::where('return_refund_request_id', $r->id)->value('inspection_result'));
        $this->assertSame($stock, $this->stock($f)); $this->assertSame($events, $r->events()->count());
        $this->assertSame(['accounting'=>1,'adjustment'=>1,'funding'=>1,'credit'=>0], $this->financialCounts($r->id));
        // Inspection before Seller receipt is refused and leaves nothing behind.
        $g = $this->purchaseForSecondSeller(); $s = $this->submitFor($g, 'RETURN');
        $this->actingAs($g['sellerUser'])->patchJson(route('seller.return-refunds.decide', $s), ['decision'=>'APPROVED','reason'=>'Return accepted.'])->assertOk();
        $this->actingAs($g['sellerUser'])->postJson(route('seller.return-refunds.inspection', $s), ['outcome'=>'RESTOCKABLE','note'=>'Too early'])->assertUnprocessable();
        $this->assertSame('RETURN_AUTHORIZED', $s->fresh()->status);
        $this->assertSame(['accounting'=>0,'adjustment'=>0,'funding'=>0,'credit'=>0], $this->financialCounts($s->id));
    }

    // e. Flags off: accounting and funding only; enabling flags later never backfills.
    public function test_enrolled_inspection_with_flags_off_records_accounting_without_credit_and_never_backfills(): void
    {
        $f = $this->enrolled(); $r = $this->authorizeAndDeliver($f, $this->submit($f, 'RETURN'));
        config(['academic_wallet.seller_approval_credit_enabled'=>false]);
        $this->inspect($f, $r, 'DAMAGED')->assertOk();
        $this->assertSame(['accounting'=>1,'adjustment'=>1,'funding'=>1,'credit'=>0], $this->financialCounts($r->id));
        $this->assertSame(BuyerRefundFunding::READY, BuyerRefundFunding::findOrFail($r->id)->status);
        config(['academic_wallet.seller_approval_credit_enabled'=>true]);
        $this->inspect($f, $r, 'DAMAGED')->assertOk();
        app(ReturnRefundService::class)->sellerDecide($r, $f['sellerUser'], 'APPROVED', 'Replay');
        $this->assertSame(['accounting'=>1,'adjustment'=>1,'funding'=>1,'credit'=>0], $this->financialCounts($r->id));
    }

    // f. Only the owning, active Seller can inspect/finalize.
    public function test_non_owner_seller_buyer_and_rider_cannot_inspect_or_finalize(): void
    {
        $f = $this->purchase(); $r = $this->authorizeAndDeliver($f, $this->submit($f, 'RETURN')); $stock = $this->stock($f);
        $foreign = User::factory()->create(['role'=>'seller','status'=>'active']);
        \App\Models\Seller::create(['user_id'=>$foreign->id,'name'=>'Other store','slug'=>'other-store','status'=>'approved']);
        $this->actingAs($foreign)->postJson(route('seller.return-refunds.inspection', $r), ['outcome'=>'RESTOCKABLE','note'=>'Not mine'])->assertNotFound();
        foreach ([$f['buyer'], $f['returnRiderUser'], $f['providerUser']] as $actor) {
            $this->actingAs($actor)->postJson(route('seller.return-refunds.inspection', $r), ['outcome'=>'RESTOCKABLE','note'=>'Bypass'])->assertForbidden();
        }
        foreach ([$foreign, $f['buyer'], $f['admin']] as $actor) {
            try { app(ReturnRefundService::class)->sellerInspect($r, $actor, 'RESTOCKABLE', 'Direct bypass'); $this->fail('A non-owner finalized the refund.'); }
            catch (HttpException $e) { $this->assertContains($e->getStatusCode(), [403, 404]); }
        }
        $f['sellerUser']->update(['is_suspended'=>true]);
        try { app(ReturnRefundService::class)->sellerInspect($r, $f['sellerUser']->fresh(), 'RESTOCKABLE', 'Suspended'); $this->fail('A suspended Seller finalized the refund.'); }
        catch (HttpException $e) { $this->assertSame(403, $e->getStatusCode()); }
        $this->assertSame('RETURN_AUTHORIZED', $r->fresh()->status); $this->assertSame('RECEIVED_BY_SELLER', ReturnRefundWorkflow::where('return_refund_request_id', $r->id)->value('logistics_state'));
        $this->assertSame($stock, $this->stock($f));
        $this->assertSame(['accounting'=>0,'adjustment'=>0,'funding'=>0,'credit'=>0], $this->financialCounts($r->id));
    }

    // h. Buyer RET- waybill and RR- pickup label live on distinct URIs.
    public function test_buyer_waybill_is_printable_at_return_authorized_only_for_the_owner_and_both_routes_resolve(): void
    {
        $f = $this->purchase(); $r = $this->submit($f, 'RETURN');
        $this->assertFalse(app(ReturnWaybillService::class)->canPrint($r));
        $this->actingAs($f['sellerUser'])->patchJson(route('seller.return-refunds.decide', $r), ['decision'=>'APPROVED','reason'=>'Return accepted.'])->assertOk();
        $r->refresh(); $this->assertTrue(app(ReturnWaybillService::class)->canPrint($r));
        $this->assertStringEndsWith('/return-refunds/'.$r->id.'/waybill', route('buyer.return-refunds.waybill.show', $r));
        $this->assertStringEndsWith('/return-refunds/'.$r->id.'/pickup-label', route('return-refunds.waybill', $r));
        $this->actingAs($f['buyer'])->get(route('buyer.return-refunds.show', $r))->assertOk()->assertSee('Print Return Waybill')->assertSee('View pickup label');
        $this->post(route('buyer.return-refunds.waybill.store', $r))->assertRedirect(route('buyer.return-refunds.waybill.show', $r));
        $this->get(route('buyer.return-refunds.waybill.show', $r))->assertOk()->assertSee('RET-', false);
        $this->get(route('return-refunds.waybill', $r))->assertOk()->assertSee(ReturnRefundWorkflow::where('return_refund_request_id', $r->id)->value('return_reference'));
        $other = User::factory()->create(['role'=>'buyer','status'=>'active']);
        $this->actingAs($other)->get(route('buyer.return-refunds.waybill.show', $r))->assertNotFound();
        $this->actingAs($other)->get(route('return-refunds.waybill', $r))->assertForbidden();

        $g = $this->purchaseForSecondSeller(); $refund = $this->submitFor($g, 'REFUND');
        $this->actingAs($g['sellerUser'])->patchJson(route('seller.return-refunds.decide', $refund), ['decision'=>'APPROVED','reason'=>'Refund approved.'])->assertOk();
        $this->assertFalse(app(ReturnWaybillService::class)->canPrint($refund->fresh()));
        $this->actingAs($g['buyer'])->post(route('buyer.return-refunds.waybill.store', $refund))->assertSessionHasErrors('waybill');
        $h = $this->purchaseForSecondSeller('third'); $rejected = $this->submitFor($h, 'RETURN');
        $this->actingAs($h['sellerUser'])->patchJson(route('seller.return-refunds.decide', $rejected), ['decision'=>'REJECTED','reason'=>'Outside policy.'])->assertOk();
        $this->assertFalse(app(ReturnWaybillService::class)->canPrint($rejected->fresh()));
        $this->assertDatabaseCount('return_waybills', 1);
    }

    // Task 4: only the owning Buyer of a Seller-rejected request sees the complaint entry point.
    public function test_buyer_can_file_a_complaint_only_for_a_rejected_request_with_order_number_link_and_prefill(): void
    {
        $f = $this->purchase(); $r = $this->submit($f, 'REFUND');
        $this->actingAs($f['sellerUser'])->patchJson(route('seller.return-refunds.decide', $r), ['decision'=>'REJECTED','reason'=>'Outside the return policy.'])->assertOk();
        $link = route('buyer.complaints.create', ['order'=>$f['order']->order_number,'seller_order_id'=>$f['so']->id,'product_id'=>$f['item']->product_id,'category'=>'SELLER_CONDUCT']);
        $this->assertStringContainsString('/my-orders/'.$f['order']->order_number.'/complaints/create', $link);
        $this->actingAs($f['buyer'])->get(route('buyer.return-refunds.show', $r))->assertOk()
            ->assertSee('Outside the return policy.')->assertSee("Disagree with the Seller's decision? File a complaint and SUKI Admin will review it.", false)->assertSee('File a complaint')->assertSee(e($link), false);
        $this->get($link)->assertOk()->assertSee('value="SELLER_CONDUCT" selected', false)->assertSee('value="'.$f['so']->id.'" selected', false)->assertSee('value="'.$f['item']->product_id.'" selected', false);
        // Foreign or unknown prefill values are ignored, not trusted.
        $this->get(route('buyer.complaints.create', ['order'=>$f['order']->order_number,'seller_order_id'=>999999,'category'=>'NOT_A_CATEGORY']))->assertOk()->assertDontSee('" selected', false);
        $this->actingAs($f['sellerUser'])->get(route('seller.return-refunds.show', $r))->assertOk()->assertDontSee('File a complaint');
        $this->actingAs($f['admin'])->get(route('admin.return-refunds.show', $r))->assertOk()->assertDontSee('File a complaint');
        \App\Models\Complaint::create(['reference'=>'RR-COMPLAINT-'.$r->id,'complainant_id'=>$f['buyer']->id,'complainant_role'=>'BUYER','order_id'=>$f['order']->id,'seller_order_id'=>$f['so']->id,'buyer_id'=>$f['buyer']->id,'seller_id'=>$f['seller']->id,'category'=>'SELLER_CONDUCT','status'=>'OPEN','subject'=>'Disputed rejection','description'=>'Synthetic complaint.']);
        $complaint = \App\Models\Complaint::sole();
        $this->actingAs($f['buyer'])->get(route('buyer.return-refunds.show', $r))->assertOk()->assertSee('View complaint')->assertSee(route('complaints.mine.show', $complaint), false)->assertDontSee('File a complaint');
        // Pending or approved requests never offer the button.
        $g = $this->purchaseForSecondSeller(); $approved = $this->submitFor($g, 'REFUND');
        $this->actingAs($g['buyer'])->get(route('buyer.return-refunds.show', $approved))->assertOk()->assertDontSee('File a complaint');
        $this->actingAs($g['sellerUser'])->patchJson(route('seller.return-refunds.decide', $approved), ['decision'=>'APPROVED','reason'=>'Refund approved.'])->assertOk();
        $this->actingAs($g['buyer'])->get(route('buyer.return-refunds.show', $approved))->assertOk()->assertDontSee('File a complaint');
    }

    // Task 5: Admin write endpoints are gone; Admin keeps read-only monitoring of every mode.
    public function test_admin_write_endpoints_are_removed_and_admin_monitoring_is_read_only_for_all_modes(): void
    {
        $f = $this->purchase(); $r = $this->submit($f, 'REFUND');
        $this->actingAs($f['buyer'])->post(route('return-refunds.evidence.store', $r), ['file'=>\Illuminate\Http\UploadedFile::fake()->image('proof.png'),'description'=>'Buyer photo'])->assertSessionHasNoErrors();
        $evidence = \App\Models\ReturnRefundEvidence::sole();
        $this->actingAs($f['sellerUser'])->patchJson(route('seller.return-refunds.decide', $r), ['decision'=>'REJECTED','reason'=>'Seller reason shown to Admin.'])->assertOk();
        $this->actingAs($f['admin']);
        $this->patchJson('/admin/return-refunds/'.$r->id, ['decision'=>'APPROVED','reason'=>'Bypass'])->assertStatus(405);
        foreach (['review','authorize-return'] as $path) $this->patchJson('/admin/return-refunds/'.$r->id.'/'.$path, ['reason'=>'Bypass'])->assertNotFound();
        $this->postJson('/admin/return-refunds/'.$r->id.'/evidence', [])->assertNotFound();
        $this->actingAs($f['sellerUser'])->patchJson('/seller/return-refunds/'.$r->id, ['recommendation'=>'APPROVE','note'=>'Legacy'])->assertStatus(405);
        foreach (['admin.return-refunds.decide','admin.return-refunds.review','admin.return-refunds.authorize-return','admin.return-refunds.evidence.store','seller.return-refunds.respond'] as $name) $this->assertFalse(\Illuminate\Support\Facades\Route::has($name), $name);
        $this->assertSame('ADMIN_REJECTED', $r->fresh()->status);
        // Historical requests from the previous review processes stay readable.
        $g = $this->purchaseForSecondSeller();
        $historicalAdmin = app(ReturnRefundService::class)->submitForAdmin($g['buyer'], $g['item'], ['type'=>'RETURN','quantity'=>2,'reason'=>'Damaged','description'=>'Historical Admin review.']);
        $h = $this->purchaseForSecondSeller(); config(['returns.backend_enabled'=>true]);
        $historicalFinancial = app(ReturnRefundService::class)->submit($h['buyer'], $h['item'], ['type'=>'RETURN','quantity'=>2,'reason'=>'Damaged','description'=>'Historical financial review.']);
        config(['returns.backend_enabled'=>false]);
        $index = $this->actingAs($f['admin'])->get(route('admin.return-refunds.index'))->assertOk()->getContent();
        foreach ([$r, $historicalAdmin, $historicalFinancial] as $request) $this->assertStringContainsString('RR-'.$request->id, $index);
        $this->assertStringContainsString('Refund only', $index); $this->assertStringContainsString('Return &amp; Refund', $index);
        $show = $this->get(route('admin.return-refunds.show', $r))->assertOk()
            ->assertSee('Return/refund decisions are made by the Seller. Admin handles disputes through Complaints.')
            ->assertSee('Rejected by Seller')->assertSee('Seller reason shown to Admin.')->assertSee('SELLER_REJECTED')
            ->assertSee(route('return-refunds.evidence.show', [$r, $evidence]), false)->assertSee(route('admin.complaints.index'), false)->getContent();
        $this->get(route('return-refunds.evidence.show', [$r, $evidence]))->assertOk();
        $pages = [$show];
        foreach ([$historicalAdmin, $historicalFinancial] as $historical) {
            $pages[] = $this->get(route('admin.return-refunds.show', $historical))->assertOk()->assertSee('This older request was created under a previous review process and is now read-only.')->assertSee('SUBMITTED')->getContent();
        }
        foreach ($pages as $page) {
            $this->assertSame(0, preg_match('#<form[^>]+action="[^"]*return-refunds#', $page), 'Admin page renders a return/refund form.');
            $this->assertStringNotContainsString('Finalize decision', $page);
        }
        foreach ([[$g, $historicalAdmin], [$h, $historicalFinancial]] as [$fixture, $historical]) {
            $this->actingAs($fixture['buyer'])->get(route('buyer.return-refunds.show', $historical))->assertOk()->assertSee('previous review process');
            $this->actingAs($fixture['sellerUser'])->get(route('seller.return-refunds.show', $historical))->assertOk()->assertSee('previous review process');
        }
    }

    /** A second independent purchase; the DirectAdmin fixture uses fixed slugs. */
    private function purchaseForSecondSeller(string $prefix = 'second'): array
    {
        DB::table('sellers')->where('slug', 'return-shop')->update(['slug'=>'return-shop-'.uniqid()]);
        DB::table('products')->where('slug', 'purchased-product')->update(['slug'=>'purchased-product-'.uniqid()]);
        DB::table('product_variants')->where('sku', 'DIRECT')->update(['sku'=>'DIRECT-'.uniqid()]);
        DB::table('categories')->where('slug', 'category')->update(['slug'=>'category-'.uniqid()]);
        DB::table('logistics_providers')->where('slug', 'provider')->update(['slug'=>'provider-'.uniqid()]);
        return $this->purchase();
    }

    private function submitFor(array $f, string $type): ReturnRefundRequest
    {
        $this->actingAs($f['buyer'])->postJson(route('buyer.return-refunds.store', $f['item']), ['type'=>$type,'quantity'=>2,'reason'=>'Damaged item','description'=>'Synthetic damaged purchase.','confirmed'=>1])->assertCreated();
        return ReturnRefundRequest::where('order_item_id', $f['item']->id)->sole();
    }
}
