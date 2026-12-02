<?php

namespace App\Controllers\Company\Pppoe;

use App\Controllers\BaseController;

class Secrets extends BaseController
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

        if (!class_exists('RouterosAPI')) {
            $routeros_path = ROOTPATH . 'includes/routeros_api.class.php';
            if (file_exists($routeros_path)) {
                require_once $routeros_path;
            }
        }

        $redirect_back = function_exists('base_url') ? base_url('company/pppoe/secrets') : 'company/pppoe/secrets';

        // Handle Delete Action
        if ($request->getGet('action') === 'delete') {
            $uid = $request->getGet('uid');
            if ($uid && $router_id) {
                $API = new \RouterosAPI();
                $API->timeout = 2;
                if (isset($router['port']) && !empty($router['port'])) {
                    $API->port = (int)$router['port'];
                }
                if (@$API->connect($router['ip_address'], $router['username'], $router['password'])) {
                    try {
                        $API->comm("/ppp/secret/remove", [".id" => $uid]);
                        $db->query("DELETE FROM sync_pppoe_secrets WHERE mikrotik_id = ? AND router_id = ?", [$uid, $router_id]);
                        $API->disconnect();
                        return redirect()->to($redirect_back)->with('msg', "PPPoE secret deleted successfully!");
                    } catch (\Throwable $e) {
                        $error = "Error removing secret: " . $e->getMessage();
                    }
                } else {
                    $error = "Could not connect to router for deletion.";
                }
            }
        }

        // Cached PPPoE Secrets Query with search, profile filter and pagination
        $search         = $request->getGet('search') ?? '';
        $filter_profile = $request->getGet('profile') ?? '';
        $page           = max(1, (int)($request->getGet('page') ?? 1));
        $limit          = 50;
        $offset         = ($page - 1) * $limit;

        $whereClause = " WHERE router_id = ? AND company_id = ?";
        $params      = [$router_id, $company_id];

        if (!empty($search)) {
            $whereClause .= " AND (name LIKE ? OR comment LIKE ?)";
            $params[]     = "%$search%";
            $params[]     = "%$search%";
        }

        if (!empty($filter_profile)) {
            $whereClause .= " AND profile = ?";
            $params[]     = $filter_profile;
        }

        $countRow = $db->query("SELECT COUNT(*) as count FROM sync_pppoe_secrets" . $whereClause, $params)->getRowArray();
        $total_secrets = $countRow['count'] ?? 0;
        $total_pages   = ceil($total_secrets / $limit);

        $sql     = "SELECT * FROM sync_pppoe_secrets" . $whereClause . " ORDER BY name ASC LIMIT $limit OFFSET $offset";
        $secrets = $db->query($sql, $params)->getResultArray();

        $profiles = $db->query(
            "SELECT DISTINCT profile FROM sync_pppoe_secrets WHERE router_id = ? AND company_id = ? ORDER BY profile ASC",
            [$router_id, $company_id]
        )->getResultArray();

        // Router Cache Status
        $active_pppoe = 0;
        $cached = $db->query(
            "SELECT cache_value FROM router_cache WHERE router_id = ? AND cache_key = 'system_status'",
            [$router_id]
        )->getRowArray();
        $is_router_online = (($router['health_status'] ?? 'unknown') === 'online');
        if ($cached && !empty($cached['cache_value']) && $is_router_online) {
            $cdata        = json_decode($cached['cache_value'], true);
            $active_pppoe = $cdata['active_pppoe'] ?? 0;
        } else {
            $active_pppoe = 0;
        }

        $data = [
            'company'        => $company,
            'router'         => $router,
            'secrets'        => $secrets,
            'profiles'       => $profiles,
            'search'         => $search,
            'filter_profile' => $filter_profile,
            'page'           => $page,
            'offset'         => $offset,
            'total_pages'    => $total_pages,
            'total_secrets'  => $total_secrets,
            'active_pppoe'   => $active_pppoe,
            'success'        => session()->getFlashdata('msg'),
            'error'          => $error ?? session()->getFlashdata('error'),
        ];

        return view('company/pppoe/secrets', $data);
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

        $company = [];
        try {
            $company = $db->query("SELECT * FROM companies WHERE id = ?", [$company_id])->getRowArray() ?? [];
        } catch (\Throwable $e) {}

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
            $redirect_routers = function_exists('base_url') ? base_url('company/routers') : 'company/routers';
            return redirect()->to($redirect_routers)->with('error', "No active router connected for the selected branch. Please select or enable a router.");
        }

        $error = null;
        $redirect_secrets = function_exists('base_url') ? base_url('company/pppoe/secrets') : 'company/pppoe/secrets';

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
                $name     = $request->getPost('name') ?? '';
                $password = $request->getPost('password') ?? '';
                $profile  = $request->getPost('profile') ?? 'default';
                $service  = $request->getPost('service') ?? 'pppoe';
                $remote   = $request->getPost('remote_address') ?? '';
                $comment  = $request->getPost('comment') ?? '';

                $params = [
                    "name"     => $name,
                    "password" => $password,
                    "profile"  => $profile,
                    "service"  => $service,
                ];

                if (!empty($remote)) {
                    $params["remote-address"] = $remote;
                }
                if (!empty($comment)) {
                    $params["comment"] = $comment;
                }

                try {
                    $result = $API->comm("/ppp/secret/add", $params);
                    $API->disconnect();
                    if (isset($result['!trap'])) {
                        $error = "Error: " . $result['!trap'][0]['message'];
                    } else {
                        $mt_id = is_string($result) ? $result : ($result['.id'] ?? '');
                        $db->query(
                            "INSERT INTO sync_pppoe_secrets (company_id, router_id, mikrotik_id, name, password, profile, service, remote_address, comment) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
                            [$company_id, $router_id, $mt_id, $name, $password, $profile, $service, $remote, $comment]
                        );
                        return redirect()->to($redirect_secrets)->with('msg', "PPPoE Secret {$name} added successfully!");
                    }
                } catch (\Throwable $e) {
                    $error = "Error: " . $e->getMessage();
                }
            } else {
                $error = "Could not connect to router.";
            }
        }

        $profiles = [];
        if (!class_exists('RouterosAPI')) {
            $routeros_path = ROOTPATH . 'includes/routeros_api.class.php';
            if (file_exists($routeros_path)) {
                require_once $routeros_path;
            }
        }
        if (class_exists('RouterosAPI')) {
            $API = new \RouterosAPI();
            $API->timeout = 2;
            if (isset($router['port']) && !empty($router['port'])) {
                $API->port = (int)$router['port'];
            }
            if (@$API->connect($router['ip_address'], $router['username'], $router['password'])) {
                try {
                    $profiles = $API->comm("/ppp/profile/print");
                } catch (\Throwable $e) {}
                $API->disconnect();
            }
        }

        $data = [
            'company'  => $company,
            'router'   => $router,
            'profiles' => $profiles,
            'error'    => $error ?? session()->getFlashdata('error'),
        ];

        return view('company/pppoe/secrets_add', $data);
    }
}
