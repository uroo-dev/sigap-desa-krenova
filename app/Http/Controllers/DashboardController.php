<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    /**
     * Arahkan pengguna ke dashboard sesuai role maupun hak akses modulnya.
     */
    public function index(): RedirectResponse
    {
        return redirect()->route(Auth::user()->dashboardRoute());
    }
}
