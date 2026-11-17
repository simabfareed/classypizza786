<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const LEGACY_VALUES = [
        '+1 (587) 601-5186',
        '+1 587 601 5186',
        '+1-587-601-5186',
        '+15876015186',
        '1 (587) 601-5186',
        '1-587-601-5186',
        '15876015186',
        '(587) 601-5186',
        '587-601-5186',
        '5876015186',
    ];

    public function up(): void
    {
        DB::table('settings')
            ->whereIn('key', ['phone_primary', 'phone_secondary'])
            ->whereIn('value', self::LEGACY_VALUES)
            ->update(['value' => '+1 (587) 470-5778', 'updated_at' => now()]);

        DB::table('settings')
            ->where('key', 'whatsapp_number')
            ->whereIn('value', self::LEGACY_VALUES)
            ->update(['value' => '15874705778', 'updated_at' => now()]);

        Cache::forget('store.settings');
    }

    public function down(): void
    {
        Cache::forget('store.settings');
    }
};
