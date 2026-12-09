<?php

namespace App\Services;

use App\Enums\EntitlementScope;
use App\Enums\EntitlementSource;
use App\Enums\EntitlementStatus;
use App\Enums\ProductType;
use App\Models\Entitlement;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * Access periods (BR-50..BR-53).
 */
class EntitlementService
{
    public function __construct(private AdminActivityLogger $logger) {}

    /**
     * BR-51: satuan, bundling, monthly = 1 month; yearly = 1 year.
     */
    public function endsAtFor(ProductType $type, CarbonImmutable $from): CarbonImmutable
    {
        return $type === ProductType::Yearly ? $from->addYear() : $from->addMonth();
    }

    /**
     * Grant (or extend) entitlements for a product. Returns created/updated entitlements.
     *
     * @return array<int, Entitlement>
     */
    public function grantForProduct(User $user, Product $product, EntitlementSource $source, ?Order $order = null, ?CarbonImmutable $at = null): array
    {
        $at ??= CarbonImmutable::now();

        return match ($product->type) {
            ProductType::Monthly => [$this->grant($user, EntitlementScope::Monthly, null, $product->type, $source, $order, $at)],
            ProductType::Yearly => [$this->grant($user, EntitlementScope::Yearly, null, $product->type, $source, $order, $at)],
            default => $product->items()->with('item')->get()
                ->filter(fn ($pi) => $pi->item !== null)
                ->map(fn ($pi) => $this->grant($user, EntitlementScope::Item, $pi->item, $product->type, $source, $order, $at))
                ->values()->all(),
        };
    }

    /**
     * BR-52: buying something still active extends `ends_at` instead of creating a new entitlement.
     */
    public function grant(User $user, EntitlementScope $scope, ?Model $item, ProductType $durationType, EntitlementSource $source, ?Order $order, CarbonImmutable $at): Entitlement
    {
        $existing = Entitlement::query()
            ->where('user_id', $user->id)
            ->where('scope', $scope)
            ->when($item, fn ($q) => $q->where('item_type', $item->getMorphClass())->where('item_id', $item->getKey()))
            ->when(! $item, fn ($q) => $q->whereNull('item_id'))
            ->where('status', EntitlementStatus::Aktif)
            ->where('ends_at', '>', $at)
            ->lockForUpdate()
            ->first();

        if ($existing) {
            $existing->update([
                'ends_at' => $this->endsAtFor($durationType, CarbonImmutable::parse($existing->ends_at)),
                'order_id' => $order->id ?? $existing->order_id,
            ]);

            return $existing;
        }

        return Entitlement::create([
            'user_id' => $user->id,
            'scope' => $scope,
            'item_type' => $item?->getMorphClass(),
            'item_id' => $item?->getKey(),
            'source' => $source,
            'order_id' => $order?->id,
            'starts_at' => $at,
            'ends_at' => $this->endsAtFor($durationType, $at),
            'status' => EntitlementStatus::Aktif,
        ]);
    }

    public function extend(User $admin, Entitlement $entitlement, CarbonImmutable $endsAt): Entitlement
    {
        $before = $entitlement->ends_at->toIso8601String();
        $entitlement->update([
            'ends_at' => $endsAt,
            'status' => $endsAt->isFuture() ? EntitlementStatus::Aktif : $entitlement->status,
        ]);
        $this->logger->log($admin, 'access.extend', $entitlement, ['ends_at' => ['before' => $before, 'after' => $endsAt->toIso8601String()]]);

        return $entitlement;
    }

    public function reopen(User $admin, Entitlement $entitlement, ?CarbonImmutable $endsAt = null): Entitlement
    {
        $before = $entitlement->status->value;
        $endsAt ??= CarbonImmutable::parse($entitlement->ends_at)->isFuture()
            ? CarbonImmutable::parse($entitlement->ends_at)
            : CarbonImmutable::now()->addMonth();
        $entitlement->update(['status' => EntitlementStatus::Aktif, 'ends_at' => $endsAt]);
        $this->logger->log($admin, 'access.reopen', $entitlement, ['status' => ['before' => $before, 'after' => 'aktif'], 'ends_at' => $endsAt->toIso8601String()]);

        return $entitlement;
    }

    public function close(User $admin, Entitlement $entitlement): Entitlement
    {
        $before = $entitlement->status->value;
        $entitlement->update(['status' => EntitlementStatus::Ditutup]);
        $this->logger->log($admin, 'access.close', $entitlement, ['status' => ['before' => $before, 'after' => 'ditutup']]);

        return $entitlement;
    }

    /**
     * @return array<int, Entitlement>
     */
    public function grantDirect(User $admin, User $user, Product $product): array
    {
        $entitlements = $this->grantForProduct($user, $product, EntitlementSource::Admin);
        $this->logger->log($admin, 'access.grant', $user, [
            'product_id' => $product->id,
            'entitlement_ids' => array_map(fn ($e) => $e->id, $entitlements),
        ]);

        return $entitlements;
    }
}
