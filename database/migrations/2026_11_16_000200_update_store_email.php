<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Store contact + admin login email → classypizza7867@gmail.com */
return new class extends Migration
{
    private const NEW = 'classypizza7867@gmail.com';

    public function up(): void
    {
        DB::table('settings')
            ->where('key', 'email')
            ->where('value', 'info@classypizza786.com')
            ->update(['value' => self::NEW, 'updated_at' => now()]);

        if (! DB::table('users')->where('email', self::NEW)->exists()) {
            DB::table('users')
                ->where('email', 'admin@classypizza786.com')
                ->update(['email' => self::NEW, 'updated_at' => now()]);
        }

        Cache::forget('store.settings');
    }

    public function down(): void
    {
        DB::table('settings')->where('key', 'email')->where('value', self::NEW)->update(['value' => 'info@classypizza786.com']);
        DB::table('users')->where('email', self::NEW)->where('role', 'admin')->update(['email' => 'admin@classypizza786.com']);

        Cache::forget('store.settings');
    }
};
