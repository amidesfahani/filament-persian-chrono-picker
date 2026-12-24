<?php

namespace AmidEsfahani\FilamentPersianChronoPicker\Infolists\Components;

use AmidEsfahani\FilamentPersianChronoPicker\Enums\Calendar;
use AmidEsfahani\FilamentPersianChronoPicker\StoredDate;
use Closure;
use Devletes\ChronoPicker\Infolists\Components\RangeEntry as BaseRangeEntry;

/** A range as one line in any calendar: "۱ فروردین ۱۴۰۵ – ۵ فروردین ۱۴۰۵". */
class RangeEntry extends BaseRangeEntry
{
    protected Calendar|string|Closure|null $calendar = null;

    protected Calendar|string $storageCalendar = Calendar::Gregorian;

    protected ?string $storageFormat = null;

    protected ?string $displayLocale = null;

    protected ?bool $hasPersianDigits = null;

    public function calendar(Calendar|string|Closure|null $calendar, ?string $locale = null, ?bool $persianDigits = null): static
    {
        $this->calendar = $calendar;
        $this->displayLocale = $locale;
        $this->hasPersianDigits = $persianDigits;

        return $this;
    }

    /** The picker's storeAs(), repeated here so the stored text can be read. */
    public function storedAs(Calendar|string $calendar, ?string $format = null): static
    {
        $this->storageCalendar = $calendar;
        $this->storageFormat = $format;

        return $this;
    }

    public function getDisplayFormat(): string
    {
        return $this->evaluate($this->rangeDisplayFormat) ?? 'j F Y';
    }

    protected function formatEnd(mixed $value): ?string
    {
        return StoredDate::display(
            $value,
            $this->getDisplayFormat(),
            $this->evaluate($this->calendar),
            $this->storageCalendar,
            $this->storageFormat,
            locale: $this->displayLocale,
            persianDigits: $this->hasPersianDigits,
        );
    }
}
