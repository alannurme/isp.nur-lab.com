<?php

namespace App\Controllers\Company\Settings;

use App\Controllers\BaseController;

class Settlements extends BaseController
{
    public function index()
    {
        $db = \Config\Database::connect();
        $session = session();

        $company_id = $session->get('company_id');
        if (!$company_id) {
            return redirect()->to('/login');
        }

        $company = [];
        try {
            $company = $db->query("SELECT * FROM companies WHERE id = ?", [$company_id])->getRowArray() ?? [];
        } catch (\Throwable $e) {}

        // Ensure table exists
        try {
            $db->query("CREATE TABLE IF NOT EXISTS company_settlements (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL,
                payment_id INT,
                settlement_amount DECIMAL(10,2) DEFAULT 0,
                commission_amount DECIMAL(10,2) DEFAULT 0,
                status VARCHAR(50) DEFAULT 'pending',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
        } catch (\Throwable $e) {}

        $stats = [];
        $settlements = [];
        try {
            $stats = $db->query("SELECT 
                SUM(CASE WHEN status = 'pending' THEN settlement_amount ELSE 0 END) as total_pending,
                SUM(CASE WHEN status = 'paid' THEN settlement_amount ELSE 0 END) as total_settled,
                SUM(commission_amount) as total_commission_paid,
                COUNT(*) as total_count,
                COUNT(CASE WHEN status = 'paid' THEN 1 END) as paid_count,
                COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_count
                FROM company_settlements WHERE company_id = ?", [$company_id])->getRowArray() ?? [];

            $settlements = $db->query("SELECT cs.*, ap.transaction_id, ap.payment_type
                FROM company_settlements cs
                LEFT JOIN automated_payments ap ON cs.payment_id = ap.id
                WHERE cs.company_id = ?
                ORDER BY cs.created_at DESC", [$company_id])->getResultArray() ?? [];
        } catch (\Throwable $e) {}

        $data = [
            'company'     => $company,
            'stats'       => $stats,
            'settlements' => $settlements,
        ];

        return view('company/settings/settlements', $data);
    }
}
