{{-- Toast stack. Trigger from Livewire with: $this->dispatch('toast', message: '...', type: 'success|error|info') --}}
<div x-data="{
        toasts: [],
        add(e) {
            const d = Array.isArray(e.detail) ? e.detail[0] : e.detail;
            const id = Date.now() + Math.random();
            this.toasts.push({ id, message: d.message, type: d.type ?? 'success', action: d.action ?? null });
            setTimeout(() => this.remove(id), d.timeout ?? 3500);
        },
        remove(id) { this.toasts = this.toasts.filter(t => t.id !== id) },
     }"
     @toast.window="add($event)"
     class="pointer-events-none fixed inset-x-0 bottom-4 z-[70] flex flex-col items-center gap-2 px-4 sm:bottom-6 sm:items-end sm:pr-6"
     aria-live="polite">
    <template x-for="toast in toasts" :key="toast.id">
        <div x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="translate-y-2 opacity-0"
             x-transition:leave="transition duration-150" x-transition:leave-end="opacity-0"
             class="pointer-events-auto flex w-full max-w-sm items-center gap-3 rounded-2xl bg-char-900 px-4 py-3 text-sm text-white shadow-2xl ring-1 ring-white/10">
            <span class="grid size-7 shrink-0 place-items-center rounded-full"
                  :class="toast.type === 'error' ? 'bg-tomato-500' : (toast.type === 'info' ? 'bg-sky-500' : 'bg-basil-500')">
                <x-icon name="check" class="size-4" x-show="toast.type === 'success'" />
                <x-icon name="alert" class="size-4" x-show="toast.type === 'error'" />
                <x-icon name="info" class="size-4" x-show="toast.type === 'info'" />
            </span>
            <p class="flex-1" x-text="toast.message"></p>
            <button type="button" x-show="toast.action === 'cart'" @click="$dispatch('open-cart'); remove(toast.id)"
                    class="shrink-0 rounded-full bg-saffron-400 px-3 py-1 text-xs font-bold uppercase text-char-900">View cart</button>
            <button type="button" @click="remove(toast.id)" class="shrink-0 text-white/50 hover:text-white" aria-label="Dismiss">
                <x-icon name="x" class="size-4" />
            </button>
        </div>
    </template>
</div>
