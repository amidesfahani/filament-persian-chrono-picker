<?php

namespace AmidEsfahani\FilamentPersianChronoPicker\Enums;

enum Calendar: string
{
    case Jalali = 'jalali';
    case Imperial = 'imperial';
    case Gregorian = 'gregorian';

    public static function resolve(self|string|null $calendar): self
    {
        $calendar ??= config('persian-chrono-picker.calendar', self::Jalali);

        return $calendar instanceof self ? $calendar : self::from($calendar);
    }

    /** The imperial (Shahanshahi) year is the solar year plus 1180; months and days are the same. */
    public function yearOffset(): int
    {
        return $this === self::Imperial ? 1180 : 0;
    }
}
