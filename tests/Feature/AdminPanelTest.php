<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Livewire\Admin;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function admin(): User
    {
        return User::where('role', User::ROLE_ADMIN)->firstOrFail();
    }

    private function makeOrder(array $overrides = []): Order
    {
        $order = Order::create(array_merge([
            'customer_name' => 'Test Customer',
            'customer_phone' => '+1 (403) 555-0100',
            'customer_email' => 'test@example.com',
            'fulfillment_type' => 'delivery',
            'delivery_address' => '123 Main St SE',
            'subtotal' => 20.99,
            'discount' => 0,
            'delivery_fee' => 0,
            'tax' => 1.05,
            'total' => 22.04,
            'status' => OrderStatus::Pending,
            'payment_method' => 'cash',
        ], $overrides));

        $order->items()->create([
            'name' => 'Pepperoni',
            'variant_name' => 'Large',
            'modifiers' => [['group' => 'Add Toppings', 'name' => 'Bacon', 'price' => 2.5]],
            'unit_price' => 20.99,
            'quantity' => 1,
            'line_total' => 20.99,
        ]);

        $order->statusHistory()->create(['status' => 'pending', 'note' => 'Order placed online', 'created_at' => now()]);

        return $order;
    }

    public function test_guests_are_redirected_to_admin_login(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.orders.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.login'))->assertOk()->assertSee('Admin sign in');
    }

    public function test_customers_cannot_access_admin(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);

        $this->actingAs($customer)->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_staff_cannot_access_owner_only_pages(): void
    {
        $staff = User::factory()->create(['role' => User::ROLE_STAFF]);

        $this->actingAs($staff)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($staff)->get(route('admin.settings'))->assertForbidden();
        $this->actingAs($staff)->get(route('admin.team'))->assertForbidden();
    }

    public function test_admin_can_open_every_admin_page(): void
    {
        $order = $this->makeOrder();
        $this->actingAs($this->admin());

        $routes = [
            route('admin.dashboard'),
            route('admin.dashboard', ['range' => 'all']),
            route('admin.orders.index'),
            route('admin.orders.index', ['status' => 'active', 'search' => 'Test']),
            route('admin.orders.show', $order),
            route('admin.orders.print', $order),
            route('admin.customers'),
            route('admin.customers', ['filter' => 'repeat']),
            route('admin.menu.items'),
            route('admin.menu.modifiers'),
            route('admin.categories'),
            route('admin.offers'),
            route('admin.coupons'),
            route('admin.testimonials'),
            route('admin.subscribers'),
            route('admin.settings'),
            route('admin.settings', ['tab' => 'hours']),
            route('admin.team'),
            route('admin.profile'),
        ];

        foreach ($routes as $url) {
            $this->get($url)->assertOk();
        }

        $this->get(route('admin.subscribers.export'))->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_admin_sidebar_scrolls_independently_from_page_content(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('overflow-y-auto overscroll-contain bg-char-900', false)
            ->assertSee('class="flex-1 space-y-6 px-3 py-4"', false)
            ->assertSee('href="'.route('admin.categories').'"', false)
            ->assertSee('href="'.route('admin.orders.index').'"', false);
    }

    public function test_admin_can_log_in_and_customer_cannot(): void
    {
        Livewire::test(Admin\Login::class)
            ->set('email', $this->admin()->email)
            ->set('password', 'definitely-wrong-password')
            ->call('login')
            ->assertHasErrors('email');

        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'password' => 'secret-pass']);

        Livewire::test(Admin\Login::class)
            ->set('email', $customer->email)
            ->set('password', 'secret-pass')
            ->call('login')
            ->assertHasErrors('email');
        $this->assertGuest();

        $staff = User::factory()->create(['role' => User::ROLE_STAFF, 'password' => 'secret-pass']);

        Livewire::test(Admin\Login::class)
            ->set('email', $staff->email)
            ->set('password', 'secret-pass')
            ->call('login')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($staff);
    }

    public function test_changing_order_status_records_history(): void
    {
        $order = $this->makeOrder();
        $admin = $this->admin();
        $this->actingAs($admin);

        Livewire::test(Admin\Orders\Show::class, ['order' => $order])
            ->set('statusNote', 'Driver: Sam')
            ->call('setStatus', 'confirmed')
            ->assertHasNoErrors();

        $order->refresh();
        $this->assertSame(OrderStatus::Confirmed, $order->status);
        $this->assertNotNull($order->confirmed_at);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id, 'status' => 'confirmed', 'note' => 'Driver: Sam', 'user_id' => $admin->id,
        ]);

        Livewire::test(Admin\Orders\Index::class)->call('updateStatus', $order->id, 'out_for_delivery');
        $this->assertSame(OrderStatus::OutForDelivery, $order->fresh()->status);
    }

    public function test_order_poller_announces_new_orders(): void
    {
        $this->actingAs($this->admin());
        $component = Livewire::test(Admin\Orders\Index::class);

        $this->makeOrder();

        $component->call('checkForNewOrders')->assertDispatched('new-order')->assertDispatched('toast');
    }

    public function test_staff_cannot_delete_orders_but_admin_can(): void
    {
        $order = $this->makeOrder();
        $staff = User::factory()->create(['role' => User::ROLE_STAFF]);

        $this->actingAs($staff);
        Livewire::test(Admin\Orders\Show::class, ['order' => $order])->call('delete')->assertForbidden();
        $this->assertModelExists($order);

        $this->actingAs($this->admin());
        Livewire::test(Admin\Orders\Show::class, ['order' => $order])->call('delete')->assertRedirect(route('admin.orders.index'));
        $this->assertModelMissing($order);
    }

    public function test_admin_can_create_and_edit_a_coupon(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(Admin\Coupons::class)
            ->call('create')
            ->set('form.code', 'summer15')
            ->set('form.discount_type', 'percent')
            ->set('form.discount_value', '15')
            ->set('form.min_order', '25')
            ->set('form.applies_to', 'pickup')
            ->call('save')
            ->assertHasNoErrors();

        $coupon = Coupon::where('code', 'SUMMER15')->firstOrFail();
        $this->assertSame('pickup', $coupon->applies_to);
        $this->assertNull($coupon->max_uses);

        Livewire::test(Admin\Coupons::class)
            ->call('edit', $coupon->id)
            ->set('form.discount_value', '150')
            ->call('save')
            ->assertHasErrors('form.discount_value')
            ->set('form.discount_value', '20')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertEquals(20, (float) $coupon->fresh()->discount_value);
    }

    public function test_toggling_item_availability_and_saving_an_item(): void
    {
        $this->actingAs($this->admin());
        $item = MenuItem::where('slug', 'pepperoni')->firstOrFail();
        $variantIds = $item->variants()->pluck('id')->all();

        Livewire::test(Admin\Menu\Items::class)->call('toggleAvailable', $item->id);
        $this->assertFalse($item->fresh()->is_available);

        Livewire::test(Admin\Menu\Items::class)
            ->call('edit', $item->id)
            ->set('form.description', 'Double pepperoni')
            ->set('variants.0.price', '14.49')
            ->call('save')
            ->assertHasNoErrors();

        $item->refresh();
        $this->assertSame('Double pepperoni', $item->description);
        // Variants are updated in place (ids preserved so carts stay valid).
        $this->assertSame($variantIds, $item->variants()->pluck('id')->all());
        $this->assertEquals(14.49, (float) $item->variants()->first()->price);

        Livewire::test(Admin\Menu\Items::class)
            ->call('create')
            ->set('form.name', 'Garlic Fingers')
            ->set('form.category_id', Category::where('slug', 'wings-sides')->value('id'))
            ->set('variants.0.price', '9.99')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('menu_items', ['slug' => 'garlic-fingers']);
    }

    public function test_category_with_items_cannot_be_deleted(): void
    {
        $this->actingAs($this->admin());
        $category = Category::where('slug', 'pizzas')->firstOrFail();

        Livewire::test(Admin\Categories::class)->call('delete', $category->id)->assertDispatched('toast');
        $this->assertModelExists($category);

        Livewire::test(Admin\Categories::class)
            ->call('edit', $category->id)
            ->set('form.label', 'Our Pizzas')
            ->call('save')
            ->assertHasNoErrors();
        $this->assertSame('Our Pizzas', $category->fresh()->label);
    }

    public function test_settings_can_be_saved(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(Admin\Settings::class)
            ->set('values.delivery_fee', '4.5')
            ->call('save')
            ->assertHasErrors('values.delivery_fee')
            ->set('values.delivery_fee', '6.5')
            ->set('values.accepting_orders', false)
            ->set('hours.sunday.closed', true)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('6.50', settings('delivery_fee'));
        $this->assertFalse(settings()->bool('accepting_orders'));
        $this->assertTrue(json_decode(settings('opening_hours'), true)['sunday']['closed']);
    }

    public function test_last_admin_cannot_be_removed(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        Livewire::test(Admin\Team::class)->call('remove', $admin->id)->assertDispatched('toast');
        $this->assertTrue($admin->fresh()->isAdmin());

        Livewire::test(Admin\Team::class)
            ->call('create')
            ->set('form.name', 'Kitchen Staff')
            ->set('form.email', 'kitchen@example.com')
            ->set('form.password', 'password123')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('users', ['email' => 'kitchen@example.com', 'role' => 'staff']);
    }
}
