<?php

namespace Wdog\FilamentSaltyDogTheme;

use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class FilamentSaltyDogThemeServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('filament-saltydog-theme')
            ->hasMigration('create_user_theme_preferences_table')
            ->hasConfigFile('filament-palette')
            ->hasViews()
            ->runsMigrations();
    }
}
