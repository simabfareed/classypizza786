<x-auth-card title="Join us" subtitle="Create an account to save your details and track every order.">
    <form wire:submit="register" class="space-y-5">
        <div>
            <label for="name" class="field-label">Full name</label>
            <input id="name" type="text" wire:model="name" autocomplete="name" required class="field">
            @error('name') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="email" class="field-label">Email</label>
            <input id="email" type="email" wire:model="email" autocomplete="email" required class="field">
            @error('email') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="phone" class="field-label">Phone <span class="font-normal normal-case text-char-700/50">(optional)</span></label>
            <input id="phone" type="tel" wire:model="phone" autocomplete="tel" class="field">
            @error('phone') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="password" class="field-label">Password</label>
                <input id="password" type="password" wire:model="password" autocomplete="new-password" required class="field">
                @error('password') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="password_confirmation" class="field-label">Confirm</label>
                <input id="password_confirmation" type="password" wire:model="password_confirmation" autocomplete="new-password" required class="field">
            </div>
        </div>
        <button type="submit" class="btn-tomato w-full" wire:loading.attr="disabled">Create account</button>
    </form>
    <x-slot:footer>
        Already have an account? <a href="{{ route('login', array_filter(['redirect' => $redirect])) }}" wire:navigate class="font-semibold text-tomato-600 hover:underline">Sign in</a>
    </x-slot:footer>
</x-auth-card>
