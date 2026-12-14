<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Http\Request;

/**
 * Un formulario de acceso no superó la verificación de Cloudflare Turnstile.
 */
class TurnstileFailed
{
    use Dispatchable;

    public function __construct(public Request $request) {}
}
