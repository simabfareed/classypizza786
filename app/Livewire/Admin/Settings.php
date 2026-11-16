<?php

namespace App\Livewire\Admin;

use App\Services\Settings as StoreSettings;
use App\Services\StoreHours;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts::admin')]
#[Title('Store settings')]
class Settings extends Component
{
    public const TABS = [
        'business' => ['Business', 'store'],
        'contact' => ['Contact & social', 'phone'],
        'hours' => ['Opening hours', 'clock'],
        'ordering' => ['Ordering & delivery', 'truck'],
        'homepage' => ['Homepage content', 'home'],
    ];

    private const BOOLEANS = ['accepting_orders', 'pickup_enabled', 'delivery_enabled', 'allow_scheduled_orders'];

    #[Url(except: 'business')]
    public string $tab = 'business';

    /** @var array<string, mixed> */
    public array $values = [];

    /** @var array<string, array{open: string, close: string, closed: bool}> */
    public array $hours = [];

    public function mount(StoreSettings $settings, StoreHours $storeHours): void
    {
        abort_unless(auth()->user()->isAdmin(), 403);

        foreach (array_keys(StoreSettings::defaults()) as $key) {
            if ($key === 'opening_hours') {
                continue;
            }

            $this->values[$key] = in_array($key, self::BOOLEANS, true)
                ? $settings->bool($key)
                : (string) $settings->get($key);
        }

        $this->hours = $storeHours->schedule();

        if (! array_key_exists($this->tab, self::TABS)) {
            $this->tab = 'business';
        }
    }

    public function copyHoursToAll(string $fromDay): void
    {
        if (! isset($this->hours[$fromDay])) {
            return;
        }

        foreach (array_keys($this->hours) as $day) {
            $this->hours[$day] = $this->hours[$fromDay];
        }
    }

    protected function rules(): array
    {
        $time = ['nullable', 'date_format:H:i'];

        return [
            'values.store_name' => 'required|string|max:80',
            'values.store_tagline' => 'nullable|string|max:120',
            'values.store_address' => 'required|string|max:150',
            'values.store_city' => 'required|string|max:80',
            'values.store_province' => 'required|string|max:40',
            'values.store_postal' => 'required|string|max:12',
            'values.store_country' => 'required|string|max:60',
            'values.map_latitude' => 'nullable|numeric|between:-90,90',
            'values.map_longitude' => 'nullable|numeric|between:-180,180',

            'values.phone_primary' => 'required|string|max:30',
            'values.phone_secondary' => 'nullable|string|max:30',
            'values.email' => 'required|email|max:120',
            'values.facebook_url' => 'nullable|url|max:255',
            'values.instagram_url' => 'nullable|url|max:255',
            'values.tiktok_url' => 'nullable|url|max:255',
            'values.whatsapp_number' => 'nullable|string|max:30',

            'hours' => 'array',
            'hours.*.open' => $time,
            'hours.*.close' => $time,
            'hours.*.closed' => 'boolean',

            'values.accepting_orders' => 'boolean',
            'values.pickup_enabled' => 'boolean',
            'values.delivery_enabled' => 'boolean',
            'values.allow_scheduled_orders' => 'boolean',
            'values.pickup_eta' => ['required', 'regex:/^\d{1,3}(-\d{1,3})?$/'],
            'values.delivery_eta' => ['required', 'regex:/^\d{1,3}(-\d{1,3})?$/'],
            'values.delivery_fee' => 'required|numeric|min:0|max:999',
            'values.min_order' => 'required|numeric|min:0|max:9999',
            'values.free_delivery_over' => 'required|numeric|min:0|max:9999',
            'values.delivery_area_note' => 'nullable|string|max:255',
            'values.gst_rate' => 'required|numeric|min:0|max:30',
            'values.schedule_days_ahead' => 'required|integer|min:0|max:30',
            'values.currency_symbol' => 'required|string|max:4',

            'values.announcement' => 'nullable|string|max:160',
            'values.hero_eyebrow' => 'nullable|string|max:40',
            'values.hero_title' => 'required|string|max:40',
            'values.hero_subtitle' => 'nullable|string|max:160',
            'values.hero_note' => 'nullable|string|max:80',
            'values.guarantee_eyebrow' => 'nullable|string|max:60',
            'values.guarantee_title' => 'nullable|string|max:40',
            'values.guarantee_text' => 'nullable|string|max:300',
        ];
    }

    protected function messages(): array
    {
        return [
            'values.pickup_eta.regex' => 'Use minutes like “20-30” or “25”.',
            'values.delivery_eta.regex' => 'Use minutes like “30-45” or “40”.',
            'hours.*.open.date_format' => 'Use a valid time.',
            'hours.*.close.date_format' => 'Use a valid time.',
        ];
    }

    public function save(StoreSettings $settings): void
    {
        abort_unless(auth()->user()->isAdmin(), 403);

        try {
            $this->validate();
        } catch (ValidationException $e) {
            $this->jumpToTabWithError(array_keys($e->errors()));

            throw $e;
        }

        foreach ($this->hours as $day => $h) {
            if (! $h['closed'] && (blank($h['open']) || blank($h['close']))) {
                $this->tab = 'hours';
                $this->addError("hours.$day.open", 'Set opening and closing times, or mark the day as closed.');

                return;
            }
        }

        if (! $this->values['pickup_enabled'] && ! $this->values['delivery_enabled'] && $this->values['accepting_orders']) {
            $this->tab = 'ordering';
            $this->addError('values.pickup_enabled', 'Enable pickup or delivery, or pause online ordering.');

            return;
        }

        $payload = $this->values;
        foreach (self::BOOLEANS as $key) {
            $payload[$key] = (bool) $payload[$key];
        }
        foreach (['delivery_fee', 'min_order', 'free_delivery_over'] as $key) {
            $payload[$key] = number_format((float) $payload[$key], 2, '.', '');
        }
        $payload['opening_hours'] = collect($this->hours)->map(fn ($h) => [
            'open' => (string) $h['open'],
            'close' => (string) $h['close'],
            'closed' => (bool) $h['closed'],
        ])->all();

        $settings->set($payload);

        $this->dispatch('toast', message: 'Settings saved');
    }

    private function jumpToTabWithError(array $keys): void
    {
        $map = [
            'business' => ['store_', 'map_'],
            'contact' => ['phone_', 'email', '_url', 'whatsapp'],
            'hours' => ['hours.'],
            'ordering' => ['accepting', 'pickup', 'delivery', 'min_order', 'gst', 'schedule', 'currency'],
            'homepage' => ['announcement', 'hero_', 'guarantee_'],
        ];

        $first = $keys[0] ?? '';

        foreach ($map as $tab => $needles) {
            foreach ($needles as $needle) {
                if (str_contains($first, $needle)) {
                    $this->tab = $tab;

                    return;
                }
            }
        }
    }

    public function render()
    {
        return view('livewire.admin.settings');
    }
}
