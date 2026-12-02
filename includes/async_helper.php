<?php
/**
 * async_helper.php
 * Provides non-blocking background execution helper functions for PHP.
 */

if (!function_exists('finish_request_async')) {
    /**
     * Closes the HTTP connection to the client immediately, sending the response body,
     * allowing heavy operations to continue processing in the background without blocking page load.
     */
    function finish_request_async() {
        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
            return;
        }

        // Fallback for non-FastCGI environments (Apache mod_php / CLI)
        if (ob_get_level() > 0) {
            $content = ob_get_contents();
            ob_end_clean();
            header("Content-Length: " . strlen($content));
            header("Connection: close");
            echo $content;
            flush();
        }
    }
}

if (!function_exists('run_background_job')) {
    /**
     * Executes a background PHP script asynchronously without waiting for its output or blocking execution.
     */
    function run_background_job($script_path, array $args = []) {
        $php_binary = defined('PHP_BINARY') && PHP_BINARY ? PHP_BINARY : 'php';
        $arg_str = '';
        foreach ($args as $arg) {
            $arg_str .= ' ' . escapeshellarg($arg);
        }
        
        $cmd = escapeshellarg($php_binary) . ' ' . escapeshellarg($script_path) . $arg_str;

        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            pclose(popen("start /B " . $cmd . " > NUL 2>&1", "r"));
        } else {
            exec($cmd . " > /dev/null 2>&1 &");
        }
    }
}
