// Runs Devletes' Chrono Picker on the solar calendar. The picked value (year, month, day and the state) stays
// Gregorian, as in the base; only the focused year and month, which the panel shows, are solar or imperial.
const url = new URL('../../../devletes/filament-chrono-picker/components/chrono-picker.js', import.meta.url)
url.search = new URL(import.meta.url).search

const { default: basePicker, formatValue, parseValue } = await import(url.href)

const DAY = 86400000

const pad2 = (value) => String(value).padStart(2, '0')

const keyOf = (year, month, day) => `${year}-${pad2(month)}-${pad2(day)}`

// The same leap rule and epoch as PersianDate in PHP, so both sides always agree.
const yearStart = (year) => -492633 + (365 * year) + Math.floor(((8 * year) + 21) / 33)

const monthOffset = (month) => month <= 7 ? (month - 1) * 31 : 186 + ((month - 7) * 30)

const epochDay = (year, month, day) => yearStart(year) + monthOffset(month) + day - 1

export const toGregorian = (year, month, day) => {
    const date = new Date(epochDay(year, month, day) * DAY)

    return [date.getUTCFullYear(), date.getUTCMonth() + 1, date.getUTCDate()]
}

export const fromGregorian = (year, month, day) => {
    const days = Date.UTC(year, month - 1, day) / DAY
    const solarYear = days < yearStart(year - 621) ? year - 622 : year - 621
    const ofYear = days - yearStart(solarYear)

    return ofYear < 186
        ? [solarYear, Math.floor(ofYear / 31) + 1, (ofYear % 31) + 1]
        : [solarYear, Math.floor((ofYear - 186) / 30) + 7, ((ofYear - 186) % 30) + 1]
}

const daysInMonth = (year, month) => (month === 12 ? yearStart(year + 1) : epochDay(year, month + 1, 1)) - epochDay(year, month, 1)

const weekdayOf = (year, month, day) => new Date(Date.UTC(year, month - 1, day)).getUTCDay()

const today = () => {
    const now = new Date()

    return { year: now.getFullYear(), month: now.getMonth() + 1, day: now.getDate() }
}

const toPersianDigits = (text) => String(text).replace(/\d/g, (digit) => '۰۱۲۳۴۵۶۷۸۹'[digit])

const toLatinDigits = (text) => String(text)
    .replace(/[۰-۹]/g, (digit) => digit.charCodeAt(0) - 0x06F0)
    .replace(/[٠-٩]/g, (digit) => digit.charCodeAt(0) - 0x0660)

const escape = (text) => String(text).split('').map((unit) => `\\${unit}`).join('')

// Fills in what differs from the base's Gregorian format as escaped text and leaves the rest to it.
const format = (config, value, pattern) => {
    const calendar = config.persianCalendar
    const meridiem = config.meridiem[value.hour < 12 ? 'am' : 'pm']
    const tokens = { A: meridiem, a: meridiem.toLowerCase() }

    if (calendar) {
        const [year, month, day] = fromGregorian(value.year, value.month, value.day)
        const shownYear = year + calendar.yearOffset
        const weekday = weekdayOf(value.year, value.month, value.day)

        Object.assign(tokens, {
            Y: shownYear,
            y: String(shownYear).slice(-2),
            m: pad2(month),
            n: month,
            F: calendar.months[month - 1],
            M: calendar.monthsShort[month - 1],
            d: pad2(day),
            j: day,
            t: daysInMonth(year, month),
            l: calendar.weekdays[weekday],
            D: calendar.weekdaysShort[weekday],
        })
    }

    const text = formatValue(
        value,
        pattern.replace(/\\.|[a-zA-Z]/gs, (token) => token in tokens ? escape(tokens[token]) : token),
        config.locale,
    )

    return config.persianDigits ? toPersianDigits(text) : text
}

// Object spread would run the base's getters once instead of copying them.
const extend = (picker, members) => Object.defineProperties(picker, Object.getOwnPropertyDescriptors(members))

const withDigits = (picker, config) => {
    const { syncText, onTyped } = picker
    const yearsPageLabel = Object.getOwnPropertyDescriptor(picker, 'yearsPageLabel').get

    return extend(picker, {
        digits(value) {
            return config.persianDigits ? toPersianDigits(value) : value
        },

        refreshDisplay() {
            const parsed = parseValue(this.readState())

            this.displayText = parsed ? format(config, parsed, config.displayFormat) : ''
        },

        syncText() {
            syncText.call(this)

            this.hourText = this.digits(this.hourText)
            this.minuteText = this.digits(this.minuteText)
            this.secondText = this.digits(this.secondText)
        },

        // The base drops everything but Latin digits.
        onTyped(part, event) {
            event.target.value = toLatinDigits(event.target.value)
            onTyped.call(this, part, event)

            this[`${part}Text`] = this.digits(this[`${part}Text`])
            event.target.value = this[`${part}Text`]
        },

        get yearsPageLabel() {
            return this.digits(yearsPageLabel.call(this))
        },

        get dateLabel() {
            return this.day === null
                ? ''
                : format(config, { year: this.year, month: this.month, day: this.day, hour: 0, minute: 0, second: 0 }, config.persianCalendar ? 'j F Y' : 'D, M j')
        },

        get timeLabel() {
            return this.hour === null
                ? ''
                : format(config, { ...today(), hour: this.hour, minute: this.minute ?? 0, second: this.second ?? 0 }, config.timeDisplayFormat)
        },
    })
}

const withSolarCalendar = (picker, config) => {
    const { syncFromState, setNow, pickMonth, pickYear } = picker
    const { yearOffset, months, monthsShort, weekdaysShort } = config.persianCalendar

    return extend(picker, {
        focusOn({ year, month, day }) {
            const [solarYear, solarMonth] = fromGregorian(year, month, day)

            this.focusedYear = solarYear + yearOffset
            this.focusedMonth = solarMonth - 1
            this.yearsPageStart = this.pageStartFor(this.focusedYear)
        },

        syncFromState() {
            syncFromState.call(this)

            if (config.hasDate) {
                const fromStart = this.embedded === 'end' ? parseValue(this.rangeDraftOf('start')) : null

                this.focusOn(parseValue(this.readState()) ?? fromStart ?? parseValue(config.defaultFocusedDate) ?? today())
            }
        },

        setNow() {
            if (['month', 'year'].includes(config.mode)) {
                this.focusOn(today())
                this.pickPeriod(this.focusedMonth)

                return
            }

            setNow.call(this)

            if (config.hasDate) {
                this.focusOn(this)
            }
        },

        // A month or a year is held as its first day.
        pickPeriod(index) {
            [this.year, this.month, this.day] = toGregorian(this.focusedYear - yearOffset, config.mode === 'year' ? 1 : index + 1, 1)
            this.hour = this.minute = this.second = 0

            if (config.closeOnComplete) {
                this.confirm()
            }
        },

        pickMonth(index) {
            if (config.mode !== 'month') {
                pickMonth.call(this, index)
            } else if (! this.monthIsDisabled(index)) {
                this.focusedMonth = index
                this.pickPeriod(index)
            }
        },

        pickYear(year) {
            if (config.mode !== 'year') {
                pickYear.call(this, year)
            } else if (! this.yearIsDisabled(year)) {
                this.focusedYear = year
                this.pickPeriod(0)
            }
        },

        get monthNames() {
            return months
        },

        get shortMonthNames() {
            return monthsShort
        },

        get dayNames() {
            return Array.from({ length: 7 }, (_, index) => weekdaysShort[(index + config.firstDayOfWeek) % 7])
        },

        get daysInFocusedMonth() {
            return Array.from({ length: daysInMonth(this.focusedYear - yearOffset, this.focusedMonth + 1) }, (_, index) => index + 1)
        },

        get leadingBlanks() {
            const first = weekdayOf(...toGregorian(this.focusedYear - yearOffset, this.focusedMonth + 1, 1))

            return Array.from({ length: (first - config.firstDayOfWeek + 7) % 7 }, (_, index) => index)
        },

        // Gregorian, so the base compares days with the limits, the disabled dates and the value as it is.
        focusedKey(day) {
            return keyOf(...toGregorian(this.focusedYear - yearOffset, this.focusedMonth + 1, day))
        },

        // The base's own steps, with the picked day turned into Gregorian.
        selectDay(day) {
            if (this.dayIsDisabled(day)) {
                return
            }

            [this.year, this.month, this.day] = toGregorian(this.focusedYear - yearOffset, this.focusedMonth + 1, day)

            this.pullIntoBounds()
            this.syncText()

            if (config.closeOnDateSelection || (! config.hasTime && config.closeOnComplete)) {
                this.confirm()

                return
            }

            if (config.hasTime) {
                this.showTime()
            }
        },

        // Whether every day between two solar dates is outside the limits.
        spanIsDisabled(first, last) {
            const min = this.lowerDate?.slice(0, 10)
            const max = this.upperDate?.slice(0, 10)

            return Boolean((min && keyOf(...last) < min) || (max && keyOf(...first) > max))
        },

        monthIsDisabled(index) {
            const year = this.focusedYear - yearOffset

            return this.spanIsDisabled(toGregorian(year, index + 1, 1), toGregorian(year, index + 1, daysInMonth(year, index + 1)))
        },

        yearIsDisabled(shownYear) {
            const year = shownYear - yearOffset

            return this.spanIsDisabled(toGregorian(year, 1, 1), toGregorian(year, 12, daysInMonth(year, 12)))
        },

        // The solar year and month of a Gregorian date, as the panel numbers them.
        shown({ year, month, day }) {
            if (year === null) {
                return { year: null, month: null }
            }

            const solar = fromGregorian(year, month, day)

            return { year: solar[0] + yearOffset, month: solar[1] - 1 }
        },

        monthIsSelected(index) {
            const { year, month } = this.shown(this)

            return year === this.focusedYear && month === index
        },

        monthIsCurrent(index) {
            const { year, month } = this.shown(today())

            return year === this.focusedYear && month === index
        },

        yearIsSelected(year) {
            return this.shown(this).year === year
        },

        yearIsCurrent(year) {
            return this.shown(today()).year === year
        },
    })
}

export default function persianChronoPicker(options) {
    const { config } = options
    const picker = basePicker(options)

    if (config.range) {
        return extend(picker, {
            rangeFormat(value) {
                const parsed = parseValue(value)

                return parsed ? format(config, parsed, config.displayFormat) : ''
            },
        })
    }

    withDigits(picker, config)

    return config.persianCalendar ? withSolarCalendar(picker, config) : picker
}
