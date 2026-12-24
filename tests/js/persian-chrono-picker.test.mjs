// Runs our script on the real base script, laid out as `php artisan filament:assets` publishes them.
import assert from 'node:assert/strict'
import { cpSync, mkdtempSync, writeFileSync } from 'node:fs'
import { tmpdir } from 'node:os'
import { join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath, pathToFileURL } from 'node:url'

const root = fileURLToPath(new URL('../../', import.meta.url))
const base = process.env.CHRONO_PICKER_PATH ?? join(root, 'vendor/devletes/filament-chrono-picker')
const published = mkdtempSync(join(tmpdir(), 'persian-chrono-'))
const ours = join(published, 'js/amidesfahani/filament-persian-chrono-picker/components/persian-chrono-picker.js')

writeFileSync(join(published, 'package.json'), '{"type":"module"}')
cpSync(join(base, 'resources/js/chrono-picker.js'), join(published, 'js/devletes/filament-chrono-picker/components/chrono-picker.js'))
cpSync(join(root, 'resources/js/persian-chrono-picker.js'), ours)

const { default: make, fromGregorian, toGregorian } = await import(`${pathToFileURL(ours)}?v=1`)

const months = ['فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور', 'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند']
const weekdays = ['یکشنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنجشنبه', 'جمعه', 'شنبه']
const solar = (yearOffset = 0) => ({ yearOffset, months, monthsShort: months, weekdays, weekdaysShort: ['ی', 'د', 'س', 'چ', 'پ', 'ج', 'ش'] })

const picker = (state, config = {}, extra = {}) => {
    const component = make({
        state,
        config: {
            mode: 'date', initialView: 'date', hasDate: true, hasCalendar: true, hasTime: false,
            internalFormat: 'Y-m-d H:i:s', displayFormat: 'l j F Y', timeDisplayFormat: 'g:i A',
            locale: 'fa-u-ca-gregory', firstDayOfWeek: 6, yearsPerPage: 12, hoursCycle: 24, minutesStep: 1, secondsStep: 1,
            minDate: null, maxDate: null, minTime: null, maxTime: null, disabledDates: [], defaultFocusedDate: null,
            labels: {}, meridiem: { am: 'ق.ظ', pm: 'ب.ظ' }, persianDigits: true, persianCalendar: solar(), ...config,
        },
        ...extra,
    })

    Object.assign(component, { $refs: {}, $nextTick: (callback) => callback(), $watch() {} })
    component.init()

    return component
}

test('every day from 1300 to 1500 converts as the browser does, both ways', () => {
    const intl = new Intl.DateTimeFormat('en-u-ca-persian-nu-latn', { year: 'numeric', month: 'numeric', day: 'numeric', timeZone: 'UTC' })

    for (let time = Date.UTC(1921, 2, 21); time < Date.UTC(2121, 0, 1); time += 86400000) {
        const date = new Date(time)
        const gregorian = [date.getUTCFullYear(), date.getUTCMonth() + 1, date.getUTCDate()]
        const parts = Object.fromEntries(intl.formatToParts(date).map(({ type, value }) => [type, Number(value)]))
        const converted = fromGregorian(...gregorian)

        if (converted.join() !== [parts.year, parts.month, parts.day].join() || toGregorian(...converted).join() !== gregorian.join()) {
            assert.fail(gregorian.join('-'))
        }
    }
})

for (const [name, offset] of [['solar', 0], ['imperial', 1180]]) {
    test(`the ${name} grid shows and picks days, keeping the state Gregorian`, () => {
        const component = picker('2026-12-24 00:00:00', { persianCalendar: solar(offset) })

        assert.equal(component.focusedYear, 1405 + offset)
        assert.equal(component.monthNames[component.focusedMonth], 'دی')
        assert.equal(component.displayText, offset ? 'پنجشنبه ۳ دی ۲۵۸۵' : 'پنجشنبه ۳ دی ۱۴۰۵')
        assert.ok(component.dayIsSelected(3) && component.monthIsSelected(9) && component.yearIsSelected(1405 + offset))
        assert.ok(! component.dayIsSelected(24) && ! component.monthIsSelected(11))

        component.pickMonth(0)
        assert.equal(component.daysInFocusedMonth.length, 31)
        assert.equal(component.leadingBlanks.length, 0)

        component.selectDay(1)
        component.confirm()
        assert.equal(component.state, '2026-03-21 00:00:00')
        assert.match(component.displayText, /^شنبه ۱ فروردین/)
    })
}

test('Esfand has 30 days in a leap year only, and months roll over the year', () => {
    const component = picker('2025-03-20 00:00:00')

    assert.equal(component.daysInFocusedMonth.length, 30)
    component.nextMonth()
    assert.deepEqual([component.focusedYear, component.focusedMonth], [1404, 0])
    component.focusedMonth = 11
    assert.equal(component.daysInFocusedMonth.length, 29)
})

test('limits and disabled dates reach days, months and years', () => {
    const component = picker('2026-12-24 00:00:00', { minDate: '2026-12-24 00:00:00', maxDate: '2027-04-01 23:59:59', disabledDates: ['2026-12-26'] })

    assert.deepEqual([2, 3, 4, 5].map((day) => Boolean(component.dayIsDisabled(day))), [true, false, false, true])
    assert.deepEqual([8, 9, 11].map((month) => component.monthIsDisabled(month)), [true, false, false])
    assert.deepEqual([1404, 1405, 1406, 1407].map((year) => component.yearIsDisabled(year)), [true, false, false, true])

    component.selectDay(2)
    assert.equal(component.day, 24)
})

test('an empty field and Now open on the current solar month', () => {
    const now = new Date()
    const [year, month] = fromGregorian(now.getFullYear(), now.getMonth() + 1, now.getDate())
    const component = picker(null)

    assert.deepEqual([component.focusedYear, component.focusedMonth, component.displayText], [year, month - 1, ''])
    assert.ok(component.monthIsCurrent(month - 1) && component.yearIsCurrent(year) && ! component.yearIsSelected(year))

    component.focusedYear = 1300
    component.setNow()
    assert.deepEqual([component.focusedYear, component.focusedMonth], [year, month - 1])
})

test('a date with a time moves on to the clock and takes Persian digits', () => {
    const component = picker(null, { mode: 'datetime', hasTime: true, displayFormat: 'j F Y g:i A' })

    component.focusedYear = 1405
    component.focusedMonth = 9
    component.selectDay(3)
    assert.equal(component.view, 'time')

    component.onTyped('hour', { target: { value: '۱۴' } })
    component.onTyped('minute', { target: { value: '٠٥' } })
    assert.deepEqual([component.hourText, component.minuteText], ['۱۴', '۰۵'])

    component.confirm()
    assert.equal(component.state, '2026-12-24 14:05:00')
    assert.equal(component.displayText, '۳ دی ۱۴۰۵ ۲:۰۵ ب.ظ')
    assert.equal(component.timeLabel, '۲:۰۵ ب.ظ')
    assert.equal(component.dateLabel, '۳ دی ۱۴۰۵')
})

test('Gregorian keeps the base calendar, with Gregorian month names in Persian', () => {
    const component = picker('2026-12-24 00:00:00', { persianCalendar: null, displayFormat: 'j F Y' })

    assert.deepEqual([component.focusedYear, component.focusedMonth], [2026, 11])
    assert.equal(component.displayText, '۲۴ دسامبر ۲۰۲۶')
})

test('a range reads both ends, and an empty end opens on the start', () => {
    const range = make({
        config: { range: true, mode: 'date', layout: 'expanded', keys: { start: 'a', end: 'b' }, displayFormat: 'j F Y', locale: 'fa-u-ca-gregory', labels: {}, meridiem: { am: 'ق.ظ', pm: 'ب.ظ' }, persianDigits: true, persianCalendar: solar() },
        state: { a: '2026-03-21 00:00:00', b: null },
    })
    Object.assign(range, { $refs: {}, $watch() {} })
    range.init()
    assert.deepEqual(range.rangeText, { start: '۱ فروردین ۱۴۰۵', end: '' })

    const end = make({ config: { ...picker(null).config, closeOnComplete: true }, embedded: 'end' })
    Object.assign(end, { $refs: {}, $watch() {} })
    for (const key of ['rangeDraftOf', 'rangePick', 'rangeRegister']) {
        end[key] = (...args) => range[key](...args)
    }
    end.init()

    assert.deepEqual([end.focusedYear, end.focusedMonth], [1405, 0])
    end.selectDay(5)
    assert.deepEqual(range.rangeState, { a: '2026-03-21 00:00:00', b: '2026-03-25 00:00:00' })
    assert.equal(range.rangeText.end, '۵ فروردین ۱۴۰۵')
})

test('a month and a year are kept as their first day', () => {
    const month = picker('2026-03-21 00:00:00', { mode: 'month', initialView: 'months', hasCalendar: false, displayFormat: 'F Y', minDate: '2026-03-21 00:00:00' })

    assert.ok(month.monthIsSelected(0))
    assert.equal(month.displayText, 'فروردین ۱۴۰۵')
    month.pickMonth(9)
    month.confirm()
    assert.equal(month.state, '2026-12-22 00:00:00')
    assert.equal(month.displayText, 'دی ۱۴۰۵')

    month.previousYear()
    month.pickMonth(11)
    assert.equal(month.month, 12)

    const year = picker(null, { mode: 'year', initialView: 'years', hasCalendar: false, displayFormat: 'Y', persianCalendar: solar(1180), closeOnComplete: true })

    year.pickYear(2584)
    assert.equal(year.state, '2025-03-21 00:00:00')
    assert.equal(year.displayText, '۲۵۸۴')
    assert.ok(year.yearIsSelected(2584))
})

test('Now picks the current solar month and year', () => {
    const now = new Date()
    const [solarYear, solarMonth] = fromGregorian(now.getFullYear(), now.getMonth() + 1, now.getDate())

    for (const [mode, month] of [['month', solarMonth], ['year', 1]]) {
        const component = picker(null, { mode, initialView: `${mode}s`, hasCalendar: false })

        component.setNow()
        assert.deepEqual([component.year, component.month, component.day], toGregorian(solarYear, month, 1))
    }
})

test('a time range shows the Persian half of the day', () => {
    const range = make({
        config: { range: true, mode: 'time', layout: 'expanded', keys: { start: 'start', end: 'end' }, displayFormat: 'g:i A', locale: 'fa-u-ca-gregory', labels: {}, meridiem: { am: 'ق.ظ', pm: 'ب.ظ' }, persianDigits: true, persianCalendar: solar() },
        state: { start: '2026-12-24 08:30:00', end: '2026-12-24 17:00:00' },
    })
    Object.assign(range, { $refs: {}, $watch() {} })
    range.init()
    assert.deepEqual(range.rangeText, { start: '۸:۳۰ ق.ظ', end: '۵:۰۰ ب.ظ' })
})

test('a month range picks its end from the start on', () => {
    const settings = { mode: 'month', displayFormat: 'F Y', locale: 'fa-u-ca-gregory', labels: {}, meridiem: { am: 'ق.ظ', pm: 'ب.ظ' }, persianDigits: true, persianCalendar: solar() }
    const range = make({
        config: { ...settings, range: true, layout: 'expanded', keys: { start: 'a', end: 'b' } },
        state: { a: '2026-06-22 00:00:00', b: null },
    })
    Object.assign(range, { $refs: {}, $watch() {} })
    range.init()

    const end = make({ config: { ...picker(null).config, ...settings, initialView: 'months', hasCalendar: false, closeOnComplete: true }, embedded: 'end' })
    Object.assign(end, { $refs: {}, $watch() {} })
    for (const key of ['rangeDraftOf', 'rangePick', 'rangeRegister']) {
        end[key] = (...args) => range[key](...args)
    }
    end.init()

    assert.deepEqual([2, 3, 4].map((month) => end.monthIsDisabled(month)), [true, false, false])
    end.pickMonth(9)
    assert.equal(range.rangeState.b, '2026-12-22 00:00:00')
    assert.deepEqual(range.rangeText, { start: 'تیر ۱۴۰۵', end: 'دی ۱۴۰۵' })
})
