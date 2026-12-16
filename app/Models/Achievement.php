<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Achievement extends Model
{
    protected $fillable = ['slug', 'name_uz', 'name_ru', 'description_uz', 'description_ru', 'metric', 'threshold'];

    public function localizedName(): string
    {
        return app()->getLocale() === 'ru' ? $this->name_ru : $this->name_uz;
    }

    public function localizedDescription(): string
    {
        return app()->getLocale() === 'ru' ? $this->description_ru : $this->description_uz;
    }
}
