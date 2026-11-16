<?php

namespace App\Livewire\Admin;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::admin')]
#[Title('Team')]
class Team extends Component
{
    public bool $showModal = false;

    public array $form = ['name' => '', 'email' => '', 'phone' => '', 'role' => User::ROLE_STAFF, 'password' => ''];

    public function mount(): void
    {
        $this->authorizeAdmin();
    }

    private function authorizeAdmin(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
    }

    public function create(): void
    {
        $this->resetValidation();
        $this->form = ['name' => '', 'email' => '', 'phone' => '', 'role' => User::ROLE_STAFF, 'password' => ''];
        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
    }

    public function save(): void
    {
        $this->authorizeAdmin();

        $this->validate([
            'form.name' => 'required|string|max:80',
            'form.email' => 'required|email|max:120',
            'form.phone' => 'nullable|string|max:30',
            'form.role' => ['required', Rule::in([User::ROLE_STAFF, User::ROLE_ADMIN])],
            'form.password' => ['required', Password::min(8)],
        ]);

        $existing = User::where('email', $this->form['email'])->first();

        if ($existing?->canAccessAdmin()) {
            $this->addError('form.email', 'This person is already on the team.');

            return;
        }

        if ($existing) {
            // Promote an existing customer account.
            $existing->update(['role' => $this->form['role'], 'password' => $this->form['password'], 'name' => $this->form['name'], 'phone' => $this->form['phone'] ?: $existing->phone]);
        } else {
            User::create([
                'name' => $this->form['name'],
                'email' => $this->form['email'],
                'phone' => $this->form['phone'] ?: null,
                'role' => $this->form['role'],
                'password' => $this->form['password'],
                'email_verified_at' => now(),
            ]);
        }

        $this->showModal = false;
        $this->dispatch('toast', message: "{$this->form['name']} added to the team");
    }

    public function changeRole(int $id, string $role): void
    {
        $this->authorizeAdmin();
        $user = User::team()->findOrFail($id);

        if (! in_array($role, [User::ROLE_STAFF, User::ROLE_ADMIN], true)) {
            return;
        }

        if ($error = $this->guard($user, $role === User::ROLE_STAFF)) {
            $this->dispatch('toast', message: $error, type: 'error');

            return;
        }

        $user->update(['role' => $role]);
        $this->dispatch('toast', message: "{$user->name} is now ".($role === User::ROLE_ADMIN ? 'an owner/admin' : 'staff'));
    }

    public function remove(int $id): void
    {
        $this->authorizeAdmin();
        $user = User::team()->findOrFail($id);

        if ($error = $this->guard($user, true)) {
            $this->dispatch('toast', message: $error, type: 'error');

            return;
        }

        // Keep the account (and order history) but revoke admin access.
        $user->update(['role' => User::ROLE_CUSTOMER]);
        $this->dispatch('toast', message: "{$user->name}'s admin access was removed");
    }

    /** Prevent locking yourself out or removing the last admin. */
    private function guard(User $user, bool $demoting): ?string
    {
        if ($user->id === auth()->id() && $demoting) {
            return 'You can’t remove or demote your own account.';
        }

        if ($demoting && $user->isAdmin() && User::where('role', User::ROLE_ADMIN)->count() <= 1) {
            return 'There must be at least one admin.';
        }

        return null;
    }

    #[Computed]
    public function members(): Collection
    {
        return User::team()->orderByRaw("role = 'admin' desc")->orderBy('name')->get();
    }

    public function render()
    {
        return view('livewire.admin.team');
    }
}
