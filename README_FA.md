<div dir="rtl">

# تقویم‌های ایرانی برای Filament Chrono Picker

تقویم خورشیدی و شاهنشاهی، به فارسی، برای [Chrono Picker](https://github.com/devletes/filament-chrono-picker). تقویمی که نمایش داده می‌شود و تقویم و فرمتی که ذخیره می‌شود جدا از هم انتخاب می‌شوند.

نیازمندی‌ها: PHP 8.2 به بالا و Filament 5. بسته‌ی اصلی خودکار نصب می‌شود.

</div>

```bash
composer require amidesfahani/filament-persian-chrono-picker
php artisan filament:assets
```

```php
use AmidEsfahani\FilamentPersianChronoPicker\Forms\Components\{DatePicker, DateRangePicker, DateTimePicker, MonthPicker, MonthRangePicker, TimePicker, TimeRangePicker, YearPicker, YearRangePicker};

DatePicker::make('birth_date')
    ->calendar('imperial')          // jalali (پیش‌فرض)، imperial یا gregorian
    ->displayFormat('l j F Y')      // پنجشنبه ۳ دی ۲۵۸۵
    ->storeAs('jalali', 'Y/m/d');   // 1405/10/03

DateTimePicker::make('starts_at');                   // میلادی، برای ستون timestamp
DateTimePicker::make('ends_at')->storeAs('unix');    // عدد Unix

DateRangePicker::make('stay')
    ->storeIn(start: 'starts_on', end: 'ends_on')
    ->storeAs('jalali');

MonthPicker::make('billing_month');                      // 2026-12-22، روز اول دی
MonthPicker::make('billing_month')->storeAs('jalali');   // 1405-10
YearPicker::make('fiscal_year')->storeAs('imperial');    // 2585

MonthRangePicker::make('billing')->storeIn(start: 'first_month', end: 'last_month')->storeAs('jalali');
YearRangePicker::make('fiscal')->storeAsJson('from', 'to')->storeAs('jalali');

TimeRangePicker::make('shift')->storeIn(start: 'shift_starts', end: 'shift_ends')->seconds(false);

TextColumn::make('birth_date')->persianDate('j F Y', storedAs: 'jalali', storedFormat: 'Y/m/d');
```

<div dir="rtl">

## ذخیره‌ی خورشیدی یا شاهنشاهی

- ستون باید **رشته‌ای** باشد. ۳۱ اردیبهشت می‌شود `1405-02-31` که ستون `DATE` آن را نمی‌پذیرد.
- روی این ستون در مدل cast نوع `date` نگذارید.
- مرتب‌سازی فقط با فرمت‌های سال‌اول و صفردار مثل `Y-m-d` درست است.
- فرمت باید سال کامل، ماه و روز داشته باشد، وگرنه خطا می‌دهد.
- اگر مقدار ذخیره‌شده با فرمت نخواند هم خطا می‌دهد. پیش از تغییر `storeAs()` داده‌های قبلی را تبدیل کنید.
- ماه خورشیدی وسط ماه میلادی شروع می‌شود؛ پس `MonthPicker` و `YearPicker` در ذخیره‌ی میلادی روز اول را نگه می‌دارند، نه `Y-m` یا `Y`.
- `minDate()` و مانند آن Carbon یا تاریخ میلادی می‌گیرند. برای خورشیدی: `PersianDate::parse('1405/01/01', 'Y/m/d', 'jalali')`.

بقیه‌ی گزینه‌ها و محدودیت‌ها در [README انگلیسی](README.md) آمده است.

</div>
