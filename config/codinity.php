<?php

return [
    // Public address shown on the contact page, unless set in the admin panel.
    'contact_email' => env('CONTACT_EMAIL'),

    'permissions' => ['challenges.create', 'content.manage', 'challenges.moderate', 'forum.moderate'],

    /*
     * Languages offered in the code editor. Adding a language = one row here
     * plus a starter/driver template for each challenge (challenge_languages).
     *
     * key                - stored in challenge_languages.language and submissions.language
     * label              - shown to the user
     * judge0_language_id - Judge0 CE language id (GET /languages lists them for your instance)
     * mode               - editor syntax mode (CodeMirror/Monaco id)
     * extension          - file extension, informational
     * min_memory_kb      - optional: runtimes such as the JVM need more than a challenge's limit
     * piston             - Piston runtime: language (name or alias from GET /api/v2/runtimes), version
     *                      ('*' = newest installed) and optional file (name of the source file, default main.<extension>)
     *
     * Adding a language: 1) add a row here (both judge0_language_id and piston);
     * 2) install its Piston package (POST /api/v2/packages, see the Piston README on the server);
     * 3) add it to Database\Seeders\Support\ChallengeTemplates (starter + driver) and re-run the seeder;
     * 4) add the technology tag in AlgorithmicChallengeSeeder::languageTechnologyIds() if needed.
     */
    'languages' => [
        'javascript' => ['label' => 'JavaScript', 'judge0_language_id' => 63, 'piston' => ['language' => 'javascript', 'version' => '*'], 'mode' => 'javascript', 'extension' => 'js'],
        'python' => ['label' => 'Python', 'judge0_language_id' => 71, 'piston' => ['language' => 'python', 'version' => '*'], 'mode' => 'python', 'extension' => 'py'],
        'php' => ['label' => 'PHP', 'judge0_language_id' => 68, 'piston' => ['language' => 'php', 'version' => '*'], 'mode' => 'php', 'extension' => 'php'],
        'java' => ['label' => 'Java', 'judge0_language_id' => 62, 'piston' => ['language' => 'java', 'version' => '*', 'file' => 'Main.java'], 'mode' => 'text/x-java', 'extension' => 'java', 'min_memory_kb' => 256000],
        'cpp' => ['label' => 'C++', 'judge0_language_id' => 54, 'piston' => ['language' => 'c++', 'version' => '*'], 'mode' => 'text/x-c++src', 'extension' => 'cpp'],
    ],

    // Which runner executes the code: judge0 | piston. The admin panel setting wins; .env is a fallback.
    'runner' => [
        'driver' => env('CODE_RUNNER_DRIVER', 'judge0'),
    ],

    // Piston (https://github.com/engineer-man/piston). Admin panel settings win over these .env values.
    'piston' => [
        'base_url' => env('PISTON_URL'),   // e.g. http://127.0.0.1:2000
        'token' => env('PISTON_TOKEN'),    // optional, sent as the Authorization header
        'compile_timeout_ms' => 15000,
        'compile_memory_bytes' => 1073741824,
        'run_time_bonus_ms' => 1000,       // wall-clock allowance on top of a challenge's limit (process startup)
    ],

    // Code runner (Judge0). The admin panel setting wins; these .env values are only a fallback.
    'judge' => [
        'base_url' => env('JUDGE0_URL'),
        'api_key' => env('JUDGE0_API_KEY'),
        'auth_mode' => env('JUDGE0_AUTH_MODE', 'none'), // none | rapidapi | token
        'rapidapi_host' => env('JUDGE0_RAPIDAPI_HOST'),
        'http_timeout' => 30,   // seconds per request to the runner
        'code_max_chars' => 65536,
        'output_max_chars' => 4000, // stdout/stderr kept in a submission's details
    ],

    // XP per earned action.
    'xp' => [
        'challenge' => 20, // accepted challenge
        'project' => 50,   // recognised as an active project member
        'answer' => 5,     // answered someone else's topic (once per topic)
        'helpful' => 10,   // answer marked as the most helpful one
        'daily' => 1,      // first signed-in visit of the day
    ],

    // The daily XP resets at midnight in this timezone.
    'xp_timezone' => 'Asia/Tashkent',

    // Developer level => minimum XP, in ascending order. Add new levels here and in lang/*/ui.php (level_*).
    'xp_levels' => [
        'beginner' => 0,
        'junior' => 250,
        'middle' => 500,
        'senior' => 1000,
        'expert' => 2000,
    ],

    // This much XP unlocks opening forum topics (levels grant nothing else).
    'forum_topic_min_xp' => 2000,

    // Used while a role has not been edited. Administrators always have everything.
    'role_permissions' => [
        'expert' => ['challenges.create', 'content.manage'],
        'moderator' => ['challenges.moderate', 'forum.moderate'],
    ],
];
