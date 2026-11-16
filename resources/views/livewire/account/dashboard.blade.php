<div>
    <x-page-hero :eyebrow="'Hi '.\Illuminate\Support\Str::of($user->name)->before(' ').'!'" title="My Account" />

    <div class="mx-auto max-w-6xl px-4 pb-24 pt-6 sm:px-6 lg:px-8">
        <div class="grid gap-8 lg:grid-cols-[16rem_1fr]">
            <aside class="space-y-4">
                <div class="card p-5 text-center">
                    <span class="mx-auto grid size-16 place-items-center rounded-full bg-tomato-600 font-display text-2xl text-white">{{ $user->initials() }}</span>
                    <p class="mt-3 font-semibold">{{ $user->name }}</p>
                    <p class="text-xs text-char-700/60">{{ $user->email }}</p>
                    <div class="mt-4 grid grid-cols-2 gap-2 border-t border-cream-200 pt-4 text-left">
                        <div><p class="text-[11px] uppercase tracking-wider text-char-700/60">Orders</p><p class="font-display text-2xl">{{ $stats['count'] }}</p></div>
                        <div><p class="text-[11px] uppercase tracking-wider text-char-700/60">Spent</p><p class="font-display text-2xl">{{ money($stats['spent']) }}</p></div>
                    </div>
                </div>
                <nav class="card overflow-hidden p-2" aria-label="Account">
                    @foreach (['orders' => ['receipt', 'My orders'], 'profile' => ['user', 'Profile & address'], 'password' => ['lock', 'Password']] as $key => [$icon, $label])
                        <button type="button" wire:click="$set('tab', '{{ $key }}')"
                                @class(['flex w-full items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition', 'bg-tomato-50 text-tomato-700' => $tab === $key, 'text-char-700 hover:bg-cream-100' => $tab !== $key])>
                            <x-icon :name="$icon" class="size-4" /> {{ $label }}
                        </button>
                    @endforeach
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="flex w-full items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold text-char-700 hover:bg-cream-100">
                            <x-icon name="logout" class="size-4" /> Sign out
                        </button>
                    </form>
                </nav>
            </aside>

            <div>
                @if ($tab === 'orders')
                    <div class="space-y-4">
                        @forelse ($orders as $order)
                            <div wire:key="o-{{ $order->id }}" class="card flex flex-col gap-4 p-5 sm:flex-row sm:items-center">
                                <div class="grid size-12 shrink-0 place-items-center rounded-full bg-cream-100 text-tomato-600"><x-icon :name="$order->isDelivery() ? 'truck' : 'store'" /></div>
                                <div class="flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="font-semibold">{{ $order->order_number }}</p>
                                        <span class="chip ring-1 {{ $order->status->badgeClasses() }}">{{ $order->status->label() }}</span>
                                    </div>
                                    <p class="mt-0.5 text-xs text-char-700/70">{{ $order->created_at->format('D, M j Y · g:i A') }} · {{ $order->items_count }} {{ \Illuminate\Support\Str::plural('item', $order->items_count) }} · {{ $order->fulfillmentLabel() }}</p>
                                </div>
                                <p class="font-display text-2xl text-tomato-600">{{ money($order->total) }}</p>
                                <div class="flex gap-2">
                                    <a href="{{ $order->trackingUrl() }}" wire:navigate class="btn-ghost btn-sm">View</a>
                                    <button type="button" wire:click="reorder({{ $order->id }})" class="btn-saffron btn-sm"><x-icon name="refresh" class="size-3.5" /> Order again</button>
                                </div>
                            </div>
                        @empty
                            <div class="card p-10 text-center">
                                <div class="mx-auto grid size-16 place-items-center rounded-full bg-cream-200 text-tomato-600"><x-icon name="receipt" class="size-7" /></div>
                                <p class="mt-4 font-display text-2xl uppercase">No orders yet</p>
                                <a href="{{ route('menu') }}" wire:navigate class="btn-tomato btn-sm mt-5">Start your first order</a>
                            </div>
                        @endforelse
                        <div>{{ $orders->links() }}</div>
                    </div>
                @elseif ($tab === 'profile')
                    <form wire:submit="saveProfile" class="card space-y-6 p-6 sm:p-8">
                        <h2 class="font-display text-2xl uppercase tracking-wide">Profile</h2>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="sm:col-span-2"><label class="field-label" for="p-name">Full name</label><input id="p-name" type="text" wire:model="name" class="field">@error('name')<p class="field-error">{{ $message }}</p>@enderror</div>
                            <div><label class="field-label" for="p-email">Email</label><input id="p-email" type="email" wire:model="email" class="field">@error('email')<p class="field-error">{{ $message }}</p>@enderror</div>
                            <div><label class="field-label" for="p-phone">Phone</label><input id="p-phone" type="tel" wire:model="phone" class="field">@error('phone')<p class="field-error">{{ $message }}</p>@enderror</div>
                        </div>
                        <h3 class="border-t border-cream-200 pt-6 font-display text-xl uppercase tracking-wide">Saved delivery address</h3>
                        <div class="grid gap-4 sm:grid-cols-6">
                            <div class="sm:col-span-4"><label class="field-label" for="p-address">Street address</label><input id="p-address" type="text" wire:model="address" class="field">@error('address')<p class="field-error">{{ $message }}</p>@enderror</div>
                            <div class="sm:col-span-2"><label class="field-label" for="p-unit">Unit / Apt</label><input id="p-unit" type="text" wire:model="address_unit" class="field"></div>
                            <div class="sm:col-span-2"><label class="field-label" for="p-postal">Postal code</label><input id="p-postal" type="text" wire:model="postal_code" class="field uppercase">@error('postal_code')<p class="field-error">{{ $message }}</p>@enderror</div>
                            <div class="sm:col-span-4"><label class="field-label" for="p-instr">Delivery instructions</label><input id="p-instr" type="text" wire:model="delivery_instructions" class="field"></div>
                        </div>
                        <button type="submit" class="btn-tomato" wire:loading.attr="disabled">Save changes</button>
                    </form>
                @else
                    <form wire:submit="changePassword" class="card max-w-lg space-y-5 p-6 sm:p-8">
                        <h2 class="font-display text-2xl uppercase tracking-wide">Change password</h2>
                        <div><label class="field-label" for="cur">Current password</label><input id="cur" type="password" wire:model="current_password" autocomplete="current-password" class="field">@error('current_password')<p class="field-error">{{ $message }}</p>@enderror</div>
                        <div><label class="field-label" for="new">New password</label><input id="new" type="password" wire:model="password" autocomplete="new-password" class="field">@error('password')<p class="field-error">{{ $message }}</p>@enderror</div>
                        <div><label class="field-label" for="conf">Confirm new password</label><input id="conf" type="password" wire:model="password_confirmation" autocomplete="new-password" class="field"></div>
                        <button type="submit" class="btn-tomato" wire:loading.attr="disabled">Update password</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>
