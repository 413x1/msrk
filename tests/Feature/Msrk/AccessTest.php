<?php

use App\Enums\EntitlementSource;
use App\Enums\EntitlementStatus;
use App\Enums\SubmitReason;
use App\Models\Course;
use App\Models\Entitlement;
use App\Models\Product;
use App\Models\User;
use App\Services\AccessService;
use App\Services\AttemptService;
use App\Services\EntitlementService;

beforeEach(fn () => $this->access = app(AccessService::class));

test('BR-41 gratis: login bisa akses, tamu tidak', function () {
    $course = Course::factory()->withAccess(['gratis'])->create();

    expect($this->access->canAccess(User::factory()->create(), $course))->toBeTrue()
        ->and($this->access->canAccess(null, $course))->toBeFalse();
});

test('satuan: akses selama ends_at, hilang setelahnya', function () {
    $course = Course::factory()->withAccess(['satuan'])->create();
    $user = User::factory()->create();
    $product = Product::factory()->create();
    $product->items()->create(['item_type' => 'course', 'item_id' => $course->id]);

    expect($this->access->canAccess($user, $course))->toBeFalse();
    app(EntitlementService::class)->grantForProduct($user, $product, EntitlementSource::Admin);
    expect($this->access->canAccess($user, $course))->toBeTrue();

    $this->travel(32)->days();
    expect($this->access->canAccess($user, $course))->toBeFalse();
});

test('BR-42 bulanan membuka konten bulanan saja; tahunan membuka tahunan saja', function () {
    $monthlyContent = Course::factory()->withAccess(['bulanan'])->create();
    $yearlyContent = Course::factory()->withAccess(['tahunan'])->create();
    $user = User::factory()->create();

    app(EntitlementService::class)->grantForProduct($user, Product::factory()->create(['type' => 'yearly']), EntitlementSource::Admin);
    expect($this->access->canAccess($user, $yearlyContent))->toBeTrue()
        ->and($this->access->canAccess($user, $monthlyContent))->toBeFalse();

    $other = User::factory()->create();
    app(EntitlementService::class)->grantForProduct($other, Product::factory()->create(['type' => 'monthly']), EntitlementSource::Admin);
    expect($this->access->canAccess($other, $monthlyContent))->toBeTrue()
        ->and($this->access->canAccess($other, $yearlyContent))->toBeFalse();
});

test('BR-40 konten multi kategori', function () {
    $course = Course::factory()->withAccess(['satuan', 'bulanan'])->create();
    $user = User::factory()->create();
    app(EntitlementService::class)->grantForProduct($user, Product::factory()->create(['type' => 'monthly']), EntitlementSource::Admin);

    expect($this->access->canAccess($user, $course))->toBeTrue();
});

test('BR-52 pembelian ulang memperpanjang ends_at', function () {
    $course = Course::factory()->withAccess(['satuan'])->create();
    $user = User::factory()->create();
    $product = Product::factory()->create();
    $product->items()->create(['item_type' => 'course', 'item_id' => $course->id]);
    $service = app(EntitlementService::class);

    [$first] = $service->grantForProduct($user, $product, EntitlementSource::Admin);
    $firstEnd = $first->ends_at;
    $service->grantForProduct($user, $product, EntitlementSource::Admin);

    expect(Entitlement::count())->toBe(1)
        ->and($first->fresh()->ends_at->equalTo($firstEnd->addMonth()))->toBeTrue();
});

test('BR-54 riwayat nilai tetap bisa dilihat setelah akses habis', function () {
    $owner = admin();
    $q = makeQuestion($owner, [5, 0]);
    $ts = makeTestSet($owner, ['A' => [$q]], [], ['satuan']);
    $user = User::factory()->create();
    $product = Product::factory()->create();
    $product->items()->create(['item_type' => 'test_set', 'item_id' => $ts->id]);
    app(EntitlementService::class)->grantForProduct($user, $product, EntitlementSource::Admin);

    $attempt = app(AttemptService::class)->start($user, $ts);
    app(AttemptService::class)->submit($attempt, SubmitReason::Manual);

    $this->travel(40)->days();
    $this->artisan('msrk:expire-entitlements');
    expect(Entitlement::first()->status)->toBe(EntitlementStatus::Habis)
        ->and($this->access->canAccess($user, $ts))->toBeFalse();

    $this->actingAs($user)->get(route('attempts.result', $attempt))->assertOk();
});

test('BR-15 materi berurutan terkunci sampai materi sebelumnya selesai', function () {
    $course = Course::factory()->withAccess(['gratis'])->create(['is_sequential' => true]);
    $subject = $course->subjects()->create(['title' => 'S', 'sort_order' => 0]);
    $author = teacher();
    $m1 = $subject->materials()->create(['author_id' => $author->id, 'title' => '1', 'sort_order' => 1, 'status' => 'terbit']);
    $m2 = $subject->materials()->create(['author_id' => $author->id, 'title' => '2', 'sort_order' => 2, 'status' => 'terbit']);
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('materials.show', $m2))->assertRedirect(route('courses.show', $course));
    $this->actingAs($user)->post(route('materials.complete', $m1))->assertRedirect();
    $this->actingAs($user)->get(route('materials.show', $m2))->assertOk();
});

test('materi draf tidak bisa dibuka peserta', function () {
    $course = Course::factory()->withAccess(['gratis'])->create();
    $subject = $course->subjects()->create(['title' => 'S']);
    $m = $subject->materials()->create(['author_id' => teacher()->id, 'title' => 'Draf', 'status' => 'draf']);

    expect($this->access->canAccess(User::factory()->create(), $m))->toBeFalse();
});
