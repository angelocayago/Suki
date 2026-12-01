<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Seller;
use App\Models\User;
use App\Support\SellerCategorySchema;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * One seller account, several admin-approved root categories.
 *
 * Lifecycle of a category_seller row: (none) → pending → approved | rejected.
 * A rejected root may be requested again. Revoking sets status "revoked".
 */
class SellerCategoryRequestService
{
    public const MAX_ROOTS = 5;

    public function __construct(private readonly DomainNotificationService $notifications) {}

    /** Active root categories that a seller could request. */
    public function requestableRoots(Seller $seller)
    {
        $approved = app(SellerCategoryService::class)->approvedRootIds($seller);
        $pending = SellerCategorySchema::ready()
            ? DB::table('category_seller')->where('seller_id', $seller->id)->where('status', 'pending')->pluck('category_id')->map(fn ($id) => (int) $id)->all()
            : [];

        return Category::query()->whereNull('parent_id')->where('is_active', true)
            ->whereNotIn('id', [...$approved, ...$pending])
            ->orderBy('position')->orderBy('name')->get();
    }

    public function request(Seller $seller, int $categoryId, ?string $note): void
    {
        $this->assertReady();
        if ($seller->status !== 'approved') {
            throw ValidationException::withMessages(['category_id' => 'Only approved stores can request additional categories.']);
        }

        DB::transaction(function () use ($seller, $categoryId, $note): void {
            $locked = Seller::query()->lockForUpdate()->findOrFail($seller->id);
            $root = Category::query()->whereKey($categoryId)->whereNull('parent_id')->where('is_active', true)->first();
            if (! $root) {
                throw ValidationException::withMessages(['category_id' => 'Choose an active main category.']);
            }

            $roots = app(SellerCategoryService::class)->approvedRootIds($locked);
            if (in_array($root->id, $roots, true)) {
                throw ValidationException::withMessages(['category_id' => 'Your store is already approved for this category.']);
            }
            if (count($roots) >= self::MAX_ROOTS) {
                throw ValidationException::withMessages(['category_id' => 'A store can sell in at most '.self::MAX_ROOTS.' main categories.']);
            }

            $existing = DB::table('category_seller')->where('seller_id', $locked->id)->where('category_id', $root->id)->lockForUpdate()->first();
            if ($existing?->status === 'pending') {
                throw ValidationException::withMessages(['category_id' => 'You already have a pending request for this category.']);
            }

            $values = [
                'status' => 'pending', 'request_note' => $note ? mb_substr(trim($note), 0, 500) : null,
                'requested_at' => now(), 'decided_by' => null, 'decided_at' => null, 'decision_note' => null, 'updated_at' => now(),
            ];
            $existing
                ? DB::table('category_seller')->where('id', $existing->id)->update($values)
                : DB::table('category_seller')->insert($values + ['seller_id' => $locked->id, 'category_id' => $root->id, 'created_at' => now()]);

            $this->notifications->adminsAfterCommit(
                'Category request',
                "{$locked->name} requested to sell in {$root->name}.",
                ['seller_id' => $locked->id, 'category_id' => $root->id]
            );
        }, 3);
    }

    public function approve(Seller $seller, int $categoryId, User $admin, ?string $note = null): void
    {
        $this->decide($seller, $categoryId, $admin, 'approved', $note);
    }

    public function reject(Seller $seller, int $categoryId, User $admin, string $note): void
    {
        $this->decide($seller, $categoryId, $admin, 'rejected', $note);
    }

    /**
     * Admin direct assignment: one primary root plus optional extra roots.
     * Previously approved extras that are not kept become "revoked".
     *
     * @param array<int, int> $extraRootIds
     */
    public function assign(Seller $seller, ?int $primaryRootId, array $extraRootIds, User $admin): void
    {
        $this->assertAdmin($admin);
        $ids = array_values(array_unique(array_filter([$primaryRootId, ...array_map('intval', $extraRootIds)])));
        if (count($ids) > self::MAX_ROOTS) {
            throw ValidationException::withMessages(['categories' => 'A store can sell in at most '.self::MAX_ROOTS.' main categories.']);
        }
        if ($ids !== [] && Category::query()->whereIn('id', $ids)->whereNull('parent_id')->where('is_active', true)->count() !== count($ids)) {
            throw ValidationException::withMessages(['categories' => 'Only active main categories can be assigned.']);
        }

        DB::transaction(function () use ($seller, $primaryRootId, $ids, $admin): void {
            $locked = Seller::query()->lockForUpdate()->findOrFail($seller->id);
            $locked->update(['category_id' => $primaryRootId]);
            $now = now();

            if (! SellerCategorySchema::ready()) {
                // Pre-migration schema: keep the original single-category behaviour.
                $locked->allowedCategories()->sync($primaryRootId ? [$primaryRootId => ['assigned_by' => $admin->id]] : []);

                return;
            }

            DB::table('category_seller')->where('seller_id', $locked->id)->where('status', 'approved')->whereNotIn('category_id', $ids)
                ->update(['status' => 'revoked', 'decided_by' => $admin->id, 'decided_at' => $now, 'updated_at' => $now]);

            foreach ($ids as $id) {
                DB::table('category_seller')->updateOrInsert(
                    ['seller_id' => $locked->id, 'category_id' => $id],
                    ['assigned_by' => $admin->id, 'status' => 'approved', 'decided_by' => $admin->id, 'decided_at' => $now, 'updated_at' => $now, 'created_at' => $now]
                );
            }
        }, 3);
    }

    private function decide(Seller $seller, int $categoryId, User $admin, string $status, ?string $note): void
    {
        $this->assertReady();
        $this->assertAdmin($admin);

        DB::transaction(function () use ($seller, $categoryId, $admin, $status, $note): void {
            $locked = Seller::query()->lockForUpdate()->findOrFail($seller->id);
            $row = DB::table('category_seller')->where('seller_id', $locked->id)->where('category_id', $categoryId)->lockForUpdate()->first();
            if (! $row || $row->status !== 'pending') {
                throw ValidationException::withMessages(['category' => 'This category request is no longer pending.']);
            }
            if ($status === 'approved' && count(app(SellerCategoryService::class)->approvedRootIds($locked)) >= self::MAX_ROOTS) {
                throw ValidationException::withMessages(['category' => 'This store already has the maximum number of main categories.']);
            }

            DB::table('category_seller')->where('id', $row->id)->update([
                'status' => $status, 'assigned_by' => $status === 'approved' ? $admin->id : $row->assigned_by,
                'decided_by' => $admin->id, 'decided_at' => now(), 'decision_note' => $note ? mb_substr(trim($note), 0, 500) : null, 'updated_at' => now(),
            ]);
            if ($status === 'approved' && ! $locked->category_id) {
                $locked->update(['category_id' => $categoryId]);
            }

            $name = Category::query()->whereKey($categoryId)->value('name');
            $this->notifications->afterCommit(
                (int) $locked->user_id,
                $status === 'approved' ? 'Category approved' : 'Category request declined',
                $status === 'approved'
                    ? "Your store can now list products in {$name}."
                    : "Your request to sell in {$name} was declined.".($note ? " Reason: {$note}" : ''),
                ['seller_id' => $locked->id, 'category_id' => $categoryId]
            );
        }, 3);
    }

    private function assertReady(): void
    {
        if (! SellerCategorySchema::ready()) {
            throw ValidationException::withMessages(['category_id' => 'Multi-category selling is not enabled yet. The database update has not been applied.']);
        }
    }

    private function assertAdmin(User $admin): void
    {
        abort_unless($admin->isAdmin() && $admin->status === 'active' && ! $admin->is_suspended, 403);
    }
}
