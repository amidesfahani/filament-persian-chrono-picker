<?php

namespace AmidEsfahani\FilamentPersianChronoPicker\StateCasts;

use AmidEsfahani\FilamentPersianChronoPicker\Enums\Calendar;
use AmidEsfahani\FilamentPersianChronoPicker\PersianDate;
use Carbon\CarbonInterface;
use Filament\Schemas\Components\StateCasts\DateTimeStateCast;
use Illuminate\Support\Carbon;
use UnexpectedValueException;

/** Stores a solar or imperial date as text; the state between the browser and the server stays Gregorian. */
class PersianDateStateCast extends DateTimeStateCast
{
    public function __construct(
        protected string $storageFormat,
        protected Calendar $calendar,
        protected string $locale,
        string $internalFormat,
        ?string $timezone,
        string $precision = 'day',
    ) {
        PersianDate::assertReadable($storageFormat, $precision);

        parent::__construct('Y-m-d H:i:s', $internalFormat, $timezone);
    }

    public function get(mixed $state): ?string
    {
        $gregorian = parent::get($state);

        return $gregorian === null
            ? null
            : PersianDate::format(Carbon::parse($gregorian), $this->storageFormat, $this->calendar, $this->locale, persianDigits: false);
    }

    public function set(mixed $state): ?string
    {
        if (blank($state) || $state instanceof CarbonInterface) {
            return parent::set($state);
        }

        // Failing beats showing an empty field, which would erase the stored value on the next save.
        return parent::set(
            PersianDate::parse((string) $state, $this->storageFormat, $this->calendar, config('app.timezone'))
                ?? throw new UnexpectedValueException("A stored date does not match the {$this->calendar->value} format [{$this->storageFormat}]."),
        );
    }
}
