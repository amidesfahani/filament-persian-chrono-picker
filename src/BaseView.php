<?php

namespace AmidEsfahani\FilamentPersianChronoPicker;

use Illuminate\Support\Arr;

/** Renders a base view with the few names changed that our script and stylesheet need. */
final class BaseView
{
    /** Each must be found in the base view it belongs to; the tests check that after an upgrade. */
    public const REPLACEMENTS = [
        'x-data="devletesChronoPicker(' => 'x-data="persianChronoPicker(',
        'class="fi-chrono-assets"' => 'class="fi-chrono-assets fi-persian-chrono"',
        'x-text="calendarDay"' => 'x-text="digits(calendarDay)"',
        'x-text="focusedYear"' => 'x-text="digits(focusedYear)"',
        'aria-modal="false"' => 'aria-modal="false" dir=":direction"',
        'x-text="pageYear"' => 'x-text="digits(pageYear)"',
    ];

    /**
     * @param  array<string, mixed>  $data
     */
    public static function render(string $view, array $data, string $locale): string
    {
        // Filament's own translation of whether a language is read from the right.
        $direction = trans('filament-panels::layout.direction', [], $locale) === 'rtl' ? 'rtl' : 'ltr';

        return strtr(
            view("devletes-chrono-picker::{$view}", Arr::except($data, ['__env', '__data', '__path', 'app', 'errors']))->render(),
            str_replace(':direction', $direction, self::REPLACEMENTS),
        );
    }
}
