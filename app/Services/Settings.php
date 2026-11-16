<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Key/value store settings, editable from Admin → Store Settings.
 * Values are cached forever and flushed whenever settings are saved.
 */
class Settings
{
    private const CACHE_KEY = 'store.settings';

    /** @var array<string, mixed>|null */
    private ?array $loaded = null;

    /** Default values (also the full list of known keys). */
    public static function defaults(): array
    {
        return [
            // Business
            'store_name' => 'Classy Pizza 786',
            'store_tagline' => 'Hot • Fresh • Delicious',
            'store_address' => '6-4527 8 Ave SE',
            'store_city' => 'Calgary',
            'store_province' => 'AB',
            'store_postal' => 'T2A 0A7',
            'store_country' => 'Canada',
            'map_latitude' => '51.0444156',
            'map_longitude' => '-113.9696688',

            // Contact & social
            'phone_primary' => '+1 (587) 601-5186',
            'phone_secondary' => '+1 (587) 470-5777',
            'email' => 'classypizza7867@gmail.com',
            'facebook_url' => 'https://facebook.com/classypizza786',
            'instagram_url' => 'https://instagram.com/classypizza786',
            'tiktok_url' => '',
            'whatsapp_number' => '',

            // Hours: day => [open, close] (24h, "" when closed)
            'opening_hours' => json_encode(collect(StoreHours::DAYS)->mapWithKeys(
                fn ($day) => [$day => ['open' => '11:00', 'close' => '23:00', 'closed' => false]]
            )->all()),

            // Ordering
            'accepting_orders' => '1',
            'pickup_enabled' => '1',
            'delivery_enabled' => '1',
            'pickup_eta' => '20-25',
            'delivery_eta' => '30-45',
            'delivery_fee' => '0.00',
            'min_order' => '25.00',
            'free_delivery_over' => '0.00',
            'delivery_area_note' => 'We deliver across Calgary SE and nearby neighbourhoods.',
            'gst_rate' => '0',
            'allow_scheduled_orders' => '1',
            'schedule_days_ahead' => '7',
            'currency_symbol' => '$',

            // Homepage content
            'announcement' => 'Order online for pickup or delivery — hot, fresh & made to order.',
            'hero_eyebrow' => 'Hot & Fresh',
            'hero_title' => 'Classy Pizza',
            'hero_subtitle' => 'Pizza, wings, donair & more — made fresh in Calgary.',
            'hero_note' => 'Try Twin & Try Triple combos — build your own!',
            'guarantee_eyebrow' => 'Ready in 20–25 minutes',
            'guarantee_title' => 'Hot & Fresh',
            'guarantee_text' => 'Every pizza is made to order with fresh dough, real cheese and generous toppings. Pick it up or get it delivered to your door.',
        ];
    }

    public function all(): array
    {
        if ($this->loaded !== null) {
            return $this->loaded;
        }

        $stored = [];

        try {
            $stored = Cache::rememberForever(self::CACHE_KEY, function () {
                return Schema::hasTable('settings')
                    ? Setting::query()->pluck('value', 'key')->all()
                    : [];
            });
        } catch (Throwable) {
            // DB not ready (e.g. during install) — fall back to defaults.
        }

        return $this->loaded = array_merge(static::defaults(), $stored);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->all()[$key] ?? $default;
    }

    public function bool(string $key): bool
    {
        return filter_var($this->get($key), FILTER_VALIDATE_BOOLEAN);
    }

    public function float(string $key): float
    {
        return (float) $this->get($key, 0);
    }

    /** @param array<string, mixed> $values */
    public function set(array $values): void
    {
        foreach ($values as $key => $value) {
            if (is_array($value)) {
                $value = json_encode($value);
            } elseif (is_bool($value)) {
                $value = $value ? '1' : '0';
            }

            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }

        $this->flush();
    }

    public function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
        $this->loaded = null;
    }

    public function fullAddress(): string
    {
        return sprintf(
            '%s, %s, %s %s',
            $this->get('store_address'),
            $this->get('store_city'),
            $this->get('store_province'),
            $this->get('store_postal'),
        );
    }

    public function telLink(string $key = 'phone_primary'): string
    {
        return 'tel:'.preg_replace('/[^0-9+]/', '', (string) $this->get($key));
    }

    public function mapsUrl(): string
    {
        return 'https://www.google.com/maps/search/?api=1&query='.urlencode($this->get('store_name').' '.$this->fullAddress());
    }

    /** @return array<string, string> label => url (only filled ones) */
    public function socialLinks(): array
    {
        return array_filter([
            'Facebook' => $this->get('facebook_url'),
            'Instagram' => $this->get('instagram_url'),
            'TikTok' => $this->get('tiktok_url'),
            'WhatsApp' => filled($this->get('whatsapp_number'))
                ? 'https://wa.me/'.preg_replace('/\D/', '', (string) $this->get('whatsapp_number'))
                : null,
        ]);
    }
}
