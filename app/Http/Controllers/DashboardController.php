<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        return redirect($request->user()->is_admin ? '/admin/orders' : '/shop');
    }
}