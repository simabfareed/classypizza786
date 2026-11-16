<div class="mx-auto mt-8 max-w-xl">
    @if ($subscribed)
        <div class="flex items-center justify-center gap-3 rounded-full bg-basil-500/10 px-6 py-4 text-sm font-semibold text-basil-700">
            <x-icon name="check-circle" /> You're on the list — thanks for subscribing!
        </div>
    @else
        <form wire:submit="subscribe" class="flex items-center gap-2 rounded-full bg-white p-2 pl-5 shadow-card ring-1 ring-cream-200 focus-within:ring-2 focus-within:ring-tomato-400">
            <x-icon name="mail" class="size-5 shrink-0 text-char-700/40" />
            <label for="newsletter-email" class="sr-only">Email address</label>
            <input id="newsletter-email" type="email" wire:model="email" required placeholder="Enter your email address"
                   class="min-w-0 flex-1 bg-transparent py-2 text-sm outline-none placeholder:text-char-700/40">
            <button type="submit" class="btn-tomato btn-sm shrink-0" wire:loading.attr="disabled">Subscribe</button>
        </form>
        @error('email') <p class="field-error">{{ $message }}</p> @enderror
        <p class="mt-4 text-xs text-char-700/60">No spam — unsubscribe any time.</p>
    @endif
</div>
