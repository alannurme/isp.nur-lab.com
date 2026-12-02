<?php

namespace App\Controllers\Company\Hotspot;

use App\Controllers\BaseController;

class Bindings extends BaseController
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
        $bindings = [];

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

        $redirect_back = function_exists('base_url') ? base_url('company/hotspot/bindings') : 'company/hotspot/bindings';

        $servers = [];
        if (@$API->connect($router['ip_address'], $router['username'], $router['password'])) {
            try {
                $servers = $API->comm("/ip/hotspot/print") ?: [];
            } catch (\Throwable $e) {}

            if ($request->getMethod() === 'post' && ($request->getPost('add_binding') !== null || $request->getPost('action') === 'add')) {
                try {
                    $mac        = trim($request->getPost('mac_address') ?? '');
                    $address    = trim($request->getPost('address') ?? '');
                    $to_address = trim($request->getPost('to_address') ?? '');
                    $server     = trim($request->getPost('server') ?? 'all');
                    $mode       = $request->getPost('type') ?? 'bypassed';
                    $comment    = trim($request->getPost('comment') ?? '');

                    if (empty($mac) && empty($address)) {
                        $API->disconnect();
                        return redirect()->to($redirect_back)->with('error', "Please provide either a MAC Address or an IP Address.");
                    }

                    $params = [
                        "type" => $mode
                    ];
                    if (!empty($mac)) {
                        $params["mac-address"] = $mac;
                    }
                    if (!empty($address)) {
                        $params["address"] = $address;
                    }
                    if (!empty($to_address)) {
                        $params["to-address"] = $to_address;
                    }
                    if (!empty($server)) {
                        $params["server"] = $server;
                    }
                    if (!empty($comment)) {
                        $params["comment"] = $comment;
                    }

                    $res = $API->comm("/ip/hotspot/ip-binding/add", $params);
                    $API->disconnect();

                    if (is_array($res) && (isset($res['!trap']) || isset($res[0]['!trap']))) {
                        $trap = $res['!trap'][0]['message'] ?? ($res[0]['!trap'][0]['message'] ?? 'Failed to add binding');
                        return redirect()->to($redirect_back)->with('error', "MikroTik Error: " . $trap);
                    }

                    return redirect()->to($redirect_back)->with('msg', "IP Binding added successfully!");
                } catch (\Throwable $e) {
                    $error = "Error adding IP binding: " . $e->getMessage();
                }
            }

            if ($request->getGet('action') === 'delete') {
                $uid = $request->getGet('uid') ?? $request->getGet('bid');
                if ($uid) {
                    try {
                        $res = $API->comm("/ip/hotspot/ip-binding/remove", [".id" => $uid]);
                        $API->disconnect();

                        if (is_array($res) && (isset($res['!trap']) || isset($res[0]['!trap']))) {
                            $trap = $res['!trap'][0]['message'] ?? ($res[0]['!trap'][0]['message'] ?? 'Failed to remove binding');
                            return redirect()->to($redirect_back)->with('error', "MikroTik Error: " . $trap);
                        }

                        return redirect()->to($redirect_back)->with('msg', "Binding deleted successfully!");
                    } catch (\Throwable $e) {
                        $error = "Error removing binding: " . $e->getMessage();
                    }
                }
            }

            try {
                $bindings = $API->comm("/ip/hotspot/ip-binding/print") ?: [];
            } catch (\Throwable $e) {
                $error = "Error fetching bindings: " . $e->getMessage();
            }
            $API->disconnect();
        } else {
            $error = "Could not connect to router at " . ($router['ip_address'] ?? 'configured IP') . ". Please check router connection & API credentials.";
        }

        $data = [
            'company'  => $company,
            'router'   => $router,
            'bindings' => $bindings,
            'servers'  => $servers,
            'success'  => session()->getFlashdata('msg'),
            'error'    => $error ?? session()->getFlashdata('error'),
        ];

        return view('company/hotspot/bindings', $data);
    }
}
