<?php

namespace AmidEsfahani\FilamentPersianChronoPicker\Concerns;

use Closure;

/** For a Chrono Picker range whose ends are this package's own pickers. */
trait HasPersianEnds
{
    use LoadsPersianAssets;

    public function persianDigits(bool|Closure|null $condition = true): static
    {
        return $this->forEachEnd('persianDigits', $condition);
    }

    public function getView(): string
    {
        return 'persian-chrono-picker::range';
    }

    /**
     * @return array<string, mixed>
     */
    public function getRangeConfig(): array
    {
        return [...parent::getRangeConfig(), ...$this->getEndPicker('start')->getCalendarConfig()];
    }

    public function getStartLabel(): string
    {
        return $this->inPickerLocale(fn (): string => parent::getStartLabel());
    }

    public function getEndLabel(): string
    {
        return $this->inPickerLocale(fn (): string => parent::getEndLabel());
    }

    public function getOkLabel(): string
    {
        return $this->inPickerLocale(fn (): string => parent::getOkLabel());
    }

    public function getCancelLabel(): string
    {
        return $this->inPickerLocale(fn (): string => parent::getCancelLabel());
    }

    public function getClearLabel(): string
    {
        return $this->inPickerLocale(fn (): string => __('devletes-chrono-picker::chrono-picker.range.clear'));
    }

    protected function inPickerLocale(Closure $callback): string
    {
        return $this->withLocale($this->getPickerLocale(), $callback);
    }

    public function getPickerLocale(): string
    {
        // Not getEndPicker(): building an end asks for these labels.
        $picker = $this->makeEndPicker('locale')->container($this->getContainer());

        foreach ($this->endPickerCalls as [$method, $arguments]) {
            if ($method === 'locale') {
                $picker->locale(...$arguments);
            }
        }

        return $picker->getLocale();
    }
}
