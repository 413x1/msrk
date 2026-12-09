<?php

namespace App\Services;

use App\Enums\EntitlementSource;
use App\Enums\OrderStatus;
use App\Exceptions\DomainException;
use App\Models\BankAccount;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Notifications\OrderCreated;
use App\Notifications\OrderStatusChanged;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Manual payment flow (BR-45..BR-53).
 */
class OrderService
{
    public function __construct(
        private EntitlementService $entitlements,
        private AdminActivityLogger $logger,
        private FileService $files,
    ) {}

    public function create(User $user, Product $product): Order
    {
        if (! $user->hasVerifiedEmail()) {
            throw new DomainException('Verifikasi email dulu sebelum membeli.', 403); // BR-06
        }
        if (! $product->isPurchasable()) {
            throw new DomainException('Produk ini belum bisa dibeli.');
        }

        $bank = BankAccount::query()->where('is_active', true)->orderBy('id')->first();
        if ($bank === null) {
            throw new DomainException('Rekening tujuan belum tersedia. Silakan hubungi admin.');
        }

        $order = Order::create([
            'invoice_number' => $this->nextInvoiceNumber(),
            'user_id' => $user->id,
            'product_id' => $product->id,
            'amount' => $product->price, // BR-49: snapshot from server, never from the browser
            'bank_account_id' => $bank->id,
            'status' => OrderStatus::MenungguBukti,
            'expires_at' => now()->addHour(), // BR-46
        ]);

        $user->notify(new OrderCreated($order));

        return $order;
    }

    public function nextInvoiceNumber(): string
    {
        do {
            $number = 'INV-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
        } while (Order::where('invoice_number', $number)->exists());

        return $number;
    }

    public function isExpired(Order $order): bool
    {
        return $order->status === OrderStatus::Kedaluwarsa
            || ($order->status === OrderStatus::MenungguBukti && $order->expires_at->isPast());
    }

    public function uploadProof(Order $order, UploadedFile $file): Order
    {
        if ($this->isExpired($order)) {
            if ($order->status === OrderStatus::MenungguBukti) {
                $order->update(['status' => OrderStatus::Kedaluwarsa]);
            }
            throw new DomainException('Pesanan sudah kedaluwarsa, silakan buat pesanan baru.');
        }
        if ($order->status !== OrderStatus::MenungguBukti) {
            throw new DomainException('Bukti transfer untuk pesanan ini sudah diterima.');
        }

        $order->update([
            'proof_path' => $this->files->store($file, 'proofs'),
            'status' => OrderStatus::MenungguVerifikasi,
        ]);

        return $order;
    }

    /**
     * Idempotent: a second verification does not create duplicate entitlements.
     */
    public function verify(User $admin, Order $order): Order
    {
        $changed = DB::transaction(function () use ($admin, $order) {
            /** @var Order $locked */
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($locked->status !== OrderStatus::MenungguVerifikasi) {
                return false;
            }

            $now = CarbonImmutable::now();
            $locked->update([
                'status' => OrderStatus::Diverifikasi,
                'verified_by' => $admin->id,
                'verified_at' => $now,
            ]);

            $this->entitlements->grantForProduct($locked->user, $locked->product, EntitlementSource::Order, $locked, $now);
            $this->logger->log($admin, 'order.verify', $locked, ['status' => ['before' => 'menunggu_verifikasi', 'after' => 'diverifikasi']]);

            return true;
        });

        $order->refresh();
        if ($changed) {
            $order->user->notify(new OrderStatusChanged($order));
        }

        return $order;
    }

    public function reject(User $admin, Order $order, string $note): Order
    {
        $changed = DB::transaction(function () use ($admin, $order, $note) {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            if ($locked->status !== OrderStatus::MenungguVerifikasi) {
                return false;
            }
            $locked->update([
                'status' => OrderStatus::Ditolak,
                'verified_by' => $admin->id,
                'verified_at' => now(),
                'reject_note' => $note,
            ]);
            $this->logger->log($admin, 'order.reject', $locked, ['note' => $note]);

            return true;
        });

        $order->refresh();
        if ($changed) {
            $order->user->notify(new OrderStatusChanged($order));
        }

        return $order;
    }

    /**
     * Scheduled: orders without proof for more than 1 hour expire.
     */
    public function expireUnpaid(): int
    {
        return Order::query()
            ->where('status', OrderStatus::MenungguBukti)
            ->where('expires_at', '<=', now())
            ->update(['status' => OrderStatus::Kedaluwarsa, 'updated_at' => now()]);
    }
}
