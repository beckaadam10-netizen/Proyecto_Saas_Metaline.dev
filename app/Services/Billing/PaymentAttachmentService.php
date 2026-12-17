<?php

namespace App\Services\Billing;

use App\Enums\PaymentStatus;
use App\Models\Attachment;
use App\Models\Payment;
use App\Models\User;
use App\Services\AttachmentStorage;
use App\Services\AuditLogger;
use App\Services\Billing\Concerns\LocksClientAccount;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Comprobantes de un pago, en el almacenamiento privado.
 */
class PaymentAttachmentService
{
    use LocksClientAccount;

    public const MAX_FILES = 10;

    public function __construct(private AttachmentStorage $storage, private AuditLogger $audit) {}

    public function attach(Payment $payment, UploadedFile $file, User $actor): Attachment
    {
        return $this->storage->put($file, 'comprobantes', $actor, fn (array $data) => $this->forClient($payment->client_id, function () use ($payment, $data) {
            $payment->refresh();

            if (! self::accepts($payment)) {
                throw ValidationException::withMessages(['file' => "Un pago {$payment->status->label()} no admite comprobantes."]);
            }

            if ($payment->attachments()->count() >= self::MAX_FILES) {
                throw ValidationException::withMessages(['file' => 'Un pago admite como máximo '.self::MAX_FILES.' comprobantes.']);
            }

            /** @var Attachment $attachment */
            $attachment = $payment->attachments()->create($data);
            $this->audit->record($payment, 'attachment_added', $attachment->original_name);

            return $attachment;
        }));
    }

    /**
     * Solo mientras el pago está pendiente: después, el comprobante respalda
     * una operación ya confirmada.
     */
    public function remove(Payment $payment, Attachment $attachment): void
    {
        $this->forClient($payment->client_id, function () use ($payment, $attachment) {
            $payment->refresh();

            if ($payment->status !== PaymentStatus::Pending) {
                throw ValidationException::withMessages(['record' => 'Solo se puede quitar un comprobante mientras el pago está Pendiente.']);
            }

            $attachment->delete();
            $this->audit->record($payment, 'attachment_removed', $attachment->original_name);

            DB::afterCommit(fn () => $this->storage->delete($attachment->path));
        });
    }

    public static function accepts(Payment $payment): bool
    {
        return ! in_array($payment->status, [PaymentStatus::Rejected, PaymentStatus::Voided], true);
    }
}
