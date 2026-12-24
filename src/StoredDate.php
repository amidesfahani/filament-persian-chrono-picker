<?php

namespace AmidEsfahani\FilamentPersianChronoPicker;

use AmidEsfahani\FilamentPersianChronoPicker\Enums\Calendar;
use Carbon\CarbonInterface;
use Carbon\Exceptions\InvalidFormatException;
use Filament\Support\Facades\FilamentTimezone;
use Illuminate\Support\Carbon;

/** Shows a value stored by the pickers, in any calendar and format. */
final class StoredDate
{
    /**
     * As in Filament, a format with a time is shown in the panel's timezone and a plain date in the app's.
     * A value that cannot be read is shown as it is stored.
     */
    public static function display(
        mixed $value,
        string $format,
        Calendar|string|null $calendar = null,
        Calendar|string $storedAs = Calendar::Gregorian,
        ?string $storedFormat = null,
        ?string $timezone = null,
        ?string $locale = null,
        ?bool $persianDigits = null,
    ): ?string {
        if (blank($value)) {
            return null;
        }

        $date = self::read($value, $storedAs, $storedFormat);

        if ($date === null) {
            return (string) $value;
        }

        $hasTime = strpbrk((string) preg_replace('/\\\\./s', '', $format), 'HhGgisAa') !== false;
        $timezone ??= $hasTime ? FilamentTimezone::get() : config('app.timezone');

        return PersianDate::format($date->avoidMutation()->setTimezone($timezone), $format, $calendar, $locale, $persianDigits);
    }

    private static function read(mixed $value, Calendar|string $storedAs, ?string $format): ?CarbonInterface
    {
        if ($value instanceof CarbonInterface) {
            return $value;
        }

        $timezone = config('app.timezone');

        if ($storedAs === 'unix') {
            return is_numeric($value) ? Carbon::createFromTimestamp((int) $value, $timezone) : null;
        }

        $calendar = Calendar::resolve($storedAs);

        if ($calendar === Calendar::Gregorian && $format === null) {
            try {
                return Carbon::parse($value, $timezone);
            } catch (InvalidFormatException) {
                return null;
            }
        }

        // Without a format, the pickers' own defaults.
        foreach ($format === null ? ['Y-m-d H:i:s', 'Y-m-d H:i', 'Y-m-d', 'Y-m', 'Y'] : [$format] as $candidate) {
            if ($date = PersianDate::parse((string) $value, $candidate, $calendar, $timezone)) {
                return $date;
            }
        }

        return null;
    }
}
