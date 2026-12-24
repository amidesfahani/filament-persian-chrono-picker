<?php

namespace AmidEsfahani\FilamentPersianChronoPicker\Concerns;

use AmidEsfahani\FilamentPersianChronoPicker\Enums\Calendar;
use AmidEsfahani\FilamentPersianChronoPicker\PersianDate;
use Carbon\CarbonInterface;
use InvalidArgumentException;

/** A whole solar or imperial month or year. Its state, and what Gregorian storage keeps, is its first day. */
trait HasPersianPeriod
{
    use HasPersianCalendar {
        setUp as setUpPersianCalendar;
        getDefaultStateCasts as getCalendarStateCasts;
    }

    protected function setUp(): void
    {
        $this->setUpPersianCalendar();

        $this->defaultDateDisplayFormat($this->periodUnit() === 'year' ? 'Y' : 'F Y');
    }

    protected function defaultStorageFormat(): string
    {
        return $this->storageCalendar === Calendar::Gregorian ? 'Y-m-d' : parent::defaultStorageFormat();
    }

    public function getDefaultStateCasts(): array
    {
        if (
            $this->storageCalendar === Calendar::Gregorian
            && $this->getStoredPrecision() === 'day'
            && strpbrk((string) preg_replace('/\\\\./s', '', $this->getFormat()), 'djUcr') === false
        ) {
            throw new InvalidArgumentException("[{$this->getName()}] shows a solar {$this->periodUnit()}, which starts inside a Gregorian one, so its Gregorian storage format [{$this->getFormat()}] needs a day.");
        }

        return $this->getCalendarStateCasts();
    }

    /** Months and years only line up between calendars of the same kind; otherwise the day must be stored. */
    protected function getStoredPrecision(): string
    {
        return ($this->storageCalendar === Calendar::Gregorian) === ($this->getCalendar() === Calendar::Gregorian)
            ? $this->periodUnit()
            : 'day';
    }

    /** Widens a limit to the whole period of the shown calendar. */
    protected function periodBound(CarbonInterface|string|int|null $value, bool $isMaximum): ?string
    {
        if ($this->getCalendar() === Calendar::Gregorian) {
            return parent::periodBound($value, $isMaximum);
        }

        if (($date = $this->parsePeriod($value)) === null) {
            return null;
        }

        [$year, $month] = PersianDate::fromGregorian($date);

        if ($this->periodUnit() === 'year') {
            $month = $isMaximum ? 12 : 1;
        }

        return vsprintf('%04d-%02d-%02d ', PersianDate::toGregorian($year, $month, $isMaximum ? PersianDate::daysInMonth($year, $month) : 1))
            .($isMaximum ? '23:59:59' : '00:00:00');
    }
}
