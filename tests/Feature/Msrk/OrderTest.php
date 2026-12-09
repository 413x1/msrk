<?php

use App\Enums\EntitlementScope;
use App\Enums\OrderStatus;
use App\Models\AdminActivityLog;
use App\Models\Entitlement;
use App\Models\Order;
use App\Models\Product;
use App\Models\TestSet;
use App\Models\User;
use App\Notifications\OrderCreated;
use App\Notifications\OrderStatusChanged;
use App\Services\OrderService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Notification::fake();
    Storage::fake('local');
    bank();
    $this->testSet = TestSet::factory()->withAccess(['satuan'])->create();
    $this->product = Product::factory()->create(['price' => 75000]);
    $this->product->items()->create(['item_type' => 'test_set', 'item_id' => $this->testSet->id]);
    $this->user = User::factory()->create();
    $this->admin = admin();
});

function placeOrder($test): Order
{
    $test->actingAs($test->user)->post(route('orders.store'), ['product_id' => $test->product->id, 'amount' => 1]);

    return Order::latest('id')->firstOrFail();
}

test('BR-49 nominal pesanan = snapshot harga server, bukan input browser', function () {
    $order = placeOrder($this);
    $this->product->update(['price' => 99000]);

    expect($order->amount)->toBe(75000)
        ->and($order->status)->toBe(OrderStatus::MenungguBukti);
    Notification::assertSentTo($this->user, OrderCreated::class);
});

test('BR-06 email belum diverifikasi tidak bisa membuat pesanan', function () {
    $unverified = User::factory()->unverified()->create();

    $this->actingAs($unverified)->post(route('orders.store'), ['product_id' => $this->product->id])->assertRedirect(route('verification.notice'));
    expect(Order::count())->toBe(0);
});

test('harga guru belum disetujui tidak bisa dibeli', function () {
    $pending = Product::factory()->create(['price' => null, 'proposed_price' => 10000, 'price_status' => 'menunggu']);

    $this->actingAs($this->user)->post(route('orders.store'), ['product_id' => $pending->id]);
    expect(Order::count())->toBe(0);
});

test('BR-46 pesanan kedaluwarsa setelah 1 jam tanpa bukti', function () {
    $order = placeOrder($this);
    $this->travel(61)->minutes();

    $this->artisan('msrk:expire-unpaid-orders')->assertSuccessful();
    expect($order->fresh()->status)->toBe(OrderStatus::Kedaluwarsa);

    $this->actingAs($this->user)->post(route('orders.proof', $order), ['proof' => UploadedFile::fake()->image('bukti.jpg')]);
    expect($order->fresh()->proof_path)->toBeNull();
});

test('BR-50/51 verifikasi membuat entitlement 1 bulan mulai waktu verifikasi', function () {
    $order = placeOrder($this);
    $this->actingAs($this->user)->post(route('orders.proof', $order), ['proof' => UploadedFile::fake()->image('bukti.jpg')]);
    expect($order->fresh()->status)->toBe(OrderStatus::MenungguVerifikasi);

    $this->travel(2)->hours();
    $this->actingAs($this->admin)->post(route('admin.orders.verify', $order))->assertRedirect();

    $e = Entitlement::sole();
    expect($e->scope)->toBe(EntitlementScope::Item)
        ->and($e->starts_at->equalTo($order->fresh()->verified_at))->toBeTrue()
        ->and($e->ends_at->equalTo($e->starts_at->addMonth()))->toBeTrue()
        ->and(AdminActivityLog::where('action', 'order.verify')->exists())->toBeTrue();
    Notification::assertSentTo($this->user, OrderStatusChanged::class);
});

test('langganan tahunan berlaku 1 tahun', function () {
    $yearly = Product::factory()->create(['type' => 'yearly', 'price' => 500000]);
    $this->actingAs($this->user)->post(route('orders.store'), ['product_id' => $yearly->id]);
    $order = Order::latest('id')->first();
    app(OrderService::class)->uploadProof($order, UploadedFile::fake()->image('b.png'));
    app(OrderService::class)->verify($this->admin, $order);

    $e = Entitlement::sole();
    expect($e->scope)->toBe(EntitlementScope::Yearly)
        ->and($e->ends_at->equalTo($e->starts_at->addYear()))->toBeTrue();
});

test('verifikasi ganda tidak membuat entitlement ganda', function () {
    $order = placeOrder($this);
    app(OrderService::class)->uploadProof($order, UploadedFile::fake()->image('b.png'));

    app(OrderService::class)->verify($this->admin, $order);
    app(OrderService::class)->verify($this->admin, $order);

    expect(Entitlement::count())->toBe(1);
});

test('tolak pesanan tidak membuat entitlement', function () {
    $order = placeOrder($this);
    app(OrderService::class)->uploadProof($order, UploadedFile::fake()->image('b.png'));

    $this->actingAs($this->admin)->post(route('admin.orders.reject', $order), ['note' => 'Nominal tidak sesuai']);

    expect($order->fresh()->status)->toBe(OrderStatus::Ditolak)
        ->and(Entitlement::count())->toBe(0);
});

test('upload bukti maksimal 2 MB', function () {
    $order = placeOrder($this);

    $this->actingAs($this->user)
        ->post(route('orders.proof', $order), ['proof' => UploadedFile::fake()->create('bukti.pdf', 3000, 'application/pdf')])
        ->assertSessionHasErrors('proof');
});

test('peserta lain tidak bisa melihat pesanan', function () {
    $order = placeOrder($this);

    $this->actingAs(User::factory()->create())->get(route('orders.show', $order))->assertForbidden();
});
