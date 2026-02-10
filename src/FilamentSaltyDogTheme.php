<?php

namespace Wdog\FilamentSaltyDogTheme;

use Filament\Panel;
use Filament\Actions\Action;
use Filament\Contracts\Plugin;
use Filament\Facades\Filament;
use Filament\Support\Colors\Color;
use Illuminate\Support\Facades\Log;
use Filament\Support\Facades\FilamentColor;
use Illuminate\Contracts\Auth\Authenticatable;
use Wdog\FilamentSaltyDogTheme\Pages\ColorPalettePage;
use Wdog\FilamentSaltyDogTheme\Models\UserThemePreference;

class FilamentSaltyDogTheme implements Plugin
{
    protected const COLOR_FIELDS = [
        'primary_color',
        'secondary_color',
        'info_color',
        'success_color',
        'warning_color',
        'danger_color',
        'gray_color',
    ];

    /** @var array<string, string> */
    protected array $defaultColors = [];

    public static function make(): static
    {
        return app(static::class);
    }

    public static function get(): static
    {
        /** @var static $plugin */
        $plugin = filament(app(static::class)->getId());

        return $plugin;
    }

    public function getId(): string
    {
        return 'filament-saltydog-theme';
    }

    /**
     * @param  array<string, string>  $colors
     */
    public function defaultColors(array $colors): static
    {
        $this->defaultColors = array_merge($this->defaultColors, $colors);

        return $this;
    }

    public function register(Panel $panel): void
    {
        Log::debug('REGISTER CSS');
        $panel->viteTheme('packages/wdog/filament-saltydog-theme/resources/css/theme.css');

        $resolved = [];
        foreach ($this->getDefaultColors() as $name => $color) {
            $resolved[$name] = $this->resolveColorPalette($color);
        }
        $panel->colors($resolved);

        $panel->pages([
            ColorPalettePage::class,
        ]);

        $panel->userMenuItems([
            Action::make('colorPalette')
                ->label(__('Color Palette'))
                ->icon('tabler-palette')
                ->url(fn () => ColorPalettePage::getUrl()),
        ]);
    }

    public function boot(Panel $panel): void
    {
        FilamentColor::register(fn (): array => $this->resolveUserColors());
    }

    /**
     * @return array<string, string>
     */
    public function getDefaultColors(): array
    {
        if ($this->defaultColors !== []) {
            return $this->defaultColors;
        }

        $defaultKey = config('filament-palette.default', 'emerald_theme');
        $palettes   = config('filament-palette.palette', []);

        return $palettes[$defaultKey] ?? reset($palettes) ?: [
            'primary'   => 'blue',
            'secondary' => 'sky',
            'info'      => 'cyan',
            'success'   => 'green',
            'warning'   => 'amber',
            'danger'    => 'red',
            'gray'      => 'slate',
        ];
    }

    /**
     * @return array<string, array<int, string>>
     */
    protected function resolveUserColors(): array
    {
        /** @var Authenticatable|null $user */
        $user = Filament::auth()->user();

        if ( ! $user) {
            return [];
        }

        $preference = UserThemePreference::where('user_id', $user->getAuthIdentifier())->first();

        if ( ! $preference) {
            return [];
        }

        $colors = [];

        foreach (static::COLOR_FIELDS as $field) {
            $colorName = str_replace('_color', '', $field);
            $value     = $preference->{$field};

            if ($value) {
                $colors[$colorName] = $this->resolveColorPalette($value);
            }
        }

        return $colors;
    }

    /**
     * @return array<int, string>
     */
    protected function resolveColorPalette(string $name): array
    {
        return Color::all()[$name] ?? Color::generatePalette($name);
    }
}
