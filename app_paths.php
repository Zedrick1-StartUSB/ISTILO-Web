<?php
declare(strict_types=1);

/** Build an application URL that works from the domain root or a local subfolder. */
function app_url(string $path): string
{
    static $basePath = null;
    if ($basePath === null) {
        $scriptPath = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/'));
        $segments = explode('/', trim($scriptPath, '/'));
        $appDirectories = ['Login', 'admin', 'layout', 'production', 'quality_inspect', 'owner_features'];
        $baseSegments = [];

        foreach ($segments as $segment) {
            if (in_array($segment, $appDirectories, true)) {
                break;
            }
            $baseSegments[] = $segment;
        }

        $basePath = $baseSegments === [] ? '' : '/' . implode('/', $baseSegments);
    }

    return $basePath . '/' . ltrim($path, '/');
}
