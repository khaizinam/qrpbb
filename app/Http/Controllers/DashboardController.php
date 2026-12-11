<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Show the authenticated user's dashboard.
     */
    public function index(Request $request): View
    {
        $user = $request->user()->load('setting');

        return view('dashboard', [
            'user' => $user,
            'setting' => $user->setting,
        ]);
    }
}
