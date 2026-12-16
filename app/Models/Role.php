<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Role extends Model
{
    protected $fillable = ['slug', 'name'];

    protected $casts = ['permissions' => 'array'];

    public function effectivePermissions(): array
    {
        return $this->permissions ?? config('codinity.role_permissions.'.$this->slug, []);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }
}
