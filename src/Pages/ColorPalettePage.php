<?php

namespace Wdog\FilamentSaltyDogTheme\Pages;

use BackedEnum;
use Filament\Pages\Page;
use Filament\Actions\Action;
use Filament\Schemas\Schema;
use Filament\Facades\Filament;
use Filament\Support\Colors\Color;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\View;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Illuminate\Contracts\Support\Htmlable;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Contracts\Auth\Authenticatable;
use Wdog\FilamentSaltyDogTheme\FilamentSaltyDogTheme;
use Wdog\FilamentSaltyDogTheme\Models\UserThemePreference;

class ColorPalettePage extends Page
{
    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = 'tabler-palette';

    protected static ?string $slug = 'color-palette';

    protected const NEUTRAL_NAMES = ['slate', 'gray', 'zinc', 'neutral', 'stone'];

    /** @var array<string, string|null> */
    public ?array $data = [];

    /**
     * Get the page title displayed in the header.
     */
    public function getTitle(): string|Htmlable
    {
        return __('Color Palette');
    }

    /**
     * Initialize the page state from the user's saved preferences or defaults.
     */
    public function mount(): void
    {
        /** @var Authenticatable|null $user */
        $user       = Filament::auth()->user();
        $preference = $user
            ? UserThemePreference::where('user_id', $user->getAuthIdentifier())->first()
            : null;

        $defaults = FilamentSaltyDogTheme::get()->getDefaultColors();

        $this->data = [
            'palette'         => null,
            'primary_color'   => $preference?->primary_color ?? $defaults['primary'],
            'secondary_color' => $preference?->secondary_color ?? $defaults['secondary'],
            'info_color'      => $preference?->info_color ?? $defaults['info'],
            'success_color'   => $preference?->success_color ?? $defaults['success'],
            'warning_color'   => $preference?->warning_color ?? $defaults['warning'],
            'danger_color'    => $preference?->danger_color ?? $defaults['danger'],
            'gray_color'      => $preference?->gray_color ?? $defaults['gray'] ?? 'slate',
        ];
    }

    /**
     * Define the page content schema with preset selector and color sections.
     */
    public function content(Schema $schema): Schema
    {
        $chromaticOptions = $this->getChromaticColors();
        $neutralOptions   = static::NEUTRAL_NAMES;

        return $schema
            ->statePath('data')
            ->components([
                Select::make('palette')
                    ->label(__('Preset'))
                    ->placeholder(__('Choose a preset...'))
                    ->options(
                        collect(config('filament-palette.palette'))
                            ->keys()
                            ->mapWithKeys(fn ($key) => [$key => ucwords(str_replace('_', ' ', $key))])
                            ->all()
                    )
                    ->native(false)
                    ->reactive()
                    ->afterStateUpdated(
                        function (Set $set, $state): void {
                            if ( ! $state) {
                                return;
                            }

                            $color = config('filament-palette.palette')[$state];

                            $set('primary_color', $color['primary']);
                            $set('secondary_color', $color['secondary']);
                            $set('info_color', $color['info']);
                            $set('success_color', $color['success']);
                            $set('warning_color', $color['warning']);
                            $set('danger_color', $color['danger']);
                            $set('gray_color', $color['gray']);
                        }
                    ),

                Section::make(__('Accent'))
                    ->icon('tabler-brush')
                    ->compact()
                    ->schema([
                        Grid::make(['sm' => 2,  'xl' => 4])->schema([
                            ...$this->makeColorRow('primary_color', 'Primary', $chromaticOptions),
                            ...$this->makeColorRow('secondary_color', 'Secondary', $chromaticOptions),
                        ]),
                    ]),

                Section::make(__('Status'))
                    ->icon('tabler-info-circle')
                    ->compact()
                    ->schema([
                        Grid::make(['sm' => 2,  'xl' => 4])->schema([
                            ...$this->makeColorRow('info_color', 'Info', $chromaticOptions),
                            ...$this->makeColorRow('success_color', 'Success', $chromaticOptions),
                            ...$this->makeColorRow('warning_color', 'Warning', $chromaticOptions),
                            ...$this->makeColorRow('danger_color', 'Danger', $chromaticOptions),
                        ]),
                    ]),

                Section::make(__('Neutral'))
                    ->icon('tabler-circle-half-2')
                    ->compact()
                    ->schema([
                        Grid::make(['sm' => 2,  'xl' => 4])->schema([
                            ...$this->makeColorRow('gray_color', 'Gray', $neutralOptions),
                        ]),
                    ]),
            ]);
    }

    /**
     * Persist the selected colors to the database and redirect back.
     */
    public function save(): void
    {
        /** @var Authenticatable $user */
        $user = Filament::auth()->user();

        $colorData = $this->data;
        unset($colorData['palette']);

        UserThemePreference::updateOrCreate(
            ['user_id' => $user->getAuthIdentifier()],
            $colorData,
        );

        Notification::make()
            ->title(__('Colors saved'))
            ->success()
            ->send();

        $this->redirect(request()->header('Referer', '/'));
    }

    /**
     * Register the Save button in the page header.
     *
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('save')
                ->label(__('Save'))
                ->icon('tabler-device-floppy')
                ->action('save'),
        ];
    }

    /**
     * Get all non-neutral color names from Filament's Color class.
     *
     * @return array<int, string>
     */
    protected function getChromaticColors(): array
    {
        return array_values(array_diff(array_keys(Color::all()), static::NEUTRAL_NAMES));
    }

    /**
     * Build HTML-rendered Select options with a mini palette strip for each color.
     *
     * @param  array<int, string>  $colorNames
     * @return array<string, string>
     */
    protected function buildColorOptions(array $colorNames): array
    {
        $options   = [];
        $allColors = Color::all();

        foreach ($colorNames as $name) {
            if ( ! isset($allColors[$name])) {
                continue;
            }

            $shades = $allColors[$name];
            $html   = '<div class="sd-color-option">';
            $html .= '<div class="sd-color-strip">';
            $html .= '<div class="sd-color-chip" style="background-color:' . $shades[500] . '"></div>';
            $html .= '</div>';
            $html .= '<span class="sd-color-label">' . ucfirst($name) . '</span>';
            $html .= '</div>';

            $options[$name] = $html;
        }

        return $options;
    }

    /**
     * Create a Select component with HTML color strip options.
     *
     * @param  array<int, string>  $colorNames
     */
    protected function makeColorSelect(string $field, string $label, array $colorNames): Select
    {
        return Select::make($field)
            ->label(__($label))
            ->options($this->buildColorOptions($colorNames))
            ->allowHtml()
            ->live()
            ->native(false);
    }

    /**
     * Build a color Select + palette preview pair for use inside a Grid.
     *
     * @param  array<int, string>  $colorNames
     * @return array<\Filament\Schemas\Components\Component>
     */
    protected function makeColorRow(string $field, string $label, array $colorNames): array
    {
        return [
            $this->makeColorSelect($field, $label, $colorNames),
            View::make('filament-saltydog-theme::palette-preview')
                ->columnSpan(1)
                ->viewData(fn (Get $get) => [
                    'color' => $get($field),
                ]),
        ];
    }
}
