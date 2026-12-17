<?php

namespace App\Services\Billing;

use App\Enums\Currency;
use App\Enums\DocumentType;
use App\Enums\PaymentStatus;
use App\Models\Attachment;
use App\Models\BillingDocument;
use App\Models\BillingIssuer;
use App\Models\Client;
use App\Models\FinancialObligation;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\User;
use App\Services\AttachmentStorage;
use App\Services\AuditLogger;
use App\Services\Billing\Concerns\LocksClientAccount;
use App\Support\Geography;
use App\Support\Money;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Proformas, recibos y registro de facturas.
 *
 * El sistema no emite facturas fiscales: anota las que ya se emitieron por
 * la vía habitual. Su numeración interna no es una numeración fiscal.
 */
class DocumentService
{
    use LocksClientAccount;

    public function __construct(private AttachmentStorage $storage, private AuditLogger $audit) {}

    /**
     * Proforma por el saldo actual de una cuenta. Reemplaza a la anterior.
     */
    public function proforma(FinancialObligation $obligation, ?string $validUntil, ?string $notes, User $actor): BillingDocument
    {
        return $this->forClient($obligation->client_id, function () use ($obligation, $validUntil, $notes, $actor) {
            $obligation->refresh();
            $balance = $obligation->balanceCents();

            if ($balance === 0) {
                throw ValidationException::withMessages(['record' => 'La cuenta no tiene saldo que cobrar.']);
            }

            $key = "proforma:{$obligation->id}";
            $previous = BillingDocument::query()->where('live_key', $key)->first();

            if ($previous !== null) {
                $this->markVoided($previous, 'Reemplazada por una proforma nueva');
            }

            return $this->issue(DocumentType::Proforma, $obligation->client_id, [
                'obligation_id' => $obligation->id,
                'concept' => $obligation->concept,
                'details' => [
                    'obligation' => $obligation->code,
                    'description' => $obligation->description,
                    'amount' => $obligation->amount,
                    'paid' => Money::fromCents($obligation->paidCents()),
                ],
                'notes' => $notes,
                'currency' => $obligation->currency,
                'subtotal' => Money::fromCents($balance),
                'total' => Money::fromCents($balance),
                'issued_on' => today(),
                'due_on' => $validUntil,
                'live_key' => $key,
            ], $actor);
        });
    }

    /**
     * Recibo de un pago confirmado. Si ya tiene uno vigente, lo devuelve.
     */
    public function receipt(Payment $payment, User $actor): BillingDocument
    {
        return $this->forClient($payment->client_id, function () use ($payment, $actor) {
            $payment->refresh()->load(['method', 'allocations.obligation', 'allocations.refunds', 'refunds']);

            if (! self::allowsReceipt($payment)) {
                throw ValidationException::withMessages(['record' => 'Solo se puede dar recibo de un pago Confirmado.']);
            }

            $key = "recibo:{$payment->id}";
            $existing = BillingDocument::query()->where('live_key', $key)->first();

            if ($existing !== null) {
                return $existing;
            }

            return $this->issue(DocumentType::Receipt, $payment->client_id, [
                'payment_id' => $payment->id,
                'concept' => $payment->concept,
                'details' => [
                    'payment' => $payment->code,
                    'paid_on' => $payment->paid_on->toDateString(),
                    'method' => $payment->method->name,
                    'reference' => $payment->reference,
                    'allocations' => $payment->allocations->map(fn (PaymentAllocation $item) => [
                        'code' => $item->obligation->code,
                        'concept' => $item->obligation->concept,
                        'amount' => $item->amount,
                    ])->values()->all(),
                    'credit' => Money::fromCents($payment->creditCents()),
                    'refunded' => Money::fromCents($payment->refundedCents()),
                ],
                'currency' => $payment->currency,
                'subtotal' => $payment->amount,
                'total' => $payment->amount,
                'issued_on' => today(),
                'live_key' => $key,
            ], $actor);
        });
    }

    /**
     * Registra una factura emitida fuera del sistema.
     *
     * @param  array<string, mixed>  $data
     */
    public function invoice(array $data, ?UploadedFile $file, User $actor): BillingDocument
    {
        $register = fn (?array $attachment) => $this->forClient((int) $data['client_id'], function () use ($data, $attachment, $actor) {
            $this->ensureLinksMatch($data);

            $cents = fn (string $field) => Money::cents($data[$field] ?? 0);
            $total = $cents('subtotal') - $cents('discount') + $cents('tax');

            if ($total <= 0) {
                throw ValidationException::withMessages(['discount' => 'El total de la factura debe ser mayor que cero.']);
            }

            $series = Str::upper(trim((string) ($data['fiscal_series'] ?? '')));
            $number = trim($data['fiscal_number']);
            $key = 'factura:'.hash('sha256', "{$series}|".(ltrim(Str::upper($number), '0') ?: '0'));

            if (BillingDocument::query()->where('live_key', $key)->exists()) {
                throw ValidationException::withMessages(['fiscal_number' => 'Esa factura ya está registrada.']);
            }

            $document = $this->issue(DocumentType::Invoice, (int) $data['client_id'], [
                'obligation_id' => $data['obligation_id'] ?? null,
                'payment_id' => $data['payment_id'] ?? null,
                'concept' => $data['concept'],
                'details' => [],
                'notes' => $data['notes'] ?? null,
                'currency' => Currency::from($data['currency']),
                'subtotal' => Money::fromCents($cents('subtotal')),
                'discount' => Money::fromCents($cents('discount')),
                'tax' => Money::fromCents($cents('tax')),
                'total' => Money::fromCents($total),
                'issued_on' => $data['issued_on'],
                'due_on' => $data['due_on'] ?? null,
                'fiscal_series' => $series ?: null,
                'fiscal_number' => $number,
                'live_key' => $key,
            ], $actor);

            return $attachment === null ? $document : $this->addFile($document, $attachment);
        });

        if ($file === null) {
            return $register(null);
        }

        $document = null;
        $this->storage->put($file, 'facturas', $actor, function (array $attachment) use ($register, &$document) {
            $document = $register($attachment);

            return $document->file;
        });

        return $document;
    }

    /**
     * Agrega el PDF a una factura que se registró sin él.
     */
    public function attachFile(BillingDocument $document, UploadedFile $file, User $actor): void
    {
        $this->storage->put($file, 'facturas', $actor, fn (array $data) => $this->forClient($document->client_id, function () use ($document, $data): Attachment {
            $document->refresh();

            if ($document->type !== DocumentType::Invoice || $document->isVoid()) {
                throw ValidationException::withMessages(['file' => 'Solo se adjunta el archivo a una factura vigente.']);
            }

            if ($document->file()->exists()) {
                throw ValidationException::withMessages(['file' => 'Esta factura ya tiene su archivo.']);
            }

            return $this->addFile($document, $data)->file;
        }));
    }

    public function void(BillingDocument $document, string $reason): void
    {
        $this->forClient($document->client_id, function () use ($document, $reason) {
            $document->refresh();

            if ($document->isVoid()) {
                throw ValidationException::withMessages(['record' => 'El documento ya está anulado.']);
            }

            $this->markVoided($document, $reason);
        });
    }

    /**
     * Los documentos ya emitidos conservan los datos anteriores.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateIssuer(array $data): void
    {
        DB::transaction(function () use ($data) {
            $issuer = BillingIssuer::query()->lockForUpdate()->orderBy('id')->firstOrFail();
            $issuer->fill($data);

            if ($issuer->isDirty()) {
                $changes = array_keys($issuer->getDirty());
                $old = array_intersect_key($issuer->getOriginal(), array_flip($changes));
                $issuer->save();
                $this->audit->record($issuer, 'updated', 'Datos del emisor', $old, $issuer->only($changes));
            }
        });
    }

    public static function allowsReceipt(Payment $payment): bool
    {
        return in_array($payment->status, [PaymentStatus::Confirmed, PaymentStatus::PartiallyRefunded], true);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function issue(DocumentType $type, int $clientId, array $attributes, User $actor): BillingDocument
    {
        // Bloquear al emisor pone en fila la numeración de todos los clientes.
        $issuer = BillingIssuer::query()->lockForUpdate()->orderBy('id')->firstOrFail();
        $number = (int) BillingDocument::query()->where('type', $type->value)->lockForUpdate()->max('number') + 1;

        $document = new BillingDocument([
            ...$attributes,
            'type' => $type,
            'number' => $number,
            'code' => $type->prefix().str_pad((string) $number, 6, '0', STR_PAD_LEFT),
            'client_id' => $clientId,
            'issuer' => $issuer->only(BillingIssuer::FIELDS),
            'recipient' => $this->recipient($clientId),
            'created_by' => $actor->id,
        ]);
        $document->save();

        $this->audit->record($document, 'created', "{$type->label()} {$document->code}", new: [
            'total' => "{$document->total} {$document->currency->value}",
            'concept' => $document->concept,
            'fiscal_number' => $document->fiscal_number,
        ]);

        return $document;
    }

    /**
     * @return array<string, string|null>
     */
    private function recipient(int $clientId): array
    {
        $client = Client::query()->withTrashed()->with('primaryAddress')->findOrFail($clientId);
        $address = $client->primaryAddress;

        return [
            'code' => $client->code,
            'name' => $client->trade_name,
            'legal_name' => $client->legal_name,
            'tax_id' => $client->tax_id,
            'address' => $address === null ? null : collect([
                $address->line, $address->city, $address->department, Geography::countryName($address->country_code),
            ])->filter()->unique()->implode(', '),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function ensureLinksMatch(array $data): void
    {
        foreach (['obligation_id' => FinancialObligation::class, 'payment_id' => Payment::class] as $field => $model) {
            if (empty($data[$field])) {
                continue;
            }

            $record = $model::query()->findOrFail($data[$field]);

            if ($record->client_id !== (int) $data['client_id']) {
                throw ValidationException::withMessages([$field => "{$record->code} no es de este cliente."]);
            }

            if ($record->currency->value !== $data['currency']) {
                throw ValidationException::withMessages(['currency' => "{$record->code} está en {$record->currency->value}."]);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function addFile(BillingDocument $document, array $data): BillingDocument
    {
        $document->file()->create($data);
        $this->audit->record($document, 'attachment_added', $data['original_name']);

        return $document->load('file');
    }

    private function markVoided(BillingDocument $document, string $reason): void
    {
        $document->forceFill(['voided_at' => now(), 'live_key' => null])->save();
        $this->audit->record($document, 'voided', "Motivo: {$reason}");
    }
}
