<?php

namespace App\Livewire\Account;

use App\Models\MenuItem;
use App\Models\Order;
use App\Services\Cart;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('My Account')]
class Dashboard extends Component
{
    use WithPagination;

    #[Url(except: 'orders')]
    public string $tab = 'orders';

    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $address = '';

    public string $address_unit = '';

    public string $postal_code = '';

    public string $delivery_instructions = '';

    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(): void
    {
        $user = Auth::user();
        $this->fill($user->only(['name', 'email']));
        $this->phone = (string) $user->phone;
        $this->address = (string) $user->address;
        $this->address_unit = (string) $user->address_unit;
        $this->postal_code = (string) $user->postal_code;
        $this->delivery_instructions = (string) $user->delivery_instructions;
    }

    public function saveProfile(): void
    {
        $user = Auth::user();

        $data = $this->validate([
            'name' => 'required|string|max:100',
            'email' => ['required', 'email:rfc', 'max:191', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[+()\d\s.-]{10,}$/'],
            'address' => 'nullable|string|max:191',
            'address_unit' => 'nullable|string|max:50',
            'postal_code' => ['nullable', 'regex:/^[A-Za-z]\d[A-Za-z][ -]?\d[A-Za-z]\d$/'],
            'delivery_instructions' => 'nullable|string|max:500',
        ], ['phone.regex' => 'Please enter a valid phone number.', 'postal_code.regex' => 'Please enter a valid postal code.']);

        $data['email'] = mb_strtolower($data['email']);
        $data['postal_code'] = $data['postal_code'] ? strtoupper($data['postal_code']) : null;
        $user->update(array_map(fn ($v) => $v === '' ? null : $v, $data));

        $this->dispatch('toast', message: 'Profile saved.');
    }

    public function changePassword(): void
    {
        $this->validate([
            'current_password' => 'required|current_password',
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        Auth::user()->update(['password' => Hash::make($this->password)]);
        $this->reset('current_password', 'password', 'password_confirmation');
        $this->dispatch('toast', message: 'Password updated.');
    }

    /** Re-add a past order's items to the cart (matching current variants/options by name). */
    public function reorder(int $orderId, Cart $cart): void
    {
        $order = Auth::user()->orders()->with('items')->findOrFail($orderId);
        $items = MenuItem::with(['variants', 'modifierGroups.modifiers'])
            ->whereIn('id', $order->items->pluck('menu_item_id')->filter())
            ->get()->keyBy('id');

        $added = 0;
        $skipped = [];

        foreach ($order->items as $line) {
            $item = $items->get($line->menu_item_id);
            $variant = $item?->variants->firstWhere('name', $line->variant_name ?? 'Standard') ?? ($line->variant_name ? null : $item?->variants->first());

            if (! $item || ! $variant) {
                $skipped[] = $line->name;

                continue;
            }

            $modifierIds = collect($line->modifiers ?? [])->map(function ($mod) use ($item) {
                return $item->modifierGroups->firstWhere('name', $mod['group'])?->modifiers->firstWhere('name', $mod['name'])?->id;
            });

            try {
                $cart->add($item, $variant->id, $modifierIds->filter()->values()->all(), $line->quantity, $line->special_instructions);
                $added++;
            } catch (ValidationException) {
                $skipped[] = $line->name;
            }
        }

        $this->dispatch('cart-updated');

        if ($added) {
            $this->dispatch('open-cart');
        }

        $this->dispatch('toast',
            message: $skipped ? 'Some items are no longer available: '.implode(', ', array_unique($skipped)) : 'Items added to your cart.',
            type: $skipped && ! $added ? 'error' : 'success',
        );
    }

    public function render()
    {
        $user = Auth::user();

        return view('livewire.account.dashboard', [
            'user' => $user,
            'orders' => $user->orders()->withCount('items')->latest()->paginate(8),
            'stats' => [
                'count' => $user->orders()->count(),
                'spent' => (float) $user->orders()->where('status', '!=', 'cancelled')->sum('total'),
            ],
        ]);
    }
}
