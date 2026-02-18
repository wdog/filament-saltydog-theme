<?php

namespace Wdog\FilamentSaltyDogTheme\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserThemePreference extends Model
{
    /**
     * @return array<int, string>
     */
    public static function colorFields(): array
    {
        return [
            'primary_color',
            'info_color',
            'success_color',
            'warning_color',
            'danger_color',
            'gray_color'
        ];
    }

    /**
     * @return array<int, string>
     */
    public function getFillable(): array
    {
        return ['user_id', ...static::colorFields()];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(config('auth.providers.users.model'));
    }
}
