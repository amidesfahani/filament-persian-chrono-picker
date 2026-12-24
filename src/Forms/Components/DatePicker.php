<?php

namespace AmidEsfahani\FilamentPersianChronoPicker\Forms\Components;

use AmidEsfahani\FilamentPersianChronoPicker\Concerns\HasPersianCalendar;
use Devletes\ChronoPicker\Forms\Components\DatePicker as BaseDatePicker;

/** A solar, imperial or Gregorian calendar. */
class DatePicker extends BaseDatePicker
{
    use HasPersianCalendar;
}
