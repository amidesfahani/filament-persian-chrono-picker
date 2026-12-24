{{-- The base package's own view, pointed at our Alpine component. Its Clear button is the one label it takes from the app's locale. --}}
{!! \Illuminate\Support\Str::replaceLast(
    e(__('devletes-chrono-picker::chrono-picker.range.clear')),
    e($getClearLabel()),
    \AmidEsfahani\FilamentPersianChronoPicker\BaseView::render('range', get_defined_vars(), $getPickerLocale()),
) !!}
