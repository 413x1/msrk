<?php

use App\Enums\UserRole;
use App\Models\User;
use App\Models\UserDevice;
use App\Services\DeviceSessionService;
use Illuminate\Http\Request;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;

function fakeGoogleUser(string $email, string $id = 'g-123'): void
{
    $g = (new SocialiteUser)->map(['id' => $id, 'name' => 'Google User', 'email' => $email]);
    Socialite::shouldReceive('driver->user')->andReturn($g);
}

test('daftar dengan data profil lengkap', function () {
    $this->post(route('register.store'), [
        'name' => 'Budi', 'username' => 'budi_01', 'email' => 'budi@example.com', 'phone_wa' => '081234567890',
        'gender' => 'l', 'birth_date' => '2005-01-01', 'password' => 'password123', 'password_confirmation' => 'password123',
    ])->assertRedirect();

    $user = User::where('email', 'budi@example.com')->first();
    expect($user)->not->toBeNull()->and($user->hasRole(UserRole::Peserta))->toBeTrue();
});

test('BR-05 daftar dengan email yang sudah dipakai ditolak', function () {
    User::factory()->create(['email' => 'ada@example.com', 'google_id' => 'g-1', 'password' => null]);

    $this->post(route('register.store'), [
        'name' => 'X', 'username' => 'x_x', 'email' => 'ada@example.com', 'phone_wa' => '081234567890',
        'gender' => 'p', 'birth_date' => '2004-01-01', 'password' => 'password123', 'password_confirmation' => 'password123',
    ])->assertSessionHasErrors(['email' => 'Email sudah digunakan, silakan login.']);
});

test('BR-05 login Google dengan email akun yang ada menggabungkan akun', function () {
    $user = User::factory()->create(['email' => 'sama@example.com']);
    fakeGoogleUser('sama@example.com');

    $this->get(route('google.callback'))->assertRedirect();

    expect($user->fresh()->google_id)->toBe('g-123')
        ->and(User::count())->toBe(1);
    $this->assertAuthenticatedAs($user->fresh());
});

test('login Google baru membuat akun dan meminta lengkapi profil', function () {
    fakeGoogleUser('baru@example.com', 'g-999');

    $this->get(route('google.callback'))->assertRedirect(route('profile.complete'));

    $user = User::where('email', 'baru@example.com')->firstOrFail();
    expect($user->password)->toBeNull()->and($user->hasVerifiedEmail())->toBeTrue();
    $this->get(route('dashboard'))->assertRedirect(route('profile.complete'));
});

test('BR-04 login ke-4 mengakhiri sesi perangkat terlama', function () {
    $user = User::factory()->create();
    $service = app(DeviceSessionService::class);

    foreach (range(1, 4) as $i) {
        $this->travel(1)->minutes();
        $request = Request::create('/');
        $request->setLaravelSession(tap(app('session')->driver())->setId(str_repeat((string) $i, 40)));
        $request->headers->set('User-Agent', 'Mozilla/5.0 (Linux; Android 14) Chrome/120');
        $service->register($user, $request);
    }

    expect(UserDevice::where('user_id', $user->id)->count())->toBe(3)
        ->and(UserDevice::where('session_id', str_repeat('1', 40))->exists())->toBeFalse();
});

test('sesi yang diakhiri dikeluarkan pada request berikutnya', function () {
    config(['msrk.enforce_devices' => true]);
    $user = User::factory()->create();
    UserDevice::create(['user_id' => $user->id, 'session_id' => 'perangkat-lain', 'device_label' => 'x', 'ip' => '1.1.1.1', 'last_active_at' => now()]);

    $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('login'));
    $this->assertGuest();
});
