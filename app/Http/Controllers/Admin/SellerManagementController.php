<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Seller;
use App\Services\Admin\AccountStatusService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;


class SellerManagementController extends Controller
{


    /*
    |--------------------------------------------------------------------------
    | SELLER LIST
    |--------------------------------------------------------------------------
    */

    public function index(Request $request)
    {

        $query = Seller::with('owner');



        /*
        |--------------------------------------------------------------------------
        | SEARCH
        |--------------------------------------------------------------------------
        */

        if ($request->search) {

            $search = $request->search;


            $query->where(function ($q) use ($search) {

                $q->where('name', 'like', "%{$search}%")
                    ->orWhereHas('owner', function ($user) use ($search) {

                        $user->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");

                    });

            });

        }




        /*
        |--------------------------------------------------------------------------
        | STATUS FILTER
        |--------------------------------------------------------------------------
        */

        if ($request->status) {

            $query->where(
                'status',
                $request->status
            );

        }





        $sellers = $query
            ->latest()
            ->paginate(10)
            ->withQueryString();






        /*
        |--------------------------------------------------------------------------
        | SELLER STATISTICS
        |--------------------------------------------------------------------------
        */

        $stats = [

            'total' => Seller::count(),


            'active' => Seller::where(
                'status',
                'approved'
            )->count(),


            'pending' => Seller::where(
                'status',
                'pending'
            )->count(),


            'suspended' => Seller::where(
                'status',
                'suspended'
            )->count(),

        ];






        return view(
            'admin.sellers.index',
            compact(
                'sellers',
                'stats'
            )
        );

    }







    /*
    |--------------------------------------------------------------------------
    | SELLER PROFILE
    |--------------------------------------------------------------------------
    */

    public function show(Seller $seller)
    {

        $seller->load([
            'owner',
            'products',
            'orders',
            'category',
            'allowedCategories',
        ])->loadCount([
            'violations',
            'warnings',
            'violations as open_violations_count' => fn ($query) => $query->where('status', 'OPEN'),
        ]);

        $categories = Category::query()
            ->where('is_active', true)
            ->whereNull('parent_id')
            ->orderBy('position')
            ->orderBy('name')
            ->get();
        $categoryRows = \App\Support\SellerCategorySchema::ready()
            ? \Illuminate\Support\Facades\DB::table('category_seller')->where('seller_id', $seller->id)->get()->keyBy('category_id')
            : collect();
        $approvedRootIds = app(\App\Services\SellerCategoryService::class)->approvedRootIds($seller);



        return view(
            'admin.sellers.show',
            compact('seller', 'categories', 'categoryRows', 'approvedRootIds')
        );

    }

    public function updateAllowedCategories(Request $request, Seller $seller, \App\Services\SellerCategoryRequestService $requests)
    {
        $active = Rule::exists('categories', 'id')->where(fn ($query) => $query->where('is_active', true)->whereNull('parent_id'));
        $validated = $request->validate([
            // Original form posted categories[] with one value; still accepted.
            'categories' => ['nullable', 'array', 'max:'.\App\Services\SellerCategoryRequestService::MAX_ROOTS],
            'categories.*' => ['integer', 'distinct', $active],
            'primary_category' => ['nullable', 'integer', $active],
        ], [
            'categories.*.exists' => 'Only active main categories can be assigned.',
            'primary_category.exists' => 'Only active main categories can be assigned.',
        ]);

        $extras = array_map('intval', $validated['categories'] ?? []);
        $primary = isset($validated['primary_category']) ? (int) $validated['primary_category'] : ($extras[0] ?? null);
        $requests->assign($seller, $primary, $extras, $request->user());

        return back()->with('success', 'Seller categories updated.');
    }

    public function approveCategoryRequest(Request $request, Seller $seller, \App\Models\Category $category, \App\Services\SellerCategoryRequestService $requests)
    {
        $note = $request->validate(['note' => ['nullable', 'string', 'max:500']])['note'] ?? null;
        $requests->approve($seller, (int) $category->id, $request->user(), $note);

        return back()->with('success', "{$category->name} approved for {$seller->name}.");
    }

    public function rejectCategoryRequest(Request $request, Seller $seller, \App\Models\Category $category, \App\Services\SellerCategoryRequestService $requests)
    {
        $note = $request->validate(['note' => ['required', 'string', 'max:500']], ['note.required' => 'Give the seller a reason for declining.'])['note'];
        $requests->reject($seller, (int) $category->id, $request->user(), $note);

        return back()->with('success', "Request for {$category->name} declined.");
    }







    /*
    |--------------------------------------------------------------------------
    | UPDATE SELLER STATUS
    |--------------------------------------------------------------------------
    */

    public function updateStatus(
        Request $request,
        Seller $seller,
        AccountStatusService $accountStatusService
    ) {


        $request->validate([

            'status'
                => 'required|in:approved,suspended,inactive',

            'reason'
                => 'nullable|required_if:status,suspended,inactive|string|max:1000',

        ]);



        $accountStatusService->changeStatus(
            $seller->owner,
            $request->status === 'approved' ? 'active' : $request->status,
            $request->user(),
            $request->input('reason'),
            'seller_management'
        );



        return back()
            ->with(
                'success',
                'Seller status updated successfully.'
            );

    }

public function search(Request $request)
{

    $query = Seller::with('owner');



    if ($request->search) {

        $search = $request->search;


        $query->where(function ($q) use ($search) {


            $q->where(
                'name',
                'like',
                "%{$search}%"
            )
            ->orWhereHas(
                'owner',
                function ($user) use ($search) {


                    $user->where(
                        'name',
                        'like',
                        "%{$search}%"
                    )
                    ->orWhere(
                        'email',
                        'like',
                        "%{$search}%"
                    );


                }
            );


        });


    }






    if ($request->status) {

        $query->where(
            'status',
            $request->status
        );

    }






    $sellers = $query
        ->latest()
        ->get();






    return view(
        'admin.sellers.partials.table',
        compact('sellers')
    );

}

}
