<?php

namespace Tests\Feature;

use App\Enums\OrderStatus as Status;
use App\Livewire\Account\Dashboard;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Livewire\Store\Checkout;
use App\Livewire\Store\ItemModal;
use App\Livewire\Store\NewsletterForm;
use App\Livewire\Store\OrderStatus;
use App\Livewire\Store\TrackOrder;
use App\Mail\OrderPlaced;
use App\Models\Coupon;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Setting;
use App\Models\Subscriber;
use App\Models\User;
use App\Services\Cart;
use App\Services\Settings;
use App\Services\StoreHours;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class StorefrontTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();

        // Wednesday 6pm Calgary time — store open (11:00–23:00 by default).
        $this->travelTo(CarbonImmutable::parse('2026-11-11 18:00:00', 'America/Edmonton'));
        Mail::fake();

        // Most flows below use small carts; the $25 minimum has its own test.
        app(Settings::class)->set(['min_order' => '0']);
    }

    private function item(string $slug): MenuItem
    {
        return MenuItem::with(['variants', 'modifierGroups.modifiers'])->where('slug', $slug)->firstOrFail();
    }

    private function addSimpleItem(int $qty = 1): MenuItem
    {
        $burger = $this->item('beef-burger');
        app(Cart::class)->add($burger, null, [], $qty);

        return $burger;
    }

    private function fillGuest($component)
    {
        return $component
            ->set('name', 'Jane Guest')
            ->set('phone', '(587) 555-0199')
            ->set('email', 'jane@example.com')
            ->set('paymentMethod', 'cash');
    }

    public function test_public_pages_render(): void
    {
        foreach (['/', '/menu', '/menu?category=combos', '/checkout', '/track', '/contact', '/login', '/register', '/forgot-password'] as $url) {
            $this->get($url)->assertOk();
        }

        $this->get('/')
            ->assertSee('Our Best Sellers')
            ->assertSee('Pepperoni')
            ->assertSee('Try Twin')
            ->assertSee('items-center justify-center gap-2', false)
            ->assertSee('class="size-20 overflow-hidden rounded-full bg-cream-200', false)
            ->assertSee('px-4 pb-1 sm:mx-0', false)
            ->assertSee('pb-14 pt-6 sm:px-6 sm:py-14', false)
            ->assertDontSee('btn-saffron btn-sm hidden sm:inline-flex', false)
            ->assertSee('aria-label="Toggle menu"', false)
            ->assertSee('class="absolute inset-x-0 top-full border-t border-white/10 bg-tomato-700 shadow-xl"', false)
            ->assertSee('class="btn-saffron mt-2"', false);
        $this->get('/menu')
            ->assertSee('flex h-full flex-col', false)
            ->assertSee('min-h-[2.5em]', false)
            ->assertSee('mt-auto pt-2', false);
        $this->get('/menu?q=donair')->assertSee('Donair Pizza')->assertDontSee('Caesar Salad');
    }

    public function test_legacy_store_phone_settings_are_replaced_by_migration(): void
    {
        Setting::updateOrCreate(['key' => 'phone_primary'], ['value' => '+1 (587) 601-5186']);
        Setting::updateOrCreate(['key' => 'whatsapp_number'], ['value' => '15876015186']);

        (require database_path('migrations/2026_11_17_000100_replace_legacy_store_phone.php'))->up();

        $this->assertDatabaseHas('settings', ['key' => 'phone_primary', 'value' => '+1 (587) 470-5778']);
        $this->assertDatabaseHas('settings', ['key' => 'whatsapp_number', 'value' => '15874705778']);
    }

    public function test_account_requires_login(): void
    {
        $this->get('/account')->assertRedirect('/login');
    }

    public function test_simple_item_is_added_directly_and_priced_from_the_database(): void
    {
        Livewire::test(ItemModal::class)->dispatch('add-item', id: $this->item('beef-burger')->id)->assertSet('open', false);

        $cart = app(Cart::class);
        $this->assertSame(1, $cart->count());
        $this->assertEquals(5.99, $cart->subtotal());
    }

    public function test_items_with_required_options_open_the_customiser_and_enforce_rules(): void
    {
        $wings = $this->item('chicken-wings');
        $flavour = $wings->modifierGroups->first();
        $twenty = $wings->variants->firstWhere('name', '20 Pcs');

        $modal = Livewire::test(ItemModal::class)
            ->dispatch('add-item', id: $wings->id)
            ->assertSet('open', true)
            ->set('variantId', $twenty->id)
            ->call('addToCart')
            ->assertHasErrors("group_{$flavour->id}");

        $modal->set("selected.{$flavour->id}", (string) $flavour->modifiers->firstWhere('name', 'Honey Garlic')->id)
            ->set('quantity', 2)
            ->call('addToCart')
            ->assertHasNoErrors()
            ->assertSet('open', false);

        $line = app(Cart::class)->lines()->first();
        $this->assertSame('20 Pcs', $line['variant_name']);
        $this->assertSame('Honey Garlic', $line['modifiers'][0]['name']);
        $this->assertEquals(39.98, $line['line_total']);
    }

    public function test_item_customiser_keeps_its_order_button_fixed_and_can_be_closed(): void
    {
        Livewire::test(ItemModal::class)
            ->dispatch('open-item', id: $this->item('try-twin-create-your-own')->id)
            ->assertSet('open', true)
            ->assertSee('h-[min(92dvh,52rem)]', false)
            ->assertSee('grid-rows-[minmax(0,1fr)_auto]', false)
            ->assertSee('overflow-clip', false)
            ->assertSee('min-h-0 overflow-y-auto overscroll-contain', false)
            ->assertSee('flex min-w-0 items-center gap-3', false)
            ->assertSee('aria-label="Close customizer"', false);
    }

    public function test_topping_minimum_and_extra_charges(): void
    {
        $twin = $this->item('try-twin-create-your-own');
        $toppings = $twin->modifierGroups->first()->modifiers;

        $this->expectException(ValidationException::class);
        app(Cart::class)->add($twin, null, $toppings->take(3)->pluck('id')->all());
    }

    public function test_topping_prices_are_added(): void
    {
        $twin = $this->item('try-twin-create-your-own');
        $toppings = $twin->modifierGroups->first()->modifiers->take(4);

        app(Cart::class)->add($twin, $twin->variants->first()->id, $toppings->pluck('id')->all());

        // $34.99 + 4 × $1.50
        $this->assertEquals(40.99, app(Cart::class)->subtotal());
    }

    public function test_guest_can_place_a_pickup_order(): void
    {
        $this->addSimpleItem(2);

        $this->fillGuest(Livewire::test(Checkout::class))
            ->call('placeOrder')
            ->assertHasNoErrors()
            ->assertRedirect();

        $order = Order::with('items', 'statusHistory')->sole();
        $this->assertNull($order->user_id);
        $this->assertSame('pickup', $order->fulfillment_type);
        $this->assertSame(Status::Pending, $order->status);
        $this->assertEquals(11.98, (float) $order->subtotal);
        $this->assertEquals(0.00, (float) $order->tax);         // GST defaults to 0%
        $this->assertEquals(11.98, (float) $order->total);
        $this->assertCount(1, $order->items);
        $this->assertCount(1, $order->statusHistory);
        $this->assertTrue(app(Cart::class)->isEmpty());

        Mail::assertSent(OrderPlaced::class, 2); // customer + store
    }

    public function test_gst_rate_from_settings_is_applied(): void
    {
        app(Settings::class)->set(['gst_rate' => '5']);
        $this->addSimpleItem(2);

        $totals = app(Cart::class)->totals('pickup');
        $this->assertEquals(0.60, $totals['tax']);
        $this->assertEquals(12.58, $totals['total']);
    }

    public function test_delivery_fee_is_at_least_six_dollars_and_never_free(): void
    {
        app(Settings::class)->set(['delivery_fee' => '0.00', 'free_delivery_over' => '1.00']);
        $this->addSimpleItem();

        $this->assertEquals(6.00, app(Cart::class)->totals('delivery')['delivery_fee']);

        app(Settings::class)->set(['delivery_fee' => '8.50']);
        $this->assertEquals(8.50, app(Cart::class)->totals('delivery')['delivery_fee']);
    }

    public function test_delivery_fee_migration_updates_existing_store_settings(): void
    {
        app(Settings::class)->set(['delivery_fee' => '0.00', 'free_delivery_over' => '50.00']);

        (require database_path('migrations/2026_11_17_000200_set_minimum_delivery_fee.php'))->up();

        $this->assertDatabaseHas('settings', ['key' => 'delivery_fee', 'value' => '6.00']);
        $this->assertDatabaseHas('settings', ['key' => 'free_delivery_over', 'value' => '0.00']);
    }

    public function test_orders_require_the_minimum_subtotal_for_pickup_and_delivery(): void
    {
        app(Settings::class)->set(['min_order' => '25.00']);
        $this->addSimpleItem(4); // $23.96

        $this->assertFalse(app(Cart::class)->totals('pickup')['meets_minimum']);
        $this->assertFalse(app(Cart::class)->totals('delivery')['meets_minimum']);

        $this->fillGuest(Livewire::test(Checkout::class))
            ->call('placeOrder')
            ->assertHasErrors('cart');
        $this->assertSame(0, Order::count());

        $this->addSimpleItem(); // $29.95
        $this->fillGuest(Livewire::test(Checkout::class))
            ->call('placeOrder')
            ->assertHasNoErrors();
        $this->assertSame(1, Order::count());
    }

    public function test_delivery_requires_an_address_and_postal_code(): void
    {
        $this->addSimpleItem();

        $this->fillGuest(Livewire::test(Checkout::class))
            ->set('fulfillment', 'delivery')
            ->call('placeOrder')
            ->assertHasErrors(['address', 'postalCode']);

        $this->fillGuest(Livewire::test(Checkout::class))
            ->set('fulfillment', 'delivery')
            ->set('address', '123 Test St SE')
            ->set('postalCode', 't2a0a7')
            ->call('placeOrder')
            ->assertHasNoErrors();

        $order = Order::sole();
        $this->assertSame('delivery', $order->fulfillment_type);
        $this->assertSame('T2A0A7', $order->delivery_postal_code);
    }

    public function test_guest_can_create_an_account_during_checkout(): void
    {
        $this->addSimpleItem();

        $this->fillGuest(Livewire::test(Checkout::class))
            ->set('createAccount', true)
            ->set('password', 'secret-pass-1')
            ->set('password_confirmation', 'secret-pass-1')
            ->call('placeOrder')
            ->assertHasNoErrors();

        $user = User::where('email', 'jane@example.com')->sole();
        $this->assertAuthenticatedAs($user);
        $this->assertSame($user->id, Order::sole()->user_id);
        $this->assertSame(User::ROLE_CUSTOMER, $user->role);
    }

    public function test_signed_in_customer_checkout_is_linked_with_empty_fields(): void
    {
        $user = User::factory()->create(['phone' => '587-555-0100', 'name' => 'Sam Customer']);
        $this->actingAs($user);
        $this->addSimpleItem();

        Livewire::test(Checkout::class)
            ->assertSet('email', '')
            ->assertSet('name', '')
            ->set('name', 'Sam Customer')
            ->set('phone', '587-555-0100')
            ->set('email', $user->email)
            ->call('placeOrder')
            ->assertHasNoErrors();

        $this->assertSame($user->id, Order::sole()->user_id);
    }

    public function test_coupons_apply_and_respect_rules(): void
    {
        Coupon::create([
            'code' => 'SAVE20', 'description' => '20% off orders over $20',
            'discount_type' => 'percent', 'discount_value' => 20, 'min_order' => 20,
            'max_uses' => 1000, 'used_count' => 14, 'is_active' => true,
        ]);
        $this->addSimpleItem(4); // $23.96

        Livewire::test(Checkout::class)
            ->set('couponInput', 'pizza20')->call('applyCoupon')->assertHasErrors('coupon') // retired promo
            ->set('couponInput', 'nope')->call('applyCoupon')->assertHasErrors('coupon')
            ->set('couponInput', 'freeship')->call('applyCoupon')->assertHasErrors('coupon') // delivery only + min $25
            ->set('couponInput', 'save20')->call('applyCoupon')->assertHasNoErrors();

        $this->fillGuest(Livewire::test(Checkout::class))->call('placeOrder')->assertHasNoErrors();

        $order = Order::sole();
        $this->assertSame('SAVE20', $order->coupon_code);
        $this->assertEquals(4.79, (float) $order->discount);
        $this->assertSame(15, Coupon::where('code', 'SAVE20')->value('used_count'));
    }

    public function test_checkout_has_no_customer_scheduling_and_closed_orders_are_blocked(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-11 08:00:00', 'America/Edmonton')); // before 11am
        $this->addSimpleItem();

        $this->get(route('checkout'))
            ->assertOk()
            ->assertDontSee('When?')
            ->assertDontSee('As soon as possible')
            ->assertDontSee('Schedule for later')
            ->assertDontSee('Pickup / delivery time')
            ->assertSee('Please place your order during opening hours.');

        $this->fillGuest(Livewire::test(Checkout::class))
            ->call('placeOrder')
            ->assertHasErrors('cart');
        $this->assertSame(0, Order::count());
    }

    public function test_orders_cannot_be_placed_when_online_ordering_is_paused(): void
    {
        app(Settings::class)->set(['accepting_orders' => '0']);
        $this->addSimpleItem();

        $this->fillGuest(Livewire::test(Checkout::class))->call('placeOrder')->assertHasErrors('cart');
        $this->assertSame(0, Order::count());
    }

    public function test_order_page_requires_token_and_tracking_lookup_works(): void
    {
        $this->addSimpleItem();
        $this->fillGuest(Livewire::test(Checkout::class))->call('placeOrder');
        $order = Order::sole();

        $this->get($order->trackingUrl())->assertOk()->assertSee($order->order_number)->assertSee('Pending');

        Livewire::test(OrderStatus::class, ['order' => $order->order_number])->assertRedirect(route('orders.track'));

        Livewire::test(TrackOrder::class)
            ->set('orderNumber', $order->order_number)->set('phone', '5875550000')
            ->call('track')->assertHasErrors('orderNumber');

        Livewire::test(TrackOrder::class)
            ->set('orderNumber', strtolower($order->order_number))->set('phone', '+1 587 555 0199')
            ->call('track')->assertRedirect($order->trackingUrl());
    }

    public function test_tracking_works_with_order_number_or_phone_alone(): void
    {
        $this->addSimpleItem();
        $this->fillGuest(Livewire::test(Checkout::class))->call('placeOrder');
        $first = Order::sole();

        // Nothing entered.
        Livewire::test(TrackOrder::class)->call('track')->assertHasErrors(['orderNumber', 'phone']);

        // Order number only.
        Livewire::test(TrackOrder::class)
            ->set('orderNumber', $first->order_number)
            ->call('track')->assertRedirect($first->trackingUrl());
        Livewire::test(TrackOrder::class)
            ->set('orderNumber', 'CP-999999')
            ->call('track')->assertHasErrors('orderNumber');

        // Phone only, single order → straight to it (any formatting).
        Livewire::test(TrackOrder::class)
            ->set('phone', '587.555.0199')
            ->call('track')->assertRedirect($first->trackingUrl());

        // Phone only, several orders → list to choose from.
        $this->addSimpleItem();
        $this->fillGuest(Livewire::test(Checkout::class))->call('placeOrder');
        $second = Order::latest('id')->first();

        Livewire::test(TrackOrder::class)
            ->set('phone', '(587) 555-0199')
            ->call('track')
            ->assertHasNoErrors()
            ->assertNoRedirect()
            ->assertSee($first->order_number)
            ->assertSee($second->order_number);

        // Unknown or partial phone.
        Livewire::test(TrackOrder::class)->set('phone', '5875550000')->call('track')->assertHasErrors('phone');
        Livewire::test(TrackOrder::class)->set('phone', '0199')->call('track')->assertHasErrors('phone');
    }

    public function test_customer_registration_login_and_reorder(): void
    {
        Livewire::test(Register::class)
            ->set('name', 'New Customer')->set('email', 'new@example.com')
            ->set('password', 'password123')->set('password_confirmation', 'password123')
            ->call('register')->assertRedirect(route('account'));

        $user = User::where('email', 'new@example.com')->sole();
        auth()->logout();

        Livewire::test(Login::class)->set('email', 'new@example.com')->set('password', 'wrong')->call('login')->assertHasErrors('email');
        Livewire::test(Login::class)->set('email', 'new@example.com')->set('password', 'password123')->call('login')->assertRedirect(route('account'));

        $this->actingAs($user);
        $this->addSimpleItem(3);
        Livewire::test(Checkout::class)->set('name', $user->name)->set('email', $user->email)->set('phone', '5875550123')->call('placeOrder')->assertHasNoErrors();

        $this->get('/account')->assertOk()->assertSee(Order::sole()->order_number);

        Livewire::test(Dashboard::class)->call('reorder', Order::sole()->id)->assertDispatched('cart-updated');
        $this->assertSame(3, app(Cart::class)->count());
    }

    public function test_newsletter_subscription(): void
    {
        Livewire::test(NewsletterForm::class)->set('email', 'Fan@Example.com')->call('subscribe')->assertSet('subscribed', true);
        $this->assertTrue(Subscriber::where('email', 'fan@example.com')->exists());
    }

    public function test_unavailable_items_are_dropped_from_the_cart(): void
    {
        $burger = $this->addSimpleItem();
        $burger->update(['is_available' => false]);

        $this->assertTrue(app(Cart::class)->lines()->isEmpty());
    }
}
