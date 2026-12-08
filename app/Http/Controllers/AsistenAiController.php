<?php

namespace App\Http\Controllers;

use App\Services\SigapAssistantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AsistenAiController extends Controller
{
    public function page(Request $request, SigapAssistantService $assistantService): View
    {
        $user = Auth::user();
        $fallbackReturn = $user !== null ? route('dashboard') : route('home');
        $requestedReturn = (string) $request->query('return', '');

        $returnUrl = $fallbackReturn;
        if ($requestedReturn !== '' && str_starts_with($requestedReturn, '/') && ! str_starts_with($requestedReturn, '//')) {
            $returnUrl = $requestedReturn;
        } elseif ($requestedReturn !== '') {
            $parsedHost = parse_url($requestedReturn, PHP_URL_HOST);
            $parsedPath = parse_url($requestedReturn, PHP_URL_PATH);
            $parsedQuery = parse_url($requestedReturn, PHP_URL_QUERY);
            if ($parsedHost === $request->getHost() && is_string($parsedPath) && $parsedPath !== '' && $parsedPath !== '/tanya-sigap') {
                $returnUrl = $parsedPath . ($parsedQuery ? '?' . $parsedQuery : '');
            }
        }

        return view('asisten.page', [
            'clientConfig' => $assistantService->getClientConfig($user),
            'returnUrl' => $returnUrl,
        ]);
    }

    public function ask(Request $request, SigapAssistantService $assistantService): JsonResponse
    {
        $validated = $this->validatePayload($request);

        $user = Auth::user();
        abort_unless($user !== null, 401);

        $history = is_array($validated['history'] ?? null) ? $validated['history'] : [];
        $result = $assistantService->respond($user, (string) $validated['message'], $history);

        return response()->json($result);
    }

    public function askPublic(Request $request, SigapAssistantService $assistantService): JsonResponse
    {
        $validated = $this->validatePayload($request);

        $history = is_array($validated['history'] ?? null) ? $validated['history'] : [];
        $result = $assistantService->respondPublic((string) $validated['message'], $history);

        return response()->json($result);
    }

    /**
     * @return array{message: string, history?: array<int, array{sender: string, text: string}>}
     */
    private function validatePayload(Request $request): array
    {
        return $request->validate([
            'message' => ['required', 'string', 'min:2', 'max:1000'],
            'history' => ['nullable', 'array', 'max:12'],
            'history.*.sender' => ['required_with:history', 'in:user,ai'],
            'history.*.text' => ['required_with:history', 'string', 'max:2000'],
        ], [
            'message.required' => 'Tuliskan pertanyaan atau perintah terlebih dahulu.',
            'message.min' => 'Pertanyaan minimal 2 karakter.',
            'message.max' => 'Pertanyaan maksimal 1000 karakter.',
        ]);
    }
}
