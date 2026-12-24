<?php

namespace AmidEsfahani\FilamentPersianChronoPicker\Forms\Components;

use AmidEsfahani\FilamentPersianChronoPicker\Concerns\HasPersianEnds;
use Devletes\ChronoPicker\Forms\Components\TimeRangePicker as BaseTimeRangePicker;
use Filament\Forms\Components\DateTimePicker as BaseDateTimePicker;

/** Two times of day on two Persian clocks. */
class TimeRangePicker extends BaseTimeRangePicker
{
    use HasPersianEnds;

    protected function makeEndPicker(string $name): BaseDateTimePicker
    {
        return TimePicker::make($name);
    }
}
