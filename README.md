# Persian Chrono Picker for Filament

![Persian Chrono Picker](https://raw.githubusercontent.com/amidesfahani/filament-persian-chrono-picker/main/art/cover.jpg)

Solar Hijri (Jalali) and Imperial (Shahanshahi) calendars, in Persian, for [Devletes' Chrono Picker](https://github.com/devletes/filament-chrono-picker). You choose the calendar that is shown and, separately, the calendar and format that are stored.

[راهنمای فارسی](https://github.com/amidesfahani/filament-persian-chrono-picker/blob/main/README_FA.md)

Requires PHP 8.2+ and Filament 5. The base package is installed with it.

```bash
composer require amidesfahani/filament-persian-chrono-picker
php artisan filament:assets
```

<picture><source media="(prefers-color-scheme: dark)" srcset="https://raw.githubusercontent.com/amidesfahani/filament-persian-chrono-picker/main/art/solar_dark.png"><img src="https://raw.githubusercontent.com/amidesfahani/filament-persian-chrono-picker/main/art/solar_light.png" alt="Solar date picker" width="240"></picture> <picture><source media="(prefers-color-scheme: dark)" srcset="https://raw.githubusercontent.com/amidesfahani/filament-persian-chrono-picker/main/art/imperial_dark.png"><img src="https://raw.githubusercontent.com/amidesfahani/filament-persian-chrono-picker/main/art/imperial_light.png" alt="Imperial date picker" width="240"></picture> <picture><source media="(prefers-color-scheme: dark)" srcset="https://raw.githubusercontent.com/amidesfahani/filament-persian-chrono-picker/main/art/clock_dark.png"><img src="https://raw.githubusercontent.com/amidesfahani/filament-persian-chrono-picker/main/art/clock_light.png" alt="Persian clock" width="240"></picture>

<picture><source media="(prefers-color-scheme: dark)" srcset="https://raw.githubusercontent.com/amidesfahani/filament-persian-chrono-picker/main/art/range_dark.png"><img src="https://raw.githubusercontent.com/amidesfahani/filament-persian-chrono-picker/main/art/range_light.png" alt="Solar date range picker" width="560"></picture>

## Fields

```php
use AmidEsfahani\FilamentPersianChronoPicker\Forms\Components\DatePicker;
use AmidEsfahani\FilamentPersianChronoPicker\Forms\Components\DateRangePicker;
use AmidEsfahani\FilamentPersianChronoPicker\Forms\Components\DateTimePicker;
use AmidEsfahani\FilamentPersianChronoPicker\Forms\Components\MonthPicker;
use AmidEsfahani\FilamentPersianChronoPicker\Forms\Components\MonthRangePicker;
use AmidEsfahani\FilamentPersianChronoPicker\Forms\Components\TimePicker;
use AmidEsfahani\FilamentPersianChronoPicker\Forms\Components\TimeRangePicker;
use AmidEsfahani\FilamentPersianChronoPicker\Forms\Components\YearPicker;
use AmidEsfahani\FilamentPersianChronoPicker\Forms\Components\YearRangePicker;

DatePicker::make('birth_date')
    ->calendar('imperial')          // jalali (default), imperial or gregorian
    ->displayFormat('l j F Y')      // پنجشنبه ۳ دی ۲۵۸۵
    ->storeAs('jalali', 'Y/m/d');   // 1405/10/03

DateTimePicker::make('starts_at');                   // Gregorian, for a normal timestamp column
DateTimePicker::make('ends_at')->storeAs('unix');    // 1798122600

TimePicker::make('opens_at')->displayFormat('g:i A');
TimeRangePicker::make('shift')->storeIn(start: 'shift_starts', end: 'shift_ends')->seconds(false);

MonthPicker::make('billing_month');                      // 2026-12-22, the first day of Dey
MonthPicker::make('billing_month')->storeAs('jalali');   // 1405-10
YearPicker::make('fiscal_year')->storeAs('imperial');    // 2585

MonthRangePicker::make('billing')->storeIn(start: 'first_month', end: 'last_month')->storeAs('jalali');
YearRangePicker::make('fiscal')->storeAsJson('from', 'to')->storeAs('jalali');

DateRangePicker::make('stay')
    ->storeIn(start: 'starts_on', end: 'ends_on')    // or ->storeAsJson('from', 'to')
    ->storeAs('jalali');
```

Everything else is the base package's: `minDate()`, `disabledDates()`, `minTime()`, `hoursCycle()`, `compact()` and so on.

| Method | What it does |
|---|---|
| `calendar($calendar)` | The calendar shown. |
| `storeAs($calendar, $format = null)` | The calendar and PHP date format stored, or `'unix'`. Gregorian by default. |
| `locale('fa')` | Language of names and labels. |
| `persianDigits($condition)` | Persian digits. On when the locale is `fa`. Stored digits are always Latin. |

## Storing solar or imperial dates

- Use a **string column**. 31 Ordibehesht is `1405-02-31`, which a `DATE` column refuses.
- Do not add a `date` cast to the model. Laravel would read 1405 as a Gregorian year.
- Only year-first, zero-padded formats such as `Y-m-d` sort correctly.
- The format needs a full year, a month and a day (less for the month and year pickers). One that cannot be read back throws an exception.
- A stored value that does not match the format also throws. Convert existing rows before you change `storeAs()`.
- As in Filament, a date with a time is stored in the app's timezone and shown in the field's.
- Pass limits (`minDate()` and the like) as Carbon or Gregorian. For a solar limit, use `PersianDate::parse('1405/01/01', 'Y/m/d', 'jalali')`.

## Months and years

A solar month starts inside a Gregorian one, so `Y-m` in Gregorian would come back as the month before. Gregorian storage therefore keeps the first day (`Y-m-d`), unlike the base package's `Y-m` and `Y`. Solar and imperial storage keep `Y-m` and `Y`. A format that would move the month or year throws an exception.

`minDate()` and `maxDate()` widen to the whole solar month or year.

## Tables and infolists

```php
TextColumn::make('starts_at')->persianDate('j F Y H:i');
TextColumn::make('birth_date')->persianDate('Y/m/d', calendar: 'imperial', storedAs: 'jalali', storedFormat: 'Y/m/d');

RangeEntry::make('stay')    // AmidEsfahani\...\Infolists\Components\RangeEntry
    ->fromColumns(start: 'starts_on', end: 'ends_on')
    ->storedAs('jalali');       // for months, add ->displayFormat('F Y')
```

`persianDate()` also works on `TextEntry`, and takes `timezone`, `locale` and `persianDigits`.

## Defaults

```bash
php artisan vendor:publish --tag=persian-chrono-picker-config
```

The config sets the calendar and the locale. For anything else, use Filament's own `DatePicker::configureUsing()`.

## Font

The pickers and `persianDate()` text use [Vazirmatn](https://github.com/rastikerdar/vazirmatn), which ships with the package (SIL Open Font License) and is served from your own site. To use it for the whole panel too:

```php
use Filament\FontProviders\LocalFontProvider;

$panel->font('Vazirmatn', url: asset('fonts/amidesfahani/filament-persian-chrono-picker/vazirmatn/index.css'), provider: LocalFontProvider::class);
```

## Limits

- The base package is held to 1.1.x, because this one extends its script and views. Run the tests before widening that.
- Leap years follow the 33-year rule, tested against ICU for 1300 to 1500.

## Tests

```bash
composer test    # needs PHP with intl and Node 20+
```

MIT. The base package is by [Devletes](https://github.com/devletes).
