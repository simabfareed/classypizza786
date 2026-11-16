<?php

namespace App\Livewire\Store;

use App\Models\Subscriber;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Validate;
use Livewire\Component;

class NewsletterForm extends Component
{
    #[Validate('required|email:rfc|max:191')]
    public string $email = '';

    public bool $subscribed = false;

    public function subscribe(): void
    {
        $this->validate();

        $key = 'subscribe:'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('email', 'Too many attempts. Please try again in a minute.');

            return;
        }

        RateLimiter::hit($key, 60);

        Subscriber::firstOrCreate(['email' => mb_strtolower(trim($this->email))], ['source' => 'website']);

        $this->subscribed = true;
        $this->reset('email');
    }

    public function render()
    {
        return view('livewire.store.newsletter-form');
    }
}
