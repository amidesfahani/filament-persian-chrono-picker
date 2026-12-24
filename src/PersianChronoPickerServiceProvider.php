<?php

namespace AmidEsfahani\FilamentPersianChronoPicker;

use AmidEsfahani\FilamentPersianChronoPicker\Enums\Calendar;
use Closure;
use Filament\Infolists\Components\TextEntry;
use Filament\Support\Assets\AlpineComponent;
use Filament\Support\Assets\Css;
use Filament\Support\Assets\Font;
use Filament\Support\Facades\FilamentAsset;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Support\Arr;
use Illuminate\Support\ServiceProvider;

class PersianChronoPickerServiceProvider extends ServiceProvider
{
    public const PACKAGE = 'amidesfahani/filament-persian-chrono-picker';

    public const ASSET = 'persian-chrono-picker';

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/persian-chrono-picker.php', 'persian-chrono-picker');
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'persian-chrono-picker');
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'persian-chrono-picker');

        $this->publishes([
            __DIR__.'/../config/persian-chrono-picker.php' => config_path('persian-chrono-picker.php'),
        ], 'persian-chrono-picker-config');

        $this->publishes([
            __DIR__.'/../resources/lang' => lang_path('vendor/persian-chrono-picker'),
        ], 'persian-chrono-picker-translations');

        FilamentAsset::register([
            AlpineComponent::make(self::ASSET, __DIR__.'/../resources/js/persian-chrono-picker.js'),
            Css::make(self::ASSET, __DIR__.'/../resources/css/persian-chrono-picker.css'),
            Font::make('vazirmatn', __DIR__.'/../resources/fonts/vazirmatn'),
        ], package: self::PACKAGE);

        // Once every provider has booted, so the base package's namespace exists.
        $this->app->booted(fn () => $this->addBaseTranslations());

        $this->registerDisplayMacros();
    }

    /** The base package has no Persian; lines the app published for it win over ours. */
    protected function addBaseTranslations(): void
    {
        $translator = $this->app->make('translator');

        $lines = array_replace_recursive(
            $translator->get('persian-chrono-picker::chrono-picker', [], 'fa'),
            $translator->getLoader()->load('fa', 'chrono-picker', 'devletes-chrono-picker'),
        );

        $translator->addLines(Arr::dot($lines, 'chrono-picker.'), 'fa', 'devletes-chrono-picker');
    }

    /** `persianDate()` on table columns and infolist entries. */
    protected function registerDisplayMacros(): void
    {
        $macro = function (
            string $format = 'j F Y',
            Calendar|string|Closure|null $calendar = null,
            Calendar|string $storedAs = Calendar::Gregorian,
            ?string $storedFormat = null,
            ?string $timezone = null,
            ?string $locale = null,
            ?bool $persianDigits = null,
        ): TextColumn|TextEntry {
            /** @var TextColumn|TextEntry $this */
            return $this->formatStateUsing(fn (mixed $state): ?string => StoredDate::display(
                $state, $format, $this->evaluate($calendar), $storedAs, $storedFormat, $timezone, $locale, $persianDigits,
            ))->extraAttributes(['class' => 'fi-persian-date'], merge: true);
        };

        TextColumn::macro('persianDate', $macro);
        TextEntry::macro('persianDate', $macro);
    }
}
