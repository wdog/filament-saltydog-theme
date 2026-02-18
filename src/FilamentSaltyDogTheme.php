<?php

namespace Wdog\FilamentSaltyDogTheme;

use Filament\Panel;
use Filament\Actions\Action;
use Filament\Contracts\Plugin;
use Filament\Facades\Filament;
use Filament\Support\Colors\Color;
use Filament\Support\Facades\FilamentColor;
use Illuminate\Contracts\Auth\Authenticatable;
use Wdog\FilamentSaltyDogTheme\Pages\ColorPalettePage;
use Wdog\FilamentSaltyDogTheme\Models\UserThemePreference;

class FilamentSaltyDogTheme implements Plugin
{
    /**
     * Hard-coded color overrides set via {@see defaultColors()}.
     *
     * When non-empty, these values take precedence over the config-based palette
     * and the environment variable, bypassing all automatic resolution logic.
     *
     * @var array<string, string> Keyed by Filament color role (e.g. 'primary', 'danger').
     */
    protected array $defaultColors = [];

    /**
     * Resolve a fresh plugin instance from the service container.
     *
     * Follows the standard Filament plugin factory pattern. Use this method
     * when registering the plugin in a panel provider via `->plugin()`.
     */
    public static function make(): static
    {
        return app(static::class);
    }

    /**
     * Retrieve the already-registered plugin instance from the active panel.
     *
     * Useful for accessing plugin state (e.g. default colors, cache keys) from
     * inside Filament pages or other panel components after boot has completed.
     */
    public static function get(): static
    {
        /** @var static $plugin */
        $plugin = filament(app(static::class)->getId());

        return $plugin;
    }

    /**
     * Return the unique plugin identifier used by Filament internally.
     */
    public function getId(): string
    {
        return 'filament-saltydog-theme';
    }

    /**
     * Hard-code default panel colors, bypassing config and env resolution.
     *
     * Accepts a map of Filament color roles to Tailwind color names. When at
     * least one entry is provided, {@see getDefaultColors()} returns this array
     * directly and skips the config-based palette lookup entirely. Multiple
     * calls are merged, with later calls overwriting matching keys.
     *
     * @param  array<string, string>  $colors  Role-to-color-name map, e.g. ['primary' => 'violet'].
     */
    public function defaultColors(array $colors): static
    {
        $this->defaultColors = array_merge($this->defaultColors, $colors);

        return $this;
    }

    /**
     * Register plugin assets, colors, pages, and user-menu entry on the panel.
     *
     * Executed once during panel registration (before boot). Attaches the Vite
     * theme stylesheet, resolves and applies the default color palette to the
     * panel, registers {@see ColorPalettePage}, and adds a "Color Palette"
     * shortcut to the authenticated user's dropdown menu.
     *
     * @param  Panel  $panel  The Filament panel being configured.
     */
    public function register(Panel $panel): void
    {
        $panel->viteTheme('vendor/wdog/filament-saltydog-theme/resources/css/theme.css');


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
                ->url(fn() => ColorPalettePage::getUrl()),
        ]);
    }

    /**
     * Hook into FilamentColor to apply per-user color overrides at runtime.
     *
     * Executed on every request after registration. Registers a deferred
     * resolver with {@see FilamentColor} that fetches the authenticated user's
     * saved preferences (with a one-hour cache) and merges them into the active
     * panel color map, overriding the panel-wide defaults for that session.
     *
     * @param  Panel  $panel  The booted Filament panel.
     */
    public function boot(Panel $panel): void
    {
        FilamentColor::register(fn(): array => $this->resolveUserColors());
    }

    /**
     * Return the active default color map for the panel.
     *
     * Resolution priority (first match wins):
     * 1. Colors set programmatically via {@see defaultColors()}.
     * 2. The palette keyed by `filament-palette.default` in config.
     * 3. The first palette defined in `filament-palette.palette`.
     * 4. A hard-coded Material Ocean fallback.
     *
     * @return array<string, string>  Role-to-color-name map, e.g. ['primary' => 'indigo'].
     */
    public function getDefaultColors(): array
    {
        if ($this->defaultColors !== []) {
            return $this->defaultColors;
        }

        $defaultKey = config('filament-palette.default', 'emerald_theme');
        $palettes   = config('filament-palette.palette', []);

        return $palettes[$defaultKey] ?? reset($palettes) ?: [
            'primary' => 'blue',
            'info'    => 'cyan',
            'success' => 'green',
            'warning' => 'amber',
            'danger'  => 'red',
            'gray'    => 'slate',
        ];
    }

    /**
     * Build the cache key used to store a user's resolved color preferences.
     *
     * Kept public and static so that {@see ColorPalettePage} can bust the cache
     * immediately after saving new preferences, without coupling to plugin internals.
     *
     * @param  int|string  $userId  The authenticated user's primary key.
     */
    public static function cacheKey(int|string $userId): string
    {
        return "filament_saltydog_theme_colors_{$userId}";
    }

    /**
     * Load and resolve the current user's saved color preferences from cache.
     *
     * Fetches the {@see UserThemePreference} record for the authenticated user,
     * caching the result for one hour under {@see cacheKey()}. Each non-null
     * color field is converted from a Tailwind color name to a full Filament
     * shade palette via {@see resolveColorPalette()}. Returns an empty array
     * when the user is unauthenticated or has no saved preferences, leaving
     * the panel-wide defaults in effect.
     *
     * @return array<string, array<int, string>>  Role-to-shade-palette map, e.g. ['primary' => [50 => '#...', ...]].
     */
    protected function resolveUserColors(): array
    {
        /** @var Authenticatable|null $user */
        $user = Filament::auth()->user();

        if (! $user) {
            return [];
        }

        $userId = $user->getAuthIdentifier();

        /** @var array<string, array<int, string>> */
        return cache()->remember(
            static::cacheKey($userId),
            now()->addHour(),
            function () use ($userId): array {
                $preference = UserThemePreference::where('user_id', $userId)->first();

                if (! $preference) {
                    return [];
                }

                $colors = [];

                foreach (UserThemePreference::colorFields() as $field) {
                    $colorName = str_replace('_color', '', $field);
                    $value     = $preference->{$field};

                    if ($value) {
                        $colors[$colorName] = $this->resolveColorPalette($value);
                    }
                }

                return $colors;
            }
        );
    }

    /**
     * Convert a Tailwind color name to a Filament shade-palette array.
     *
     * Looks up the name in Filament's built-in color registry first. If not
     * found (e.g. a custom or extended color), falls back to generating the
     * full 50–950 shade palette via {@see Color::generatePalette()}.
     *
     * @param  string  $name  A Tailwind color name, e.g. 'indigo', 'rose', 'teal'.
     * @return array<int, string>  Shade-to-value map, e.g. [50 => 'oklch(...)', 500 => 'oklch(...)'].
     */
    protected function resolveColorPalette(string $name): array
    {
        return Color::all()[$name] ?? Color::generatePalette($name);
    }
}
