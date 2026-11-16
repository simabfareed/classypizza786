<x-auth-card title="New password">
    <form wire:submit="resetPassword" class="space-y-5">
        <div>
            <label for="email" class="field-label">Email</label>
            <input id="email" type="email" wire:model="email" autocomplete="email" required class="field">
            @error('email') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="password" class="field-label">New password</label>
            <input id="password" type="password" wire:model="password" autocomplete="new-password" required class="field">
            @error('password') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="password_confirmation" class="field-label">Confirm new password</label>
            <input id="password_confirmation" type="password" wire:model="password_confirmation" autocomplete="new-password" required class="field">
        </div>
        <button type="submit" class="btn-tomato w-full" wire:loading.attr="disabled">Reset password</button>
    </form>
</x-auth-card>
