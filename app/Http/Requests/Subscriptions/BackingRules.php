<?php

namespace App\Http\Requests\Subscriptions;

use App\Enums\PaymentBacking;
use Closure;
use Illuminate\Validation\Rule;

/**
 * Respaldo obligatorio para activar o renovar: la cuenta del período pagada
 * (lo comprueba SubscriptionChargeService) o una autorización con motivo,
 * reservada a quien puede darla.
 */
final class BackingRules
{
    /**
     * @return array<string, mixed>
     */
    public static function rules(bool $canAuthorize): array
    {
        return [
            'backing' => ['required', Rule::enum(PaymentBacking::class), function (string $attribute, mixed $value, Closure $fail) use ($canAuthorize) {
                if ($value === PaymentBacking::Authorized->value && ! $canAuthorize) {
                    $fail('Solo un administrador puede autorizar un período sin pago.');
                }
            }],
            'authorization_reason' => ['nullable', 'required_if:backing,'.PaymentBacking::Authorized->value, 'string', 'max:500'],
        ];
    }

    /**
     * Motivo de la autorización, o null si el período está pagado.
     *
     * @param  array<string, mixed>  $data
     */
    public static function authorization(array $data): ?string
    {
        return $data['backing'] === PaymentBacking::Authorized->value ? $data['authorization_reason'] : null;
    }

    /**
     * @return array<string, string>
     */
    public static function attributes(): array
    {
        return ['backing' => 'respaldo', 'authorization_reason' => 'motivo de la autorización'];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return ['authorization_reason.required_if' => 'Indica por qué se autoriza sin pago.'];
    }
}
