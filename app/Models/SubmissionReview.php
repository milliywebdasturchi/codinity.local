<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubmissionReview extends Model
{
    protected $fillable = [
        'submission_id',
        'reviewer_id',
        'decision',
        'overall_score',
        'criteria_scores',
        'feedback',
        'strengths',
        'improvements',
        'recommendations',
        'reviewed_at',
    ];

    protected $casts = [
        'criteria_scores' => 'array',
        'reviewed_at' => 'datetime',
    ];

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }
}
