<?php

namespace AmidEsfahani\FilamentPersianChronoPicker\Forms\Components;

use AmidEsfahani\FilamentPersianChronoPicker\Concerns\HasPersianDateEnds;
use Devletes\ChronoPicker\Forms\Components\YearRangePicker as BaseYearRangePicker;
use Filament\Forms\Components\DateTimePicker as BaseDateTimePicker;

/** Two solar or imperial years, stored in two columns or one JSON column. */
class YearRangePicker extends BaseYearRangePicker
{
    use HasPersianDateEnds;

    protected function makeEndPicker(string $name): BaseDateTimePicker
    {
        return YearPicker::make($name);
    }
}
