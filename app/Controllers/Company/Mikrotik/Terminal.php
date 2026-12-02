<?php

namespace App\Controllers\Company\Mikrotik;

use App\Controllers\BaseController;

class Terminal extends BaseController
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

        return view('company/mikrotik/terminal', [
            'company' => $company,
            'router'  => $router
        ]);
    }

    public function api()
    {
        $session = session();
        $request = $this->request;
        $company_id = $session->get('company_id');

        if (!$company_id && $session->get('admin_logged_in') && $request->getGet('super_admin_view_company_id')) {
            $company_id = (int)$request->getGet('super_admin_view_company_id');
        }

        if (!$company_id) {
            return $this->response->setJSON(['error' => 'Unauthorized']);
        }

        $db = \Config\Database::connect();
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
            return $this->response->setJSON(['error' => 'Router not found or not selected for the active branch']);
        }

        $input       = json_decode($this->request->getBody(), true);
        $command_raw = $input['command'] ?? '';

        if (empty($command_raw)) {
            return $this->response->setJSON(['error' => 'No command provided']);
        }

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
            $results = [];
            $lines   = preg_split("/\r\n|\n|\r/", $command_raw);

            foreach ($lines as $line) {
                $line = trim($line);
                if (empty($line)) continue;

                if (strpos($line, '/') === 0) {
                    $parts    = preg_split('/\s+(?=(?:[^"]*"[^"]*")*[^"]*$)/', $line);
                    $cmd_path = '';
                    $args     = [];

                    foreach ($parts as $part) {
                        if (strpos($part, '=') !== false) {
                            [$key, $val]    = explode('=', $part, 2);
                            $args[trim($key, '=')] = trim($val, '"');
                        } else {
                            if (empty($cmd_path)) {
                                $cmd_path = $part;
                            } else {
                                $cmd_path .= ' ' . $part;
                            }
                        }
                    }

                    $normalized_cmd = str_replace(' ', '/', $cmd_path);

                    try {
                        $response  = $API->comm($normalized_cmd, $args);
                        $results[] = ['command' => $line, 'response' => $response];
                    } catch (\Throwable $e) {
                        $results[] = ['command' => $line, 'error' => $e->getMessage()];
                    }
                } else {
                    $results[] = ['command' => $line, 'error' => 'Commands must start with /'];
                }
            }

            $API->debug = false;
            $API->disconnect();
            return $this->response->setJSON(['results' => $results]);
        } else {
            return $this->response->setJSON(['error' => 'Could not connect to router']);
        }
    }
}
