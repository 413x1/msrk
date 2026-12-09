<?php

use App\Enums\ContentStatus;
use App\Models\Course;
use App\Models\Material;
use App\Models\Product;
use App\Models\TestSet;
use App\Models\User;

test('BR-12 guru tidak bisa mengedit materi guru lain di kursus yang sama', function () {
    $a = teacher();
    $b = teacher();
    $course = Course::factory()->create();
    $course->teachers()->sync([$a->id, $b->id]);
    $subject = $course->subjects()->create(['title' => 'S']);
    $material = $subject->materials()->create(['author_id' => $a->id, 'title' => 'Milik A', 'status' => 'draf']);

    $this->actingAs($b)->put(route('teacher.materials.update', $material), ['title' => 'Diubah B'])->assertForbidden();
    $this->actingAs($a)->put(route('teacher.materials.update', $material), ['title' => 'Diubah A'])->assertRedirect();
    expect($material->fresh()->title)->toBe('Diubah A');
});

test('BR-11 materi guru berstatus draf, materi admin langsung terbit', function () {
    $t = teacher();
    $course = Course::factory()->create();
    $course->teachers()->sync([$t->id]);
    $subject = $course->subjects()->create(['title' => 'S']);

    $this->actingAs($t)->post(route('teacher.materials.store', $subject), ['title' => 'Guru']);
    $this->actingAs(admin())->post(route('teacher.materials.store', $subject), ['title' => 'Admin']);

    expect(Material::where('title', 'Guru')->first()->status)->toBe(ContentStatus::Draf)
        ->and(Material::where('title', 'Admin')->first()->status)->toBe(ContentStatus::Terbit);
});

test('BR-44 guru hanya bisa membundel test set miliknya', function () {
    $t = teacher();
    $own = TestSet::factory()->create(['owner_id' => $t->id]);
    $own2 = TestSet::factory()->create(['owner_id' => $t->id]);
    $other = TestSet::factory()->create();

    $this->actingAs($t)->post(route('teacher.products.store'), [
        'type' => 'bundle', 'title' => 'Bundel', 'price' => 10000, 'items' => ['test_set:'.$own->id, 'test_set:'.$other->id],
    ])->assertSessionHasErrors('items');

    $this->actingAs($t)->post(route('teacher.products.store'), [
        'type' => 'bundle', 'title' => 'Bundel', 'price' => 10000, 'items' => ['test_set:'.$own->id, 'test_set:'.$own2->id],
    ])->assertSessionHasNoErrors();
});

test('BR-43 harga guru tidak berlaku sebelum disetujui admin', function () {
    $t = teacher();
    $ts = TestSet::factory()->create(['owner_id' => $t->id]);

    $this->actingAs($t)->post(route('teacher.products.store'), [
        'type' => 'single', 'title' => 'Satuan', 'price' => 30000, 'items' => ['test_set:'.$ts->id],
    ]);
    $product = Product::sole();
    expect($product->price)->toBeNull()->and($product->proposed_price)->toBe(30000)->and($product->isPurchasable())->toBeFalse();

    $this->actingAs(admin())->post(route('admin.approvals.approve', ['type' => 'price', 'id' => $product->id]));
    expect($product->fresh()->price)->toBe(30000)->and($product->fresh()->isPurchasable())->toBeTrue();
});

test('endpoint admin menolak non-admin', function () {
    $this->actingAs(User::factory()->create())->get(route('admin.dashboard'))->assertForbidden();
    $this->actingAs(teacher())->get(route('admin.orders.index'))->assertForbidden();
    $this->actingAs(admin())->get(route('admin.dashboard'))->assertOk();
});

test('peserta biasa tidak bisa membuka area guru', function () {
    $this->actingAs(User::factory()->create())->get(route('teacher.questions.index'))->assertForbidden();
});

test('pengajuan guru disetujui admin menambah role guru', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->post(route('teacher-application.store'), ['profile' => str_repeat('Saya pengajar matematika. ', 3)]);
    $application = $user->teacherApplications()->sole();

    $this->actingAs(admin())->post(route('admin.applications.approve', $application));

    expect($user->fresh()->isTeacher())->toBeTrue();
});
