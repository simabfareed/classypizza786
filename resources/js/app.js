// Livewire (with Alpine) is injected automatically by Livewire.

// Never leave the page scroll-locked after a wire:navigate page swap.
document.addEventListener('livewire:navigated', () => {
    document.documentElement.classList.remove('overflow-hidden');
});
