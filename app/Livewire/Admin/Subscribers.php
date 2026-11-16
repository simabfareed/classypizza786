<?php

namespace App\Livewire\Admin;

use App\Models\Subscriber;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::admin')]
#[Title('Subscribers')]
class Subscribers extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function delete(int $id): void
    {
        Subscriber::whereKey($id)->delete();
        $this->dispatch('toast', message: 'Subscriber removed');
    }

    #[Computed]
    public function subscribers(): LengthAwarePaginator
    {
        return Subscriber::query()
            ->when(trim($this->search), fn ($q, $t) => $q->where('email', 'like', "%{$t}%"))
            ->latest()
            ->paginate(25);
    }

    #[Computed]
    public function stats(): array
    {
        return [
            'total' => Subscriber::count(),
            'month' => Subscriber::where('created_at', '>=', now()->subDays(30))->count(),
        ];
    }

    public function render()
    {
        return view('livewire.admin.subscribers');
    }
}
