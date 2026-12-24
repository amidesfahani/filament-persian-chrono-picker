<?php

namespace AmidEsfahani\FilamentPersianChronoPicker\Tests\Feature;

use AmidEsfahani\FilamentPersianChronoPicker\PersianDate;
use AmidEsfahani\FilamentPersianChronoPicker\Tests\TestCase;
use Carbon\CarbonImmutable;
use IntlCalendar;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;

class PersianDateTest extends TestCase
{
    public function test_every_day_from_1300_to_1500_matches_icu(): void
    {
        $icu = IntlCalendar::createInstance('UTC', 'en@calendar=persian');
        $wrong = [];

        for ($date = CarbonImmutable::parse('1921-03-21', 'UTC'); $date->year < 2121; $date = $date->addDay()) {
            $icu->setTime($date->getTimestamp() * 1000);
            $expected = [$icu->get(IntlCalendar::FIELD_YEAR), $icu->get(IntlCalendar::FIELD_MONTH) + 1, $icu->get(IntlCalendar::FIELD_DAY_OF_MONTH)];

            if (PersianDate::fromGregorian($date) !== $expected || PersianDate::toGregorian(...$expected) !== [$date->year, $date->month, $date->day]) {
                $wrong[] = $date->toDateString();
            }
        }

        $this->assertSame([], $wrong);
    }

    public function test_it_writes_every_calendar(): void
    {
        $date = CarbonImmutable::parse('2026-12-24 14:05:09');

        $this->assertSame('پنجشنبه ۳ دی ۱۴۰۵', PersianDate::format($date, 'l j F Y'));
        $this->assertSame('۲۵۸۵/۱۰/۰۳ ۱۴:۰۵', PersianDate::format($date, 'Y/m/d H:i', 'imperial'));
        $this->assertSame('3 Dey 1405, 2:05 PM', PersianDate::format($date, 'j F Y, g:i A', 'jalali', 'en'));
        $this->assertSame('1405 Y ب.ظ', PersianDate::format($date, 'Y \Y A', 'jalali', 'fa', persianDigits: false));
        $this->assertSame('24 December 2026', PersianDate::format($date, 'j F Y', 'gregorian', 'en'));
        $this->assertSame('30', PersianDate::format(CarbonImmutable::parse('2025-03-20'), 't', 'jalali', 'en'));
    }

    /** @return array<string, array{0: string, 1: string}> */
    public static function readableFormats(): array
    {
        return [
            'default' => ['Y-m-d H:i:s', '2026-12-24 14:05:09'],
            'slashes' => ['Y/m/d', '2026-12-24 00:00:00'],
            'compact' => ['Ymd', '2026-12-24 00:00:00'],
            'names' => ['l j F Y', '2026-12-24 00:00:00'],
            'short names' => ['D j M Y', '2026-12-24 00:00:00'],
            'twelve hours' => ['Y/n/j g:i A', '2026-12-24 14:05:00'],
            'noon' => ['Y/n/j g:i a', '2026-12-24 12:00:00'],
            'midnight' => ['Y/n/j h:i A', '2026-12-24 00:00:00'],
            'escaped' => ['\Y\e\a\r Y-m-d', '2026-12-24 00:00:00'],
            'leap day' => ['Y-m-d', '2025-03-20 00:00:00'],
            '31 Ordibehesht' => ['Y-m-d', '2026-05-21 00:00:00'],
        ];
    }

    #[DataProvider('readableFormats')]
    public function test_it_reads_back_what_it_writes(string $format, string $date): void
    {
        foreach (['jalali', 'imperial'] as $calendar) {
            foreach (['fa', 'en'] as $locale) {
                $text = PersianDate::format(CarbonImmutable::parse($date), $format, $calendar, $locale);

                $this->assertSame($date, PersianDate::parse($text, $format, $calendar)?->format('Y-m-d H:i:s'), $text);
            }
        }
    }

    public function test_it_refuses_dates_that_do_not_exist_or_do_not_match(): void
    {
        foreach (['1404-12-30', '1405-07-31', '1405-13-01', '1405-00-10', '1405/01/01', '1405-01-01 10:00', 'سلام'] as $text) {
            $this->assertNull(PersianDate::parse($text, 'Y-m-d', 'jalali'), $text);
        }

        $this->assertNull(PersianDate::parse('1405-01-01 24:00', 'Y-m-d H:i', 'jalali'));
    }

    public function test_a_month_or_a_year_reads_as_its_first_day(): void
    {
        $this->assertSame('2026-12-22', PersianDate::parse('1405-10', 'Y-m', 'jalali')->toDateString());
        $this->assertSame('2026-12-22', PersianDate::parse('دی ۲۵۸۵', 'F Y', 'imperial')->toDateString());
        $this->assertSame('2026-03-21', PersianDate::parse('1405', 'Y', 'jalali')->toDateString());

        PersianDate::assertReadable('Y-m', 'month');
        PersianDate::assertReadable('Y', 'year');
        $this->expectException(InvalidArgumentException::class);
        PersianDate::assertReadable('Y', 'month');
    }

    public function test_it_refuses_formats_that_cannot_be_read_back(): void
    {
        foreach (['j F', 'Y-m', 'y-m-d', 'Y-m-d g:i', 'Y-m-d U', 'Y-m-d Y'] as $format) {
            try {
                PersianDate::assertReadable($format);
                $this->fail("[{$format}] was accepted.");
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
