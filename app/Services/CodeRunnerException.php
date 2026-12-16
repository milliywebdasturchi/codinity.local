<?php

namespace App\Services;

use RuntimeException;

/** The code runner is unreachable, rejected the request, or answered with something unusable. */
class CodeRunnerException extends RuntimeException {}
