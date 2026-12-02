<?php

/**
 * CSRF Protection Helper
 * Provides functions to generate and validate CSRF tokens
 */
class CSRF
{
    /**
     * Generate a CSRF token and store it in session
     * @return string The generated token
     */
    public static function generateToken()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Generate a random token
        $token = bin2hex(random_bytes(32));

        // Store in session
        $_SESSION['csrf_token'] = $token;
        $_SESSION['csrf_token_time'] = time();

        return $token;
    }

    /**
     * Get the current CSRF token, generate one if it doesn't exist
     * @return string The CSRF token
     */
    public static function getToken()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Check if token exists and is not expired (30 days)
        if (
            !isset($_SESSION['csrf_token']) ||
            !isset($_SESSION['csrf_token_time']) ||
            (time() - $_SESSION['csrf_token_time']) > 2592000
        ) {
            return self::generateToken();
        }

        return $_SESSION['csrf_token'];
    }

    /**
     * Validate a CSRF token
     * @param string $token The token to validate
     * @return bool True if valid, false otherwise
     */
    public static function validateToken($token)
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Check if token exists in session
        if (!isset($_SESSION['csrf_token'])) {
            return false;
        }

        // Check if token has expired (30 days)
        if (
            !isset($_SESSION['csrf_token_time']) ||
            (time() - $_SESSION['csrf_token_time']) > 2592000
        ) {
            return false;
        }

        // Validate token using timing-safe comparison
        return hash_equals($_SESSION['csrf_token'], $token);
    }

    /**
     * Generate a hidden input field with CSRF token
     * @return string HTML input field
     */
    public static function tokenField()
    {
        $token = self::getToken();
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token) . '">';
    }

    /**
     * Verify CSRF token from POST request
     * Terminates script execution if validation fails
     * @param string $errorMessage Optional custom error message
     */
    public static function verifyPost($errorMessage = 'Invalid CSRF token. Please refresh the page and try again.')
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return;
        }

        $token = $_POST['csrf_token'] ?? '';

        if (!self::validateToken($token)) {
            http_response_code(403);
            die($errorMessage);
        }
    }

    /**
     * Verify CSRF token and return boolean (doesn't die)
     * @return bool True if valid or not a POST request, false otherwise
     */
    public static function verify()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return true;
        }

        $token = $_POST['csrf_token'] ?? '';
        return self::validateToken($token);
    }
}
