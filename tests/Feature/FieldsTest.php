<?php

namespace AmidEsfahani\FilamentPersianChronoPicker\Tests\Feature;

use AmidEsfahani\FilamentPersianChronoPicker\BaseView;
use AmidEsfahani\FilamentPersianChronoPicker\Forms\Components\DatePicker;
use AmidEsfahani\FilamentPersianChronoPicker\Forms\Components\DateRangePicker;
use AmidEsfahani\FilamentPersianChronoPicker\Forms\Components\DateTimePicker;
use AmidEsfahani\FilamentPersianChronoPicker\Forms\Components\TimePicker;
use AmidEsfahani\FilamentPersianChronoPicker\Tests\Fixtures\FormComponent;
use AmidEsfahani\FilamentPersianChronoPicker\Tests\TestCase;
use Filament\Schemas\Components\Component;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Throwable;

class FieldsTest extends TestCase
{
    /**
     * @param  array<string, mixed>  $state
     */
    private function form(array $state, Component ...$components): Testable
    {
        FormComponent::$components = fn (): array => $components;

        return Livewire::test(FormComponent::class, ['state' => $state]);
    }

    /** @return array<string, array{0: array<int, string|null>, 1: string}> */
    public static function dateStorages(): array
    {
        return [
            'Gregorian by default' => [[], '2026-12-24'],
            'Gregorian with a format' => [['gregorian', 'd/m/Y'], '24/12/2026'],
            'unix' => [['unix'], (string) strtotime('2026-12-24 00:00:00 UTC')],
            'solar' => [['jalali'], '1405-10-03'],
            'solar with a format' => [['jalali', 'Y/m/d'], '1405/10/03'],
            'solar with names' => [['jalali', 'j F Y'], '3 دی 1405'],
            'imperial' => [['imperial', 'Y/n/j'], '2585/10/3'],
        ];
    }

    /** @param array<int, string|null> $storage */
    #[DataProvider('dateStorages')]
    public function test_a_date_keeps_its_stored_form(array $storage, string $stored): void
    {
        $field = DatePicker::make('day');

        $this->form(['day' => $stored], $storage ? $field->storeAs(...$storage) : $field)
            ->assertSet('data.day', '2026-12-24 00:00:00')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('saved.day', $stored)
            ->set('data.day', null)
            ->call('save')
            ->assertSet('saved.day', null);
    }

    public function test_a_date_time_is_shown_in_its_timezone_and_stored_in_the_apps(): void
    {
        $fields = fn (): array => [
            DateTimePicker::make('solar')->storeAs('jalali')->timezone('Asia/Tehran'),
            DateTimePicker::make('unix')->storeAs('unix')->timezone('Asia/Tehran'),
            DateTimePicker::make('plain')->timezone('Asia/Tehran'),
        ];
        $stored = ['solar' => '1405-10-02 21:30:00', 'unix' => (string) strtotime('2026-12-23 21:30:00 UTC'), 'plain' => '2026-12-23 21:30:00'];

        $form = $this->form($stored, ...$fields());

        foreach ($stored as $name => $value) {
            $form->assertSet("data.{$name}", '2026-12-24 01:00:00');
        }

        $form->call('save')->assertHasNoErrors()->assertSet('saved', $stored);
    }

    public function test_an_unreadable_stored_date_fails_instead_of_looking_empty(): void
    {
        try {
            $this->form(['day' => '2026-12-24'], DatePicker::make('day')->storeAs('jalali', 'Y/m/d'));
        } catch (Throwable $exception) {
            $this->assertStringContainsString('does not match the jalali format [Y/m/d]', $exception->getMessage());

            return;
        }

        $this->fail('The mismatch was not reported.');
    }

    public function test_limits_hold_for_solar_storage_and_are_named_in_the_shown_calendar(): void
    {
        $field = DatePicker::make('day')->storeAs('jalali')->calendar('imperial')->minDate('2026-03-21')->maxDate('2026-12-24');

        $form = $this->form([], $field)->set('data.day', '2026-03-20 00:00:00')->call('save')->assertHasErrors('data.day');
        $this->assertStringContainsString('۱ فروردین ۲۵۸۵', $form->errors()->first('data.day'));

        $form->set('data.day', '2026-12-25 00:00:00')->call('save')->assertHasErrors('data.day');
        $this->assertStringContainsString('۳ دی ۲۵۸۵', $form->errors()->first('data.day'));

        $form->set('data.day', '2026-12-24 00:00:00')->call('save')->assertHasNoErrors()->assertSet('saved.day', '1405-10-03');
    }

    public function test_time_limits_and_storage_are_the_bases(): void
    {
        $field = TimePicker::make('at')->seconds(false)->minTime('08:00');

        $form = $this->form(['at' => '07:30'], $field)->call('save')->assertHasErrors('data.at');
        $this->assertStringContainsString('۰۸:۰۰', $form->errors()->first('data.at'));

        $this->form(['at' => '09:30'], $field)->call('save')->assertHasNoErrors()->assertSet('saved.at', '09:30');
    }

    public function test_a_range_stores_both_ends_in_columns_or_json(): void
    {
        $this->form(
            ['starts_on' => '1405/01/01', 'ends_on' => '1405/01/05', 'stay' => ['from' => '2585-01-01', 'to' => '2585-01-02']],
            DateRangePicker::make('dates')->storeIn(start: 'starts_on', end: 'ends_on')->storeAs('jalali', 'Y/m/d'),
            DateRangePicker::make('stay')->storeAsJson(start: 'from', end: 'to')->storeAs('imperial'),
        )
            ->assertSet('data.dates', ['start' => '2026-03-21 00:00:00', 'end' => '2026-03-25 00:00:00'])
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('saved', ['stay' => ['from' => '2585-01-01', 'to' => '2585-01-02'], 'starts_on' => '1405/01/01', 'ends_on' => '1405/01/05']);
    }

    public function test_range_rules_hold_and_name_limits_in_the_shown_calendar(): void
    {
        $range = DateRangePicker::make('dates')->storeIn(start: 'a', end: 'b')->minDate('2026-03-21')->maxDate('2026-12-24');
        $form = $this->form([], $range);

        $form->set('data.dates', ['start' => '2026-03-20 00:00:00', 'end' => '2026-12-25 00:00:00'])->call('save');
        $errors = implode(' ', $form->errors()->get('data.dates'));
        $this->assertStringContainsString('۱ فروردین ۱۴۰۵', $errors);
        $this->assertStringContainsString('۳ دی ۱۴۰۵', $errors);

        $form->set('data.dates', ['start' => '2026-05-02 00:00:00', 'end' => '2026-05-01 00:00:00'])->call('save')->assertHasErrors('data.dates');
        $form->set('data.dates', ['start' => '2026-05-02 00:00:00', 'end' => null])->call('save')->assertHasErrors('data.dates');
        $form->set('data.dates', ['start' => '2026-03-21 00:00:00', 'end' => '2026-12-24 00:00:00'])->call('save')->assertHasNoErrors();
    }

    public function test_the_base_views_still_have_everything_we_rename(): void
    {
        $html = $this->form(
            [],
            DateTimePicker::make('at'),
            DateRangePicker::make('dates')->storeIn(start: 'a', end: 'b'),
        )->html();

        foreach (str_replace(':direction', 'rtl', BaseView::REPLACEMENTS) as $from => $to) {
            $this->assertStringContainsString($to, $html);
            $this->assertStringNotContainsString($from, str_replace($to, '', $html));
        }
    }

    public function test_the_panel_is_persian_even_when_the_app_is_not(): void
    {
        $this->app->setLocale('en');

        $html = $this->form(
            [],
            DateTimePicker::make('at'),
            DateRangePicker::make('dates')->storeIn(start: 'a', end: 'b'),
        )->html();

        foreach (['تأیید', 'انصراف', 'اکنون', 'پاک کردن', 'ماه قبل', '>۱۲<'] as $text) {
            $this->assertStringContainsString($text, $html);
        }

        $this->assertDoesNotMatchRegularExpression('/>\s*(Clear|OK|Cancel|Now)\b/', $html);
        $this->assertSame('en', $this->app->getLocale());

        $english = $this->form([], DatePicker::make('day')->locale('en'))->html();
        $this->assertStringContainsString('Cancel', $english);
        $this->assertStringContainsString('Farvardin', $english);
        $this->assertStringContainsString('aria-modal="false" dir="ltr"', $english);
    }

    public function test_weeks_start_on_saturday_except_in_gregorian(): void
    {
        $this->assertSame(6, DatePicker::make('day')->getFirstDayOfWeek());
        $this->assertSame(1, DatePicker::make('day')->calendar('gregorian')->getFirstDayOfWeek());
        $this->assertSame(7, DatePicker::make('day')->weekStartsOnSunday()->getFirstDayOfWeek());
    }
}
