<?php

namespace Wdog\FilamentSaltyDogTheme\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserThemePreference extends Model
{
    protected $fillable = [
        'user_id',
        'primary_color',
        'secondary_color',
        'info_color',
        'success_color',
        'warning_color',
        'danger_color',
        'gray_color',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(config('auth.providers.users.model'));
    }
}
