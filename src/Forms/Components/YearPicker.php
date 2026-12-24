<?php

namespace AmidEsfahani\FilamentPersianChronoPicker\Forms\Components;

use AmidEsfahani\FilamentPersianChronoPicker\Concerns\HasPersianPeriod;
use Devletes\ChronoPicker\Forms\Components\YearPicker as BaseYearPicker;

/** A solar or imperial year, picked from a grid of twelve. */
class YearPicker extends BaseYearPicker
{
    use HasPersianPeriod;
}
