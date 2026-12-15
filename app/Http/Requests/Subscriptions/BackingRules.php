<?php

namespace App\Http\Requests\Subscriptions;

use App\Enums\PaymentBacking;
use Illuminate\Validation\Rule;

/**
 * Respaldo obligatorio para activar o renovar: un pago verificado por quien
 * lo registra, o una autorización con motivo.
 */
final class BackingRules
{
    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        $paid = 'required_if:backing,'.PaymentBacking::Paid->value;
        $authorized = 'required_if:backing,'.PaymentBacking::Authorized->value;

        return [
            'backing' => ['required', Rule::enum(PaymentBacking::class)],
            'paid_on' => ['nullable', $paid, 'date', 'before_or_equal:today'],
            'payment_reference' => ['nullable', $paid, 'string', 'max:100'],
            'authorization_reason' => ['nullable', $authorized, 'string', 'max:500'],
        ];
    }

    /**
     * Solo los datos que corresponden al tipo de respaldo elegido.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function only(array $data): array
    {
        return $data['backing'] === PaymentBacking::Paid->value
            ? ['backing' => $data['backing'], 'paid_on' => $data['paid_on'], 'payment_reference' => $data['payment_reference']]
            : ['backing' => $data['backing'], 'authorization_reason' => $data['authorization_reason']];
    }

    /**
     * @return array<string, string>
     */
    public static function attributes(): array
    {
        return [
            'backing' => 'respaldo',
            'paid_on' => 'fecha de pago',
            'payment_reference' => 'referencia del pago',
            'authorization_reason' => 'motivo de la autorización',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'paid_on.required_if' => 'Indica la fecha del pago.',
            'payment_reference.required_if' => 'Indica la referencia del pago (recibo, transferencia, etc.).',
            'authorization_reason.required_if' => 'Indica por qué se autoriza sin pago.',
        ];
    }
}
