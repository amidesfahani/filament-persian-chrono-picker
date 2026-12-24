<?php

namespace AmidEsfahani\FilamentPersianChronoPicker\Forms\Components;

use AmidEsfahani\FilamentPersianChronoPicker\Concerns\HasPersianCalendar;
use Devletes\ChronoPicker\Forms\Components\TimePicker as BaseTimePicker;

/** The clock face in Persian. */
class TimePicker extends BaseTimePicker
{
    use HasPersianCalendar;
}
