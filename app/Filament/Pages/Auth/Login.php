<?php

namespace App\Filament\Pages\Auth;

use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Schemas\Components\Component;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class Login extends BaseLogin
{
    protected const MAKS_PERCOBAAN = 5;

    protected const DURASI_KUNCI_DETIK = 900;

    public function getHeading(): string|Htmlable
    {
        return '';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Masuk dengan akun karyawan Anda untuk melanjutkan.';
    }

    public function authenticate(): ?LoginResponse
    {
        $key = $this->kunciPembatasUntukEmail();

        if (RateLimiter::tooManyAttempts($key, self::MAKS_PERCOBAAN)) {
            $this->lemparKegagalanUmum();
        }

        try {
            $response = parent::authenticate();
        } catch (ValidationException $exception) {
            RateLimiter::hit($key, self::DURASI_KUNCI_DETIK);

            throw $exception;
        }

        if ($response !== null) {
            RateLimiter::clear($key);
        }

        return $response;
    }

    protected function getEmailFormComponent(): Component
    {
        return parent::getEmailFormComponent()->prefixIcon('heroicon-o-envelope');
    }

    protected function getPasswordFormComponent(): Component
    {
        return parent::getPasswordFormComponent()->prefixIcon('heroicon-o-lock-closed');
    }

    protected function kunciPembatasUntukEmail(): string
    {
        $email = mb_strtolower((string) data_get($this->form->getRawState(), 'email', ''));

        return 'login-lockout:'.$email;
    }

    protected function lemparKegagalanUmum(): never
    {
        throw ValidationException::withMessages([
            'data.email' => __('filament-panels::auth/pages/login.messages.failed'),
        ]);
    }
}
