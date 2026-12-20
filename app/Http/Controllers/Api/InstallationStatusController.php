<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ApiCredential;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Una instalación avisa que está activa y con qué versión.
 */
class InstallationStatusController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        /** @var ApiCredential $credential */
        $credential = $request->attributes->get('credential');

        $data = $request->validate([
            'instalacion' => ['required', 'string'],
            'version' => ['nullable', 'string', 'max:30', 'regex:/^[\pL\pN._+-]+$/u'],
        ]);

        // Evita que una copia de la instalación se anuncie como otra.
        if (! hash_equals((string) $credential->installation->code, $data['instalacion'])) {
            return response()->json(['ok' => false, 'mensaje' => 'La credencial es de otra instalación.'], 422);
        }

        // Es lo que dice la instalación: la versión registrada por el equipo no cambia.
        $credential->forceFill(['reported_version' => $data['version'] ?? $credential->reported_version])->save();

        return response()->json([
            'ok' => true,
            'instalacion' => $credential->installation->code,
            'recibido' => now()->toIso8601String(),
            'credencial_vence' => $credential->expires_at->toIso8601String(),
        ]);
    }
}
