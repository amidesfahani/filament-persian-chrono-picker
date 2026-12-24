<?php

namespace AmidEsfahani\FilamentPersianChronoPicker\Forms\Components;

use AmidEsfahani\FilamentPersianChronoPicker\Concerns\HasPersianDateEnds;
use Devletes\ChronoPicker\Forms\Components\MonthRangePicker as BaseMonthRangePicker;
use Filament\Forms\Components\DateTimePicker as BaseDateTimePicker;

/** Two solar or imperial months, stored in two columns or one JSON column. */
class MonthRangePicker extends BaseMonthRangePicker
{
    use HasPersianDateEnds;

    protected function makeEndPicker(string $name): BaseDateTimePicker
    {
        return MonthPicker::make($name);
    }
}
