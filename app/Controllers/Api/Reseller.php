<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use CodeIgniter\API\ResponseTrait;

class Reseller extends BaseController
{
    use ResponseTrait;

    protected $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    private function getCompanyId()
    {
        $session = session();
        return $session->get('company_id') ?? 1;
    }

    public function adjustBalance()
    {
        $session = session();
        if (!$session->get('user_logged_in') || $session->get('role') !== 'company_admin') {
            return $this->respond(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $request = $this->request;
        if (!$request->is('post')) {
            return $this->respond(['success' => false, 'message' => 'Invalid request method'], 405);
        }

        $companyId = $this->getCompanyId();
        $resellerId = $request->getPost('reseller_id');
        $adjustmentType = $request->getPost('adjustment_type');
        $amount = (float)$request->getPost('amount');
        $note = $request->getPost('note') ?? '';

        if (!$resellerId || !$adjustmentType || $amount <= 0) {
            return $this->respond(['success' => false, 'message' => 'Invalid input data']);
        }

        $builder = $this->db->table('users');
        $reseller = $builder->select('username, balance')
            ->where('id', $resellerId)
            ->where('company_id', $companyId)
            ->where('role', 'reseller')
            ->get()->getRowArray();

        if (!$reseller) {
            return $this->respond(['success' => false, 'message' => 'Reseller not found']);
        }

        $username = $reseller['username'];
        $currentBalance = (float)($reseller['balance'] ?? 0);
        $newBalance = ($adjustmentType === 'add') ? ($currentBalance + $amount) : ($currentBalance - $amount);

        $this->db->transStart();

        $this->db->table('users')
            ->where('id', $resellerId)
            ->where('company_id', $companyId)
            ->update(['balance' => $newBalance]);

        $this->db->table('reseller_balance_logs')->insert([
            'company_id'      => $companyId,
            'reseller_id'     => $resellerId,
            'username'        => $username,
            'adjustment_type' => $adjustmentType,
            'amount'          => $amount,
            'old_balance'     => $currentBalance,
            'new_balance'     => $newBalance,
            'note'            => $note,
            'created_at'      => date('Y-m-d H:i:s')
        ]);

        $this->db->transComplete();

        if ($this->db->transStatus() === false) {
            return $this->respond(['success' => false, 'message' => 'Failed to adjust balance']);
        }

        return $this->respond([
            'success'     => true,
            'message'     => 'Reseller balance adjusted successfully',
            'new_balance' => $newBalance
        ]);
    }

    public function getDetails()
    {
        $session = session();
        $companyId = $this->getCompanyId();
        $resellerId = $this->request->getGet('id');

        if (!$resellerId) {
            return $this->respond(['success' => false, 'message' => 'Reseller ID required']);
        }

        $reseller = $this->db->table('users')
            ->select('username')
            ->where('id', $resellerId)
            ->where('company_id', $companyId)
            ->where('role', 'reseller')
            ->get()->getRowArray();

        if (!$reseller) {
            return $this->respond(['success' => false, 'message' => 'Reseller not found']);
        }

        $username = $reseller['username'];

        $users = $this->db->table('users')
            ->select('id, username, fullname, phone, status, expiry_date, connection_type')
            ->where('reseller_id', $resellerId)
            ->where('company_id', $companyId)
            ->where('role', 'customer')
            ->orderBy('created_at', 'DESC')
            ->get()->getResultArray();

        $salesSummary = $this->db->table('sales')
            ->select('profile, price, COUNT(*) as count, SUM(price) as total_revenue')
            ->where('reseller', $username)
            ->where('company_id', $companyId)
            ->where('reversed', 0)
            ->groupBy('profile, price')
            ->get()->getResultArray();

        $voucherInventory = $this->db->table('vouchers')
            ->select('profile_name, price, COUNT(*) as count')
            ->groupStart()
                ->where('assigned_to', $username)
                ->orWhere('assigned_to', $resellerId)
            ->groupEnd()
            ->where('company_id', $companyId)
            ->where('status', 'unused')
            ->groupBy('profile_name, price')
            ->get()->getResultArray();

        $paymentHistory = $this->db->table('reseller_payments')
            ->select('id, amount, payment_method, payment_date, notes')
            ->where('reseller_name', $username)
            ->where('company_id', $companyId)
            ->orderBy('payment_date', 'DESC')
            ->get()->getResultArray();

        $thisMonthStart = date('Y-m-01 00:00:00');
        $lastMonthStart = date('Y-m-01 00:00:00', strtotime('first day of last month'));
        $lastMonthEnd   = date('Y-m-t 23:59:59', strtotime('last day of last month'));
        $thisYearStart  = date('Y-01-01 00:00:00');

        $salesThisMonth = $this->db->table('sales')
            ->selectSum('price', 'total')
            ->where('reseller', $username)->where('company_id', $companyId)
            ->where('date >=', $thisMonthStart)->where('reversed', 0)
            ->get()->getRowArray()['total'] ?? 0;

        $salesLastMonth = $this->db->table('sales')
            ->selectSum('price', 'total')
            ->where('reseller', $username)->where('company_id', $companyId)
            ->where('date >=', $lastMonthStart)->where('date <=', $lastMonthEnd)->where('reversed', 0)
            ->get()->getRowArray()['total'] ?? 0;

        $salesThisYear = $this->db->table('sales')
            ->selectSum('price', 'total')
            ->where('reseller', $username)->where('company_id', $companyId)
            ->where('date >=', $thisYearStart)->where('reversed', 0)
            ->get()->getRowArray()['total'] ?? 0;

        return $this->respond([
            'success' => true,
            'data'    => [
                'users'             => $users,
                'sales_summary'     => $salesSummary,
                'voucher_inventory' => $voucherInventory,
                'payment_history'   => $paymentHistory,
                'seasonal_sales'    => [
                    'this_month' => (float)$salesThisMonth,
                    'last_month' => (float)$salesLastMonth,
                    'this_year'  => (float)$salesThisYear
                ]
            ]
        ]);
    }

    public function processPayment()
    {
        $session = session();
        if (!$session->get('user_logged_in') || $session->get('role') !== 'company_admin') {
            return $this->respond(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $request = $this->request;
        if (!$request->is('post')) {
            return $this->respond(['success' => false, 'message' => 'Invalid request method'], 405);
        }

        $companyId = $this->getCompanyId();
        $resellerId = $request->getPost('reseller_id');
        $amount = (float)$request->getPost('amount');
        $method = $request->getPost('method') ?? 'Cash';
        $notes = $request->getPost('notes') ?? '';

        if (!$resellerId || $amount <= 0) {
            return $this->respond(['success' => false, 'message' => 'Invalid input data']);
        }

        $reseller = $this->db->table('users')
            ->select('username')
            ->where('id', $resellerId)
            ->where('company_id', $companyId)
            ->where('role', 'reseller')
            ->get()->getRowArray();

        if (!$reseller) {
            return $this->respond(['success' => false, 'message' => 'Reseller not found']);
        }

        $username = $reseller['username'];

        try {
            $this->db->transStart();

            $historyItems = $this->db->table('purchase_history')
                ->select('id, total_price, paid_amount, invoice_id')
                ->where('reseller_name', $username)
                ->where('company_id', $companyId)
                ->groupStart()
                    ->where('payment_status IS NULL', null, false)
                    ->orWhere('payment_status !=', 'paid')
                ->groupEnd()
                ->where('total_price > paid_amount', null, false)
                ->orderBy('id', 'ASC')
                ->get()->getResultArray();

            $remainingPayment = $amount;

            foreach ($historyItems as $hist) {
                if ($remainingPayment <= 0) break;

                $histDue = $hist['total_price'] - $hist['paid_amount'];
                $paymentForThisHist = min($remainingPayment, $histDue);

                if ($paymentForThisHist > 0) {
                    $newHistPaid = $hist['paid_amount'] + $paymentForThisHist;
                    $histStatus = ($newHistPaid >= $hist['total_price']) ? 'paid' : 'partial';

                    $this->db->table('purchase_history')
                        ->where('id', $hist['id'])
                        ->update(['paid_amount' => $newHistPaid, 'payment_status' => $histStatus]);

                    if (!empty($hist['invoice_id'])) {
                        $inv = $this->db->table('reseller_invoices')
                            ->select('id, total_amount, paid_amount')
                            ->where('id', $hist['invoice_id'])
                            ->get()->getRowArray();

                        if ($inv) {
                            $newInvPaid = min($inv['paid_amount'] + $paymentForThisHist, $inv['total_amount']);
                            $invStatus = ($newInvPaid >= $inv['total_amount']) ? 'paid' : 'partial';

                            $this->db->table('reseller_invoices')
                                ->where('id', $inv['id'])
                                ->update(['paid_amount' => $newInvPaid, 'status' => $invStatus]);
                        }
                    }

                    $remainingPayment -= $paymentForThisHist;
                }
            }

            $this->db->table('reseller_payments')->insert([
                'company_id'     => $companyId,
                'reseller_name'  => $username,
                'amount'         => $amount,
                'payment_method' => $method,
                'notes'          => $notes
            ]);

            $this->db->transComplete();

            if ($this->db->transStatus() === false) {
                return $this->respond(['success' => false, 'message' => 'Error processing payment']);
            }

            return $this->respond(['success' => true, 'message' => 'Payment processed successfully']);
        } catch (\Exception $e) {
            return $this->respond(['success' => false, 'message' => 'Error processing payment: ' . $e->getMessage()]);
        }
    }

    public function deletePayment()
    {
        $session = session();
        if (!$session->get('user_logged_in') || ($session->get('role') !== 'company_admin' && $session->get('role') !== 'manager')) {
            return $this->respond(['success' => false, 'message' => 'Unauthorized access'], 401);
        }

        $request = $this->request;
        if (!$request->is('post')) {
            return $this->respond(['success' => false, 'message' => 'Invalid request method'], 405);
        }

        $companyId = $this->getCompanyId();
        $paymentId = $request->getPost('id');

        if (!$paymentId) {
            return $this->respond(['success' => false, 'message' => 'Payment ID required']);
        }

        $payment = $this->db->table('reseller_payments')
            ->where('id', $paymentId)
            ->where('company_id', $companyId)
            ->get()->getRowArray();

        if (!$payment) {
            return $this->respond(['success' => false, 'message' => 'Payment record not found']);
        }

        $amountToRevert = (float)$payment['amount'];
        $username = $payment['reseller_name'];

        try {
            $this->db->transStart();

            $historyItems = $this->db->table('purchase_history')
                ->select('id, total_price, paid_amount, invoice_id')
                ->where('reseller_name', $username)
                ->where('company_id', $companyId)
                ->where('paid_amount >', 0)
                ->orderBy('id', 'DESC')
                ->get()->getResultArray();

            $remainingRevert = $amountToRevert;

            foreach ($historyItems as $hist) {
                if ($remainingRevert <= 0) break;

                $revertForThisHist = min($remainingRevert, (float)$hist['paid_amount']);
                if ($revertForThisHist > 0) {
                    $newHistPaid = (float)$hist['paid_amount'] - $revertForThisHist;
                    $histStatus = ($newHistPaid >= (float)$hist['total_price']) ? 'paid' : (($newHistPaid > 0) ? 'partial' : 'unpaid');

                    $this->db->table('purchase_history')
                        ->where('id', $hist['id'])
                        ->update(['paid_amount' => $newHistPaid, 'payment_status' => $histStatus]);

                    if (!empty($hist['invoice_id'])) {
                        $inv = $this->db->table('reseller_invoices')
                            ->select('id, total_amount, paid_amount')
                            ->where('id', $hist['invoice_id'])
                            ->get()->getRowArray();

                        if ($inv) {
                            $newInvPaid = max(0, (float)$inv['paid_amount'] - $revertForThisHist);
                            $invStatus = ($newInvPaid >= (float)$inv['total_amount']) ? 'paid' : (($newInvPaid > 0) ? 'partial' : 'unpaid');

                            $this->db->table('reseller_invoices')
                                ->where('id', $inv['id'])
                                ->update(['paid_amount' => $newInvPaid, 'status' => $invStatus]);
                        }
                    }

                    $remainingRevert -= $revertForThisHist;
                }
            }

            $this->db->table('reseller_payments')
                ->where('id', $paymentId)
                ->where('company_id', $companyId)
                ->delete();

            $this->db->transComplete();

            if ($this->db->transStatus() === false) {
                return $this->respond(['success' => false, 'message' => 'Failed to delete payment']);
            }

            return $this->respond(['success' => true, 'message' => 'Payment deleted successfully']);
        } catch (\Exception $e) {
            return $this->respond(['success' => false, 'message' => 'Error deleting payment: ' . $e->getMessage()]);
        }
    }
}

