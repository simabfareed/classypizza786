<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Store update (Nov 2026):
 *  - $25 minimum order on all orders (setting renamed delivery_min_order → min_order)
 *  - Pickup 20-25 min, delivery 30-45 min
 *  - GST defaults to 0% (editable in Admin → Store Settings → Ordering & delivery)
 *  - 20% off promotion (PIZZA20) removed
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        $set = fn (string $key, string $value) => DB::table('settings')->updateOrInsert(
            ['key' => $key],
            ['value' => $value, 'updated_at' => $now, 'created_at' => $now],
        );

        DB::table('settings')->where('key', 'delivery_min_order')->delete();
        $set('min_order', '25.00');
        $set('pickup_eta', '20-25');
        $set('delivery_eta', '30-45');
        $set('gst_rate', '0');

        DB::table('settings')
            ->where('key', 'guarantee_eyebrow')
            ->where('value', 'Ready in 20–30 minutes')
            ->update(['value' => 'Ready in 20–25 minutes', 'updated_at' => $now]);

        DB::table('settings')
            ->where('key', 'announcement')
            ->where('value', 'like', '%PIZZA20%')
            ->update(['value' => 'Order online for pickup or delivery — hot, fresh & made to order.', 'updated_at' => $now]);

        // Remove the 20% off offer; keep the coupon row (order history) but disable it.
        DB::table('offers')->where('coupon_code', 'PIZZA20')->orWhere('title', 'Get 20% Off')->delete();
        DB::table('coupons')->where('code', 'PIZZA20')->update(['is_active' => false, 'updated_at' => $now]);

        Cache::forget('store.settings');
    }

    public function down(): void
    {
        DB::table('settings')->where('key', 'min_order')->update(['key' => 'delivery_min_order', 'value' => '0.00']);
        DB::table('settings')->whereIn('key', ['pickup_eta', 'delivery_eta'])->update(['value' => '20-30']);
        DB::table('settings')->where('key', 'gst_rate')->update(['value' => '5']);
        DB::table('coupons')->where('code', 'PIZZA20')->update(['is_active' => true]);

        Cache::forget('store.settings');
    }
};
