<?php

namespace App\Http\Controllers\Rt;

use App\Http\Controllers\Controller;
use App\Models\Warga;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class WargaRtController extends Controller
{
    public function index(Request $request): Response
    {
        return response('Data warga RT.', 200);
    }

    public function show(Warga $warga): Response
    {
        abort_unless(Auth::user()?->rt_id && $warga->rt_id === Auth::user()->rt_id, 404);

        return response("Detail warga {$warga->nama_lengkap}.", 200);
    }

    public function storeMutasi(Request $request, Warga $warga): RedirectResponse
    {
        abort_unless(Auth::user()?->rt_id && $warga->rt_id === Auth::user()->rt_id, 404);

        return back();
    }
}
