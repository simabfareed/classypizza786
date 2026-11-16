<div>
    <x-admin.page-header title="Team" subtitle="People who can sign in to this admin panel.">
        <button type="button" wire:click="create" class="a-btn-primary"><x-icon name="plus" class="size-4" /> Add team member</button>
    </x-admin.page-header>

    <div class="mb-4 grid gap-3 sm:grid-cols-2">
        <div class="rounded-xl bg-white p-4 text-xs text-slate-600 ring-1 ring-cream-200"><b class="text-char-900">Admin</b> — full access including store settings and team.</div>
        <div class="rounded-xl bg-white p-4 text-xs text-slate-600 ring-1 ring-cream-200"><b class="text-char-900">Staff</b> — orders, customers, menu and marketing. No settings or team.</div>
    </div>

    <div class="a-card overflow-hidden">
        <table class="a-table">
            <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Last sign-in</th><th></th></tr></thead>
            <tbody>
            @foreach ($this->members as $member)
                <tr wire:key="m-{{ $member->id }}">
                    <td>
                        <div class="flex items-center gap-3">
                            <span class="flex size-9 items-center justify-center rounded-lg {{ $member->isAdmin() ? 'bg-tomato-600 text-white' : 'bg-cream-100 text-slate-600' }} text-xs font-bold">{{ $member->initials() }}</span>
                            <div><p class="font-semibold">{{ $member->name }} @if ($member->id === auth()->id())<span class="text-xs font-normal text-slate-400">(you)</span>@endif</p><p class="text-xs text-slate-500">{{ $member->phone }}</p></div>
                        </div>
                    </td>
                    <td>{{ $member->email }}</td>
                    <td>
                        <select wire:change="changeRole({{ $member->id }}, $event.target.value)" class="rounded-lg border-cream-300 py-1 text-xs" @disabled($member->id === auth()->id())>
                            <option value="admin" @selected($member->isAdmin())>Admin</option>
                            <option value="staff" @selected(! $member->isAdmin())>Staff</option>
                        </select>
                    </td>
                    <td class="text-xs text-slate-500">{{ $member->last_login_at?->diffForHumans() ?? 'Never' }}</td>
                    <td class="text-right">
                        @if ($member->id !== auth()->id())
                            <button type="button" wire:click="remove({{ $member->id }})" wire:confirm="Remove admin access for {{ $member->name }}? Their account stays as a customer account." class="a-btn-danger a-btn-sm">Remove access</button>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>

    @if ($showModal)
        <x-admin.modal title="Add team member" subtitle="If the email already has a customer account, it will be upgraded." width="max-w-lg">
            <form wire:submit="save" id="team-form" class="space-y-4">
                <div>
                    <label class="a-label">Full name</label>
                    <input type="text" wire:model="form.name" class="a-input">
                    @error('form.name') <p class="a-error">{{ $message }}</p> @enderror
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="a-label">Email</label>
                        <input type="email" wire:model="form.email" class="a-input">
                        @error('form.email') <p class="a-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="a-label">Phone</label>
                        <input type="text" wire:model="form.phone" class="a-input">
                    </div>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="a-label">Role</label>
                        <select wire:model="form.role" class="a-select"><option value="staff">Staff</option><option value="admin">Admin</option></select>
                    </div>
                    <div>
                        <label class="a-label">Temporary password</label>
                        <input type="text" wire:model="form.password" class="a-input font-mono" autocomplete="new-password">
                        @error('form.password') <p class="a-error">{{ $message }}</p> @enderror
                    </div>
                </div>
            </form>
            <x-slot:footer>
                <button type="button" wire:click="closeModal" class="a-btn-secondary">Cancel</button>
                <button type="submit" form="team-form" class="a-btn-primary">Add member</button>
            </x-slot:footer>
        </x-admin.modal>
    @endif
</div>
