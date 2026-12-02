<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();

        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        $uri = $request->getUri()->getPath();

        // Always allow revert_to_admin routes if user is reverting back to Super Admin
        if (strpos($uri, 'revert_to_admin') !== false || strpos($uri, 'revert-to-admin') !== false) {
            return;
        }

        // 1. Super Admin Authentication Check
        if ($arguments && in_array('superadmin', $arguments)) {
            if (!$session->get('admin_logged_in') && empty($_SESSION['admin_logged_in']) && empty($_SESSION['original_admin_id'])) {
                return redirect()->to('/login')->with('error', 'Please log in as Super Admin first.');
            }
            if (!empty($_SESSION['original_admin_id']) || !empty($_SESSION['admin_logged_in'])) {
                return;
            }
        }

        // 2. User Authentication Check (Company Admin, Reseller, Customer, Staff)
        if (!$session->get('user_logged_in') && empty($_SESSION['user_logged_in']) && !$session->get('admin_logged_in') && empty($_SESSION['admin_logged_in'])) {
            return redirect()->to('/login')->with('error', 'Please log in to access this page.');
        }

        // 3. Role Restriction Check if arguments passed
        if (!empty($arguments)) {
            $userRole = $session->get('role') ?? $_SESSION['role'] ?? $session->get('admin_role') ?? $_SESSION['admin_role'] ?? null;
            $actualRole = $session->get('actual_role') ?? $_SESSION['actual_role'] ?? $userRole;

            $hasAccess = false;
            if (!empty($_SESSION['original_admin_id'])) {
                $hasAccess = true;
            } else {
                foreach ($arguments as $role) {
                    if (strtolower($role) === strtolower((string)$userRole) || strtolower($role) === strtolower((string)$actualRole)) {
                        $hasAccess = true;
                        break;
                    }
                }
            }
            if (!$hasAccess) {
                return redirect()->to('/login')->with('error', 'Access denied. Unauthorized role.');
            }
        }

        // 4. Enforce Subscription Guard
        $subHelperFile = defined('ROOTPATH') ? ROOTPATH . 'includes/subscription_helper.php' : __DIR__ . '/../../includes/subscription_helper.php';
        if (!class_exists('SubscriptionHelper') && file_exists($subHelperFile)) {
            require_once $subHelperFile;
        }
        if (class_exists('SubscriptionHelper')) {
            \SubscriptionHelper::enforceSubscriptionGuard();
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Do nothing after
    }
}
