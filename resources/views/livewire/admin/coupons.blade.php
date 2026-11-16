<div>
    <x-admin.page-header title="Coupons" subtitle="Discount codes customers can apply at checkout.">
        <button type="button" wire:click="create" class="a-btn-primary"><x-icon name="plus" class="size-4" /> New coupon</button>
    </x-admin.page-header>

    <div class="a-card">
        <div class="flex flex-col gap-3 border-b border-cream-200 p-4 sm:flex-row">
            <div class="relative flex-1">
                <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-slate-400" />
                <input type="search" wire:model.live.debounce.300ms="search" placeholder="Search coupons…" class="a-input pl-10">
            </div>
            <select wire:model.live="status" class="a-select sm:w-44">
                <option value="">All coupons</option><option value="active">Active</option><option value="inactive">Inactive</option><option value="expired">Expired</option>
            </select>
        </div>

        @if ($this->coupons->isEmpty())
            <x-admin.empty icon="ticket" title="No coupons" text="Create a code like PIZZA20 for promotions." />
        @else
            <div class="overflow-x-auto">
                <table class="a-table">
                    <thead><tr><th>Code</th><th>Discount</th><th>Rules</th><th>Usage</th><th>Validity</th><th class="text-center">Active</th><th></th></tr></thead>
                    <tbody>
                    @foreach ($this->coupons as $coupon)
                        @php
                            $expired = $coupon->expires_at && $coupon->expires_at->isPast();
                            $pct = $coupon->max_uses ? min(100, round($coupon->used_count / $coupon->max_uses * 100)) : null;
                        @endphp
                        <tr wire:key="coupon-{{ $coupon->id }}">
                            <td>
                                <span class="rounded-lg border border-dashed border-tomato-300 bg-tomato-50 px-2.5 py-1 font-mono text-xs font-bold tracking-wider text-tomato-700">{{ $coupon->code }}</span>
                                @if ($coupon->description)<p class="mt-1.5 text-xs text-slate-500">{{ $coupon->description }}</p>@endif
                            </td>
                            <td class="font-semibold">{{ $coupon->label() }}</td>
                            <td class="text-xs text-slate-600">
                                {{ (float) $coupon->min_order > 0 ? 'Min '.money($coupon->min_order) : 'No minimum' }}<br>
                                {{ $coupon->applies_to === 'all' ? 'Pickup & delivery' : ucfirst($coupon->applies_to).' only' }}
                            </td>
                            <td class="min-w-36">
                                <p class="text-xs"><b>{{ $coupon->used_count }}</b> / {{ $coupon->max_uses ?? '∞' }} used</p>
                                @if ($pct !== null)
                                    <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-cream-200"><div class="h-full rounded-full {{ $pct >= 100 ? 'bg-rose-500' : 'bg-basil-500' }}" style="width: {{ $pct }}%"></div></div>
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-xs">
                                @if ($expired)
                                    <span class="a-pill bg-rose-50 text-rose-700 ring-rose-200">Expired {{ $coupon->expires_at->format('M j') }}</span>
                                @elseif ($coupon->starts_at && $coupon->starts_at->isFuture())
                                    <span class="a-pill bg-sky-50 text-sky-700 ring-sky-200">Starts {{ $coupon->starts_at->format('M j') }}</span>
                                @elseif ($coupon->expires_at)
                                    Until {{ $coupon->expires_at->format('M j, Y') }}
                                @else
                                    <span class="text-slate-500">No expiry</span>
                                @endif
                            </td>
                            <td class="text-center"><x-admin.switch :on="$coupon->is_active" wire:click="toggleActive({{ $coupon->id }})" /></td>
                            <td class="text-right">
                                <div class="flex justify-end gap-1">
                                    <button type="button" wire:click="edit({{ $coupon->id }})" class="a-icon-btn"><x-icon name="pencil" class="size-4" /></button>
                                    <button type="button" wire:click="resetUsage({{ $coupon->id }})" wire:confirm="Reset the usage count for {{ $coupon->code }} to 0?" class="a-icon-btn" title="Reset usage"><x-icon name="refresh" class="size-4" /></button>
                                    <button type="button" wire:click="delete({{ $coupon->id }})" wire:confirm="Delete coupon {{ $coupon->code }}?" class="a-icon-btn hover:text-rose-600"><x-icon name="trash" class="size-4" /></button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    @if ($showModal)
        <x-admin.modal :title="$editingId ? 'Edit coupon' : 'New coupon'" width="max-w-xl">
            <form wire:submit="save" id="coupon-form" class="space-y-4">
                <div>
                    <label class="a-label">Code</label>
                    <div class="flex gap-2">
                        <input type="text" wire:model="form.code" class="a-input font-mono uppercase tracking-wider" placeholder="PIZZA20">
                        <button type="button" wire:click="generateCode" class="a-btn-secondary shrink-0">Generate</button>
                    </div>
                    @error('form.code') <p class="a-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="a-label">Description <span class="font-normal text-slate-400">(internal)</span></label>
                    <input type="text" wire:model="form.description" class="a-input">
                    @error('form.description') <p class="a-error">{{ $message }}</p> @enderror
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="a-label">Discount type</label>
                        <select wire:model.live="form.discount_type" class="a-select"><option value="percent">Percentage (%)</option><option value="fixed">Fixed amount ($)</option></select>
                    </div>
                    <div>
                        <label class="a-label">Value</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-slate-400">{{ $form['discount_type'] === 'percent' ? '%' : '$' }}</span>
                            <input type="number" step="0.01" wire:model="form.discount_value" class="a-input pl-8">
                        </div>
                        @error('form.discount_value') <p class="a-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="a-label">Minimum subtotal</label>
                        <input type="number" step="0.01" min="0" wire:model="form.min_order" class="a-input" placeholder="0.00">
                        @error('form.min_order') <p class="a-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="a-label">Max uses</label>
                        <input type="number" min="1" wire:model="form.max_uses" class="a-input" placeholder="Unlimited">
                        @error('form.max_uses') <p class="a-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="a-label">Valid for</label>
                        <select wire:model="form.applies_to" class="a-select"><option value="all">Pickup & delivery</option><option value="pickup">Pickup only</option><option value="delivery">Delivery only</option></select>
                    </div>
                    <div>
                        <label class="a-label">Starts</label>
                        <input type="datetime-local" wire:model="form.starts_at" class="a-input">
                        @error('form.starts_at') <p class="a-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="a-label">Expires</label>
                        <input type="datetime-local" wire:model="form.expires_at" class="a-input">
                        @error('form.expires_at') <p class="a-error">{{ $message }}</p> @enderror
                    </div>
                </div>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="form.is_active" class="a-checkbox"> Active</label>
            </form>
            <x-slot:footer>
                <button type="button" wire:click="closeModal" class="a-btn-secondary">Cancel</button>
                <button type="submit" form="coupon-form" class="a-btn-primary">{{ $editingId ? 'Save changes' : 'Create coupon' }}</button>
            </x-slot:footer>
        </x-admin.modal>
    @endif
</div>
