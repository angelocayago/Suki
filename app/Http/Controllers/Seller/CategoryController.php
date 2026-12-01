<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Seller;
use App\Services\SellerCategoryRequestService;
use App\Services\SellerCategoryService;
use App\Support\SellerCategorySchema;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Seller view of the store's main categories and requests for more. */
class CategoryController extends Controller
{
    public function index(Request $request, SellerCategoryService $categories, SellerCategoryRequestService $requests): View
    {
        $seller = $this->seller($request);
        $approvedIds = $categories->approvedRootIds($seller);
        $approved = Category::query()->whereIn('id', $approvedIds)->get()
            ->sortBy(fn (Category $c) => $c->id === (int) $seller->category_id ? -1 : array_search($c->id, $approvedIds, true))->values();
        $subcategoryCounts = $categories->allowedCategories($seller)->groupBy('root_name')->map->count();

        $history = SellerCategorySchema::ready()
            ? DB::table('category_seller')->join('categories', 'categories.id', '=', 'category_seller.category_id')
                ->where('category_seller.seller_id', $seller->id)->whereNotNull('category_seller.requested_at')
                ->orderByDesc('category_seller.requested_at')
                ->get(['categories.name', 'category_seller.status', 'category_seller.request_note', 'category_seller.requested_at', 'category_seller.decided_at', 'category_seller.decision_note'])
            : collect();

        return view('seller.categories', [
            'seller' => $seller,
            'approved' => $approved,
            'subcategoryCounts' => $subcategoryCounts,
            'history' => $history,
            'requestable' => $requests->requestableRoots($seller),
            'enabled' => SellerCategorySchema::ready(),
            'maxRoots' => SellerCategoryRequestService::MAX_ROOTS,
        ]);
    }

    public function store(Request $request, SellerCategoryRequestService $requests): RedirectResponse
    {
        $seller = $this->seller($request);
        $data = $request->validate([
            'category_id' => ['required', 'integer'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);
        $requests->request($seller, (int) $data['category_id'], $data['note'] ?? null);

        return redirect()->route('seller.categories.index')->with('success', 'Request sent. An administrator will review it.');
    }

    private function seller(Request $request): Seller
    {
        return $request->user()->sellers()->where('status', 'approved')->firstOrFail();
    }
}
