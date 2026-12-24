<?php

namespace AmidEsfahani\FilamentPersianChronoPicker\Concerns;

use AmidEsfahani\FilamentPersianChronoPicker\Enums\Calendar;
use AmidEsfahani\FilamentPersianChronoPicker\PersianDate;
use AmidEsfahani\FilamentPersianChronoPicker\StateCasts\PersianDateStateCast;
use Closure;
use Filament\Schemas\Components\StateCasts\Contracts\StateCast;
use Filament\Schemas\Components\StateCasts\DateTimeStateCast;
use Illuminate\Support\Carbon;

/** For a Chrono Picker field: which calendar it shows, and which calendar and format it stores. */
trait HasPersianCalendar
{
    use LoadsPersianAssets;

    protected Calendar|string|Closure|null $calendar = null;

    protected Calendar $storageCalendar = Calendar::Gregorian;

    protected bool|Closure|null $hasPersianDigits = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->view('persian-chrono-picker::picker');

        $this->defaultDateDisplayFormat('j F Y');
        $this->defaultDateTimeDisplayFormat('j F Y H:i');
        $this->defaultDateTimeWithSecondsDisplayFormat('j F Y H:i:s');
    }

    /** The calendar shown: jalali, imperial or gregorian. */
    public function calendar(Calendar|string|Closure|null $calendar): static
    {
        $this->calendar = $calendar;

        return $this;
    }

    /**
     * What is stored: a calendar with any PHP date format, or `unix` for a Unix timestamp.
     * Solar and imperial dates are text, so their column must be a string.
     */
    public function storeAs(Calendar|string $calendar, string|Closure|null $format = null): static
    {
        if ($calendar === 'unix') {
            [$calendar, $format] = [Calendar::Gregorian, 'U'];
        }

        $this->storageCalendar = Calendar::resolve($calendar);

        return $this->format($format);
    }

    public function persianDigits(bool|Closure|null $condition = true): static
    {
        $this->hasPersianDigits = $condition;

        return $this;
    }

    public function getCalendar(): Calendar
    {
        return Calendar::resolve($this->evaluate($this->calendar));
    }

    public function hasPersianDigits(): bool
    {
        return (bool) ($this->evaluate($this->hasPersianDigits) ?? PersianDate::isPersian($this->getLocale()));
    }

    public function getLocale(): string
    {
        return $this->evaluate($this->locale) ?? PersianDate::defaultLocale();
    }

    /** Persian weeks start on Saturday. */
    public function getFirstDayOfWeek(): int
    {
        return $this->firstDayOfWeek ?? ($this->getCalendar() === Calendar::Gregorian ? parent::getFirstDayOfWeek() : 6);
    }

    /** The panel is not re-rendered by Livewire, so a new look needs a new key. */
    public function getLivewireKey(): ?string
    {
        $key = parent::getLivewireKey();

        return $key === null ? null : $key.'.'.substr(md5(serialize([
            $this->getCalendar()->value, $this->getLocale(), $this->hasPersianDigits(), $this->getDisplayFormat(),
        ])), 0, 8);
    }

    /**
     * @return array<StateCast>
     */
    public function getDefaultStateCasts(): array
    {
        $casts = parent::getDefaultStateCasts();

        if ($this->storageCalendar === Calendar::Gregorian || ! $this->hasDate()) {
            return $casts;
        }

        return [
            ...array_filter($casts, static fn (StateCast $cast): bool => ! $cast instanceof DateTimeStateCast),
            new PersianDateStateCast(
                $this->getFormat(),
                $this->storageCalendar,
                $this->getLocale(),
                $this->getInternalFormat(),
                $this->getStateCastTimezone(),
                $this->getStoredPrecision(),
            ),
        ];
    }

    /** The smallest part the stored text must hold: `day`, `month` or `year`. */
    protected function getStoredPrecision(): string
    {
        return 'day';
    }

    /** Laravel's own messages would name the limit in Gregorian. */
    public function getValidationMessages(): array
    {
        $messages = [];

        if ($this->hasDate()) {
            foreach (array_filter(['after_or_equal' => $this->getMinDate(), 'before_or_equal' => $this->getMaxDate()]) as $rule => $limit) {
                $messages[$rule] = __("validation.{$rule}", ['date' => $this->formatLimit($limit)]);
            }
        }

        return [...$messages, ...parent::getValidationMessages()];
    }

    public function formatLimit(string $date): string
    {
        return PersianDate::format(Carbon::parse($date), $this->getDisplayFormat(), $this->getCalendar(), $this->getLocale(), $this->hasPersianDigits());
    }

    public function formatForHumans(string $time): string
    {
        return PersianDate::format(Carbon::parse($time), $this->getTimeDisplayFormat(), $this->getCalendar(), $this->getLocale(), $this->hasPersianDigits());
    }

    /**
     * @return array<string, mixed>
     */
    public function getPickerConfig(): array
    {
        return [...parent::getPickerConfig(), ...$this->getCalendarConfig()];
    }

    /**
     * @return array<string, mixed>
     */
    public function getCalendarConfig(): array
    {
        $calendar = $this->getCalendar();
        $locale = $this->getLocale();

        return [
            // Browsers name months in the locale's own calendar, so Gregorian has to be asked for.
            'locale' => str_replace('_', '-', $locale).'-u-ca-gregory',
            'persianDigits' => $this->hasPersianDigits(),
            'meridiem' => ['am' => PersianDate::line('am', $locale), 'pm' => PersianDate::line('pm', $locale)],
            'persianCalendar' => $calendar === Calendar::Gregorian ? null : [
                'yearOffset' => $calendar->yearOffset(),
                'months' => PersianDate::line('months', $locale),
                'monthsShort' => PersianDate::line('months_short', $locale),
                'weekdays' => PersianDate::line('weekdays', $locale),
                'weekdaysShort' => PersianDate::line('weekdays_short', $locale),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getClockFace(): array
    {
        $face = parent::getClockFace();

        if ($this->hasPersianDigits()) {
            array_walk_recursive($face, static function (mixed &$value, string|int $key): void {
                $value = $key === 'label' ? PersianDate::persianDigits($value) : $value;
            });
        }

        return $face;
    }

    protected function getPanelLabels(): array
    {
        return $this->withLocale($this->getLocale(), fn (): array => parent::getPanelLabels());
    }

    public function getOkLabel(): string
    {
        return $this->withLocale($this->getLocale(), fn (): string => parent::getOkLabel());
    }

    public function getCancelLabel(): string
    {
        return $this->withLocale($this->getLocale(), fn (): string => parent::getCancelLabel());
    }

    protected function getDefaultNowLabel(): string
    {
        return $this->withLocale($this->getLocale(), fn (): string => parent::getDefaultNowLabel());
    }
}
