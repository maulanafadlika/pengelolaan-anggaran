<?php

use App\Filament\Pages\Auth\Login;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;

it('FR-01 mengautentikasi pengguna dengan email dan password yang benar', function () {
    $user = User::factory()->create([
        'password' => 'password',
        'is_active' => true,
    ]);

    Livewire::test(Login::class)
        ->fillForm(['email' => $user->email, 'password' => 'password'])
        ->call('authenticate');

    $this->assertAuthenticatedAs($user);
});

it('FR-01 menolak login dengan password salah dan pesan umum', function () {
    $user = User::factory()->create([
        'password' => 'password',
        'is_active' => true,
    ]);

    Livewire::test(Login::class)
        ->fillForm(['email' => $user->email, 'password' => 'salah'])
        ->call('authenticate')
        ->assertHasFormErrors(['email']);

    $this->assertGuest();
});

it('FR-02 mengunci akun selama 15 menit setelah 5 kali login gagal berturut-turut', function () {
    $user = User::factory()->create([
        'password' => 'password',
        'is_active' => true,
    ]);

    for ($i = 0; $i < 5; $i++) {
        Livewire::test(Login::class)
            ->fillForm(['email' => $user->email, 'password' => 'salah'])
            ->call('authenticate');
    }

    $key = 'login-lockout:'.mb_strtolower($user->email);

    expect(RateLimiter::tooManyAttempts($key, 5))->toBeTrue();

    Livewire::test(Login::class)
        ->fillForm(['email' => $user->email, 'password' => 'password'])
        ->call('authenticate');

    $this->assertGuest();
});

it('FR-01 menolak login akun yang nonaktif', function () {
    $user = User::factory()->create([
        'password' => 'password',
        'is_active' => false,
    ]);

    Livewire::test(Login::class)
        ->fillForm(['email' => $user->email, 'password' => 'password'])
        ->call('authenticate');

    $this->assertGuest();
});
