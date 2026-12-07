<?php

namespace App\Http\Controllers;

use App\Services\SigapAssistantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AsistenAiController extends Controller
{
    public function ask(Request $request, SigapAssistantService $assistantService): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'min:2', 'max:500'],
        ], [
            'message.required' => 'Tuliskan pertanyaan atau perintah terlebih dahulu.',
            'message.min' => 'Pertanyaan minimal 2 karakter.',
        ]);

        $user = Auth::user();
        abort_unless($user !== null, 401);

        $result = $assistantService->respond($user, (string) $validated['message']);

        return response()->json($result);
    }
}
