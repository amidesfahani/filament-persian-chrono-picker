<?php

namespace AmidEsfahani\FilamentPersianChronoPicker\Tests\Feature;

use AmidEsfahani\FilamentPersianChronoPicker\Infolists\Components\RangeEntry;
use AmidEsfahani\FilamentPersianChronoPicker\StoredDate;
use AmidEsfahani\FilamentPersianChronoPicker\Tests\Fixtures\FormComponent;
use AmidEsfahani\FilamentPersianChronoPicker\Tests\TestCase;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;
use Filament\Support\Facades\FilamentTimezone;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Support\Carbon;

class DisplayTest extends TestCase
{
    public function test_it_reads_every_storage(): void
    {
        $this->assertSame('۳ دی ۱۴۰۵', StoredDate::display('2026-12-24', 'j F Y'));
        $this->assertSame('۳ دی ۲۵۸۵', StoredDate::display('1405-10-03', 'j F Y', 'imperial', 'jalali'));
        $this->assertSame('24 December 2026', StoredDate::display('2585/10/03', 'j F Y', 'gregorian', 'imperial', 'Y/m/d', locale: 'en'));
        $this->assertSame('۱۴۰۵/۱۰/۰۳', StoredDate::display(strtotime('2026-12-24 UTC'), 'Y/m/d', storedAs: 'unix'));
        $this->assertSame('1405/10/03', StoredDate::display(Carbon::parse('2026-12-24'), 'Y/m/d', persianDigits: false));
        $this->assertNull(StoredDate::display(null, 'Y/m/d'));
        $this->assertSame('not a date', StoredDate::display('not a date', 'Y/m/d', storedAs: 'jalali'));
    }

    public function test_only_a_format_with_a_time_moves_to_the_panels_timezone(): void
    {
        FilamentTimezone::set('Asia/Tehran');

        $this->assertSame('۱۴۰۵/۱۰/۰۳ ۰۱:۰۰', StoredDate::display('2026-12-23 21:30:00', 'Y/m/d H:i'));
        $this->assertSame('۱۴۰۵/۱۰/۰۲', StoredDate::display('2026-12-23 21:30:00', 'Y/m/d'));
        $this->assertSame('۱۴۰۵/۱۰/۰۳', StoredDate::display('2026-12-23 21:30:00', 'Y/m/d', timezone: 'Asia/Tehran'));
    }

    public function test_columns_and_entries_have_the_macro(): void
    {
        $this->assertSame('۳ دی ۲۵۸۵', TextColumn::make('day')->persianDate(calendar: 'imperial')->formatState('2026-12-24'));
        $this->assertSame('۳ دی ۱۴۰۵', TextEntry::make('day')->container(Schema::make(new FormComponent))->persianDate(storedAs: 'imperial', storedFormat: 'Y/m/d')->formatState('2585/10/03'));
    }

    public function test_a_range_entry_shows_both_ends(): void
    {
        FormComponent::$components = fn (): array => [];
        $entry = fn (array $state): RangeEntry => RangeEntry::make('dates')
            ->fromColumns(start: 'a', end: 'b')
            ->container(Schema::make(new FormComponent)->constantState($state));

        $this->assertSame('۱ فروردین ۱۴۰۵ – ۵ فروردین ۱۴۰۵', $entry(['a' => '2026-03-21', 'b' => '2026-03-25'])->getRangeText());
        $this->assertSame(
            '2585/01/01 –',
            $entry(['a' => '1405/01/01', 'b' => null])->calendar('imperial', persianDigits: false)->storedAs('jalali', 'Y/m/d')->displayFormat('Y/m/d')->getRangeText(),
        );
    }
}
