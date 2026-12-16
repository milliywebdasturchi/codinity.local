<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    public const FREE = 'free';

    protected $fillable = [
        'slug', 'name_uz', 'name_ru', 'features_uz', 'features_ru',
        'price', 'active_challenge_limit', 'grants_premium', 'is_active',
    ];

    protected $casts = [
        'price' => 'integer',
        'active_challenge_limit' => 'integer',
        'grants_premium' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function localizedName(): string
    {
        return app()->getLocale() === 'ru' ? $this->name_ru : $this->name_uz;
    }

    public function localizedFeatures(): array
    {
        $text = app()->getLocale() === 'ru' ? $this->features_ru : $this->features_uz;

        return array_values(array_filter(array_map('trim', preg_split('/\R/u', $text ?? '') ?: [])));
    }
}
