<?php

namespace Database\Seeders;

use App\Models\Setting;
use App\Services\Settings;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    /**
     * Stores every default setting so they are all visible / editable
     * in Admin → Store Settings. Existing values are never overwritten.
     */
    public function run(Settings $settings): void
    {
        $existing = Setting::pluck('key')->all();

        $settings->set(array_diff_key(Settings::defaults(), array_flip($existing)));
    }
}
