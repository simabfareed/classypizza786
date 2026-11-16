@php
    $field = function (string $key, string $label, string $type = 'text', ?string $hint = null, ?string $placeholder = null) {
        return compact('key', 'label', 'type', 'hint', 'placeholder');
    };
    $groups = [
        'business' => [
            $field('store_name', 'Store name'), $field('store_tagline', 'Tagline'),
            $field('store_address', 'Street address', 'text', 'Unit and street, e.g. 6-4527 8 Ave SE'), $field('store_city', 'City'),
            $field('store_province', 'Province'), $field('store_postal', 'Postal code'), $field('store_country', 'Country'),
            $field('map_latitude', 'Map latitude', 'text', 'Used for the map on the contact page'), $field('map_longitude', 'Map longitude'),
        ],
        'contact' => [
            $field('phone_primary', 'Main phone'), $field('phone_secondary', 'Second phone'), $field('email', 'Email', 'email'),
            $field('whatsapp_number', 'WhatsApp number', 'text', 'Digits with country code, e.g. 15876015186'),
            $field('facebook_url', 'Facebook URL', 'url', null, 'https://facebook.com/…'), $field('instagram_url', 'Instagram URL', 'url', null, 'https://instagram.com/…'),
            $field('tiktok_url', 'TikTok URL', 'url', null, 'https://tiktok.com/@…'),
        ],
        'homepage' => [
            $field('announcement', 'Announcement bar', 'text', 'Shown at the very top of every page. Leave blank to hide.'),
            $field('hero_eyebrow', 'Hero — small script text', 'text', null, 'Hot & Fresh'), $field('hero_title', 'Hero — big title'),
            $field('hero_subtitle', 'Hero — subtitle'), $field('hero_note', 'Hero — handwritten note'),
            $field('guarantee_eyebrow', 'Promise band — small text'), $field('guarantee_title', 'Promise band — title'),
            $field('guarantee_text', 'Promise band — text', 'textarea'),
        ],
    ];
@endphp
<div>
    <x-admin.page-header title="Store settings" subtitle="Business details, hours and how online ordering works.">
        <button type="button" wire:click="save" class="a-btn-primary" wire:loading.attr="disabled" wire:target="save">
            <x-icon name="check" class="size-4" /> <span wire:loading.remove wire:target="save">Save settings</span><span wire:loading wire:target="save">Saving…</span>
        </button>
    </x-admin.page-header>

    <div class="grid gap-6 lg:grid-cols-[14rem_1fr]">
        <nav class="flex gap-1 overflow-x-auto rounded-xl bg-cream-100 p-1 lg:h-fit lg:flex-col">
            @foreach (\App\Livewire\Admin\Settings::TABS as $key => [$label, $icon])
                <button type="button" wire:click="$set('tab', '{{ $key }}')" @class(['a-tab flex items-center gap-2 text-left', 'is-active' => $tab === $key])>
                    <x-icon :name="$icon" class="size-4" /> {{ $label }}
                </button>
            @endforeach
        </nav>

        <form wire:submit="save" class="a-card p-6">
            @if (isset($groups[$tab]))
                <div class="grid gap-5 sm:grid-cols-2">
                    @foreach ($groups[$tab] as $f)
                        <div @class(['sm:col-span-2' => in_array($f['type'], ['textarea']) || in_array($f['key'], ['announcement', 'hero_subtitle', 'store_address'])])>
                            <label class="a-label" for="f-{{ $f['key'] }}">{{ $f['label'] }}</label>
                            @if ($f['type'] === 'textarea')
                                <textarea id="f-{{ $f['key'] }}" wire:model="values.{{ $f['key'] }}" rows="3" class="a-input"></textarea>
                            @else
                                <input id="f-{{ $f['key'] }}" type="{{ $f['type'] }}" wire:model="values.{{ $f['key'] }}" class="a-input" placeholder="{{ $f['placeholder'] }}">
                            @endif
                            @if ($f['hint'])<p class="a-hint">{{ $f['hint'] }}</p>@endif
                            @error('values.'.$f['key']) <p class="a-error">{{ $message }}</p> @enderror
                        </div>
                    @endforeach
                </div>
            @elseif ($tab === 'hours')
                <p class="mb-4 text-sm text-slate-500">Orders can only be placed for “ASAP” while open; scheduled orders are offered within these hours. Closing after midnight (e.g. 11:00 → 02:00) is supported.</p>
                <div class="divide-y divide-cream-100">
                    @foreach ($hours as $day => $h)
                        <div class="flex flex-wrap items-center gap-3 py-3" wire:key="day-{{ $day }}">
                            <p class="w-28 font-semibold capitalize">{{ $day }}</p>
                            <label class="flex items-center gap-2 text-xs text-slate-600"><input type="checkbox" wire:model.live="hours.{{ $day }}.closed" class="a-checkbox"> Closed</label>
                            @unless ($h['closed'])
                                <input type="time" wire:model="hours.{{ $day }}.open" class="a-input w-32">
                                <span class="text-slate-400">to</span>
                                <input type="time" wire:model="hours.{{ $day }}.close" class="a-input w-32">
                            @endunless
                            <button type="button" wire:click="copyHoursToAll('{{ $day }}')" class="ml-auto text-xs font-semibold text-tomato-600 hover:underline">Copy to all days</button>
                            @error("hours.$day.open") <p class="a-error w-full">{{ $message }}</p> @enderror
                            @error("hours.$day.close") <p class="a-error w-full">{{ $message }}</p> @enderror
                        </div>
                    @endforeach
                </div>
            @elseif ($tab === 'ordering')
                <div class="space-y-3">
                    @foreach ([
                        'accepting_orders' => ['Accept online orders', 'Turn off to pause ordering (e.g. very busy or closed for the day).'],
                        'pickup_enabled' => ['Pickup', 'Customers collect their order from the store.'],
                        'delivery_enabled' => ['Delivery', 'We deliver to the customer’s address.'],
                        'allow_scheduled_orders' => ['Scheduled orders', 'Let customers choose a later time, including when the store is closed.'],
                    ] as $key => [$label, $hint])
                        <div class="flex items-center justify-between gap-4 rounded-xl border border-cream-200 p-4">
                            <div><p class="font-semibold">{{ $label }}</p><p class="text-xs text-slate-500">{{ $hint }}</p></div>
                            <x-admin.switch :on="$values[$key]" wire:click="$set('values.{{ $key }}', {{ $values[$key] ? 'false' : 'true' }})" />
                        </div>
                        @error('values.'.$key) <p class="a-error">{{ $message }}</p> @enderror
                    @endforeach
                </div>
                <div class="mt-6 grid gap-5 sm:grid-cols-2">
                    @foreach ([
                        ['pickup_eta', 'Pickup ready in (minutes)', '20-25'], ['delivery_eta', 'Delivery time (minutes)', '30-45'],
                        ['delivery_fee', 'Delivery fee ($)', '0.00'], ['min_order', 'Minimum order subtotal ($)', '0 = none'],
                        ['free_delivery_over', 'Free delivery over ($)', '0 = off'], ['gst_rate', 'GST rate (%)', '0 = no GST'],
                        ['schedule_days_ahead', 'Schedule up to (days ahead)', '7'], ['currency_symbol', 'Currency symbol', '$'],
                    ] as [$key, $label, $ph])
                        <div>
                            <label class="a-label">{{ $label }}</label>
                            <input type="text" inputmode="decimal" wire:model="values.{{ $key }}" class="a-input" placeholder="{{ $ph }}">
                            @error('values.'.$key) <p class="a-error">{{ $message }}</p> @enderror
                        </div>
                    @endforeach
                    <div class="sm:col-span-2">
                        <label class="a-label">Delivery area note</label>
                        <input type="text" wire:model="values.delivery_area_note" class="a-input">
                        <p class="a-hint">Shown at checkout when delivery is selected.</p>
                        @error('values.delivery_area_note') <p class="a-error">{{ $message }}</p> @enderror
                    </div>
                </div>
            @endif

            <div class="mt-8 flex justify-end border-t border-cream-200 pt-5">
                <button type="submit" class="a-btn-primary">Save settings</button>
            </div>
        </form>
    </div>
</div>
