<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;

abstract class Controller
{
    /**
     * Block Admin and Organizer accounts from using customer wallet or ticket-buying endpoints.
     */
    protected function forbidNonCustomerAction(): void
    {
        if (! Auth::check()) {
            return;
        }

        $user = Auth::user();

        if ($user->isAdmin()) {
            abort(403, 'Anh tính làm gì? 😉 Tài khoản Admin chỉ dùng để quản trị hệ thống, không dùng ví hay mua vé đâu nhé!');
        }

        if ($user->isOrganizer()) {
            abort(403, 'Anh tính làm gì? 😉 Tài khoản Ban tổ chức chỉ dùng để tổ chức sự kiện và nhận 100% doanh thu vé, không dùng ví mua hàng hay đặt vé đâu nhé!');
        }
    }
}
