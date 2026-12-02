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

            try {
                $logo = $request->getFile('logo');
                if ($logo && $logo->isValid() && !$logo->hasMoved()) {
                    $fcpath_upload_dir   = rtrim(FCPATH, '/\\') . '/assets/uploads/logos/';
                    $rootpath_upload_dir = rtrim(ROOTPATH, '/\\') . '/assets/uploads/logos/';

                    if (!is_dir($fcpath_upload_dir)) {
                        @mkdir($fcpath_upload_dir, 0777, true);
                    }
                    if (!is_dir($rootpath_upload_dir)) {
                        @mkdir($rootpath_upload_dir, 0777, true);
                    }

                    $ext = strtolower($logo->getClientExtension());
                    if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'svg', 'webp'])) {
                        $newName = 'logo_' . $company_id . '_' . time() . '.' . $ext;
                        if ($logo->move($fcpath_upload_dir, $newName, true)) {
                            @copy($fcpath_upload_dir . $newName, $rootpath_upload_dir . $newName);
                            $logo_path = 'assets/uploads/logos/' . $newName;
                            $db->query("UPDATE companies SET logo = ? WHERE id = ?", [$logo_path, $company_id]);
                        }
                    }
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
