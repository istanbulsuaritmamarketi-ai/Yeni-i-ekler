<?php

namespace App\Services;

use Illuminate\Support\Carbon;

class DeliveryScheduleService
{
    public const TIMEZONE = 'Europe/Istanbul';

    /**
     * Strictly chronological daily delivery slots.
     *
     * @var array<int, array{key: string, label: string, start_minutes: int, end_minutes: int}>
     */
    public const SLOTS = [
        ['key' => '09:00-12:00', 'label' => '09:00 - 12:00', 'start_minutes' => 9 * 60, 'end_minutes' => 12 * 60],
        ['key' => '10:00-14:00', 'label' => '10:00 - 14:00', 'start_minutes' => 10 * 60, 'end_minutes' => 14 * 60],
        ['key' => '12:00-15:00', 'label' => '12:00 - 15:00', 'start_minutes' => 12 * 60, 'end_minutes' => 15 * 60],
        ['key' => '14:00-17:00', 'label' => '14:00 - 17:00', 'start_minutes' => 14 * 60, 'end_minutes' => 17 * 60],
        ['key' => '15:00-18:00', 'label' => '15:00 - 18:00', 'start_minutes' => 15 * 60, 'end_minutes' => 18 * 60],
        ['key' => '18:00-22:00', 'label' => '18:00 - 22:00', 'start_minutes' => 18 * 60, 'end_minutes' => 22 * 60],
    ];

    /**
     * @return array<int, string>
     */
    public static function slotKeys(): array
    {
        return array_column(self::SLOTS, 'key');
    }

    /**
     * @return array<int, string>
     */
    public static function slotLabels(): array
    {
        return array_column(self::SLOTS, 'label');
    }

    public static function istanbulNow(?Carbon $now = null): Carbon
    {
        return ($now ? $now->copy() : now())->timezone(self::TIMEZONE);
    }

    public static function normalizeDate(?string $rawDate): ?string
    {
        $rawDate = trim((string) $rawDate);
        if ($rawDate === '' || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawDate)) {
            return null;
        }

        try {
            $parsed = Carbon::createFromFormat('Y-m-d', $rawDate, self::TIMEZONE);
        } catch (\Throwable) {
            return null;
        }

        return $parsed && $parsed->format('Y-m-d') === $rawDate ? $rawDate : null;
    }

    /**
     * Parse any slot string ("09:00-12:00" or "09:00 - 12:00") into metadata.
     *
     * @return array{key: string, label: string, start_minutes: int, end_minutes: int}|null
     */
    public static function parseSlot(?string $rawSlot): ?array
    {
        $rawSlot = trim((string) $rawSlot);
        if ($rawSlot === '') {
            return null;
        }

        $compact = preg_replace('/\s+/', '', $rawSlot);
        foreach (self::SLOTS as $slot) {
            if ($slot['key'] === $compact) {
                return $slot;
            }
        }

        if (preg_match('/^(\d{1,2}):(\d{2})\s*-\s*(\d{1,2}):(\d{2})$/', $rawSlot, $m)) {
            $sh = (int) $m[1];
            $sm = (int) $m[2];
            $eh = (int) $m[3];
            $em = (int) $m[4];
            if ($sh >= 0 && $sh <= 23 && $eh >= 0 && $eh <= 23 && $sm >= 0 && $sm <= 59 && $em >= 0 && $em <= 59) {
                $key = sprintf('%02d:%02d-%02d:%02d', $sh, $sm, $eh, $em);
                $label = sprintf('%02d:%02d - %02d:%02d', $sh, $sm, $eh, $em);

                return [
                    'key' => $key,
                    'label' => $label,
                    'start_minutes' => ($sh * 60) + $sm,
                    'end_minutes' => ($eh * 60) + $em,
                ];
            }
        }

        return null;
    }

    public static function normalizeSlotKey(?string $rawSlot): ?string
    {
        return self::parseSlot($rawSlot)['key'] ?? null;
    }

    public static function isSlotAvailable(string $slotOrKey, string $deliveryDate, bool $sameDayAllowed = true, ?Carbon $now = null): bool
    {
        $parsedDate = self::normalizeDate($deliveryDate);
        $slot = self::parseSlot($slotOrKey);
        if (! $parsedDate || ! $slot) {
            return false;
        }

        $istanbulNow = self::istanbulNow($now);
        $today = $istanbulNow->toDateString();

        if ($parsedDate < $today) {
            return false;
        }

        if ($parsedDate === $today) {
            if (! $sameDayAllowed) {
                return false;
            }

            $nowMinutes = ($istanbulNow->hour * 60) + $istanbulNow->minute;

            // Once a time slot's start hour has begun (e.g. between 09:00 and 12:00), it is closed for same-day orders.
            return $nowMinutes < $slot['start_minutes'];
        }

        return true;
    }

    /**
     * @return array<int, array{key: string, label: string, start_minutes: int, end_minutes: int}>
     */
    public static function availableSlotsForDate(string $deliveryDate, bool $sameDayAllowed = true, ?Carbon $now = null): array
    {
        return array_values(array_filter(
            self::SLOTS,
            fn (array $slot) => self::isSlotAvailable($slot['key'], $deliveryDate, $sameDayAllowed, $now)
        ));
    }

    public static function hasAvailableSlotForDate(string $deliveryDate, bool $sameDayAllowed = true, ?Carbon $now = null): bool
    {
        return ! empty(self::availableSlotsForDate($deliveryDate, $sameDayAllowed, $now));
    }

    public static function isDateAllowed(string $deliveryDate, bool $sameDayAllowed = true, ?Carbon $now = null): bool
    {
        $parsedDate = self::normalizeDate($deliveryDate);
        if (! $parsedDate) {
            return false;
        }

        $today = self::istanbulNow($now)->toDateString();
        if ($parsedDate < $today) {
            return false;
        }

        if ($parsedDate === $today) {
            return $sameDayAllowed && self::hasAvailableSlotForDate($parsedDate, true, $now);
        }

        return true;
    }

    public static function minimumAllowedDate(bool $sameDayAllowed = true, ?Carbon $now = null): string
    {
        $istanbulNow = self::istanbulNow($now);
        $today = $istanbulNow->toDateString();
        if ($sameDayAllowed && self::hasAvailableSlotForDate($today, true, $istanbulNow)) {
            return $today;
        }

        return $istanbulNow->copy()->addDay()->toDateString();
    }

    /**
     * Resolve a valid chronological default date & time slot.
     *
     * @return array{date: string, slot: string, min_date: string, today_has_slots: bool}
     */
    public static function resolveDefaultSchedule(?string $preferredDate, ?string $preferredSlot, bool $sameDayAllowed = true, ?Carbon $now = null, bool $withSpaces = false): array
    {
        $istanbulNow = self::istanbulNow($now);
        $today = $istanbulNow->toDateString();
        $todayHasSlots = $sameDayAllowed && self::hasAvailableSlotForDate($today, true, $istanbulNow);
        $minDate = self::minimumAllowedDate($sameDayAllowed, $istanbulNow);

        $normalizedDate = self::normalizeDate($preferredDate);
        $date = ($normalizedDate && self::isDateAllowed($normalizedDate, $sameDayAllowed, $istanbulNow))
            ? $normalizedDate
            : $minDate;

        $availableForDate = self::availableSlotsForDate($date, $sameDayAllowed, $istanbulNow);
        $preferredParsed = self::parseSlot($preferredSlot);
        $chosen = null;

        if ($preferredParsed && self::isSlotAvailable($preferredParsed['key'], $date, $sameDayAllowed, $istanbulNow)) {
            $chosen = $preferredParsed;
        } elseif (! empty($availableForDate)) {
            $chosen = $availableForDate[0];
        } else {
            $date = $istanbulNow->copy()->addDay()->toDateString();
            $chosen = self::SLOTS[0];
        }

        return [
            'date' => $date,
            'slot' => $withSpaces ? $chosen['label'] : $chosen['key'],
            'min_date' => $minDate,
            'today_has_slots' => $todayHasSlots,
        ];
    }

    /**
     * Validate user-submitted delivery date and time slot. Returns an error message or null when valid.
     */
    public static function validateSelection(?string $rawDate, ?string $rawSlot, bool $sameDayAllowed = true, ?Carbon $now = null): ?string
    {
        $istanbulNow = self::istanbulNow($now);
        $today = $istanbulNow->toDateString();

        $dateProvided = trim((string) $rawDate) !== '';
        $slotProvided = trim((string) $rawSlot) !== '';

        $effectiveDate = self::normalizeDate($rawDate);
        if ($dateProvided) {
            if (! $effectiveDate) {
                return 'Geçersiz teslimat tarihi seçildi. Lütfen geçerli bir tarih belirleyiniz.';
            }
            if ($effectiveDate < $today) {
                return 'Geçmiş bir tarih için sipariş verilemez. Lütfen bugün veya sonraki bir tarihi seçiniz.';
            }
            if ($effectiveDate === $today && ! $sameDayAllowed) {
                return 'Bu ürün için aynı gün teslimat yapılmamaktadır. Lütfen yarın veya ileri bir tarih seçiniz.';
            }
            if ($effectiveDate === $today && ! self::hasAvailableSlotForDate($today, true, $istanbulNow)) {
                return 'Bugün için teslimat saat aralıklarının tamamı dolmuştur. Lütfen yarın veya ileri bir tarih seçiniz.';
            }
        } else {
            $effectiveDate = self::minimumAllowedDate($sameDayAllowed, $istanbulNow);
        }

        if ($slotProvided) {
            $parsedSlot = self::parseSlot($rawSlot);
            if (! $parsedSlot) {
                return 'Geçersiz teslimat saat aralığı seçildi.';
            }
            if (! self::isSlotAvailable($parsedSlot['key'], $effectiveDate, $sameDayAllowed, $istanbulNow)) {
                return 'Seçilen '.$parsedSlot['label'].' teslimat saat aralığı için sipariş süresi kapanmıştır. Lütfen daha sonraki bir saat aralığı seçiniz.';
            }
        }

        return null;
    }

    /**
     * Frontend JSON payload synchronizing chronological slots with Istanbul server clock.
     *
     * @return array<string, mixed>
     */
    public static function clientConfig(bool $sameDayAllowed = true, ?Carbon $now = null): array
    {
        $istanbulNow = self::istanbulNow($now);
        $today = $istanbulNow->toDateString();
        $tomorrow = $istanbulNow->copy()->addDay()->toDateString();
        $todayHasSlots = $sameDayAllowed && self::hasAvailableSlotForDate($today, true, $istanbulNow);

        return [
            'slots' => array_map(fn (array $s) => [
                'key' => $s['key'],
                'label' => $s['label'],
                'startMinutes' => $s['start_minutes'],
            ], self::SLOTS),
            'todayIso' => $today,
            'tomorrowIso' => $tomorrow,
            'minDate' => self::minimumAllowedDate($sameDayAllowed, $istanbulNow),
            'nowMinutes' => ($istanbulNow->hour * 60) + $istanbulNow->minute,
            'todayHasSlots' => $todayHasSlots,
            'sameDayAllowed' => $sameDayAllowed,
        ];
    }
}
