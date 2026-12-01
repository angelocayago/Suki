<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Setting;
use Illuminate\View\View;

class PublicContentController extends Controller
{
    /**
     * Public policy pages. `key` is the Admin-editable setting; when that
     * setting is empty the built-in partial at policies/content/{slug} is used.
     */
    private const POLICIES = [
        'terms-of-service' => [
            'key' => 'terms_of_service',
            'title' => 'Terms of Service',
            'effective' => 'November 20, 2026',
            'last_updated' => 'November 20, 2026',
        ],
        'privacy-policy' => [
            'key' => 'privacy_policy',
            'title' => 'Privacy Policy',
            'effective' => 'November 20, 2026',
            'last_updated' => 'November 20, 2026',
        ],
        'shipping-policy' => [
            'key' => 'shipping_policy',
            'title' => 'Shipping Policy',
            'effective' => 'November 20, 2026',
            'last_updated' => 'November 20, 2026',
        ],
        'returns-refund-policy' => [
            'key' => 'returns_refund_policy',
            'title' => 'Returns & Refund Policy',
            'effective' => 'November 20, 2026',
            'last_updated' => 'November 20, 2026',
        ],
    ];

    public function policy(string $policy): View
    {
        $meta = self::POLICIES[$policy];
        $setting = Setting::query()->where('key', $meta['key'])->first(['value', 'updated_at']);
        $custom = trim((string) $setting?->value) !== '' ? (string) $setting->value : null;

        $body = null;
        $sections = [];

        if ($custom === null) {
            $body = view('policies.content.'.$policy)->render();
            $sections = $this->sections($body);
        }

        return view('policies.show', [
            'slug' => $policy,
            'title' => $meta['title'],
            'effective' => $custom === null ? $meta['effective'] : null,
            'lastUpdated' => $custom === null
                ? $meta['last_updated']
                : ($setting->updated_at?->format('F j, Y') ?? $meta['last_updated']),
            'content' => $custom,
            'body' => $body,
            'sections' => $sections,
            'related' => collect(self::POLICIES)
                ->except($policy)
                ->map(fn (array $item) => $item['title'])
                ->all(),
        ]);
    }

    /**
     * Build the table of contents from the built-in partial's numbered
     * `<section id="..."><h2>..</h2>` blocks so the two cannot drift apart.
     *
     * @return array<string, string> anchor id => heading text
     */
    private function sections(string $html): array
    {
        preg_match_all('/<section\s+id="([a-z0-9-]+)"[^>]*>\s*<h2[^>]*>(.*?)<\/h2>/s', $html, $matches, PREG_SET_ORDER);

        $sections = [];
        foreach ($matches as [, $id, $heading]) {
            $sections[$id] = trim(html_entity_decode(strip_tags($heading), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }

        return $sections;
    }

    public function buyerHelp(): View
    {
        return view('buyer.help', [
            'announcements' => Announcement::query()
                ->where('status', 'active')
                ->latest()
                ->limit(5)
                ->get(),
        ]);
    }
}
