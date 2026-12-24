<?php

namespace AmidEsfahani\FilamentPersianChronoPicker\Tests\Feature;

use AmidEsfahani\FilamentPersianChronoPicker\Forms\Components\MonthPicker;
use AmidEsfahani\FilamentPersianChronoPicker\Forms\Components\MonthRangePicker;
use AmidEsfahani\FilamentPersianChronoPicker\Forms\Components\TimeRangePicker;
use AmidEsfahani\FilamentPersianChronoPicker\Forms\Components\YearPicker;
use AmidEsfahani\FilamentPersianChronoPicker\Forms\Components\YearRangePicker;
use AmidEsfahani\FilamentPersianChronoPicker\StoredDate;
use AmidEsfahani\FilamentPersianChronoPicker\Tests\Fixtures\FormComponent;
use AmidEsfahani\FilamentPersianChronoPicker\Tests\TestCase;
use Filament\Schemas\Components\Component;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Throwable;

class PeriodsTest extends TestCase
{
    /**
     * @param  array<string, mixed>  $state
     */
    private function form(array $state, Component $component): Testable
    {
        FormComponent::$components = fn (): array => [$component];

        return Livewire::test(FormComponent::class, ['state' => $state]);
    }

    /** @return array<string, array{0: class-string, 1: array<int, string>, 2: string|int, 3: string}> */
    public static function storages(): array
    {
        return [
            'month, first Gregorian day' => [MonthPicker::class, [], '2026-12-22', '2026-12-22'],
            'month, unix' => [MonthPicker::class, ['unix'], (string) strtotime('2026-12-22 UTC'), '2026-12-22'],
            'month, solar' => [MonthPicker::class, ['jalali'], '1405-10', '2026-12-22'],
            'month, solar with a format' => [MonthPicker::class, ['jalali', 'F Y'], 'دی 1405', '2026-12-22'],
            'month, imperial' => [MonthPicker::class, ['imperial', 'Y/m'], '2585/10', '2026-12-22'],
            'year, first Gregorian day' => [YearPicker::class, [], '2026-03-21', '2026-03-21'],
            'year, solar' => [YearPicker::class, ['jalali'], '1405', '2026-03-21'],
            'year, imperial' => [YearPicker::class, ['imperial'], '2585', '2026-03-21'],
        ];
    }

    /** @param array<int, string> $storage */
    #[DataProvider('storages')]
    public function test_a_period_keeps_its_stored_form(string $class, array $storage, string $stored, string $firstDay): void
    {
        $field = $class::make('period');

        $this->form(['period' => $stored], $storage ? $field->storeAs(...$storage) : $field)
            ->assertSet('data.period', "{$firstDay} 00:00:00")
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('saved.period', $stored);
    }

    public function test_storage_that_would_move_the_period_is_refused(): void
    {
        foreach ([
            MonthPicker::make('period')->storeAs('gregorian', 'Y-m'),
            YearPicker::make('period')->storeAs('gregorian', 'Y'),
            MonthPicker::make('period')->calendar('gregorian')->storeAs('jalali'),
            MonthPicker::make('period')->storeAs('jalali', 'Y'),
        ] as $field) {
            try {
                $this->form([], $field);
            } catch (Throwable $exception) {
                $this->assertMatchesRegularExpression('/needs a day|leaves out/', $exception->getMessage());

                continue;
            }

            $this->fail('A lossy storage was accepted.');
        }

        $this->form(['period' => '2026-03'], MonthPicker::make('period')->calendar('gregorian')->storeAs('gregorian', 'Y-m'))
            ->call('save')->assertSet('saved.period', '2026-03');
    }

    public function test_limits_widen_to_the_solar_period(): void
    {
        $field = MonthPicker::make('period')->minDate('2026-12-24')->maxDate('2027-02-25');
        $form = $this->form([], $field);

        $this->assertSame(['2026-12-22 00:00:00', '2027-03-20 23:59:59'], [$field->getMinDate(), $field->getMaxDate()]);

        $form->set('data.period', '2026-12-22 00:00:00')->call('save')->assertHasNoErrors();
        $form->set('data.period', '2026-11-22 00:00:00')->call('save')->assertHasErrors('data.period');
        $this->assertStringContainsString('دی ۱۴۰۵', $form->errors()->first('data.period'));

        $year = YearPicker::make('period')->minDate('2026-12-24')->maxDate('2026-12-24');
        $this->form([], $year);
        $this->assertSame(['2026-03-21 00:00:00', '2027-03-20 23:59:59'], [$year->getMinDate(), $year->getMaxDate()]);
    }

    public function test_month_and_year_ranges_store_both_ends(): void
    {
        $months = MonthRangePicker::make('billing')->storeIn(start: 'first', end: 'last');

        $this->form(['first' => '2026-03-21', 'last' => '2026-12-22'], $months)
            ->assertSet('data.billing', ['start' => '2026-03-21 00:00:00', 'end' => '2026-12-22 00:00:00'])
            ->call('save')->assertHasNoErrors()->assertSet('saved', ['first' => '2026-03-21', 'last' => '2026-12-22']);

        $this->form(['billing' => ['from' => '1405-01', 'to' => '1405-10']], MonthRangePicker::make('billing')->storeAsJson('from', 'to')->storeAs('jalali'))
            ->assertSet('data.billing', ['from' => '2026-03-21 00:00:00', 'to' => '2026-12-22 00:00:00'])
            ->call('save')->assertHasNoErrors()->assertSet('saved.billing', ['from' => '1405-01', 'to' => '1405-10']);

        $this->form(['first' => '2584', 'last' => '2585'], YearRangePicker::make('fiscal')->storeIn(start: 'first', end: 'last')->calendar('imperial')->storeAs('imperial'))
            ->assertSet('data.fiscal', ['start' => '2025-03-21 00:00:00', 'end' => '2026-03-21 00:00:00'])
            ->call('save')->assertHasNoErrors()->assertSet('saved', ['first' => '2584', 'last' => '2585']);
    }

    public function test_month_range_limits_and_order_hold(): void
    {
        $range = MonthRangePicker::make('billing')->storeIn(start: 'first', end: 'last')->minDate('2026-04-01')->maxDate('2026-12-24');
        $form = $this->form([], $range);

        $form->set('data.billing', ['start' => '2026-03-21 00:00:00', 'end' => '2026-12-22 00:00:00'])->call('save')->assertHasNoErrors();

        $form->set('data.billing', ['start' => '2026-02-20 00:00:00', 'end' => '2027-01-21 00:00:00'])->call('save');
        $errors = implode(' ', $form->errors()->get('data.billing'));
        $this->assertStringContainsString('فروردین ۱۴۰۵', $errors);
        $this->assertStringContainsString('دی ۱۴۰۵', $errors);

        $form->set('data.billing', ['start' => '2026-12-22 00:00:00', 'end' => '2026-03-21 00:00:00'])->call('save')->assertHasErrors('data.billing');
    }

    public function test_the_default_storage_can_be_displayed(): void
    {
        $this->assertSame('دی ۲۵۸۵', StoredDate::display('1405-10', 'F Y', 'imperial', 'jalali'));
        $this->assertSame('۱۴۰۵', StoredDate::display(1405, 'Y', storedAs: 'jalali'));
    }

    public function test_a_time_range_stores_both_ends_and_speaks_persian(): void
    {
        $range = TimeRangePicker::make('shift')->storeIn(start: 'opens', end: 'closes')->seconds(false)->displayFormat('g:i A')->minTime('08:00');
        $form = $this->form(['opens' => '08:30', 'closes' => '17:00'], $range)
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('saved', ['opens' => '08:30', 'closes' => '17:00']);

        foreach (['persianChronoPicker(', 'پاک کردن', '>۱۲<', 'dir="rtl"'] as $text) {
            $this->assertStringContainsString($text, $form->html());
        }

        $form->set('data.shift', ['start' => '2026-12-24 07:00:00', 'end' => '2026-12-24 06:00:00'])->call('save');
        $errors = implode(' ', $form->errors()->get('data.shift'));
        $this->assertStringContainsString('۸:۰۰ ق.ظ', $errors);
        $this->assertCount(3, $form->errors()->get('data.shift'));
    }
}
