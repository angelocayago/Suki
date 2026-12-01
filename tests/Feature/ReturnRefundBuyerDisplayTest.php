<?php

namespace Tests\Feature;

use App\Models\{ReturnRefundEvent, ReturnRefundEvidence, ReturnRefundRequest, ReturnRefundWorkflow, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{Http, Mail, Notification, Storage};
use Tests\Support\{IsolatedStorageTestCase, SellerReturnFixtures};

/** Display-only checks for the Buyer return/refund detail page (stepper, proof tiles, spacing). */
class ReturnRefundBuyerDisplayTest extends IsolatedStorageTestCase
{
    use RefreshDatabase, SellerReturnFixtures;

    protected function setUp(): void
    {
        if (getenv('DB_CONNECTION') !== 'sqlite' || getenv('DB_DATABASE') !== ':memory:' || getenv('DB_URL')) throw new \RuntimeException('Disposable SQLite required.');
        parent::setUp(); $this->assertStoragePathIsIsolated();
        Http::preventStrayRequests(); Mail::fake(); Notification::fake(); Storage::fake('local'); Storage::fake('public');
        config(['returns.backend_enabled'=>false,'returns.admin_review_enabled'=>true,'returns.earning_release_enabled'=>false]);
    }

    /** In-memory request; nothing is persisted. */
    private function request(string $type, string $status, array $events, ?string $recommendation = null): ReturnRefundRequest
    {
        $r = (new ReturnRefundRequest)->forceFill(['id'=>1,'type'=>$type,'status'=>$status,'workflow_mode'=>ReturnRefundRequest::SELLER_REVIEW,'seller_recommendation'=>$recommendation,'quantity'=>1]);
        $r->created_at = now();
        $r->setRelation('events', collect($events)->map(fn ($action) => (new ReturnRefundEvent)->forceFill(['action'=>$action])));
        return $r;
    }

    private function stepLabels(string $html): array
    {
        preg_match_all('#<span class="block text-sm font-semibold leading-5[^"]*">([^<]+)</span>#', $html, $m);
        return array_map('trim', $m[1]);
    }

    public function test_historical_direct_approved_return_without_pickup_uses_the_compact_stepper(): void
    {
        $r = $this->request('RETURN', 'ADMIN_APPROVED', ['SUBMITTED', 'SELLER_APPROVED'], 'APPROVE');

        foreach ([null, (new ReturnRefundWorkflow)->forceFill(['logistics_state'=>null,'return_reference'=>null])] as $workflow) {
            $html = (string) $this->blade('<x-ui.return-progress :request="$r" :workflow="$w" />', ['r'=>$r, 'w'=>$workflow]);
            $this->assertStringContainsString('data-progress-variant="compact"', $html);
            $this->assertSame(['Submitted', 'Seller approved', 'Refund approved'], $this->stepLabels($html));
            foreach (['Pickup', 'At hub', 'Delivered to Seller', 'Inspected', 'Not started'] as $absent) $this->assertStringNotContainsString($absent, $html);
        }

        $rejected = $this->request('RETURN', 'ADMIN_REJECTED', ['SUBMITTED', 'SELLER_REJECTED'], 'REJECT');
        $html = (string) $this->blade('<x-ui.return-progress :request="$r" />', ['r'=>$rejected]);
        $this->assertSame(['Submitted', 'Seller rejected', 'Refund rejected'], $this->stepLabels($html));
        $this->assertStringContainsString('Stopped here', $html);

        $pending = $this->request('RETURN', 'SUBMITTED', ['SUBMITTED']);
        $html = (string) $this->blade('<x-ui.return-progress :request="$r" />', ['r'=>$pending]);
        $this->assertSame(['Submitted', 'Seller decision', 'Refund approved'], $this->stepLabels($html));
        $this->assertStringContainsString('aria-current="step"', $html);
    }

    public function test_return_with_a_pickup_workflow_keeps_the_full_seven_step_stepper(): void
    {
        $r = $this->request('RETURN', 'RETURN_AUTHORIZED', ['SUBMITTED', 'RETURN_AUTHORIZED', 'RETURN_PICKUP_QUEUED', 'PICKED_UP'], 'APPROVE');
        $w = (new ReturnRefundWorkflow)->forceFill(['logistics_state'=>'PICKED_UP','return_reference'=>'RR-00000001-ABC']);

        $html = (string) $this->blade('<x-ui.return-progress :request="$r" :workflow="$w" />', ['r'=>$r, 'w'=>$w]);
        $this->assertStringContainsString('data-progress-variant="full"', $html);
        $this->assertSame(['Submitted', 'Seller approved', 'Pickup', 'At hub', 'Delivered to Seller', 'Inspected', 'Refund approved'], $this->stepLabels($html));

        // A pending Return with a workflow row still shows the pickup journey ahead.
        $pending = $this->request('RETURN', 'SUBMITTED', ['SUBMITTED']);
        $html = (string) $this->blade('<x-ui.return-progress :request="$r" :workflow="$w" />', ['r'=>$pending, 'w'=>new ReturnRefundWorkflow]);
        $this->assertStringContainsString('data-progress-variant="full"', $html);
    }

    public function test_image_proof_is_served_inline_privately_and_the_tile_degrades_when_the_file_is_missing(): void
    {
        $f = $this->withReturnLogistics((new DirectAdminReturnRefundTest('test_direct_approval_is_private_idempotent_and_records_one_wallet_adjustment_without_payment_or_restock'))->purchase());
        $this->actingAs($f['buyer'])->post(route('buyer.return-refunds.store', $f['item']), ['type'=>'REFUND','quantity'=>2,'reason'=>'Damaged item','description'=>'Synthetic damaged purchase.','confirmed'=>1,'file'=>UploadedFile::fake()->image('proof.png', 8, 8)])->assertRedirect();
        $r = ReturnRefundRequest::sole();
        $evidence = ReturnRefundEvidence::sole();
        $url = route('return-refunds.evidence.show', [$r, $evidence]);

        $response = $this->get($url)->assertOk();
        $this->assertStringStartsWith('image/', (string) $response->headers->get('Content-Type'));
        $this->assertStringStartsWith('inline', (string) $response->headers->get('Content-Disposition'));
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));

        $this->get(route('buyer.return-refunds.show', $r))->assertOk()
            ->assertSee('View private proof image')
            ->assertSee('src="'.e($url).'"', false)
            ->assertSee('onerror="this.remove()"', false)
            ->assertSee('data-lucide="image"', false);

        // Another Buyer is still refused, before and after the file goes missing.
        $stranger = User::factory()->create(['role'=>'buyer','status'=>'active','email_verified_at'=>now()]);
        $this->actingAs($stranger)->get($url)->assertStatus(403);

        Storage::disk('local')->delete($evidence->path);
        $this->actingAs($f['buyer'])->get($url)->assertNotFound();
        $this->actingAs($stranger)->get($url)->assertStatus(403);
        $this->actingAs($f['buyer'])->get(route('buyer.return-refunds.show', $r))->assertOk()->assertSee('View private proof image');
    }

    public function test_detail_page_reserves_space_below_the_sticky_header(): void
    {
        foreach (['partials/seller-review-return', 'partials/admin-review-return', 'buyer/returns/show', 'buyer/returns/index', 'buyer/returns/create', 'buyer/vouchers/index'] as $view) {
            $html = file_get_contents(resource_path('views/'.$view.'.blade.php'));
            $this->assertStringContainsString('scroll-mt-32', $html, $view);
            $this->assertStringContainsString('pt-8 sm:pt-10', $html, $view);
        }
    }
}
