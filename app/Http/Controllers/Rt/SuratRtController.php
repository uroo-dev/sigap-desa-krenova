<?php

namespace App\Http\Controllers\Rt;

use App\Http\Controllers\Controller;
use App\Models\Surat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class SuratRtController extends Controller
{
    public function index(Request $request): Response
    {
        return response('Pengantar surat RT.', 200);
    }

    public function show(Surat $surat): Response
    {
        abort_unless(Auth::user()?->rt_id && $surat->rt_id === Auth::user()->rt_id, 404);

        return response("Detail surat #{$surat->id}.", 200);
    }

    public function approve(Request $request, Surat $surat): RedirectResponse
    {
        abort_unless(Auth::user()?->rt_id && $surat->rt_id === Auth::user()->rt_id, 404);

        return back();
    }

    public function reject(Request $request, Surat $surat): RedirectResponse
    {
        abort_unless(Auth::user()?->rt_id && $surat->rt_id === Auth::user()->rt_id, 404);

        return back();
    }
}
