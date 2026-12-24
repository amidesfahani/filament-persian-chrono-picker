<?php

namespace AmidEsfahani\FilamentPersianChronoPicker\Concerns;

use AmidEsfahani\FilamentPersianChronoPicker\Enums\Calendar;
use Closure;
use Filament\Forms\Components\DateTimePicker;
use Illuminate\Support\Carbon;

/** For a range of days, months or years: the calendar and storage of its ends, and limits named in that calendar. */
trait HasPersianDateEnds
{
    use HasPersianEnds;

    /** The calendar shown: jalali, imperial or gregorian. */
    public function calendar(Calendar|string|Closure|null $calendar): static
    {
        return $this->forEachEnd('calendar', $calendar);
    }

    /** What each end is stored as; see the single picker's storeAs(). Where they go is still storeIn() or storeAsJson(). */
    public function storeAs(Calendar|string $calendar, string|Closure|null $format = null): static
    {
        return $this->forEachEnd('storeAs', $calendar, $format);
    }

    public function validateRange(mixed $value, Closure $fail): void
    {
        $modifiers = $this->endPickerModifiers;

        // The base writes date limits in Gregorian, so it checks everything but those.
        $this->configureEndsUsing(static fn (DateTimePicker $picker): DateTimePicker => $picker->minDate(null)->maxDate(null));

        try {
            parent::validateRange($value, $fail);
        } finally {
            $this->endPickerModifiers = $modifiers;
        }

        $labels = ['start' => $this->getStartLabel(), 'end' => $this->getEndLabel()];

        foreach ($this->getStateKeys() as $which => $key) {
            $date = is_array($value) ? ($value[$key] ?? null) : null;

            if (blank($date)) {
                continue;
            }

            $picker = $this->getEndPicker($which);
            $date = Carbon::parse((string) $date);

            if (filled($min = $picker->getMinDate()) && $date->lt($min)) {
                $fail(__('devletes-chrono-picker::chrono-picker.range.min', ['end' => $labels[$which], 'bound' => $picker->formatLimit($min)]));
            }

            if (filled($max = $picker->getMaxDate()) && $date->gt($max)) {
                $fail(__('devletes-chrono-picker::chrono-picker.range.max', ['end' => $labels[$which], 'bound' => $picker->formatLimit($max)]));
            }
        }
    }
}
