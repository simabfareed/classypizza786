<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Opening-hours logic: open/closed state and the pickup/delivery time slots
 * offered at checkout. Supports closing times after midnight (e.g. 11:00–02:00).
 */
class StoreHours
{
    public const DAYS = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];

    public function __construct(private Settings $settings) {}

    /** @return array<string, array{open: string, close: string, closed: bool}> */
    public function schedule(): array
    {
        $raw = json_decode((string) $this->settings->get('opening_hours'), true) ?: [];

        return collect(self::DAYS)->mapWithKeys(fn ($day) => [$day => [
            'open' => $raw[$day]['open'] ?? '11:00',
            'close' => $raw[$day]['close'] ?? '23:00',
            'closed' => (bool) ($raw[$day]['closed'] ?? false),
        ]])->all();
    }

    /**
     * The open window that starts on the given date, or null when closed that day.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}|null
     */
    public function windowFor(CarbonImmutable $date): ?array
    {
        $day = $this->schedule()[strtolower($date->englishDayOfWeek)];

        if ($day['closed'] || blank($day['open']) || blank($day['close'])) {
            return null;
        }

        $open = $date->setTimeFromTimeString($day['open']);
        $close = $date->setTimeFromTimeString($day['close']);

        if ($close->lessThanOrEqualTo($open)) {
            $close = $close->addDay(); // closes after midnight
        }

        return [$open, $close];
    }

    public function isOpen(?CarbonImmutable $at = null): bool
    {
        $at ??= CarbonImmutable::now();

        // Check today's window and yesterday's (for after-midnight closing).
        foreach ([$at->startOfDay(), $at->subDay()->startOfDay()] as $date) {
            $window = $this->windowFor($date);

            if ($window && $at->between($window[0], $window[1])) {
                return true;
            }
        }

        return false;
    }

    /** The next moment the store opens (or now, if open). */
    public function nextOpening(?CarbonImmutable $from = null): ?CarbonImmutable
    {
        $from ??= CarbonImmutable::now();

        if ($this->isOpen($from)) {
            return $from;
        }

        for ($i = 0; $i <= 7; $i++) {
            $window = $this->windowFor($from->startOfDay()->addDays($i));

            if ($window && $window[0]->greaterThan($from)) {
                return $window[0];
            }
        }

        return null;
    }

    /** Lines like ["Mon – Sun" => "11:00 AM – 11:00 PM"], merging identical consecutive days. */
    public function summary(): array
    {
        $groups = [];

        foreach ($this->schedule() as $day => $hours) {
            $label = $hours['closed']
                ? 'Closed'
                : $this->format($hours['open']).' – '.$this->format($hours['close']);

            $last = array_key_last($groups);

            if ($last !== null && $groups[$last]['label'] === $label) {
                $groups[$last]['to'] = $day;
            } else {
                $groups[] = ['from' => $day, 'to' => $day, 'label' => $label];
            }
        }

        return collect($groups)->mapWithKeys(function ($g) {
            $from = ucfirst(substr($g['from'], 0, 3));
            $to = ucfirst(substr($g['to'], 0, 3));

            return [$from === $to ? $from : "{$from} – {$to}" => $g['label']];
        })->all();
    }

    public function todayLabel(): string
    {
        $window = $this->windowFor(CarbonImmutable::now()->startOfDay());

        return $window
            ? $window[0]->format('g:i A').' – '.$window[1]->format('g:i A')
            : 'Closed today';
    }

    /**
     * Selectable scheduled times, grouped by date label, in 15-minute steps,
     * starting no sooner than the lead time from now.
     *
     * @return Collection<string, array<string, string>> dateLabel => [ISO value => "6:15 PM"]
     */
    public function slots(int $leadMinutes = 30, int $step = 15): Collection
    {
        $now = CarbonImmutable::now();
        $earliest = $now->addMinutes($leadMinutes);
        $days = max(0, (int) $this->settings->get('schedule_days_ahead', 7));
        $slots = collect();

        for ($i = 0; $i <= $days; $i++) {
            $date = $now->startOfDay()->addDays($i);
            $window = $this->windowFor($date);

            if (! $window) {
                continue;
            }

            [$open, $close] = $window;
            $cursor = $open->addMinutes($leadMinutes); // first orders ready after opening
            $times = [];

            while ($cursor->lessThanOrEqualTo($close->subMinutes(15))) {
                if ($cursor->greaterThanOrEqualTo($earliest)) {
                    $times[$cursor->toIso8601String()] = $cursor->format('g:i A');
                }
                $cursor = $cursor->addMinutes($step);
            }

            if ($times) {
                $label = match (true) {
                    $date->isToday() => 'Today',
                    $date->isTomorrow() => 'Tomorrow',
                    default => $date->format('l, M j'),
                };
                $slots->put($label, $times);
            }
        }

        return $slots;
    }

    private function format(string $time): string
    {
        return CarbonImmutable::createFromFormat('H:i', $time)->format('g:i A');
    }
}
