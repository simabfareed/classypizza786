<?php

namespace App\Livewire\Admin;

use App\Models\Coupon;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts::admin')]
#[Title('Coupons')]
class Coupons extends Component
{
    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $status = '';

    public bool $showModal = false;

    public ?int $editingId = null;

    public array $form = [];

    public function create(): void
    {
        $this->resetForm();
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $c = Coupon::findOrFail($id);
        $this->resetForm();
        $this->editingId = $c->id;
        $this->form = [
            'code' => $c->code,
            'description' => (string) $c->description,
            'discount_type' => $c->discount_type,
            'discount_value' => (string) (float) $c->discount_value,
            'min_order' => (string) (float) $c->min_order,
            'max_uses' => $c->max_uses ?? '',
            'applies_to' => $c->applies_to,
            'starts_at' => $c->starts_at?->format('Y-m-d\TH:i') ?? '',
            'expires_at' => $c->expires_at?->format('Y-m-d\TH:i') ?? '',
            'is_active' => $c->is_active,
        ];
        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->form = [
            'code' => '', 'description' => '', 'discount_type' => 'percent', 'discount_value' => '10',
            'min_order' => '0', 'max_uses' => '', 'applies_to' => 'all', 'starts_at' => '', 'expires_at' => '', 'is_active' => true,
        ];
    }

    public function generateCode(): void
    {
        $this->form['code'] = 'CLASSY'.strtoupper(substr(bin2hex(random_bytes(3)), 0, 4));
    }

    public function save(): void
    {
        $this->form['code'] = strtoupper(trim((string) $this->form['code']));

        $this->validate([
            'form.code' => ['required', 'alpha_dash', 'max:40', Rule::unique('coupons', 'code')->ignore($this->editingId)],
            'form.description' => 'nullable|string|max:255',
            'form.discount_type' => 'required|in:percent,fixed',
            'form.discount_value' => ['required', 'numeric', 'min:0.01', $this->form['discount_type'] === 'percent' ? 'max:100' : 'max:9999'],
            'form.min_order' => 'nullable|numeric|min:0|max:99999',
            'form.max_uses' => 'nullable|integer|min:1',
            'form.applies_to' => 'required|in:all,pickup,delivery',
            'form.starts_at' => 'nullable|date',
            'form.expires_at' => 'nullable|date|after:form.starts_at',
            'form.is_active' => 'boolean',
        ], ['form.code.alpha_dash' => 'Use letters, numbers, dashes or underscores only.']);

        $coupon = $this->editingId ? Coupon::findOrFail($this->editingId) : new Coupon;
        $coupon->fill([
            'code' => $this->form['code'],
            'description' => $this->form['description'] ?: null,
            'discount_type' => $this->form['discount_type'],
            'discount_value' => $this->form['discount_value'],
            'min_order' => $this->form['min_order'] ?: 0,
            'max_uses' => $this->form['max_uses'] === '' || $this->form['max_uses'] === null ? null : (int) $this->form['max_uses'],
            'applies_to' => $this->form['applies_to'],
            'starts_at' => $this->form['starts_at'] ? Carbon::parse($this->form['starts_at']) : null,
            'expires_at' => $this->form['expires_at'] ? Carbon::parse($this->form['expires_at']) : null,
            'is_active' => (bool) $this->form['is_active'],
        ])->save();

        $this->dispatch('toast', message: $this->editingId ? "Coupon {$coupon->code} updated" : "Coupon {$coupon->code} created");
        $this->closeModal();
    }

    public function toggleActive(int $id): void
    {
        $coupon = Coupon::findOrFail($id);
        $coupon->update(['is_active' => ! $coupon->is_active]);
    }

    public function resetUsage(int $id): void
    {
        Coupon::whereKey($id)->update(['used_count' => 0]);
        $this->dispatch('toast', message: 'Usage counter reset');
    }

    public function delete(int $id): void
    {
        $coupon = Coupon::findOrFail($id);
        $coupon->delete();
        $this->dispatch('toast', message: "Coupon {$coupon->code} deleted");
    }

    #[Computed]
    public function coupons(): Collection
    {
        return Coupon::query()
            ->when(trim($this->search), fn ($q, $t) => $q->where(fn ($q) => $q->where('code', 'like', "%{$t}%")->orWhere('description', 'like', "%{$t}%")))
            ->when($this->status === 'active', fn ($q) => $q->where('is_active', true))
            ->when($this->status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->when($this->status === 'expired', fn ($q) => $q->whereNotNull('expires_at')->where('expires_at', '<', now()))
            ->latest('id')
            ->get();
    }

    public function render()
    {
        return view('livewire.admin.coupons');
    }
}
