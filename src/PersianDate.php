<?php

namespace AmidEsfahani\FilamentPersianChronoPicker;

use AmidEsfahani\FilamentPersianChronoPicker\Enums\Calendar;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

/** Converts, writes and reads solar and imperial dates with PHP date format tokens. */
final class PersianDate
{
    /** Days from 1970-01-01 to 1 Farvardin of the year 0 by the leap rule below; pinned by 1405-01-01 = 2026-03-21. */
    private const EPOCH = -492633;

    private const PERSIAN_DIGITS = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];

    private const ARABIC_DIGITS = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];

    /**
     * Solar year, month and day of a date, read in the date's own timezone.
     *
     * @return array{0: int, 1: int, 2: int}
     */
    public static function fromGregorian(CarbonInterface $date): array
    {
        $day = intdiv(gmmktime(0, 0, 0, $date->month, $date->day, $date->year), 86400);
        $year = $date->year - 621;

        if ($day < self::yearStart($year)) {
            $year--;
        }

        $ofYear = $day - self::yearStart($year);

        return $ofYear < 186
            ? [$year, intdiv($ofYear, 31) + 1, $ofYear % 31 + 1]
            : [$year, intdiv($ofYear - 186, 30) + 7, ($ofYear - 186) % 30 + 1];
    }

    /**
     * Gregorian year, month and day of a solar date.
     *
     * @return array{0: int, 1: int, 2: int}
     */
    public static function toGregorian(int $year, int $month, int $day): array
    {
        $days = self::yearStart($year) + self::monthOffset($month) + $day - 1;

        return array_map(intval(...), explode('-', gmdate('Y-n-j', $days * 86400)));
    }

    public static function daysInMonth(int $year, int $month): int
    {
        return match (true) {
            $month <= 6 => 31,
            $month <= 11 => 30,
            default => self::yearStart($year + 1) - self::yearStart($year) - 336,
        };
    }

    /** Writes a date; `$persianDigits` defaults to whether the locale is Persian. */
    public static function format(
        CarbonInterface $date,
        string $format,
        Calendar|string|null $calendar = null,
        ?string $locale = null,
        ?bool $persianDigits = null,
    ): string {
        $calendar = Calendar::resolve($calendar);
        $locale ??= self::defaultLocale();
        $persianDigits ??= self::isPersian($locale);

        $text = $calendar === Calendar::Gregorian
            ? $date->avoidMutation()->locale($locale)->translatedFormat($format)
            : $date->format(self::fillCalendarTokens($date, $format, $calendar, $locale));

        return $persianDigits ? self::persianDigits($text) : $text;
    }

    /**
     * Reads a date written by format(), with digits and month names in Persian or English.
     * A month or day the format leaves out is the first. Returns null when the text does not match the format or is not a real date.
     */
    public static function parse(string $text, string $format, Calendar|string|null $calendar = null, ?string $timezone = null): ?Carbon
    {
        $calendar = Calendar::resolve($calendar);

        if ($calendar === Calendar::Gregorian) {
            $text = self::latinDigits($text);

            return Carbon::hasFormat($text, $format) ? Carbon::createFromFormat('!'.$format, $text, $timezone) : null;
        }

        [$pattern, $tokens] = self::compile($format);

        if (! preg_match($pattern, self::latinDigits(trim($text)), $matches)) {
            return null;
        }

        $read = array_combine($tokens, array_slice($matches, 1));
        $year = (int) $read['Y'] - $calendar->yearOffset();
        $name = $read['F'] ?? $read['M'] ?? null;
        $month = (int) ($read['m'] ?? $read['n'] ?? ($name === null ? 1 : self::monthNumbers()[mb_strtolower($name)]));
        $day = (int) ($read['d'] ?? $read['j'] ?? 1);
        $hour = (int) ($read['H'] ?? $read['G'] ?? $read['h'] ?? $read['g'] ?? 0);
        $minute = (int) ($read['i'] ?? 0);
        $second = (int) ($read['s'] ?? 0);

        if ($meridiem = $read['A'] ?? $read['a'] ?? null) {
            if ($hour < 1 || $hour > 12) {
                return null;
            }

            $hour = $hour % 12 + (in_array(mb_strtolower($meridiem), ['pm', self::line('pm', 'fa')], strict: true) ? 12 : 0);
        }

        if ($year < 1 || $month < 1 || $month > 12 || $day < 1 || $day > self::daysInMonth($year, $month) || $hour > 23 || $minute > 59 || $second > 59) {
            return null;
        }

        return Carbon::create(...self::toGregorian($year, $month, $day), hour: $hour, minute: $minute, second: $second, timezone: $timezone);
    }

    /** Fails unless a date, or its `month` or `year`, can be read back from this format. */
    public static function assertReadable(string $format, string $precision = 'day'): void
    {
        [, $tokens] = self::compile($format);

        $hasMonth = array_intersect(['m', 'n', 'F', 'M'], $tokens) !== [];
        $hasDay = array_intersect(['d', 'j'], $tokens) !== [];

        if (($precision !== 'year' && ! $hasMonth) || ($precision === 'day' && ! $hasDay)) {
            throw new InvalidArgumentException("The storage format [{$format}] leaves out part of the {$precision}, so it cannot be read back.");
        }
    }

    public static function persianDigits(string $text): string
    {
        return str_replace(range(0, 9), self::PERSIAN_DIGITS, $text);
    }

    public static function latinDigits(string $text): string
    {
        return str_replace([...self::PERSIAN_DIGITS, ...self::ARABIC_DIGITS], [...range(0, 9), ...range(0, 9)], $text);
    }

    /**
     * @return string|array<int, string>
     */
    public static function line(string $key, ?string $locale = null): string|array
    {
        return trans("persian-chrono-picker::calendar.{$key}", [], $locale ?? self::defaultLocale());
    }

    public static function defaultLocale(): string
    {
        return config('persian-chrono-picker.locale') ?? app()->getLocale();
    }

    public static function isPersian(string $locale): bool
    {
        return in_array(strtolower(strtok($locale, '-_')), ['fa', 'fas', 'per'], strict: true);
    }

    // shortcut: the 33-year leap rule, checked against ICU for 1300-1500; outside that, use an astronomical table.
    private static function yearStart(int $year): int
    {
        return self::EPOCH + 365 * $year + (int) floor((8 * $year + 21) / 33);
    }

    private static function monthOffset(int $month): int
    {
        return $month <= 7 ? ($month - 1) * 31 : 186 + ($month - 7) * 30;
    }

    /** Replaces the tokens that differ between calendars with escaped text, leaving the time to PHP. */
    private static function fillCalendarTokens(CarbonInterface $date, string $format, Calendar $calendar, string $locale): string
    {
        [$year, $month, $day] = self::fromGregorian($date);
        $shownYear = $year + $calendar->yearOffset();

        return preg_replace_callback('/\\\\.|[a-zA-Z]/us', function (array $match) use ($date, $format, $year, $shownYear, $month, $day, $locale): string {
            $text = match ($token = $match[0]) {
                'Y' => (string) $shownYear,
                'y' => substr((string) $shownYear, -2),
                'm' => sprintf('%02d', $month),
                'n' => (string) $month,
                'F' => self::line('months', $locale)[$month - 1],
                'M' => self::line('months_short', $locale)[$month - 1],
                'd' => sprintf('%02d', $day),
                'j' => (string) $day,
                't' => (string) self::daysInMonth($year, $month),
                'l' => self::line('weekdays', $locale)[$date->dayOfWeek],
                'D' => self::line('weekdays_short', $locale)[$date->dayOfWeek],
                'A' => self::line($date->hour < 12 ? 'am' : 'pm', $locale),
                'a' => mb_strtolower(self::line($date->hour < 12 ? 'am' : 'pm', $locale)),
                'S', 'z', 'L', 'W', 'o', 'c', 'r', 'x', 'X' => throw new InvalidArgumentException("The date token [{$token}] in [{$format}] has no meaning in the Persian calendars."),
                default => null,
            };

            return $text === null ? $token : '\\'.implode('\\', str_split($text));
        }, $format);
    }

    /**
     * @return array{0: string, 1: array<int, string>}
     */
    private static function compile(string $format): array
    {
        $names = static fn (array $names): string => implode('|', array_map(static fn (string $name): string => preg_quote($name, '/'), $names));
        $weekdays = fn (string $key): string => '(?:'.$names([...self::line($key, 'fa'), ...self::line($key, 'en')]).')';
        $tokens = [];
        $pattern = '';

        preg_match_all('/\\\\.|./us', $format, $parts);

        foreach ($parts[0] as $part) {
            $group = match ($part) {
                'Y' => '\d{4}',
                'm', 'd', 'H', 'h', 'i', 's' => '\d{2}',
                'n', 'j', 'G', 'g' => '\d{1,2}',
                'F', 'M' => $names(array_keys(self::monthNumbers())),
                'A', 'a' => $names(['am', 'pm', self::line('am', 'fa'), self::line('pm', 'fa')]),
                default => null,
            };

            if ($group !== null) {
                if (in_array($part, $tokens, strict: true)) {
                    throw new InvalidArgumentException("The storage format [{$format}] repeats [{$part}].");
                }

                $tokens[] = $part;
                $pattern .= "({$group})";
            } elseif ($part === 'l' || $part === 'D') {
                $pattern .= $weekdays($part === 'l' ? 'weekdays' : 'weekdays_short');
            } elseif (preg_match('/^[a-zA-Z]$/', $part)) {
                throw new InvalidArgumentException("The storage format [{$format}] uses [{$part}], which cannot be read back.");
            } else {
                $pattern .= preg_quote(strlen($part) > 1 && $part[0] === '\\' ? substr($part, 1) : $part, '/');
            }
        }

        $has = static fn (string ...$any): bool => array_intersect($any, $tokens) !== [];

        if (! $has('Y') || ($has('d', 'j') && ! $has('m', 'n', 'F', 'M'))) {
            throw new InvalidArgumentException("The storage format [{$format}] needs a full year (Y), and a month if it has a day, or it cannot be read back.");
        }

        if ($has('h', 'g') !== $has('A', 'a')) {
            throw new InvalidArgumentException("The storage format [{$format}] needs both a 12-hour token (g or h) and A or a, or neither.");
        }

        return ["/^{$pattern}$/iuD", $tokens];
    }

    /**
     * @return array<string, int>
     */
    private static function monthNumbers(): array
    {
        $numbers = [];

        // Full names first, so the pattern never stops at a short name inside a longer one.
        foreach (['months', 'months_short'] as $key) {
            foreach (['fa', 'en'] as $locale) {
                foreach (self::line($key, $locale) as $index => $name) {
                    $numbers[mb_strtolower($name)] ??= $index + 1;
                }
            }
        }

        return $numbers;
    }
}
