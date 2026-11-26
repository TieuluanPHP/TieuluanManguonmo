<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;

abstract class Controller
{
    /**
     * Block Admin accounts from directly hitting customer wallet or ticket-buying endpoints.
     */
    protected function forbidAdminCustomerAction(): void
    {
        if (Auth::check() && Auth::user()->isAdmin()) {
            abort(403, 'Anh tính làm gì? 😉 Tài khoản Admin chỉ dùng để quản trị hệ thống, không dùng ví hay mua vé đâu nhé!');
        }
    }
}
