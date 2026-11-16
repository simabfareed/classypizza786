<div>
    <x-page-hero eyebrow="Almost there" title="Checkout" />

    <div class="mx-auto max-w-7xl px-4 pb-24 pt-8 sm:px-6 lg:px-8">
        @if ($this->lines->isEmpty())
            <div class="card mx-auto max-w-lg p-10 text-center">
                <div class="mx-auto grid size-20 place-items-center rounded-full bg-cream-200 text-tomato-600"><x-icon name="cart" class="size-9" /></div>
                <h2 class="mt-5 font-display text-3xl uppercase">Your cart is empty</h2>
                <p class="mt-2 text-sm text-char-700/70">Add a few favourites from our menu to get started.</p>
                <a href="{{ route('menu') }}" wire:navigate class="btn-tomato mt-6">Browse the menu</a>
            </div>
        @else
            @unless ($store->bool('accepting_orders'))
                <div class="mb-6 flex items-start gap-3 rounded-2xl bg-tomato-50 p-4 text-sm text-tomato-800 ring-1 ring-tomato-200">
                    <x-icon name="alert" class="mt-0.5 size-5 shrink-0" />
                    <p>We're not accepting online orders at the moment. Please call us at <a href="{{ $store->telLink() }}" class="font-semibold underline">{{ $store->get('phone_primary') }}</a>.</p>
                </div>
            @endunless

            <form wire:submit="placeOrder" class="grid gap-8 lg:grid-cols-[1fr_24rem] xl:grid-cols-[1fr_27rem]">
                <div class="space-y-6">
                    @guest
                        <div class="flex flex-col items-start justify-between gap-3 rounded-2xl bg-white p-5 shadow-card sm:flex-row sm:items-center">
                            <div class="flex items-center gap-3">
                                <span class="grid size-10 place-items-center rounded-full bg-saffron-100 text-saffron-700"><x-icon name="user" class="size-5" /></span>
                                <div>
                                    <p class="font-semibold text-char-900">Checking out as a guest</p>
                                    <p class="text-xs text-char-700/70">Have an account? Sign in for faster checkout and order history.</p>
                                </div>
                            </div>
                            <a href="{{ route('login', ['redirect' => 'checkout']) }}" wire:navigate class="btn-ghost btn-sm shrink-0">Sign in</a>
                        </div>
                    @else
                        <div class="flex items-center gap-3 rounded-2xl bg-white p-5 shadow-card">
                            <span class="grid size-10 place-items-center rounded-full bg-basil-500/15 font-semibold text-basil-700">{{ auth()->user()->initials() }}</span>
                            <p class="text-sm">Signed in as <span class="font-semibold">{{ auth()->user()->name }}</span> <span class="text-char-700/60">({{ auth()->user()->email }})</span></p>
                        </div>
                    @endguest

                    {{-- 1. Fulfillment --}}
                    <section class="card p-6 sm:p-8">
                        <h2 class="flex items-center gap-3 font-display text-2xl uppercase tracking-wide">
                            <span class="grid size-8 place-items-center rounded-full bg-tomato-600 text-base text-white">1</span> Pickup or delivery?
                        </h2>
                        <div class="mt-5 grid gap-3 sm:grid-cols-2">
                            @foreach (['pickup' => ['store', 'Pickup', 'Ready in '.$store->get('pickup_eta').' min · '.$store->get('store_address')], 'delivery' => ['truck', 'Delivery', 'Approx. '.$store->get('delivery_eta').' min · '.($store->float('delivery_fee') > 0 ? money($store->float('delivery_fee')).' fee' : 'Free delivery')]] as $type => [$icon, $label, $hint])
                                @if (in_array($type, $fulfillments, true))
                                    <label class="cursor-pointer">
                                        <input type="radio" wire:model.live="fulfillment" value="{{ $type }}" class="peer sr-only">
                                        <span class="flex items-center gap-4 rounded-2xl border-2 border-cream-300 bg-white p-4 transition peer-checked:border-tomato-600 peer-checked:bg-tomato-50 peer-focus-visible:ring-4 peer-focus-visible:ring-tomato-100">
                                            <span class="grid size-12 shrink-0 place-items-center rounded-full bg-cream-100 text-tomato-600"><x-icon :name="$icon" /></span>
                                            <span>
                                                <span class="block font-semibold text-char-900">{{ $label }}</span>
                                                <span class="block text-xs text-char-700/70">{{ $hint }}</span>
                                            </span>
                                        </span>
                                    </label>
                                @endif
                            @endforeach
                        </div>
                        @error('fulfillment') <p class="field-error">{{ $message }}</p> @enderror

                        {{-- When --}}
                        <div class="mt-6">
                            <p class="field-label">When?</p>
                            <div class="flex flex-wrap gap-2">
                                <label class="cursor-pointer">
                                    <input type="radio" wire:model.live="when" value="asap" class="peer sr-only" @disabled(! $isOpen)>
                                    <span class="inline-flex items-center gap-2 rounded-full border-2 border-cream-300 bg-white px-4 py-2 text-sm font-semibold transition peer-checked:border-char-900 peer-checked:bg-char-900 peer-checked:text-white peer-disabled:opacity-40">
                                        <x-icon name="flame" class="size-4" /> As soon as possible
                                    </span>
                                </label>
                                @if ($store->bool('allow_scheduled_orders') || ! $isOpen)
                                    <label class="cursor-pointer">
                                        <input type="radio" wire:model.live="when" value="later" class="peer sr-only">
                                        <span class="inline-flex items-center gap-2 rounded-full border-2 border-cream-300 bg-white px-4 py-2 text-sm font-semibold transition peer-checked:border-char-900 peer-checked:bg-char-900 peer-checked:text-white">
                                            <x-icon name="calendar" class="size-4" /> Schedule for later
                                        </span>
                                    </label>
                                @endif
                            </div>
                            @unless ($isOpen)
                                <p class="mt-2 text-xs text-saffron-700">We're closed right now — schedule your order and we'll have it ready.</p>
                            @endunless

                            @if ($when === 'later')
                                <div class="mt-3 max-w-sm">
                                    <label for="scheduledFor" class="sr-only">Pickup / delivery time</label>
                                    <select id="scheduledFor" wire:model="scheduledFor" class="field">
                                        <option value="">Choose a time…</option>
                                        @foreach ($this->slots as $day => $times)
                                            <optgroup label="{{ $day }}">
                                                @foreach ($times as $value => $label)
                                                    <option value="{{ $value }}">{{ $day }} · {{ $label }}</option>
                                                @endforeach
                                            </optgroup>
                                        @endforeach
                                    </select>
                                </div>
                            @endif
                            @error('scheduledFor') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                    </section>

                    {{-- 2. Contact --}}
                    <section class="card p-6 sm:p-8">
                        <h2 class="flex items-center gap-3 font-display text-2xl uppercase tracking-wide">
                            <span class="grid size-8 place-items-center rounded-full bg-tomato-600 text-base text-white">2</span> Your details
                        </h2>
                        <div class="mt-5 grid gap-4 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <label for="name" class="field-label">Full name</label>
                                <input id="name" type="text" wire:model.blur="name" autocomplete="name" placeholder="e.g. Liam Tremblay" class="field">
                                @error('name') <p class="field-error">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="phone" class="field-label">Phone</label>
                                <input id="phone" type="tel" wire:model.blur="phone" autocomplete="tel" placeholder="e.g. (403) 555-0123" class="field">
                                @error('phone') <p class="field-error">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="email" class="field-label">Email <span class="font-normal normal-case text-char-700/50">(for your receipt)</span></label>
                                <input id="email" type="email" wire:model.blur="email" autocomplete="email" placeholder="e.g. liam.tremblay@example.ca" class="field">
                                @error('email') <p class="field-error">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        @if ($fulfillment === 'delivery')
                            <div class="mt-6 grid gap-4 border-t border-dashed border-cream-300 pt-6 sm:grid-cols-6">
                                <div class="sm:col-span-4">
                                    <label for="address" class="field-label">Delivery address</label>
                                    <input id="address" type="text" wire:model.blur="address" autocomplete="street-address" placeholder="e.g. 123 17 Ave SW" class="field">
                                    @error('address') <p class="field-error">{{ $message }}</p> @enderror
                                </div>
                                <div class="sm:col-span-2">
                                    <label for="unit" class="field-label">Unit / Apt</label>
                                    <input id="unit" type="text" wire:model.blur="unit" placeholder="e.g. Suite 204" class="field">
                                </div>
                                <div class="sm:col-span-2">
                                    <label for="postalCode" class="field-label">Postal code</label>
                                    <input id="postalCode" type="text" wire:model.blur="postalCode" autocomplete="postal-code" placeholder="e.g. T2P 1J9" class="field uppercase">
                                    @error('postalCode') <p class="field-error">{{ $message }}</p> @enderror
                                </div>
                                <div class="sm:col-span-4">
                                    <label for="deliveryInstructions" class="field-label">Delivery instructions</label>
                                    <input id="deliveryInstructions" type="text" wire:model.blur="deliveryInstructions" placeholder="Buzzer code, side door, etc." class="field">
                                </div>
                                @if (filled($store->get('delivery_area_note')))
                                    <p class="flex items-start gap-2 text-xs text-char-700/70 sm:col-span-6"><x-icon name="map-pin" class="size-4 shrink-0 text-tomato-500" /> {{ $store->get('delivery_area_note') }}</p>
                                @endif
                            </div>
                        @endif

                        @guest
                            <div class="mt-6 rounded-2xl bg-cream-50 p-4 ring-1 ring-cream-200">
                                <label class="flex cursor-pointer items-start gap-3">
                                    <input type="checkbox" wire:model.live="createAccount" class="mt-0.5 size-5 rounded border-cream-300 text-tomato-600 accent-tomato-600">
                                    <span>
                                        <span class="block text-sm font-semibold text-char-900">Create an account (optional)</span>
                                        <span class="block text-xs text-char-700/70">Save your details and see your order history next time.</span>
                                    </span>
                                </label>
                                @if ($createAccount)
                                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                                        <div>
                                            <label for="password" class="field-label">Password</label>
                                            <input id="password" type="password" wire:model="password" autocomplete="new-password" class="field">
                                            @error('password') <p class="field-error">{{ $message }}</p> @enderror
                                        </div>
                                        <div>
                                            <label for="password_confirmation" class="field-label">Confirm password</label>
                                            <input id="password_confirmation" type="password" wire:model="password_confirmation" autocomplete="new-password" class="field">
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @endguest
                    </section>

                    {{-- 3. Payment --}}
                    <section class="card p-6 sm:p-8">
                        <h2 class="flex items-center gap-3 font-display text-2xl uppercase tracking-wide">
                            <span class="grid size-8 place-items-center rounded-full bg-tomato-600 text-base text-white">3</span> Payment
                        </h2>
                        <p class="mt-2 text-sm text-char-700/70">Pay when you {{ $fulfillment === 'delivery' ? 'receive your order' : 'pick up your order' }}.</p>
                        <div class="mt-5 grid gap-3 sm:grid-cols-2">
                            @foreach (\App\Models\Order::PAYMENT_METHODS as $method => $label)
                                <label class="cursor-pointer">
                                    <input type="radio" wire:model="paymentMethod" value="{{ $method }}" class="peer sr-only">
                                    <span class="flex items-center gap-3 rounded-2xl border-2 border-cream-300 bg-white p-4 font-semibold transition peer-checked:border-tomato-600 peer-checked:bg-tomato-50">
                                        <x-icon :name="$method === 'cash' ? 'cash' : 'card'" class="size-6 text-tomato-600" /> {{ $label }}
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        <div class="mt-5">
                            <label for="notes" class="field-label">Order notes <span class="font-normal normal-case text-char-700/50">(optional)</span></label>
                            <textarea id="notes" wire:model.blur="notes" rows="2" class="field resize-none" placeholder="Anything else we should know?"></textarea>
                        </div>
                    </section>
                </div>

                {{-- Summary --}}
                <aside class="lg:sticky lg:top-6 lg:self-start">
                    <div class="card overflow-hidden">
                        <div class="bg-char-900 px-6 py-4 text-white">
                            <h2 class="font-display text-2xl uppercase tracking-wide">Order summary</h2>
                        </div>
                        <ul class="max-h-80 divide-y divide-cream-200 overflow-y-auto px-6">
                            @foreach ($this->lines as $line)
                                <li wire:key="sum-{{ $line['key'] }}" class="flex gap-3 py-4">
                                    <span class="grid size-7 shrink-0 place-items-center rounded-full bg-tomato-50 text-xs font-bold text-tomato-700">{{ $line['quantity'] }}×</span>
                                    <div class="min-w-0 flex-1 text-sm">
                                        <p class="font-semibold">{{ $line['name'] }}</p>
                                        <p class="text-xs text-char-700/70">{{ collect([$line['variant_name']])->merge(collect($line['modifiers'])->pluck('name'))->filter()->implode(' · ') }}</p>
                                    </div>
                                    <span class="text-sm font-semibold">{{ money($line['line_total']) }}</span>
                                </li>
                            @endforeach
                        </ul>
                        <div class="border-t border-cream-200 px-6 py-4">
                            <button type="button" @click="$dispatch('open-cart')" class="text-xs font-semibold text-tomato-600 hover:underline">Edit cart</button>
                        </div>

                        {{-- Coupon --}}
                        <div class="border-t border-cream-200 px-6 py-4">
                            @if ($this->totals['coupon'])
                                <div class="flex items-center justify-between rounded-xl bg-basil-500/10 px-3 py-2 text-sm text-basil-700">
                                    <span class="inline-flex items-center gap-2 font-semibold"><x-icon name="ticket" class="size-4" /> {{ $this->totals['coupon']->code }} · {{ $this->totals['coupon']->label() }}</span>
                                    <button type="button" wire:click="removeCoupon" class="text-xs underline">Remove</button>
                                </div>
                            @else
                                <div class="flex gap-2">
                                    <label for="coupon" class="sr-only">Coupon code</label>
                                    <input id="coupon" type="text" wire:model="couponInput" wire:keydown.enter.prevent="applyCoupon" placeholder="Coupon code" class="field py-2.5 uppercase">
                                    <button type="button" wire:click="applyCoupon" class="btn-dark btn-sm shrink-0">Apply</button>
                                </div>
                                @if ($this->totals['coupon_error'])
                                    <p class="field-error">{{ $this->totals['coupon_error'] }}</p>
                                @endif
                            @endif
                            @error('coupon') <p class="field-error">{{ $message }}</p> @enderror
                        </div>

                        <dl class="space-y-2 border-t border-cream-200 px-6 py-5 text-sm">
                            <div class="flex justify-between"><dt class="text-char-700">Subtotal</dt><dd>{{ money($this->totals['subtotal']) }}</dd></div>
                            @if ($this->totals['discount'] > 0)
                                <div class="flex justify-between text-basil-600"><dt>Discount</dt><dd>-{{ money($this->totals['discount']) }}</dd></div>
                            @endif
                            @if ($fulfillment === 'delivery')
                                <div class="flex justify-between"><dt class="text-char-700">Delivery fee</dt><dd>{{ $this->totals['delivery_fee'] > 0 ? money($this->totals['delivery_fee']) : 'Free' }}</dd></div>
                            @endif
                            @if ($this->totals['tax'] > 0)
                                <div class="flex justify-between"><dt class="text-char-700">GST ({{ rtrim(rtrim(number_format($this->totals['gst_rate'], 2), '0'), '.') }}%)</dt><dd>{{ money($this->totals['tax']) }}</dd></div>
                            @endif
                            <div class="flex items-baseline justify-between border-t border-dashed border-cream-300 pt-3">
                                <dt class="font-semibold">Total</dt>
                                <dd class="font-display text-3xl text-tomato-600">{{ money($this->totals['total']) }}</dd>
                            </div>
                        </dl>

                        <div class="px-6 pb-6">
                            @error('cart') <p class="mb-3 rounded-xl bg-tomato-50 px-3 py-2 text-sm text-tomato-700">{{ $message }}</p> @enderror
                            @unless ($this->totals['meets_minimum'])
                                <p class="mb-3 rounded-xl bg-saffron-50 px-3 py-2 text-xs text-saffron-700">Minimum order is {{ money($this->totals['min_order']) }} before tax.</p>
                            @endunless
                            <button type="submit" class="btn-tomato w-full py-4 text-base" wire:loading.attr="disabled"
                                    @disabled(! $store->bool('accepting_orders') || ! $this->totals['meets_minimum'])>
                                <span wire:loading.remove wire:target="placeOrder">Place order · {{ money($this->totals['total']) }}</span>
                                <span wire:loading wire:target="placeOrder">Placing your order…</span>
                            </button>
                            <p class="mt-3 flex items-center justify-center gap-1.5 text-center text-xs text-char-700/60"><x-icon name="lock" class="size-3.5" /> No payment taken online</p>
                        </div>
                    </div>
                </aside>
            </form>
        @endif
    </div>
</div>
