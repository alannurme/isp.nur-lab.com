<?php

namespace App\Controllers\Company\Hotspot;

use App\Controllers\BaseController;

class Profiles extends BaseController
{
    public function index()
    {
        $db = \Config\Database::connect();
        $session = session();
        $request = $this->request;

        $is_super_admin_viewing = $session->get('admin_logged_in') && $request->getGet('super_admin_view_company_id') !== null;

        if (!$is_super_admin_viewing) {
            $company_id = $session->get('company_id');
            if (!$company_id || ($session->get('role') !== 'company_admin' && $session->get('role') !== 'manager')) {
                return redirect()->to('/login');
            }
        } else {
            $company_id = (int)$request->getGet('super_admin_view_company_id');
        }

        $company = [];
        if ($company_id) {
            try {
                $company = $db->query("SELECT * FROM companies WHERE id = ?", [$company_id])->getRowArray() ?? [];
            } catch (\Throwable $e) {}
        }

        $selected_branch_id = $session->get('selected_branch_id');

        $router_id = $session->get('router_id') ?? 0;
        $router = [];
        if ($router_id && $company_id) {
            try {
                $sql = "SELECT * FROM routers WHERE id = ? AND company_id = ?";
                $params = [$router_id, $company_id];
                if ($selected_branch_id) {
                    $sql .= " AND (branch_id = ? OR branch_id IS NULL)";
                    $params[] = $selected_branch_id;
                }
                $router = $db->query($sql, $params)->getRowArray() ?? [];
            } catch (\Throwable $e) {}
        }

        // If selected router doesn't belong to the selected branch, try picking the first available router for the branch
        if (empty($router) && $company_id) {
            try {
                $sql = "SELECT * FROM routers WHERE company_id = ? AND status = 1";
                $params = [$company_id];
                if ($selected_branch_id) {
                    $sql .= " AND (branch_id = ? OR branch_id IS NULL)";
                    $params[] = $selected_branch_id;
                }
                $sql .= " ORDER BY id ASC LIMIT 1";
                $fallback = $db->query($sql, $params)->getRowArray();
                if ($fallback) {
                    $router = $fallback;
                    $session->set('router_id', $router['id']);
                }
            } catch (\Throwable $e) {}
        }

        if (empty($router)) {
            $redirect_routers = function_exists('base_url') ? base_url('company/routers') : 'company/routers';
            return redirect()->to($redirect_routers)->with('error', "No active router connected for the selected branch. Please select or enable a router.");
        }

        $error = null;
        $success = null;
        $profiles = [];

        if (!class_exists('RouterosAPI')) {
            $routeros_path = ROOTPATH . 'includes/routeros_api.class.php';
            if (file_exists($routeros_path)) {
                require_once $routeros_path;
            }
        }

        $API = new \RouterosAPI();
        $API->timeout = 2;
        if (isset($router['port']) && !empty($router['port'])) {
            $API->port = (int)$router['port'];
        }

        $redirect_back = function_exists('base_url') ? base_url('company/hotspot/profiles') : 'company/hotspot/profiles';

        if (@$API->connect($router['ip_address'], $router['username'], $router['password'])) {
            if ($request->getGet('action') === 'delete') {
                $pid = $request->getGet('pid');
                if ($pid) {
                    try {
                        $API->comm("/ip/hotspot/user/profile/remove", [".id" => $pid]);
                        $API->disconnect();
                        return redirect()->to($redirect_back)->with('msg', "Profile deleted successfully!");
                    } catch (\Throwable $e) {
                        $error = "Error deleting profile: " . $e->getMessage();
                    }
                }
            }

            try {
                $profiles = $API->comm("/ip/hotspot/user/profile/print");
            } catch (\Throwable $e) {
                $error = "Error fetching profiles: " . $e->getMessage();
            }
            $API->disconnect();
        } else {
            $error = "Could not connect to router.";
        }

        $data = [
            'company'  => $company,
            'router'   => $router,
            'profiles' => $profiles,
            'success'  => session()->getFlashdata('msg'),
            'error'    => $error ?? session()->getFlashdata('error'),
        ];

        return view('company/hotspot/profiles', $data);
    }

    public function add()
    {
        $db = \Config\Database::connect();
        $session = session();
        $request = $this->request;

        $company_id = $session->get('company_id');
        if (!$company_id) {
            return redirect()->to('/login');
        }

        $company = $db->query("SELECT * FROM companies WHERE id = ?", [$company_id])->getRowArray() ?? [];
        $selected_branch_id = $session->get('selected_branch_id');
        $router_id = $session->get('router_id') ?? 0;
        $router = [];
        if ($router_id && $company_id) {
            try {
                $sql = "SELECT * FROM routers WHERE id = ? AND company_id = ?";
                $params = [$router_id, $company_id];
                if ($selected_branch_id) {
                    $sql .= " AND (branch_id = ? OR branch_id IS NULL)";
                    $params[] = $selected_branch_id;
                }
                $router = $db->query($sql, $params)->getRowArray() ?? [];
            } catch (\Throwable $e) {}
        }

        if (empty($router) && $company_id) {
            try {
                $sql = "SELECT * FROM routers WHERE company_id = ? AND status = 1";
                $params = [$company_id];
                if ($selected_branch_id) {
                    $sql .= " AND (branch_id = ? OR branch_id IS NULL)";
                    $params[] = $selected_branch_id;
                }
                $sql .= " ORDER BY id ASC LIMIT 1";
                $fallback = $db->query($sql, $params)->getRowArray();
                if ($fallback) {
                    $router = $fallback;
                    $session->set('router_id', $router['id']);
                }
            } catch (\Throwable $e) {}
        }

        if (empty($router)) {
            return redirect()->to('company/routers')->with('error', "No active router connected for the selected branch. Please select or enable a router.");
        }

        $error = null;
        $redirect_back = function_exists('base_url') ? base_url('company/hotspot/profiles') : 'company/hotspot/profiles';

        if (strtolower($request->getMethod()) === 'post' || !empty($_POST)) {
            if (!class_exists('RouterosAPI')) {
                $routeros_path = ROOTPATH . 'includes/routeros_api.class.php';
                if (file_exists($routeros_path)) {
                    require_once $routeros_path;
                }
            }

            $API = new \RouterosAPI();
            $API->timeout = 2;
            if (isset($router['port']) && !empty($router['port'])) {
                $API->port = (int)$router['port'];
            }

            if (@$API->connect($router['ip_address'], $router['username'], $router['password'])) {
                $name   = $request->getPost('name') ?? '';
                $shared = $request->getPost('shared_users') ?? '1';
                $rate   = $request->getPost('rate_limit') ?? '';

                $params = [
                    "name"         => $name,
                    "shared-users" => $shared
                ];

                if (!empty($rate)) {
                    $params["rate-limit"] = $rate;
                }

                try {
                    $result = $API->comm("/ip/hotspot/user/profile/add", $params);
                    $API->disconnect();
                    if (isset($result['!trap'])) {
                        $error = "Error: " . $result['!trap'][0]['message'];
                    } else {
                        return redirect()->to($redirect_back)->with('msg', "Profile {$name} added successfully!");
                    }
                } catch (\Throwable $e) {
                    $error = "Error: " . $e->getMessage();
                }
            } else {
                $error = "Could not connect to router.";
            }
        }

        $data = [
            'company' => $company,
            'router'  => $router,
            'error'   => $error ?? session()->getFlashdata('error'),
        ];

        return view('company/hotspot/profiles_add', $data);
    }

    public function edit()
    {
        $db = \Config\Database::connect();
        $session = session();
        $request = $this->request;

        $company_id = $session->get('company_id');
        if (!$company_id) {
            return redirect()->to('/login');
        }

        $company = $db->query("SELECT * FROM companies WHERE id = ?", [$company_id])->getRowArray() ?? [];
        $selected_branch_id = $session->get('selected_branch_id');
        $router_id = $session->get('router_id') ?? 0;
        $router = [];
        if ($router_id && $company_id) {
            try {
                $sql = "SELECT * FROM routers WHERE id = ? AND company_id = ?";
                $params = [$router_id, $company_id];
                if ($selected_branch_id) {
                    $sql .= " AND (branch_id = ? OR branch_id IS NULL)";
                    $params[] = $selected_branch_id;
                }
                $router = $db->query($sql, $params)->getRowArray() ?? [];
            } catch (\Throwable $e) {}
        }

        if (empty($router) && $company_id) {
            try {
                $sql = "SELECT * FROM routers WHERE company_id = ? AND status = 1";
                $params = [$company_id];
                if ($selected_branch_id) {
                    $sql .= " AND (branch_id = ? OR branch_id IS NULL)";
                    $params[] = $selected_branch_id;
                }
                $sql .= " ORDER BY id ASC LIMIT 1";
                $fallback = $db->query($sql, $params)->getRowArray();
                if ($fallback) {
                    $router = $fallback;
                    $session->set('router_id', $router['id']);
                }
            } catch (\Throwable $e) {}
        }

        if (empty($router)) {
            return redirect()->to('company/routers')->with('error', "No active router connected for the selected branch.");
        }

        $pid = $request->getGet('pid');
        if (!$pid) {
            return redirect()->to('company/hotspot/profiles')->with('error', "Invalid Profile ID.");
        }

        if (!class_exists('RouterosAPI')) {
            $routeros_path = ROOTPATH . 'includes/routeros_api.class.php';
            if (file_exists($routeros_path)) {
                require_once $routeros_path;
            }
        }

        $API = new \RouterosAPI();
        if (isset($router['port']) && !empty($router['port'])) {
            $API->port = (int)$router['port'];
        }

        if (!@$API->connect($router['ip_address'], $router['username'], $router['password'])) {
            return redirect()->to('company/hotspot/profiles')->with('error', "Could not connect to router.");
        }

        $error = null;
        $get_profile = $API->comm("/ip/hotspot/user/profile/print", ["?.id" => $pid]);
        $profile = $get_profile[0] ?? [];

        if (empty($profile)) {
            $API->disconnect();
            return redirect()->to('company/hotspot/profiles')->with('error', "Profile not found.");
        }

        $redirect_back = function_exists('base_url') ? base_url('company/hotspot/profiles') : 'company/hotspot/profiles';

        if (strtolower($request->getMethod()) === 'post' || !empty($_POST)) {
            $pid_post = $request->getPost('pid') ?? $pid;
            $name     = $request->getPost('name');
            $shared   = $request->getPost('shared_users');
            $rate     = $request->getPost('rate_limit');

            $params = [
                ".id"          => $pid_post,
                "name"         => $name,
                "shared-users" => $shared,
                "rate-limit"   => !empty($rate) ? $rate : ""
            ];

            try {
                $result = $API->comm("/ip/hotspot/user/profile/set", $params);
                $API->disconnect();
                if (isset($result['!trap'])) {
                    $error = "Error: " . $result['!trap'][0]['message'];
                } else {
                    return redirect()->to($redirect_back)->with('msg', "Profile updated successfully!");
                }
            } catch (\Throwable $e) {
                $API->disconnect();
                $error = "Error: " . $e->getMessage();
            }
        } else {
            $API->disconnect();
        }

        return view('company/hotspot/profiles_edit', [
            'company' => $company,
            'router'  => $router,
            'profile' => $profile,
            'pid'     => $pid,
            'error'   => $error ?? session()->getFlashdata('error'),
        ]);
    }
}
