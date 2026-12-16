<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Submission extends Model
{
    public const STATUSES = ['pending', 'accepted', 'wrong_answer', 'runtime_error', 'compile_error', 'time_limit', 'review'];

    protected $fillable = [
        'participant_id',
        'version',
        'language',
        'code',
        'status',
        'passed_tests',
        'total_tests',
        'runtime_ms',
        'memory_kb',
        'details',
        'notes',
        'submitted_at',
    ];

    protected $casts = [
        'submitted_at' => 'datetime',
        'details' => 'array',
        'passed_tests' => 'integer',
        'total_tests' => 'integer',
        'runtime_ms' => 'integer',
        'memory_kb' => 'integer',
    ];

    public function participant(): BelongsTo
    {
        return $this->belongsTo(ChallengeParticipant::class, 'participant_id');
    }
}
