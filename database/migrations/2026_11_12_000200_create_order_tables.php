<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('description')->nullable();
            $table->string('discount_type', 10)->default('percent'); // percent | fixed
            $table->decimal('discount_value', 8, 2);
            $table->decimal('min_order', 8, 2)->default(0);
            $table->unsignedInteger('max_uses')->nullable();         // null = unlimited
            $table->unsignedInteger('used_count')->default(0);
            $table->string('applies_to', 10)->default('all');        // all | pickup | delivery
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 20)->unique();
            $table->uuid('tracking_token')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('customer_name');
            $table->string('customer_phone', 30)->index();
            $table->string('customer_email')->nullable();
            $table->string('fulfillment_type', 10)->index();         // pickup | delivery
            $table->string('delivery_address')->nullable();
            $table->string('delivery_unit', 50)->nullable();
            $table->string('delivery_postal_code', 12)->nullable();
            $table->text('delivery_instructions')->nullable();
            $table->timestamp('scheduled_for')->nullable();          // null = ASAP
            $table->text('notes')->nullable();
            $table->decimal('subtotal', 10, 2);
            $table->decimal('discount', 10, 2)->default(0);
            $table->decimal('delivery_fee', 10, 2)->default(0);
            $table->decimal('tax', 10, 2)->default(0);
            $table->decimal('total', 10, 2);
            $table->string('coupon_code', 40)->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->string('payment_method', 20)->default('cash');   // cash | card (paid at pickup / on delivery)
            $table->string('payment_status', 20)->default('unpaid'); // unpaid | paid | refunded
            $table->text('admin_notes')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->index('created_at');
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('menu_item_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('variant_name')->nullable();
            $table->json('modifiers')->nullable();                   // [{group, name, price}]
            $table->text('special_instructions')->nullable();
            $table->decimal('unit_price', 10, 2);                    // variant + modifiers
            $table->unsignedInteger('quantity');
            $table->decimal('line_total', 10, 2);
            $table->timestamps();
        });

        Schema::create('order_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20);
            $table->string('note')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_status_histories');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('coupons');
    }
};
