<div>
    <div class="mb-8 flex justify-center"><x-logo /></div>
    <div class="rounded-3xl bg-white p-8 shadow-2xl">
        <h1 class="font-display text-3xl uppercase tracking-wide text-char-900">Admin sign in</h1>
        <p class="mt-1 text-sm text-slate-500">Manage orders, menu and store settings.</p>

        <form wire:submit="login" class="mt-7 space-y-4">
            <div>
                <label for="email" class="a-label">Email</label>
                <input id="email" type="email" wire:model="email" class="a-input" autocomplete="username" autofocus>
                @error('email') <p class="a-error">{{ $message }}</p> @enderror
            </div>
            <div x-data="{ show: false }">
                <label for="password" class="a-label">Password</label>
                <div class="relative">
                    <input id="password" :type="show ? 'text' : 'password'" wire:model="password" class="a-input pr-11" autocomplete="current-password">
                    <button type="button" @click="show = !show" class="absolute inset-y-0 right-0 flex w-11 items-center justify-center text-slate-400 hover:text-char-900">
                        <x-icon name="eye" class="size-4" x-show="!show" />
                        <x-icon name="eye-off" class="size-4" x-show="show" x-cloak />
                    </button>
                </div>
                @error('password') <p class="a-error">{{ $message }}</p> @enderror
            </div>
            <label class="flex items-center gap-2 text-sm text-slate-600">
                <input type="checkbox" wire:model="remember" class="a-checkbox"> Keep me signed in
            </label>
            <button type="submit" class="a-btn-primary w-full py-3" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="login">Sign in</span>
                <span wire:loading wire:target="login">Signing in…</span>
            </button>
        </form>
    </div>
    <p class="mt-6 text-center text-xs text-white/50"><a href="{{ route('home') }}" class="hover:text-white">&larr; Back to website</a></p>
</div>
