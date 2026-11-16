<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Order extends Model
{
    protected $fillable = [
        'order_number', 'tracking_token', 'user_id',
        'customer_name', 'customer_phone', 'customer_email',
        'fulfillment_type', 'delivery_address', 'delivery_unit', 'delivery_postal_code', 'delivery_instructions',
        'scheduled_for', 'notes',
        'subtotal', 'discount', 'delivery_fee', 'tax', 'total', 'coupon_code',
        'status', 'payment_method', 'payment_status', 'admin_notes',
        'confirmed_at', 'completed_at', 'cancelled_at',
    ];

    protected $casts = [
        'status' => OrderStatus::class,
        'scheduled_for' => 'datetime',
        'confirmed_at' => 'datetime',
        'completed_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'subtotal' => 'decimal:2',
        'discount' => 'decimal:2',
        'delivery_fee' => 'decimal:2',
        'tax' => 'decimal:2',
        'total' => 'decimal:2',
    ];

    public const PAYMENT_METHODS = [
        'cash' => 'Cash',
        'card' => 'Debit / Credit card',
    ];

    protected static function booted(): void
    {
        static::creating(function (Order $order) {
            $order->tracking_token ??= (string) Str::uuid();
            $order->order_number ??= static::nextOrderNumber();
        });
    }

    public static function nextOrderNumber(): string
    {
        $last = static::query()->max('id') ?? 0;

        do {
            $number = 'CP-'.(1001 + $last++);
        } while (static::where('order_number', $number)->exists());

        return $number;
    }

    public function getRouteKeyName(): string
    {
        return 'order_number';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->latest('created_at')->latest('id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', OrderStatus::active());
    }

    public function scopeRevenue(Builder $query): Builder
    {
        return $query->where('status', '!=', OrderStatus::Cancelled->value);
    }

    public function isDelivery(): bool
    {
        return $this->fulfillment_type === 'delivery';
    }

    public function fulfillmentLabel(): string
    {
        return $this->isDelivery() ? 'Delivery' : 'Pickup';
    }

    public function paymentLabel(): string
    {
        return self::PAYMENT_METHODS[$this->payment_method] ?? Str::headline($this->payment_method);
    }

    public function fullDeliveryAddress(): ?string
    {
        if (! $this->isDelivery()) {
            return null;
        }

        return collect([$this->delivery_unit ? 'Unit '.$this->delivery_unit : null, $this->delivery_address, $this->delivery_postal_code])
            ->filter()
            ->implode(', ');
    }

    public function trackingUrl(): string
    {
        return route('orders.show', ['order' => $this->order_number, 'token' => $this->tracking_token]);
    }

    /** Move the order to a new status, stamping timestamps and recording history. */
    public function transitionTo(OrderStatus $status, ?string $note = null, ?int $userId = null): void
    {
        if ($this->status === $status && $note === null) {
            return;
        }

        $this->status = $status;

        match ($status) {
            OrderStatus::Confirmed => $this->confirmed_at ??= now(),
            OrderStatus::Completed => $this->completed_at ??= now(),
            OrderStatus::Cancelled => $this->cancelled_at ??= now(),
            default => null,
        };

        if ($status === OrderStatus::Completed && $this->payment_status === 'unpaid') {
            $this->payment_status = 'paid';
        }

        $this->save();

        $this->statusHistory()->create([
            'status' => $status->value,
            'note' => $note,
            'user_id' => $userId,
            'created_at' => now(),
        ]);
    }
}
