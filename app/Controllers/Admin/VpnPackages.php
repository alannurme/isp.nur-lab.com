<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class VpnPackages extends BaseController
{
    protected $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    public function initController(\CodeIgniter\HTTP\RequestInterface $request, \CodeIgniter\HTTP\ResponseInterface $response, \Psr\Log\LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        if (!$this->db) {
            $this->db = \Config\Database::connect();
        }
    }

    public function index()
    {
        $session = session();
        
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        if (!session('admin_logged_in') && empty($_SESSION['admin_logged_in'])) { return redirect()->to('/login')->with('error', 'Please log in as Super Admin first.'); } $_SESSION['admin_logged_in'] = session('admin_logged_in') ?? $_SESSION['admin_logged_in'];
        $_SESSION['admin_role'] = session('admin_role') ?? $_SESSION['admin_role'] ?? 'superadmin';
        $_SESSION['admin_username'] = session('admin_username') ?? $_SESSION['admin_username'] ?? 'admin';
        $_SESSION['admin_id'] = session('admin_id') ?? $_SESSION['admin_id'] ?? 1;

        $file = APPPATH . 'Views/admin/vpn_packages.php';
        if (file_exists($file)) {
            chdir(dirname($file));
            require $file;
            exit;
        }

        return $this->response->setStatusCode(404)->setJSON(['error' => 'Backup vpn packages file not found']);
    }

    public function addPackage()
    {
        if (!$this->db) {
            $this->db = \Config\Database::connect();
        }

        $request = $this->request;
        $routerId = $request->getPost('router_id');

        $this->db->table('vpn_packages')->insert([
            'name'             => $request->getPost('name'),
            'router_id'        => !empty($routerId) ? (int)$routerId : null,
            'price'            => (float)$request->getPost('price'),
            'offer_price'      => $request->getPost('offer_price') !== '' ? (float)$request->getPost('offer_price') : null,
            'extra_port_price' => (float)($request->getPost('extra_port_price') ?? 50.00),
            'duration_qty'     => (int)($request->getPost('duration_qty') ?? 1),
            'duration_unit'    => $request->getPost('duration_unit') ?? 'months',
            'created_at'       => date('Y-m-d H:i:s')
        ]);

        return redirect()->to(base_url('admin/vpn/packages?msg=' . urlencode('Package Created Successfully')));
    }

    public function editPackage()
    {
        if (!$this->db) {
            $this->db = \Config\Database::connect();
        }

        $request = $this->request;
        $id = (int)$request->getPost('id');
        $routerId = $request->getPost('router_id');

        if ($id) {
            $this->db->table('vpn_packages')
                ->where('id', $id)
                ->update([
                    'name'             => $request->getPost('name'),
                    'router_id'        => !empty($routerId) ? (int)$routerId : null,
                    'price'            => (float)$request->getPost('price'),
                    'offer_price'      => $request->getPost('offer_price') !== '' ? (float)$request->getPost('offer_price') : null,
                    'extra_port_price' => (float)($request->getPost('extra_port_price') ?? 50.00),
                    'duration_qty'     => (int)($request->getPost('duration_qty') ?? 1),
                    'duration_unit'    => $request->getPost('duration_unit') ?? 'months'
                ]);
        }

        return redirect()->to(base_url('admin/vpn/packages?msg=' . urlencode('Package Updated Successfully')));
    }

    public function deletePackage()
    {
        if (!$this->db) {
            $this->db = \Config\Database::connect();
        }

        $id = (int)($this->request->getGet('id') ?? $this->request->getPost('id'));
        if ($id) {
            $this->db->table('vpn_packages')->where('id', $id)->delete();
        }

        return redirect()->to(base_url('admin/vpn/packages?msg=' . urlencode('Package Deleted Successfully')));
    }
}
