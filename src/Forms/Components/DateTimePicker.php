<?php

namespace AmidEsfahani\FilamentPersianChronoPicker\Forms\Components;

use AmidEsfahani\FilamentPersianChronoPicker\Concerns\HasPersianCalendar;
use Devletes\ChronoPicker\Forms\Components\DateTimePicker as BaseDateTimePicker;

/** A calendar that moves on to the clock once a day is picked. */
class DateTimePicker extends BaseDateTimePicker
{
    use HasPersianCalendar;
}
