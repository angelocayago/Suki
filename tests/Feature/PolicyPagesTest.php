<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PolicyPagesTest extends TestCase
{
    use RefreshDatabase;

    private const ACADEMIC_NOTICE = 'SUKI SHOP is an academic project. Suki Wallet balances are virtual and for demonstration only. They have no cash value and cannot be withdrawn, transferred or exchanged for money.';

    /** slug => [title, sample TOC anchors] */
    private const PAGES = [
        'terms-of-service' => ['Terms of Service', ['about', 'payments', 'seller-earnings', 'governing-law', 'contact']],
        'privacy-policy' => ['Privacy Policy', ['scope', 'information-we-collect', 'sharing', 'your-rights', 'contact']],
        'shipping-policy' => ['Shipping Policy', ['coverage', 'shipping-fees', 'cash-on-delivery', 'failed-delivery', 'not-received']],
        'returns-refund-policy' => ['Returns &amp; Refund Policy', ['eligibility', 'request-types', 'return-and-refund', 'refund-amount', 'disagree']],
    ];

    public function test_every_policy_renders_default_content_for_guests_and_buyers(): void
    {
        $buyer = $this->activeUser('buyer');

        foreach ([null, $buyer] as $viewer) {
            foreach (self::PAGES as $slug => [$title, $anchors]) {
                $this->app['auth']->forgetGuards();
                $request = $viewer ? $this->actingAs($viewer) : $this;

                $response = $request->get(route('policies.show', $slug))
                    ->assertOk()
                    ->assertSee('<h1', false)
                    ->assertSee($title, false)
                    ->assertSee('Effective date:')
                    ->assertSee('Last updated:')
                    ->assertSee('November 20, 2026')
                    ->assertSee(self::ACADEMIC_NOTICE)
                    ->assertSee('Related policies')
                    ->assertSee('window.print()', false)
                    ->assertSee('href="#top"', false)
                    ->assertDontSee('This policy is being prepared')
                    ->assertDontSee('Custom policy text set by SUKI SHOP administrators.');

                foreach ($anchors as $anchor) {
                    $response->assertSee('href="#'.$anchor.'"', false)
                        ->assertSee('<section id="'.$anchor.'"', false);
                }

                foreach (array_keys(self::PAGES) as $other) {
                    if ($other !== $slug) {
                        $response->assertSee('href="'.route('policies.show', $other).'"', false);
                    }
                }
            }
        }
    }

    public function test_contact_line_links_help_and_complaints_for_buyers_only(): void
    {
        $this->get(route('policies.show', 'privacy-policy'))->assertOk()
            ->assertSee('href="'.route('buyer.help').'"', false)
            ->assertDontSee('href="'.route('complaints.mine.index').'"', false);

        $this->actingAs($this->activeUser('buyer'))
            ->get(route('policies.show', 'privacy-policy'))->assertOk()
            ->assertSee('href="'.route('buyer.help').'"', false)
            ->assertSee('href="'.route('complaints.mine.index').'"', false);
    }

    public function test_custom_admin_policy_text_takes_precedence_and_is_escaped(): void
    {
        Setting::create(['key' => 'shipping_policy', 'value' => "Custom <b>shipping</b> rules\nSecond line", 'type' => 'text']);

        $this->get(route('policies.show', 'shipping-policy'))
            ->assertOk()
            ->assertSee('Custom policy text set by SUKI SHOP administrators.')
            ->assertSee('Custom &lt;b&gt;shipping&lt;/b&gt; rules', false)
            ->assertDontSee('<b>shipping</b>', false)
            ->assertDontSee('<section id="coverage"', false)
            ->assertSee('whitespace-pre-line', false)
            ->assertSee(self::ACADEMIC_NOTICE)
            ->assertSee('Last updated:');

        // Other policies keep their built-in default.
        $this->get(route('policies.show', 'privacy-policy'))
            ->assertOk()
            ->assertSee('<section id="scope"', false)
            ->assertDontSee('Custom policy text set by SUKI SHOP administrators.');
    }

    public function test_blank_admin_policy_text_falls_back_to_the_default(): void
    {
        Setting::create(['key' => 'terms_of_service', 'value' => "  \n ", 'type' => 'text']);

        $this->get(route('policies.show', 'terms-of-service'))
            ->assertOk()
            ->assertSee('<section id="about"', false)
            ->assertDontSee('Custom policy text set by SUKI SHOP administrators.');
    }

    public function test_unknown_policy_slug_returns_404(): void
    {
        $this->get('/policies/cookie-policy')->assertNotFound();
        $this->get('/policies/')->assertNotFound();
    }

    public function test_returns_policy_describes_both_request_types_and_the_configured_window(): void
    {
        $this->get(route('policies.show', 'returns-refund-policy'))
            ->assertOk()
            ->assertSee('Return &amp; Refund', false)
            ->assertSee('Refund only')
            ->assertSee('<strong>7 days of verified delivery</strong>', false);

        config(['returns.request_window_days' => 10]);

        $this->get(route('policies.show', 'returns-refund-policy'))
            ->assertOk()
            ->assertSee('<strong>10 days of verified delivery</strong>', false)
            ->assertDontSee('<strong>7 days of verified delivery</strong>', false);
    }

    public function test_policy_pages_do_not_write_settings(): void
    {
        foreach (array_keys(self::PAGES) as $slug) {
            $this->get(route('policies.show', $slug))->assertOk();
        }

        $this->assertDatabaseCount('settings', 0);
    }

    public function test_landing_footer_links_point_to_the_matching_policies(): void
    {
        $this->get(route('landing'))
            ->assertOk()
            ->assertSee('<a href="'.route('policies.show', 'returns-refund-policy').'">Returns & Refunds</a>', false)
            ->assertSee('<a href="'.route('policies.show', 'shipping-policy').'">Shipping & Delivery</a>', false)
            ->assertDontSee('<a href="'.route('policies.show', 'terms-of-service').'">Returns & Refunds</a>', false);
    }

    public function test_registration_terms_labels_link_to_both_policies_in_a_new_tab(): void
    {
        foreach (['register.buyer', 'seller.register', 'rider.apply', 'logistics.register'] as $routeName) {
            $response = $this->get(route($routeName))->assertOk()
                ->assertSee('name="terms"', false);

            foreach (['terms-of-service', 'privacy-policy'] as $slug) {
                $html = $response->getContent();
                $href = 'href="'.route('policies.show', $slug).'"';
                $this->assertStringContainsString($href, $html, $routeName.' is missing a link to '.$slug);
                $this->assertMatchesRegularExpression(
                    '/'.preg_quote($href, '/').'\s+target="_blank"\s+rel="noopener"/',
                    $html,
                    $routeName.' link to '.$slug.' must open in a new tab with rel="noopener"'
                );
            }
        }
    }

    public function test_admin_policy_editor_shows_the_default_fallback_hint(): void
    {
        $response = $this->actingAs($this->activeUser('admin'))->get(route('admin.settings'))->assertOk();

        $this->assertSame(4, substr_count($response->getContent(), 'Leave empty to use the built-in default policy.'));
    }

    private function activeUser(string $role): User
    {
        return User::factory()->create([
            'role' => $role,
            'status' => 'active',
            'email_verified_at' => now(),
            'is_suspended' => false,
        ]);
    }
}
