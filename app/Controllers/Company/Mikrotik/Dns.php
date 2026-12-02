<?php

namespace App\Controllers\Company\Mikrotik;

use App\Controllers\BaseController;

class Dns extends BaseController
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
        $dns_config = null;
        $static_entries = [];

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

        $redirect_back = function_exists('base_url') ? base_url('company/mikrotik/dns') : 'company/mikrotik/dns';

        if (@$API->connect($router['ip_address'], $router['username'], $router['password'])) {
            if ($request->getMethod() === 'post' && $request->getPost('action')) {
                $postAction = $request->getPost('action');
                if ($postAction === 'update_servers') {
                    try {
                        $API->comm("/ip/dns/set", [
                            "servers"               => $request->getPost('servers'),
                            "allow-remote-requests" => $request->getPost('allow_remote') ? 'yes' : 'no'
                        ]);
                        $API->disconnect();
                        return redirect()->to($redirect_back)->with('msg', "DNS settings updated successfully!");
                    } catch (\Throwable $e) {
                        $error = "Error: " . $e->getMessage();
                    }
                } elseif ($postAction === 'add_static') {
                    try {
                        $API->comm("/ip/dns/static/add", [
                            "name"    => $request->getPost('name'),
                            "address" => $request->getPost('address')
                        ]);
                        $API->disconnect();
                        return redirect()->to($redirect_back)->with('msg', "Static DNS entry added!");
                    } catch (\Throwable $e) {
                        $error = "Error: " . $e->getMessage();
                    }
                } elseif ($postAction === 'edit_static' && $request->getPost('entry_id')) {
                    try {
                        $API->comm("/ip/dns/static/set", [
                            ".id"     => $request->getPost('entry_id'),
                            "name"    => $request->getPost('name'),
                            "address" => $request->getPost('address')
                        ]);
                        $API->disconnect();
                        return redirect()->to($redirect_back)->with('msg', "Static DNS entry updated successfully!");
                    } catch (\Throwable $e) {
                        $error = "Error: " . $e->getMessage();
                    }
                } elseif ($postAction === 'delete_static' && $request->getPost('entry_id')) {
                    try {
                        $API->comm("/ip/dns/static/remove", [".id" => $request->getPost('entry_id')]);
                        $API->disconnect();
                        return redirect()->to($redirect_back)->with('msg', "Static DNS entry removed!");
                    } catch (\Throwable $e) {
                        $error = "Error: " . $e->getMessage();
                    }
                }
            }

            try {
                $dns = $API->comm("/ip/dns/print");
                if (isset($dns[0])) {
                    $dns_config = $dns[0];
                }
                $static_entries = $API->comm("/ip/dns/static/print");
            } catch (\Throwable $e) {
                $error = "Error fetching DNS data: " . $e->getMessage();
            }
            $API->disconnect();
        } else {
            $error = "Could not connect to router.";
        }

        $data = [
            'company'        => $company,
            'router'         => $router,
            'dns_config'     => $dns_config,
            'static_entries' => $static_entries,
            'error'          => $error ?? session()->getFlashdata('error'),
            'success'        => session()->getFlashdata('msg'),
        ];

        return view('company/mikrotik/dns', $data);
    }
}
