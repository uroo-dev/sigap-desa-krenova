<?php

namespace App\Http\Controllers\Rt;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;

class DashboardRtController extends Controller
{
    public function index(): Response
    {
        return response('Dashboard Ketua RT siap.', 200);
    }
}
