<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChallengeCategory extends Model
{
    protected $fillable = ['slug', 'name_uz', 'name_ru', 'is_active'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function challenges(): HasMany
    {
        return $this->hasMany(Challenge::class, 'category_id');
    }

    public function localizedName(): string
    {
        return app()->getLocale() === 'ru' ? $this->name_ru : $this->name_uz;
    }
}
