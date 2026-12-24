<?php

namespace AmidEsfahani\FilamentPersianChronoPicker\Forms\Components;

use AmidEsfahani\FilamentPersianChronoPicker\Concerns\HasPersianDateEnds;
use Devletes\ChronoPicker\Forms\Components\DateRangePicker as BaseDateRangePicker;
use Filament\Forms\Components\DateTimePicker as BaseDateTimePicker;

/** Two dates on solar, imperial or Gregorian calendars, stored in two columns or one JSON column. */
class DateRangePicker extends BaseDateRangePicker
{
    use HasPersianDateEnds;

    protected function makeEndPicker(string $name): BaseDateTimePicker
    {
        return DatePicker::make($name);
    }
}
