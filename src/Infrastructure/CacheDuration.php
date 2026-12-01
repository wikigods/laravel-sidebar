<?php

namespace Wikigods\Sidebar\Infrastructure;

use Illuminate\Contracts\Config\Repository as Config;

class CacheDuration
{
    /**
     * Convert the configured duration (minutes) into a cache TTL (seconds).
     *
     * Laravel cache stores expect seconds since 5.8, while `sidebar.cache.duration`
     * and `sidebar:install` speak in minutes. A null duration caches forever.
     */
    public static function seconds(Config $config): ?int
    {
        $minutes = $config->get('sidebar.cache.duration');

        if ($minutes === null) {
            return null;
        }

        return max(1, (int) $minutes) * 60;
    }
}
