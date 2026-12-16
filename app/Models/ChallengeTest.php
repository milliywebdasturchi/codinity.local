<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChallengeTest extends Model
{
    protected $fillable = ['challenge_id', 'input', 'expected_output', 'is_sample', 'position'];

    protected $casts = [
        'is_sample' => 'boolean',
        'position' => 'integer',
    ];

    public function challenge(): BelongsTo
    {
        return $this->belongsTo(Challenge::class);
    }
}
