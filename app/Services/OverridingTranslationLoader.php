<?php

namespace App\Services;

use App\Models\TranslationOverride;
use Illuminate\Contracts\Translation\Loader;
use Illuminate\Database\QueryException;

/** Lays the texts edited in the admin panel over the lang/ui.php files. */
class OverridingTranslationLoader implements Loader
{
    public function __construct(private readonly Loader $files) {}

    public function load($locale, $group, $namespace = null)
    {
        $lines = $this->files->load($locale, $group, $namespace);

        if ($group !== 'ui' || ($namespace !== null && $namespace !== '*')) {
            return $lines;
        }

        try {
            return array_merge($lines, TranslationOverride::where('locale', $locale)->pluck('value', 'key')->all());
        } catch (QueryException $exception) {
            // The site must still render before the migration has run.
            report($exception);

            return $lines;
        }
    }

    public function addNamespace($namespace, $hint)
    {
        $this->files->addNamespace($namespace, $hint);
    }

    public function addJsonPath($path)
    {
        $this->files->addJsonPath($path);
    }

    public function namespaces()
    {
        return $this->files->namespaces();
    }
}
