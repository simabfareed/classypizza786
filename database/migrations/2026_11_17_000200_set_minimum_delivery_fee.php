<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        $currentFee = DB::table('settings')->where('key', 'delivery_fee')->value('value');
        $deliveryFee = max(6, (float) ($currentFee ?? 0));

        DB::table('settings')->updateOrInsert(
            ['key' => 'delivery_fee'],
            ['value' => number_format($deliveryFee, 2, '.', ''), 'updated_at' => $now, 'created_at' => $now],
        );
        DB::table('settings')->updateOrInsert(
            ['key' => 'free_delivery_over'],
            ['value' => '0.00', 'updated_at' => $now, 'created_at' => $now],
        );

        Cache::forget('store.settings');
    }

    public function down(): void
    {
        Cache::forget('store.settings');
    }
};
