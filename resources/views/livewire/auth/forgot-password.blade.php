<x-auth-card title="Forgot password" subtitle="Enter your email and we'll send you a link to reset your password.">
    @if ($sent)
        <div class="rounded-xl bg-basil-500/10 px-4 py-4 text-sm text-basil-700">
            If an account exists for that email, a reset link is on its way. Check your inbox (and spam folder).
        </div>
    @else
        <form wire:submit="sendLink" class="space-y-5">
            <div>
                <label for="email" class="field-label">Email</label>
                <input id="email" type="email" wire:model="email" autocomplete="email" required class="field">
                @error('email') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <button type="submit" class="btn-tomato w-full" wire:loading.attr="disabled">Send reset link</button>
        </form>
    @endif
    <x-slot:footer>
        <a href="{{ route('login') }}" wire:navigate class="font-semibold text-tomato-600 hover:underline">Back to sign in</a>
    </x-slot:footer>
</x-auth-card>
