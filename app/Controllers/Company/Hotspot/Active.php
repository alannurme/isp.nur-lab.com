<?php

namespace App\Controllers\Company\Hotspot;

use App\Controllers\BaseController;

class Active extends BaseController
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

        $action = $request->getGet('action');
        $redirect_back = function_exists('base_url') ? base_url('company/hotspot/active') : 'company/hotspot/active';

        if ($action === 'remove') {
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
                        $API->comm("/ip/hotspot/active/remove", [".id" => $uid]);
                        $API->disconnect();
                        return redirect()->to($redirect_back)->with('msg', "Session disconnected successfully!");
                    } catch (\Throwable $e) {
                        return redirect()->to($redirect_back)->with('error', "Error disconnecting session: " . $e->getMessage());
                    }
                } else {
                    return redirect()->to($redirect_back)->with('error', "Could not connect to router to disconnect session.");
                }
            }
        }

        if ($action === 'lock') {
            $uname = $request->getGet('user');
            $mac   = $request->getGet('mac');
            if ($uname && $mac && !empty($router)) {
                try {
                    $user = $db->query("SELECT id FROM users WHERE username = ? AND company_id = ?", [$uname, $company_id])->getRowArray();
                    if ($user) {
                        $db->query("UPDATE users SET mac_address = ?, connection_type = 'hotspot' WHERE id = ?", [$mac, $user['id']]);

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
                            $hotspot_users = $API->comm('/ip/hotspot/user/print', ["?name" => $uname]);
                            if (is_array($hotspot_users) && count($hotspot_users) > 0) {
                                $API->comm('/ip/hotspot/user/set', [".id" => $hotspot_users[0]['.id'], "mac-address" => $mac]);
                            }
                            $active_sessions = $API->comm("/ip/hotspot/active/print");
                            $db->query("DELETE FROM sync_hotspot_active WHERE company_id = ? AND router_id = ?", [$company_id, $router_id]);
                            if (is_array($active_sessions)) {
                                foreach ($active_sessions as $sess) {
                                    $db->query("INSERT INTO sync_hotspot_active (
                                        company_id, router_id, mikrotik_id, user, address, mac_address,
                                        uptime, login_by, last_synced
                                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())", [
                                        $company_id, $router_id,
                                        $sess['.id'] ?? '', $sess['user'] ?? '',
                                        $sess['address'] ?? '', $sess['mac-address'] ?? '',
                                        $sess['uptime'] ?? '', $sess['login-by'] ?? ''
                                    ]);
                                }
                            }
                            $API->disconnect();
                        }
                        return redirect()->to($redirect_back)->with('msg', "Device locked successfully for user: {$uname}");
                    }
                } catch (\Throwable $e) {
                    return redirect()->to($redirect_back)->with('error', "Error locking device: " . $e->getMessage());
                }
            }
        }

        $data = [
            'company' => $company,
            'router'  => $router,
            'success' => session()->getFlashdata('msg'),
            'error'   => session()->getFlashdata('error'),
        ];

        return view('company/hotspot/active', $data);
    }
}
