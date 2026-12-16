<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChallengeLanguage extends Model
{
    public const PLACEHOLDER = '{{USER_CODE}}';

    public const IMPORTS_PLACEHOLDER = '{{USER_IMPORTS}}';

    protected $fillable = ['challenge_id', 'language', 'starter_code', 'driver_code'];

    /** The program that is actually run: the hidden driver with the user's code put in. */
    public function buildProgram(string $userCode): string
    {
        // Java: the driver's class Main must come first in the file (Piston runs java in source-launcher
        // mode, which starts the first class), so the user's import lines are moved to {{USER_IMPORTS}}.
        $imports = '';
        if (str_contains($this->driver_code, self::IMPORTS_PLACEHOLDER)) {
            $userCode = preg_replace_callback('/^[ \t]*import\s+(?:static\s+)?[\w.]+(?:\.\*)?\s*;[ \t]*(?:\r?\n|$)/m', function (array $match) use (&$imports) {
                $imports .= trim($match[0])."\n";

                return '';
            }, $userCode) ?? $userCode;
        }

        // str_replace is literal, so "$1" or backslashes in the user's code stay untouched.
        return str_replace([self::IMPORTS_PLACEHOLDER, self::PLACEHOLDER], [rtrim($imports), $userCode], $this->driver_code);
    }

    public function challenge(): BelongsTo
    {
        return $this->belongsTo(Challenge::class);
    }
}
