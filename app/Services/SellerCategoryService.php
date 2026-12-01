<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Seller;
use Illuminate\Support\Collection;

class SellerCategoryService
{
    /**
     * Root categories this seller may sell in: the primary sellers.category_id
     * plus extra roots an administrator approved (category_seller.status =
     * 'approved'). Legacy pivot rows without an approval status grant nothing.
     *
     * @return array<int, int>
     */
    public function approvedRootIds(Seller $seller): array
    {
        $roots = $seller->category_id ? [(int) $seller->category_id] : [];
        if (\App\Support\SellerCategorySchema::ready() && $seller->exists) {
            $extra = \Illuminate\Support\Facades\DB::table('category_seller')
                ->join('categories', 'categories.id', '=', 'category_seller.category_id')
                ->where('category_seller.seller_id', $seller->id)
                ->where('category_seller.status', 'approved')
                ->whereNull('categories.parent_id')
                ->pluck('category_seller.category_id')
                ->map(fn ($id) => (int) $id)
                ->all();
            $roots = array_values(array_unique([...$roots, ...$extra]));
        }

        return $roots;
    }

    /**
     * Return active descendants of every approved root category, primary
     * root first. Products must use a subcategory, never a bare root.
     */
    public function allowedCategories(Seller $seller): Collection
    {
        $roots = $this->approvedRootIds($seller);
        if ($roots === []) {
            return collect();
        }

        $categories = Category::query()
            ->where('is_active', true)
            ->orderBy('position')
            ->orderBy('name')
            ->get();

        $byId = $categories->keyBy('id');
        $roots = array_values(array_filter($roots, fn (int $id) => $byId->has($id)));
        if ($roots === []) {
            return collect();
        }

        $children = $categories->groupBy(fn (Category $category) => (int) ($category->parent_id ?? 0));
        $allowed = collect();
        $visited = [];
        $multiRoot = count($roots) > 1;
        $visit = function (int $categoryId, int $depth, string $rootName = '') use (&$visit, &$visited, $byId, $children, $allowed, $multiRoot): void {
            if (isset($visited[$categoryId])) {
                return;
            }

            $category = $byId->get($categoryId);
            if (! $category) {
                return;
            }

            $visited[$categoryId] = true;
            $label = str_repeat('-- ', max(0, $depth - 1)).$category->name;
            $category->setAttribute('display_name', $depth === 0 ? $category->name
                : ($multiRoot ? $rootName.' › '.$label : str_repeat('-- ', $depth).$category->name));
            $category->setAttribute('root_name', $depth === 0 ? $category->name : $rootName);
            if ($depth > 0) {
                $allowed->push($category);
            }

            foreach ($children->get($categoryId, collect()) as $child) {
                $visit((int) $child->id, $depth + 1, $depth === 0 ? $category->name : $rootName);
            }
        };

        foreach ($roots as $rootId) {
            $visit($rootId, 0, (string) $byId->get($rootId)?->name);
        }

        return $allowed;
    }

    public function allows(Seller $seller, int $categoryId): bool
    {
        return $this->allowedCategories($seller)
            ->contains(fn (Category $category) => (int) $category->id === $categoryId);
    }
}
