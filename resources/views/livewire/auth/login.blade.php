<x-auth-card title="Sign in" subtitle="Welcome back! Sign in to check out faster and see your orders.">
    <form wire:submit="login" class="space-y-5">
        <div>
            <label for="email" class="field-label">Email</label>
            <input id="email" type="email" wire:model="email" autocomplete="email" required autofocus class="field">
            @error('email') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div x-data="{ show: false }">
            <div class="flex items-center justify-between">
                <label for="password" class="field-label">Password</label>
                <a href="{{ route('password.request') }}" wire:navigate class="mb-1.5 text-xs font-semibold text-tomato-600 hover:underline">Forgot password?</a>
            </div>
            <div class="relative">
                <input id="password" :type="show ? 'text' : 'password'" wire:model="password" autocomplete="current-password" required class="field pr-12">
                <button type="button" @click="show = !show" class="absolute right-3 top-1/2 -translate-y-1/2 text-char-700/50 hover:text-char-900" :aria-label="show ? 'Hide password' : 'Show password'">
                    <x-icon name="eye" class="size-5" x-show="!show" /><x-icon name="eye-off" class="size-5" x-show="show" x-cloak />
                </button>
            </div>
            @error('password') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="remember" class="size-4 accent-tomato-600"> Keep me signed in</label>
        <button type="submit" class="btn-tomato w-full" wire:loading.attr="disabled">Sign in</button>
    </form>
    <x-slot:footer>
        New here? <a href="{{ route('register', array_filter(['redirect' => $redirect])) }}" wire:navigate class="font-semibold text-tomato-600 hover:underline">Create an account</a>
        @if ($redirect === 'checkout')
            <span class="mx-1 text-char-700/40">·</span><a href="{{ route('checkout') }}" wire:navigate class="font-semibold text-char-900 hover:underline">Continue as guest</a>
        @endif
    </x-slot:footer>
</x-auth-card>
