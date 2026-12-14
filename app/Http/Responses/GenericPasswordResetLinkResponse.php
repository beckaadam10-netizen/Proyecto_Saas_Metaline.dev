<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Respuesta de "recuperar contraseña" que no revela si un correo existe.
 *
 * Fortify responde con un error distinto cuando el correo no está
 * registrado o cuando la cuenta ya pidió un enlace hace poco, lo que
 * permite enumerar cuentas. Aquí ambos casos devuelven exactamente el
 * mismo mensaje que un envío correcto.
 */
class GenericPasswordResetLinkResponse implements FailedPasswordResetLinkRequestResponse
{
    /**
     * Estados que se responden como si el enlace se hubiera enviado.
     */
    private const MASKED_STATUSES = [
        Password::INVALID_USER,
        Password::RESET_THROTTLED,
    ];

    public function __construct(protected string $status) {}

    public function toResponse($request): Response
    {
        if (in_array($this->status, self::MASKED_STATUSES, true)) {
            $message = trans(Password::RESET_LINK_SENT);

            return $request->wantsJson()
                ? new JsonResponse(['message' => $message], 200)
                : back()->with('status', $message);
        }

        if ($request->wantsJson()) {
            throw ValidationException::withMessages([
                'email' => [trans($this->status)],
            ]);
        }

        return back()
            ->withInput($request->only('email'))
            ->withErrors(['email' => trans($this->status)]);
    }
}
