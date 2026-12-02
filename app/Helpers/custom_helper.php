<?php

if (!function_exists('formatDuration')) {
    /**
     * Formats duration values into human readable strings.
     *
     * @param int|float|null $val
     * @param string|null    $unit
     * @param int|float|null $days
     * @return string
     */
    function formatDuration($val, $unit, $days)
    {
        if ($unit && $val) {
            return $val . " " . ucfirst($unit) . ($val > 1 ? 's' : '');
        }
        $days = (int) $days;
        if ($days > 0 && $days % 365 == 0) {
            return ($days / 365) . " Year" . (($days / 365) > 1 ? 's' : '');
        } elseif ($days > 0 && $days % 30 == 0) {
            return ($days / 30) . " Month" . (($days / 30) > 1 ? 's' : '');
        } else {
            return $days . " Day" . ($days > 1 ? 's' : '');
        }
    }
}

if (!function_exists('ntp_time')) {
    /**
     * Get current time adjusted with stored ntp_offset.
     *
     * @return int
     */
    function ntp_time() {
        static $ntp_offset = null;
        if ($ntp_offset === null) {
            try {
                if (function_exists('cache')) {
                    $cached = cache('system_ntp_offset');
                    if ($cached !== null) {
                        $ntp_offset = (int)$cached;
                        return time() + $ntp_offset;
                    }
                }
                $db = \Config\Database::connect();
                $row = $db->table('settings')->where('setting_key', 'ntp_offset')->get()->getRowArray();
                $ntp_offset = $row ? (int)$row['setting_value'] : 0;
                if (function_exists('cache')) {
                    cache()->save('system_ntp_offset', $ntp_offset, 300);
                }
            } catch (\Throwable $e) {
                $ntp_offset = 0;
            }
        }
        return time() + $ntp_offset;
    }
}

if (!function_exists('ntp_date')) {
    /**
     * Format a date string using NTP time.
     *
     * @param string $format
     * @param int|null $timestamp
     * @return string
     */
    function ntp_date($format, $timestamp = null) {
        if ($timestamp === null) {
            $timestamp = ntp_time();
        }
        return date($format, $timestamp);
    }
}

if (!function_exists('clear_landing_cache')) {
    /**
     * Wipes the CodeIgniter page cache files for the public landing page
     * and any custom homepage data caches. Called from admin controllers
     * whenever settings or CMS content that affects the homepage is saved,
     * so updates show up immediately instead of waiting for the cache to
     * expire on its own.
     */
    function clear_landing_cache(): void
    {
        $writableCache = defined('WRITEPATH') ? WRITEPATH . 'cache' : null;

        if (is_string($writableCache) && is_dir($writableCache)) {
            $patterns = [
                'homepage_rendered_html_*',
                'homepage_data_cache_*',
            ];

            foreach ($patterns as $pattern) {
                $matches = glob($writableCache . DIRECTORY_SEPARATOR . $pattern) ?: [];
                foreach ($matches as $file) {
                    if (is_file($file)) {
                        @unlink($file);
                    }
                }
            }

            $ciCacheDir = $writableCache . DIRECTORY_SEPARATOR . 'cache';
            if (is_dir($ciCacheDir)) {
                $files = glob($ciCacheDir . DIRECTORY_SEPARATOR . '*') ?: [];
                foreach ($files as $file) {
                    if (is_file($file) && basename($file) !== 'index.html') {
                        @unlink($file);
                    }
                }
            }
        }

        try {
            $cache = \Config\Services::cache();
            if (method_exists($cache, 'clean')) {
                $cache->clean();
            }
        } catch (\Throwable $e) {
            log_message('error', 'clear_landing_cache() failed: ' . $e->getMessage());
        }
    }
}
