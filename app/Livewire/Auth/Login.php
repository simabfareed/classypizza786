<?php

namespace App\Livewire\Auth;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Title('Sign in')]
class Login extends Component
{
    public string $email = '';

    public string $password = '';

    public bool $remember = true;

    #[Url(except: '')]
    public string $redirect = '';

    public function login()
    {
        $this->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $key = Str::lower($this->email).'|'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('email', 'Too many attempts. Try again in '.RateLimiter::availableIn($key).' seconds.');

            return null;
        }

        if (! Auth::attempt(['email' => Str::lower($this->email), 'password' => $this->password], $this->remember)) {
            RateLimiter::hit($key, 60);
            $this->addError('email', 'These credentials do not match our records.');

            return null;
        }

        RateLimiter::clear($key);

        // Keep the guest cart across the session regeneration.
        $cart = session('cart');
        session()->regenerate();
        if ($cart) {
            session()->put('cart', $cart);
        }

        Auth::user()->forceFill(['last_login_at' => now()])->save();

        $fallback = Auth::user()->canAccessAdmin() ? route('admin.dashboard') : route('account');
        $target = match ($this->redirect) {
            'checkout' => route('checkout'),
            default => session()->pull('url.intended', $fallback),
        };

        return $this->redirect($target, navigate: ! str_contains($target, '/admin'));
    }

    public function render()
    {
        return view('livewire.auth.login');
    }
}
