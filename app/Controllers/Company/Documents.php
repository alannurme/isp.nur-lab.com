<?php

namespace App\Controllers\Company;

use App\Controllers\BaseController;

class Documents extends BaseController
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

        $company = [];
        try {
            $company = $db->query("SELECT * FROM companies WHERE id = ?", [$company_id])->getRowArray() ?? [];
        } catch (\Throwable $e) {}

        // Ensure table exists
        try {
            $db->query("CREATE TABLE IF NOT EXISTS company_documents (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL,
                title VARCHAR(255) NOT NULL,
                file_path VARCHAR(255) NOT NULL,
                file_type VARCHAR(50),
                file_size INT,
                uploaded_by VARCHAR(100),
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
        } catch (\Throwable $e) {}

        if ($request->getMethod() === 'post') {
            if ($request->getPost('delete_document')) {
                $doc_id = (int)$request->getPost('delete_document');
                $doc = $db->query("SELECT * FROM company_documents WHERE id = ? AND company_id = ?", [$doc_id, $company_id])->getRowArray();
                if ($doc) {
                    $file_path = FCPATH . $doc['file_path'];
                    if (file_exists($file_path)) {
                        @unlink($file_path);
                    }
                    $db->query("DELETE FROM company_documents WHERE id = ?", [$doc_id]);
                    $session->setFlashdata('success', 'Document deleted successfully!');
                }
            } else {
                $file = $request->getFile('document');
                $title = trim($request->getPost('title') ?? '');

                if ($file && $file->isValid() && !$file->hasMoved()) {
                    $upload_path = FCPATH . 'assets/uploads/documents/company_' . $company_id . '/';
                    if (!is_dir($upload_path)) {
                        mkdir($upload_path, 0777, true);
                    }

                    $new_name = $file->getRandomName();
                    $file->move($upload_path, $new_name);

                    $rel_path = 'assets/uploads/documents/company_' . $company_id . '/' . $new_name;
                    $doc_title = !empty($title) ? $title : $file->getClientName();

                    $db->query("INSERT INTO company_documents (company_id, title, file_path, file_type, file_size, uploaded_by) VALUES (?, ?, ?, ?, ?, ?)", [
                        $company_id,
                        $doc_title,
                        $rel_path,
                        $file->getClientMimeType(),
                        $file->getSize(),
                        $session->get('username') ?? 'Admin'
                    ]);

                    $session->setFlashdata('success', 'Document uploaded successfully!');
                }
            }
            return redirect()->to(base_url('company/documents'));
        }

        $documents = [];
        try {
            $documents = $db->query("SELECT * FROM company_documents WHERE company_id = ? ORDER BY id DESC", [$company_id])->getResultArray() ?? [];
        } catch (\Throwable $e) {}

        $data = [
            'company'   => $company,
            'documents' => $documents,
        ];

        return view('company/documents/index', $data);
    }
}
