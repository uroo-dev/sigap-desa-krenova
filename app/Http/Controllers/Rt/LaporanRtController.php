<?php

namespace App\Http\Controllers\Rt;

use App\Http\Controllers\Controller;
use App\Models\Laporan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class LaporanRtController extends Controller
{
    public function index(Request $request): Response
    {
        return response('Daftar laporan RT.', 200);
    }

    public function show(Laporan $laporan): Response
    {
        abort_unless(Auth::user()?->rt_id && $laporan->rt_id === Auth::user()->rt_id, 404);

        return response("Detail laporan {$laporan->nomor_laporan}.", 200);
    }

    public function verifikasi(Request $request, Laporan $laporan): RedirectResponse
    {
        abort_unless(Auth::user()?->rt_id && $laporan->rt_id === Auth::user()->rt_id, 404);

        return back();
    }

    public function tolak(Request $request, Laporan $laporan): RedirectResponse
    {
        abort_unless(Auth::user()?->rt_id && $laporan->rt_id === Auth::user()->rt_id, 404);

        return back();
    }

    public function updateProgress(Request $request, Laporan $laporan): RedirectResponse
    {
        abort_unless(Auth::user()?->rt_id && $laporan->rt_id === Auth::user()->rt_id, 404);

        return back();
    }

    public function tandaiSelesai(Request $request, Laporan $laporan): RedirectResponse
    {
        abort_unless(Auth::user()?->rt_id && $laporan->rt_id === Auth::user()->rt_id, 404);

        return back();
    }

    public function ajukanKeKades(Request $request, Laporan $laporan): RedirectResponse
    {
        abort_unless(Auth::user()?->rt_id && $laporan->rt_id === Auth::user()->rt_id, 404);

        return back();
    }
}
