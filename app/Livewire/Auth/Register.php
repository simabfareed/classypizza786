<?php

namespace App\Livewire\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Title('Create an account')]
class Register extends Component
{
    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $password = '';

    public string $password_confirmation = '';

    #[Url(except: '')]
    public string $redirect = '';

    public function register()
    {
        $data = $this->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email:rfc|max:191|unique:users,email',
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[+()\d\s.-]{10,}$/'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], ['phone.regex' => 'Please enter a valid phone number.', 'email.unique' => 'An account with this email already exists.']);

        $user = User::create([
            'name' => $data['name'],
            'email' => mb_strtolower($data['email']),
            'phone' => $data['phone'] ?: null,
            'password' => $data['password'],
            'role' => User::ROLE_CUSTOMER,
        ]);

        event(new Registered($user));

        $cart = session('cart');
        Auth::login($user, remember: true);
        session()->regenerate();
        if ($cart) {
            session()->put('cart', $cart);
        }

        return $this->redirect($this->redirect === 'checkout' ? route('checkout') : route('account'), navigate: true);
    }

    public function render()
    {
        return view('livewire.auth.register');
    }
}
