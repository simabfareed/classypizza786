<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Preparing = 'preparing';
    case Ready = 'ready';                    // ready for pickup
    case OutForDelivery = 'out_for_delivery';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Confirmed => 'Confirmed',
            self::Preparing => 'Preparing',
            self::Ready => 'Ready for Pickup',
            self::OutForDelivery => 'Out for Delivery',
            self::Completed => 'Completed',
            self::Cancelled => 'Cancelled',
        };
    }

    /** Tailwind classes for status pills. */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Pending => 'bg-amber-100 text-amber-800 ring-amber-200',
            self::Confirmed => 'bg-sky-100 text-sky-800 ring-sky-200',
            self::Preparing => 'bg-orange-100 text-orange-800 ring-orange-200',
            self::Ready => 'bg-violet-100 text-violet-800 ring-violet-200',
            self::OutForDelivery => 'bg-indigo-100 text-indigo-800 ring-indigo-200',
            self::Completed => 'bg-emerald-100 text-emerald-800 ring-emerald-200',
            self::Cancelled => 'bg-rose-100 text-rose-800 ring-rose-200',
        };
    }

    public function isFinal(): bool
    {
        return in_array($this, [self::Completed, self::Cancelled], true);
    }

    /**
     * The ordered workflow for a fulfillment type (used for progress trackers
     * and for the status options shown in the admin panel).
     *
     * @return list<self>
     */
    public static function flowFor(string $fulfillment): array
    {
        return $fulfillment === 'delivery'
            ? [self::Pending, self::Confirmed, self::Preparing, self::OutForDelivery, self::Completed]
            : [self::Pending, self::Confirmed, self::Preparing, self::Ready, self::Completed];
    }

    /** Statuses still needing kitchen / driver attention. */
    public static function active(): array
    {
        return [self::Pending, self::Confirmed, self::Preparing, self::Ready, self::OutForDelivery];
    }
}
