<?php

namespace App\Http\Controllers\Rt;

use App\Http\Controllers\Controller;
use App\Models\Laporan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class PeninjauanRtController extends Controller
{
    public function index(): Response
    {
        return response('Peninjauan ulang RT.', 200);
    }

    public function proses(Request $request, Laporan $laporan): RedirectResponse
    {
        abort_unless(Auth::user()?->rt_id && $laporan->rt_id === Auth::user()->rt_id, 404);

        return back();
    }
}
