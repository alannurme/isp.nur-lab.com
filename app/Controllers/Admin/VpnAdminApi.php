<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use CodeIgniter\API\ResponseTrait;

class VpnAdminApi extends BaseController
{
    use ResponseTrait;

    protected $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    public function adjustBalance()
    {
        $request = $this->request;
        $session = session();

        $action        = $request->getPost('action') ?? '';
        $customerId    = (int)($request->getPost('customer_id') ?? 0);
        $amount        = (float)($request->getPost('amount') ?? 0);
        $note          = trim($request->getPost('note') ?? '');
        $adminName     = $session->get('admin_username') ?? $session->get('admin_name') ?? 'Admin';
        $redirectParam = $request->getPost('redirect') ?? '';

        $getRedirect = function ($paramName, $value) use ($redirectParam, $customerId) {
            if (!empty($redirectParam)) {
                $sep = (strpos($redirectParam, '?') === false) ? '?' : '&';
                return $redirectParam . $sep . $paramName . '=' . urlencode($value);
            }
            return base_url('admin/vpn/vpn_manage_balance.php?id=' . $customerId . '&' . $paramName . '=' . urlencode($value));
        };

        if (!$customerId || $amount <= 0 || !in_array($action, ['add', 'deduct'])) {
            return redirect()->to($getRedirect('error', 'Invalid input.'));
        }

        $customer = $this->db->table('vpn_customers')->select('balance')->where('id', $customerId)->get()->getRowArray();
        if (!$customer) {
            return redirect()->to(base_url('admin/vpn/customers?error=' . urlencode('Customer not found.')));
        }

        $currentBalance = (float)($customer['balance'] ?? 0);

        if ($action === 'add') {
            $newBal = $currentBalance + $amount;
            $this->db->table('vpn_customers')->where('id', $customerId)->update(['balance' => $newBal]);
            $this->db->table('vpn_wallet_transactions')->insert([
                'customer_id' => $customerId,
                'type'        => 'admin_add',
                'amount'      => $amount,
                'description' => $note ?: "Admin ($adminName) credit"
            ]);

            return redirect()->to($getRedirect('msg', "✅ ৳" . number_format($amount, 2) . " যোগ হয়েছে! নতুন Balance: ৳" . number_format($newBal, 2)));
        } elseif ($action === 'deduct') {
            if ($amount > $currentBalance) {
                return redirect()->to($getRedirect('error', "Balance কম আছে! Current: ৳" . number_format($currentBalance, 2)));
            }

            $newBal = $currentBalance - $amount;
            $this->db->table('vpn_customers')->where('id', $customerId)->update(['balance' => $newBal]);
            $this->db->table('vpn_wallet_transactions')->insert([
                'customer_id' => $customerId,
                'type'        => 'admin_deduct',
                'amount'      => $amount,
                'description' => $note ?: "Admin ($adminName) deduction"
            ]);

            return redirect()->to($getRedirect('msg', "✅ ৳" . number_format($amount, 2) . " কাটা হয়েছে! নতুন Balance: ৳" . number_format($newBal, 2)));
        }
    }

    public function runCron()
    {
        try {
            ob_start();
            $vpnCron = new \App\Controllers\Admin\VpnCron();
            $vpnCron->checkExpiry();
            $output = ob_get_clean();

            $lines = explode("\n", trim($output));
            $cleanLines = array_values(array_filter(array_map('trim', $lines)));

            $settingsRows = $this->db->table('vpn_settings')
                ->whereIn('key', ['cron_last_run', 'cron_last_processed', 'cron_last_status'])
                ->get()->getResultArray();

            $stats = [];
            foreach ($settingsRows as $row) {
                $stats[$row['key']] = $row['value'];
            }

            return $this->respond([
                'success' => true,
                'message' => 'Cron job executed successfully',
                'logs'    => $cleanLines,
                'stats'   => [
                    'last_run'       => $stats['cron_last_run'] ?? date('Y-m-d H:i:s'),
                    'last_processed' => (int)($stats['cron_last_processed'] ?? 0),
                    'last_status'    => $stats['cron_last_status'] ?? 'success'
                ]
            ]);
        } catch (\Exception $e) {
            if (ob_get_length()) ob_end_clean();
            return $this->respond([
                'success' => false,
                'message' => 'Execution failed: ' . $e->getMessage(),
                'logs'    => ['Error: ' . $e->getMessage()]
            ]);
        }
    }

    public function saveSettings()
    {
        $request = $this->request;
        $uploadDir = FCPATH . 'uploads/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $redirectPage = $request->getPost('redirect') ?? base_url('admin/vpn/settings');

        foreach ($request->getPost() as $key => $value) {
            if ($key === 'redirect') continue;
            $this->db->query("INSERT INTO vpn_settings (`key`, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = ?", [$key, $value, $value]);
        }

        $files = $request->getFiles();
        if ($files) {
            foreach ($files as $field => $file) {
                if ($file->isValid() && !$file->hasMoved()) {
                    $ext = strtolower($file->getClientExtension());
                    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'svg', 'ico'];
                    if (in_array($ext, $allowed)) {
                        $newName = $field . '_' . time() . '.' . $ext;
                        $file->move($uploadDir, $newName);
                        $dbPath = 'uploads/' . $newName;
                        $this->db->query("INSERT INTO vpn_settings (`key`, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = ?", [$field, $dbPath, $dbPath]);
                    }
                }
            }
        }

        $targetUrl = $redirectPage . (strpos($redirectPage, '?') === false ? '?' : '&') . 'success=1';
        return redirect()->to($targetUrl);
    }
}
