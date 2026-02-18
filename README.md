# filament-saltydog-theme

A Filament v5 plugin that applies the **SaltyDog visual theme** and adds a **per-user color palette selector** to your admin panel.

[![PHP 8.2+](https://img.shields.io/badge/PHP-8.2%2B-blue)](https://www.php.net)
[![Filament v5](https://img.shields.io/badge/Filament-v5-orange)](https://filamentphp.com)
[![License: MIT](https://img.shields.io/badge/License-MIT-green)](LICENSE)

---

## What It Does

The plugin has two concerns:

**1. Visual Theme**
CSS overrides that re-skin the Filament admin panel with a clean, Material Design-inspired look:
- Solid primary-color active states on sidebar and topbar nav items
- Rounded panel corners (`rounded-ss-4xl` top-left)
- White / dark-gray card backgrounds with no default box shadows
- Sticky layout with a clean main content area

**2. Color Palette Selector**
A Filament page (accessible from the user menu) where each authenticated user can independently customize the panel's six color roles: `primary`, `info`, `success`, `warning`, `danger`, and `gray`. Choices are persisted per user in the database and applied at runtime on every request.

Five Material Design-inspired presets are built in as quick-apply shortcuts.

---

## How It Works

```mermaid
flowchart TD
    Panel([Filament Panel])

    Panel --> REG & BOOT

    subgraph REG [register — panel boot]
        R1[Load theme CSS via Vite]
        R2[Apply default color palette]
        R3[Register ColorPalettePage]
        R4[Add user menu item]
    end

    subgraph BOOT [boot — every HTTP request]
        direction TB
        B1{user authenticated?}
        B2[(Cache — 1 h TTL)]
        B3[(user_theme_preferences)]
        B4[resolve color names\nto shade arrays]
        B5([colors merged into panel])

        B1 -->|no| B5
        B1 -->|yes| B2
        B2 -->|hit| B5
        B2 -->|miss| B3
        B3 -->|no row| B5
        B3 -->|row found| B4
        B4 --> B2
        B4 --> B5
    end

    subgraph UX [ColorPalettePage — user action]
        U1["/color-palette"]
        U2[choose preset or\nfine-tune each role]
        U3[Save]
        U4[(DB upsert)]
        U5[bust cache]
        U6([next page load:\nnew colors active])

        U1 --> U2 --> U3 --> U4 --> U5 --> U6
    end

    R3 -.->|navigates to| U1
    B5 -.->|active colors| Panel
```

---

## Requirements

| Dependency | Version |
|---|---|
| PHP | ^8.2 |
| Laravel | ^12.0 |
| Filament | ^5.0 |
| Tailwind CSS | ^4.0 |
| spatie/laravel-package-tools | ^1.0 |

---

## Installation

### 1. Require the package

```bash
composer require wdog/filament-saltydog-theme
```

### 2. Run migrations

```bash
php artisan migrate
```

### 3. Register the plugin

Add `FilamentSaltyDogTheme::make()` to your panel provider:

```php
use Wdog\FilamentSaltyDogTheme\FilamentSaltyDogTheme;

public function panel(Panel $panel): Panel
{
    return $panel
        ->plugin(FilamentSaltyDogTheme::make());
}
```

### 4. Add the theme to Vite

This plugin ships a Tailwind CSS v4 theme that must be compiled by your application's build process. Add the entry to `vite.config.js`:

```js
laravel({
    input: [
        'resources/css/app.css',
        'resources/js/app.js',
        'vendor/wdog/filament-saltydog-theme/resources/css/theme.css', // add this
    ],
})
```

### 5. Build assets

For production:

```bash
npm run build
```

For local development with HMR:

```bash
npm run dev
```

---

## Configuration

### Publish the config file

```bash
php artisan vendor:publish --tag=filament-saltydog-theme-config
```

This publishes `config/filament-palette.php`.

### Environment variable

Set the default active palette via `.env`:

```dotenv
FILAMENT_PALETTE_DEFAULT=material_ocean
```

### Built-in presets

| Key | Primary | Info | Success | Warning | Danger | Gray |
|---|---|---|---|---|---|---|
| `material_ocean` *(default)* | indigo | cyan | emerald | amber | red | slate |
| `material_forest` | teal | sky | green | yellow | rose | gray |
| `material_royal` | violet | blue | emerald | orange | red | zinc |
| `material_sunset` | orange | sky | lime | yellow | rose | stone |
| `material_blossom` | pink | indigo | teal | amber | red | neutral |

### Override default colors in code

Use `->defaultColors()` on the plugin to hard-code defaults without touching the config file. This bypasses the env var and config-based palette lookup entirely:

```php
FilamentSaltyDogTheme::make()
    ->defaultColors([
        'primary' => 'violet',
        'info'    => 'blue',
        'success' => 'emerald',
        'warning' => 'orange',
        'danger'  => 'red',
        'gray'    => 'zinc',
    ])
```

Color values must be valid Tailwind CSS named colors (e.g. `indigo`, `rose`, `teal`).

---

## Usage

Once installed, every user with access to the panel will see a **Color Palette** entry in their user menu (top-right avatar dropdown). Clicking it opens a dedicated page at `/your-panel/color-palette`.

On that page:
- **Preset selector** — choose one of the five built-in palettes to set all six colors at once
- **Individual selectors** — fine-tune each color role independently; each select shows a color chip and an expandable swatch strip with all shades
- **Save** — persists the selection to the `user_theme_preferences` table; colors take effect on the next page load

Each user's preferences are independent. The panel-wide default (from config or `->defaultColors()`) is used for users who have not saved a preference.

---

## Package Structure

```
filament-saltydog-theme/
├── composer.json
├── config/
│   └── filament-palette.php          # Color palette presets + default key
├── database/
│   └── migrations/
│       └── create_user_theme_preferences_table.php
├── resources/
│   ├── css/
│   │   ├── theme.css                 # CSS entry point — imports all partials
│   │   ├── _plugin.css              # Color palette selector UI styles
│   │   └── panel/
│   │       ├── _layout.css          # Main content area layout overrides
│   │       ├── _sections.css        # Card / section styling
│   │       ├── _sidebar.css         # Sidebar nav active/hover states
│   │       └── _topbar.css          # Topbar nav active/hover states
│   └── views/
│       └── palette-preview.blade.php  # Inline swatch strip rendered per color select
└── src/
    ├── FilamentSaltyDogTheme.php          # Plugin class (implements Plugin)
    ├── FilamentSaltyDogThemeServiceProvider.php  # Spatie PackageServiceProvider
    ├── Models/
    │   └── UserThemePreference.php        # Eloquent model for per-user color prefs
    └── Pages/
        └── ColorPalettePage.php           # Filament page: color picker form + save
```

### Key classes

| Class | Responsibility |
|---|---|
| `FilamentSaltyDogTheme` | Plugin entry point — registers theme CSS, default colors, the palette page, and the user menu item; hooks into `FilamentColor::register()` to apply per-user colors at runtime |
| `FilamentSaltyDogThemeServiceProvider` | Spatie-based service provider — registers migrations, config, and views |
| `ColorPalettePage` | Filament page with preset + per-role color form; persists via `UserThemePreference::updateOrCreate()` |
| `UserThemePreference` | Eloquent model storing one row per user with nullable color columns |

---

## License

MIT © wdog
