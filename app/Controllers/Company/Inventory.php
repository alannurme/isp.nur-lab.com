<?php

namespace App\Controllers\Company;

use App\Controllers\BaseController;

class Inventory extends BaseController
{
    public function index()
    {
        return $this->products();
    }

    public function products()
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

        $data = [
            'company' => $company,
            'success' => session()->getFlashdata('msg'),
            'error'   => session()->getFlashdata('error'),
        ];

        return view('company/inventory/products', $data);
    }

    public function categories()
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

        $data = [
            'company' => $company,
            'success' => session()->getFlashdata('msg'),
            'error'   => session()->getFlashdata('error'),
        ];

        return view('company/inventory/categories', $data);
    }

    public function sells()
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

        $data = [
            'company' => $company,
            'success' => session()->getFlashdata('msg'),
            'error'   => session()->getFlashdata('error'),
        ];

        return view('company/inventory/sells', $data);
    }

    public function reports()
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

        $data = [
            'company' => $company,
            'success' => session()->getFlashdata('msg'),
            'error'   => session()->getFlashdata('error'),
        ];

        return view('company/inventory/reports', $data);
    }

    public function view_sale_invoice()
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

        $data = [
            'company' => $company,
            'success' => session()->getFlashdata('msg'),
            'error'   => session()->getFlashdata('error'),
        ];

        return view('company/inventory/view_sale_invoice', $data);
    }
}
