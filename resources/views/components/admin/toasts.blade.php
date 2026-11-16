{{-- Toast stack: fire with $this->dispatch('toast', message: '...', type: 'success|error|info') --}}
<div x-data="{
        toasts: [],
        add(e) {
            const d = Array.isArray(e.detail) ? e.detail[0] : e.detail;
            const id = Date.now() + Math.random();
            this.toasts.push({ id, message: d.message ?? d, type: d.type ?? 'success' });
            setTimeout(() => this.toasts = this.toasts.filter(t => t.id !== id), 4000);
        }
     }"
     x-init="@if (session('toast')) $nextTick(() => add({ detail: { message: @js(session('toast')), type: 'success' } })) @endif"
     @toast.window="add($event)"
     class="pointer-events-none fixed bottom-4 right-4 z-[100] flex w-full max-w-sm flex-col gap-2">
    <template x-for="t in toasts" :key="t.id">
        <div x-transition.opacity.duration.200ms
             class="pointer-events-auto flex items-start gap-3 rounded-xl bg-char-900 px-4 py-3 text-sm text-white shadow-xl ring-1 ring-white/10">
            <span class="mt-0.5 size-2 shrink-0 rounded-full"
                  :class="{ 'bg-basil-500': t.type === 'success', 'bg-rose-500': t.type === 'error', 'bg-saffron-400': t.type === 'info' }"></span>
            <p class="flex-1" x-text="t.message"></p>
            <button type="button" class="text-white/50 hover:text-white" @click="toasts = toasts.filter(x => x.id !== t.id)">&times;</button>
        </div>
    </template>
</div>
