<?php

namespace App\Http\Controllers\Rt;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ProfilRtController extends Controller
{
    public function edit(): Response
    {
        return response('Profil RT.', 200);
    }

    public function update(Request $request): RedirectResponse
    {
        return back();
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        return back();
    }
}
