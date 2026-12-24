<?php

namespace AmidEsfahani\FilamentPersianChronoPicker\Forms\Components;

use AmidEsfahani\FilamentPersianChronoPicker\Concerns\HasPersianPeriod;
use Devletes\ChronoPicker\Forms\Components\MonthPicker as BaseMonthPicker;

/** A solar or imperial month, picked from a month grid. */
class MonthPicker extends BaseMonthPicker
{
    use HasPersianPeriod;
}
