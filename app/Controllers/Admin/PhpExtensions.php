<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class PhpExtensions extends BaseController
{
    public function index()
    {
        return view('admin/php_extensions/index');
    }
}
