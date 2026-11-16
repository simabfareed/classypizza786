<?php

namespace App\Livewire\Store;

use App\Mail\OrderPlaced;
use App\Models\Order;
use App\Models\User;
use App\Services\Cart;
use App\Services\OrderPlacer;
use App\Services\Settings;
use App\Services\StoreHours;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;
use Throwable;

#[Title('Checkout')]
class Checkout extends Component
{
    public string $fulfillment = 'pickup';

    public string $when = 'asap';          // asap | later

    public string $scheduledFor = '';

    public string $name = '';

    public string $phone = '';

    public string $email = '';

    public string $address = '';

    public string $unit = '';

    public string $postalCode = '';

    public string $deliveryInstructions = '';

    public string $notes = '';

    public string $paymentMethod = 'cash';

    public string $couponInput = '';

    public bool $createAccount = false;

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(Cart $cart, StoreHours $hours): void
    {
        $this->fulfillment = $cart->fulfillment();
        $this->couponInput = (string) $cart->couponCode();

        // Customer details start empty (placeholders only) — even when signed in.

        if (! $hours->isOpen()) {
            $this->when = 'later';
        }
    }

    #[On('cart-updated')]
    public function syncFromCart(): void
    {
        $this->fulfillment = app(Cart::class)->fulfillment();
        unset($this->lines, $this->totals);
    }

    public function updatedFulfillment(string $value): void
    {
        $cart = app(Cart::class);
        $cart->setFulfillment($value);
        $this->fulfillment = $cart->fulfillment();
        $this->dispatch('cart-updated');
    }

    public function applyCoupon(Cart $cart): void
    {
        $this->resetErrorBag('coupon');

        if (blank($this->couponInput)) {
            $this->addError('coupon', 'Enter a coupon code.');

            return;
        }

        try {
            $coupon = $cart->applyCoupon($this->couponInput);
        } catch (ValidationException $e) {
            $this->addError('coupon', $e->validator->errors()->first('coupon'));

            return;
        }

        $this->couponInput = $coupon->code;
        unset($this->totals);
        $this->dispatch('cart-updated');
        $this->dispatch('toast', message: "Coupon {$coupon->code} applied — {$coupon->label()}!");
    }

    public function removeCoupon(Cart $cart): void
    {
        $cart->removeCoupon();
        $this->couponInput = '';
        unset($this->totals);
        $this->dispatch('cart-updated');
    }

    #[Computed]
    public function lines()
    {
        return app(Cart::class)->lines();
    }

    #[Computed]
    public function totals(): array
    {
        return app(Cart::class)->totals($this->fulfillment);
    }

    #[Computed]
    public function slots()
    {
        return app(StoreHours::class)->slots();
    }

    protected function rules(): array
    {
        $guestCreating = ! Auth::check() && $this->createAccount;

        return [
            'fulfillment' => ['required', Rule::in(app(Cart::class)->availableFulfillments())],
            'when' => ['required', Rule::in(['asap', 'later'])],
            'scheduledFor' => [Rule::requiredIf($this->when === 'later'), 'nullable', 'string'],
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[+()\d\s.-]{10,}$/'],
            'email' => array_filter(['required', 'email:rfc', 'max:191', $guestCreating ? Rule::unique('users', 'email') : null]),
            'address' => [Rule::requiredIf($this->fulfillment === 'delivery'), 'nullable', 'string', 'max:191'],
            'unit' => ['nullable', 'string', 'max:50'],
            'postalCode' => [Rule::requiredIf($this->fulfillment === 'delivery'), 'nullable', 'regex:/^[A-Za-z]\d[A-Za-z][ -]?\d[A-Za-z]\d$/'],
            'deliveryInstructions' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:500'],
            'paymentMethod' => ['required', Rule::in(array_keys(Order::PAYMENT_METHODS))],
            'password' => $guestCreating ? ['required', 'confirmed', Password::min(8)] : ['nullable'],
        ];
    }

    protected function messages(): array
    {
        return [
            'phone.regex' => 'Please enter a valid phone number.',
            'postalCode.regex' => 'Please enter a valid postal code (e.g. T2A 0A7).',
            'email.unique' => 'An account with this email already exists — please sign in instead.',
            'scheduledFor.required' => 'Please choose a time for your order.',
        ];
    }

    protected function validationAttributes(): array
    {
        return ['postalCode' => 'postal code', 'scheduledFor' => 'time', 'paymentMethod' => 'payment method'];
    }

    public function placeOrder(OrderPlacer $placer, Settings $settings)
    {
        $this->validate();

        $user = Auth::user();

        try {
            if (! $user && $this->createAccount) {
                $user = User::create([
                    'name' => $this->name,
                    'email' => mb_strtolower($this->email),
                    'phone' => $this->phone,
                    'password' => $this->password,
                    'role' => User::ROLE_CUSTOMER,
                ]);

                Auth::login($user, remember: true);
                session()->regenerate();
            }

            $order = $placer->place([
                'name' => $this->name,
                'phone' => $this->phone,
                'email' => mb_strtolower($this->email),
                'fulfillment' => $this->fulfillment,
                'address' => $this->address,
                'unit' => $this->unit,
                'postal_code' => strtoupper(trim($this->postalCode)),
                'delivery_instructions' => $this->deliveryInstructions,
                'notes' => $this->notes,
                'payment_method' => $this->paymentMethod,
                'scheduled_for' => $this->when === 'later' ? $this->scheduledFor : null,
            ], $user);
        } catch (ValidationException $e) {
            // Map service-level keys onto this form's field names.
            $map = ['scheduled_for' => 'scheduledFor', 'postal_code' => 'postalCode'];

            foreach ($e->errors() as $key => $messages) {
                foreach ($messages as $message) {
                    $this->addError($map[$key] ?? $key, $message);
                }
            }

            unset($this->lines, $this->totals);

            return null;
        }

        $this->sendConfirmation($order->load('items'), $settings);

        // No 'cart-updated' dispatch here: the next page renders a fresh (empty) cart.

        return $this->redirect($order->trackingUrl().'&placed=1', navigate: true);
    }

    private function sendConfirmation(Order $order, Settings $settings): void
    {
        try {
            if ($order->customer_email) {
                Mail::to($order->customer_email)->send(new OrderPlaced($order));
            }

            if (filled($settings->get('email'))) {
                Mail::to($settings->get('email'))->send(new OrderPlaced($order, forStore: true));
            }
        } catch (Throwable $e) {
            // Never fail an order because email is misconfigured.
            Log::warning('Order confirmation email failed', ['order' => $order->order_number, 'error' => $e->getMessage()]);
        }
    }

    public function render()
    {
        return view('livewire.store.checkout', [
            'store' => app(Settings::class),
            'isOpen' => app(StoreHours::class)->isOpen(),
            'fulfillments' => app(Cart::class)->availableFulfillments(),
        ]);
    }
}
