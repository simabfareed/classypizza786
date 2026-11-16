<div>
    <x-admin.page-header title="My profile" subtitle="Your account details and password." />

    <div class="grid gap-6 xl:grid-cols-2">
        <form wire:submit="saveProfile" class="a-card p-6">
            <div class="mb-6 flex items-center gap-4">
                <span class="flex size-14 items-center justify-center rounded-2xl bg-tomato-600 text-lg font-bold text-white">{{ auth()->user()->initials() }}</span>
                <div>
                    <p class="font-semibold text-char-900">{{ auth()->user()->name }}</p>
                    <p class="text-xs capitalize text-slate-500">{{ auth()->user()->role }} · last sign-in {{ auth()->user()->last_login_at?->diffForHumans() ?? 'now' }}</p>
                </div>
            </div>
            <div class="space-y-4">
                <div>
                    <label class="a-label">Full name</label>
                    <input type="text" wire:model="name" class="a-input">
                    @error('name') <p class="a-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="a-label">Email</label>
                    <input type="email" wire:model="email" class="a-input">
                    @error('email') <p class="a-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="a-label">Phone</label>
                    <input type="text" wire:model="phone" class="a-input">
                    @error('phone') <p class="a-error">{{ $message }}</p> @enderror
                </div>
            </div>
            <div class="mt-6 flex justify-end"><button type="submit" class="a-btn-primary">Save profile</button></div>
        </form>

        <form wire:submit="changePassword" class="a-card p-6">
            <h2 class="flex items-center gap-2 font-semibold text-char-900"><x-icon name="lock" class="size-4" /> Change password</h2>
            <p class="mt-1 text-xs text-slate-500">Use at least 8 characters.</p>
            <div class="mt-5 space-y-4">
                <div>
                    <label class="a-label">Current password</label>
                    <input type="password" wire:model="current_password" class="a-input" autocomplete="current-password">
                    @error('current_password') <p class="a-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="a-label">New password</label>
                    <input type="password" wire:model="password" class="a-input" autocomplete="new-password">
                    @error('password') <p class="a-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="a-label">Confirm new password</label>
                    <input type="password" wire:model="password_confirmation" class="a-input" autocomplete="new-password">
                </div>
            </div>
            <div class="mt-6 flex justify-end"><button type="submit" class="a-btn-dark">Update password</button></div>
        </form>
    </div>
</div>
