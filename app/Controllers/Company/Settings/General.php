<?php

namespace App\Controllers\Company\Settings;

use App\Controllers\BaseController;

class General extends BaseController
{
    public function index()
    {
        $db = \Config\Database::connect();
        $session = session();
        $request = $this->request ?? \Config\Services::request();

        $company_id = $session->get('company_id');
        if (!$company_id) {
            return redirect()->to('/login');
        }

        if (strtolower($request->getMethod()) === 'post' || !empty($_POST)) {
            $company_name   = trim($request->getPost('company_name') ?? '');
            $contact_person = trim($request->getPost('contact_person') ?? '');
            $email          = trim($request->getPost('email') ?? '');
            $phone          = trim($request->getPost('phone') ?? '');
            $address        = trim($request->getPost('address') ?? '');
            $timezone       = trim($request->getPost('timezone') ?? 'Asia/Dhaka');
            $logo_url       = trim($request->getPost('logo_url') ?? '');

            try {
                if ($logo_url === '' || filter_var($logo_url, FILTER_VALIDATE_URL) || strpos($logo_url, 'assets/') === 0) {
                    $db->query("UPDATE companies SET logo = ? WHERE id = ?", [$logo_url, $company_id]);
                }

                $db->query("UPDATE companies SET company_name = ?, contact_person = ?, email = ?, phone = ?, address = ?, timezone = ? WHERE id = ?", [
                    $company_name, $contact_person, $email, $phone, $address, $timezone, $company_id
                ]);

                $req_domain = trim($request->getPost('requested_domain') ?? '');
                if (!empty($req_domain)) {
                    $chk = $db->query("SELECT id FROM domain_requests WHERE company_id = ? AND requested_domain = ? AND status = 'pending'", [$company_id, $req_domain])->getRowArray();
                    if (!$chk) {
                        $db->query("INSERT INTO domain_requests (company_id, requested_domain, status) VALUES (?, ?, 'pending')", [$company_id, $req_domain]);
                    }
                }

                $session->setFlashdata('success', 'Company information updated successfully!');
            } catch (\Throwable $e) {
                $session->setFlashdata('error', 'Error updating information: ' . $e->getMessage());
            }

            return redirect()->to(base_url('company/settings/general'));
        }

        $company = [];
        try {
            $company = $db->query("SELECT * FROM companies WHERE id = ?", [$company_id])->getRowArray() ?? [];
        } catch (\Throwable $e) {}

        $data = [
            'company' => $company,
        ];

        return view('company/settings/general', $data);
    }
}
