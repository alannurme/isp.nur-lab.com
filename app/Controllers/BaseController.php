<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * BaseController provides a convenient place for loading components
 * and performing functions that are needed by all your controllers.
 *
 * Extend this class in any new controllers:
 * ```
 *     class Home extends BaseController
 * ```
 *
 * For security, be sure to declare any new methods as protected or private.
 */
abstract class BaseController extends Controller
{
    /**
     * Be sure to declare properties for any property fetch you initialized.
     * The creation of dynamic property is deprecated in PHP 8.2.
     */

    // protected $session;

    /**
     * @return void
     */
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        // Load here all helpers you want to be available in your controllers that extend BaseController.
        // Caution: Do not put the this below the parent::initController() call below.
        $this->helpers = ['custom'];

        // Caution: Do not edit this line.
        parent::initController($request, $response, $logger);

        // Preload any models, libraries, etc, here.
        // $this->session = service('session');

        // Enforce application & company timezone
        $tz = session()->get('timezone') ?? $_SESSION['timezone'] ?? null;
        if (!$tz) {
            $company_id = session()->get('company_id') ?? $_SESSION['company_id'] ?? null;
            if ($company_id) {
                try {
                    $db = \Config\Database::connect();
                    $comp = $db->query("SELECT timezone FROM companies WHERE id = ?", [$company_id])->getRowArray();
                    if (!empty($comp['timezone'])) {
                        $tz = $comp['timezone'];
                        session()->set('timezone', $tz);
                        $_SESSION['timezone'] = $tz;
                    }
                } catch (\Throwable $e) {}
            }
        }
        $tz = $tz ?: (config('App')->appTimezone ?? 'Asia/Dhaka');
        @date_default_timezone_set($tz);

        $subHelperFile = defined('ROOTPATH') ? ROOTPATH . 'includes/subscription_helper.php' : __DIR__ . '/../../includes/subscription_helper.php';
        if (!class_exists('SubscriptionHelper') && file_exists($subHelperFile)) {
            require_once $subHelperFile;
        }
        if (class_exists('SubscriptionHelper')) {
            \SubscriptionHelper::enforceSubscriptionGuard();
        }

        // Auto-run lightweight schema & deployment cleanup check on any controller load
        $schemaFile = defined('ROOTPATH') ? ROOTPATH . 'includes/schema.php' : __DIR__ . '/../../includes/schema.php';
        if (!function_exists('initializeSchema') && file_exists($schemaFile)) {
            require_once $schemaFile;
        }
        if (function_exists('initializeSchema')) {
            try {
                initializeSchema(true);
            } catch (\Throwable $e) {}
        }
    }
}
