<?php

namespace AmidEsfahani\FilamentPersianChronoPicker\Concerns;

use AmidEsfahani\FilamentPersianChronoPicker\PersianChronoPickerServiceProvider;
use Composer\InstalledVersions;
use Devletes\ChronoPicker\ChronoPickerServiceProvider;
use Filament\Support\Facades\FilamentAsset;
use Illuminate\Support\Traits\Localizable;

trait LoadsPersianAssets
{
    use Localizable;

    /** Our script imports the base one with this same query, so updating either package busts both caches. */
    public function getAlpineComponentSrc(): string
    {
        $base = InstalledVersions::isInstalled(ChronoPickerServiceProvider::PACKAGE)
            ? InstalledVersions::getReference(ChronoPickerServiceProvider::PACKAGE)
            : null;

        return FilamentAsset::getAlpineComponentSrc(PersianChronoPickerServiceProvider::ASSET, PersianChronoPickerServiceProvider::PACKAGE)
            .'&base='.substr((string) $base, 0, 12);
    }
}
