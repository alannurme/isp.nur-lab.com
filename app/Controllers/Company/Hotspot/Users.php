<?php

namespace App\Controllers\Company\Hotspot;

use App\Controllers\BaseController;

class Users extends BaseController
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

        $redirect_back = function_exists('base_url') ? base_url('company/hotspot/users') : 'company/hotspot/users';

        // Handle delete action
        if ($request->getGet('action') === 'delete') {
            $uid = $request->getGet('uid');
            if ($uid && !empty($router)) {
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
                    try {
                        $API->comm("/ip/hotspot/user/remove", [".id" => $uid]);
                        $db->query("DELETE FROM sync_hotspot_users WHERE mikrotik_id = ? AND router_id = ?", [$uid, $router_id]);
                        $API->disconnect();
                        return redirect()->to($redirect_back)->with('msg', "User deleted successfully!");
                    } catch (\Throwable $e) {
                        return redirect()->to($redirect_back)->with('error', "Error deleting user: " . $e->getMessage());
                    }
                } else {
                    return redirect()->to($redirect_back)->with('error', "Could not connect to router for deletion.");
                }
            }
        }

        // Fetch from cache with search/filter/pagination
        $search         = $request->getGet('search') ?? '';
        $filter_profile = $request->getGet('profile') ?? '';
        $page           = max(1, (int)($request->getGet('page') ?? 1));
        $limit          = 50;
        $offset         = ($page - 1) * $limit;

        $params   = [$router_id, $company_id];
        $sql      = "SELECT * FROM sync_hotspot_users WHERE router_id = ? AND company_id = ?";
        $countSql = "SELECT COUNT(*) as count FROM sync_hotspot_users WHERE router_id = ? AND company_id = ?";

        if (!empty($search)) {
            $sql      .= " AND (name LIKE ? OR comment LIKE ?)";
            $countSql .= " AND (name LIKE ? OR comment LIKE ?)";
            $params[]  = "%$search%";
            $params[]  = "%$search%";
        }

        if (!empty($filter_profile)) {
            $sql      .= " AND profile = ?";
            $countSql .= " AND profile = ?";
            $params[]  = $filter_profile;
        }

        $sql .= " ORDER BY name ASC LIMIT $limit OFFSET $offset";

        $users       = [];
        $total_users = 0;
        try {
            $users = $db->query($sql, $params)->getResultArray();
            $countRes = $db->query($countSql, $params)->getRowArray();
            $total_users = $countRes['count'] ?? 0;
        } catch (\Throwable $e) {}

        $total_pages = ceil($total_users / $limit);

        $profiles = [];
        try {
            $profiles = $db->query(
                "SELECT DISTINCT profile FROM sync_hotspot_users WHERE router_id = ? AND company_id = ? ORDER BY profile ASC",
                [$router_id, $company_id]
            )->getResultArray();
        } catch (\Throwable $e) {}

        // Active hotspot count from router cache
        $active_hotspot = 0;
        try {
            $cached = $db->query(
                "SELECT cache_value FROM router_cache WHERE router_id = ? AND cache_key = 'system_status'",
                [$router_id]
            )->getRowArray();
            if ($cached) {
                $cdata          = json_decode($cached['cache_value'], true);
                $active_hotspot = $cdata['active_hotspot'] ?? 0;
            }
        } catch (\Throwable $e) {}

        $data = [
            'company'        => $company,
            'router'         => $router,
            'users'          => $users,
            'total_users'    => $total_users,
            'total_pages'    => $total_pages,
            'page'           => $page,
            'limit'          => $limit,
            'offset'         => $offset,
            'search'         => $search,
            'filter_profile' => $filter_profile,
            'profiles'       => $profiles,
            'active_hotspot' => $active_hotspot,
            'success'        => session()->getFlashdata('msg'),
            'error'          => session()->getFlashdata('error'),
        ];

        return view('company/hotspot/users', $data);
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
        $router_id = $session->get('router_id') ?? 0;
        $router = $db->query("SELECT * FROM routers WHERE id = ? AND company_id = ?", [$router_id, $company_id])->getRowArray() ?? [];

        if (empty($router)) {
            return redirect()->to('company/routers')->with('error', "Please connect to a router first.");
        }

        $uid = $request->getGet('uid');
        if (!$uid) {
            return redirect()->to('company/hotspot/users')->with('error', "Invalid User ID.");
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
            return redirect()->to('company/hotspot/users')->with('error', "Could not connect to router.");
        }

        $users = $API->comm("/ip/hotspot/user/print", ["?.id" => $uid]);
        if (empty($users)) {
            $API->disconnect();
            return redirect()->to('company/hotspot/users')->with('error', "User not found on router.");
        }
        $user = $users[0];

        $redirect_back = function_exists('base_url') ? base_url('company/hotspot/users') : 'company/hotspot/users';

        if (strtolower($request->getMethod()) === 'post' || !empty($_POST)) {
            $new_username = $request->getPost('username') ?? $user['name'];
            $password = $request->getPost('password') ?? '';
            $profile = $request->getPost('profile') ?? 'default';
            $comment = $request->getPost('comment') ?? '';
            $email = $request->getPost('email') ?? '';

            $update_data = [
                ".id" => $uid,
                "name" => $new_username,
                "password" => $password,
                "profile" => $profile,
                "comment" => $comment,
                "email" => $email
            ];

            try {
                $API->comm("/ip/hotspot/user/set", $update_data);
                $db->query(
                    "UPDATE users SET username = ?, password = ? WHERE username = ? AND company_id = ?",
                    [$new_username, $password, $user['name'], $company_id]
                );
                $API->disconnect();
                return redirect()->to($redirect_back)->with('msg', "User updated successfully!");
            } catch (\Throwable $e) {
                $API->disconnect();
                return redirect()->to($redirect_back)->with('error', "Error updating user: " . $e->getMessage());
            }
        }

        $profiles = $API->comm("/ip/hotspot/user/profile/print");
        $API->disconnect();

        return view('company/hotspot/users_edit', [
            'company'  => $company,
            'router'   => $router,
            'user'     => $user,
            'profiles' => $profiles,
            'uid'      => $uid
        ]);
    }

    public function add()
    {
        return redirect()->to('/company/customers?action=add&type=hotspot&redirect=hotspot');
    }
}
