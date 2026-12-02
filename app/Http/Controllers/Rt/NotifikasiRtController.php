<?php

namespace App\Http\Controllers\Rt;

use App\Http\Controllers\Controller;
use App\Models\Notifikasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class NotifikasiRtController extends Controller
{
    public function index(Request $request): Response
    {
        return response('Notifikasi RT.', 200);
    }

    public function markRead(Notifikasi $notifikasi): RedirectResponse
    {
        return back();
    }

    public function markAllRead(): RedirectResponse
    {
        return back();
    }
}
