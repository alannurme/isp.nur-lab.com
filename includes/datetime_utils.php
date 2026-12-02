<?php
/**
 * Utility functions for date and time calculations, specifically for voucher expiry.
 */

if (!function_exists('calculate_expiry')) {
    /**
     * Calculates the new expiry timestamp based on a current comment and validity period.
     * 
     * @param string $comment The current MikroTik comment (e.g., "vc-Dec/24/2024")
     * @param string $validity The validity string (e.g., "30d", "1d", "1h")
     * @return int The new expiry timestamp
     */
    function calculate_expiry($comment, $validity)
    {
        $now = time();
        $start_ts = $now;

        // Try to extract existing expiry date from comment (vc-MMM/DD/YYYY)
        if (preg_match('/vc-([A-Z][a-z]{2}\/\d{2}\/\d{4})/', $comment, $matches)) {
            $existing_date_str = $matches[1];
            // PHP strtotime can handle "Dec/24/2024" if we swap / for - or just use DateTime
            $existing_ts = strtotime(str_replace('/', '-', $existing_date_str));

            if ($existing_ts && $existing_ts > $now) {
                // If current expiry is in the future, extend from that
                $start_ts = $existing_ts;
            }
        }

        // Parse validity (e.g., 30d, 1d, 1h)
        $amount = (int) preg_replace('/[^0-9]/', '', $validity);
        $unit = strtolower(preg_replace('/[0-9]/', '', $validity));

        switch ($unit) {
            case 'd':
                $interval = $amount * 86400;
                break;
            case 'h':
                $interval = $amount * 3600;
                break;
            case 'm':
                $interval = $amount * 60;
                break;
            default:
                $interval = 0;
        }

        return $start_ts + $interval;
    }
}
