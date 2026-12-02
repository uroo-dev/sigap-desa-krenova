<?php

namespace App\Http\Controllers\Rt;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class RiwayatRtController extends Controller
{
    public function index(Request $request): Response
    {
        return response('Riwayat penanganan RT.', 200);
    }

    public function exportCsv(Request $request): Response
    {
        return response('', 200);
    }
}
