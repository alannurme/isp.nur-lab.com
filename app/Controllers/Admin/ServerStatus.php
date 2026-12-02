<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class ServerStatus extends BaseController
{
    public function index()
    {
        return view('admin/server_status/index');
    }
}
