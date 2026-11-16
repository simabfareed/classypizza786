<div>
    <x-admin.page-header title="Subscribers" :subtitle="$this->stats['total'].' newsletter subscribers · '.$this->stats['month'].' in the last 30 days'">
        <a href="{{ route('admin.subscribers.export') }}" class="a-btn-secondary"><x-icon name="download" class="size-4" /> Export CSV</a>
    </x-admin.page-header>

    <div class="a-card">
        <div class="border-b border-cream-200 p-4">
            <div class="relative max-w-md">
                <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-slate-400" />
                <input type="search" wire:model.live.debounce.300ms="search" placeholder="Search emails…" class="a-input pl-10">
            </div>
        </div>
        @if ($this->subscribers->isEmpty())
            <x-admin.empty icon="mail" title="No subscribers yet" text="People who sign up from the website footer appear here." />
        @else
            <table class="a-table">
                <thead><tr><th>Email</th><th>Source</th><th>Subscribed</th><th></th></tr></thead>
                <tbody>
                @foreach ($this->subscribers as $s)
                    <tr wire:key="s-{{ $s->id }}">
                        <td class="font-medium"><a href="mailto:{{ $s->email }}" class="hover:text-tomato-600">{{ $s->email }}</a></td>
                        <td class="text-xs capitalize text-slate-500">{{ $s->source }}</td>
                        <td class="text-xs text-slate-600">{{ $s->created_at->format('M j, Y') }}</td>
                        <td class="text-right"><button type="button" wire:click="delete({{ $s->id }})" wire:confirm="Remove {{ $s->email }}?" class="a-icon-btn hover:text-rose-600"><x-icon name="trash" class="size-4" /></button></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            <div class="border-t border-cream-200 px-4 py-3">{{ $this->subscribers->links() }}</div>
        @endif
    </div>
</div>
