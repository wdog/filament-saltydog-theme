@php
    use Filament\Support\Colors\Color;

    $allColors = Color::all();
    $palette = $allColors[$color] ?? [];
@endphp

@if (!empty($palette))
    <div class="sd-palette-wrap">
        <div class="sd-palette-strip">
            @foreach ($palette as $shade => $oklch)
                <div class="sd-palette-swatch group" style="background-color: {{ $oklch }}">
                    <span class="sd-palette-label">{{ $shade }}</span>
                </div>
            @endforeach
        </div>
    </div>
@endif
