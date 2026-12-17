<?php

namespace App\Services\Billing;

use App\Enums\PaymentStatus;
use App\Models\Attachment;
use App\Models\Payment;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Billing\Concerns\LocksClientAccount;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

/**
 * Comprobantes de un pago, en el almacenamiento privado.
 */
class PaymentAttachmentService
{
    use LocksClientAccount;

    public const DISK = 'local';

    public const MAX_KB = 20480;

    public const MAX_FILES = 10;

    public function __construct(private AuditLogger $audit) {}

    public function attach(Payment $payment, UploadedFile $file, User $actor): Attachment
    {
        // El nombre guardado es aleatorio: el original solo se muestra.
        $path = $file->store('comprobantes/'.now()->format('Y'), self::DISK);

        if ($path === false) {
            throw new RuntimeException('No se pudo guardar el comprobante.');
        }

        try {
            return $this->forClient($payment->client_id, function () use ($payment, $file, $path, $actor) {
                $payment->refresh();

                if (! self::accepts($payment)) {
                    throw ValidationException::withMessages(['file' => "Un pago {$payment->status->label()} no admite comprobantes."]);
                }

                if ($payment->attachments()->count() >= self::MAX_FILES) {
                    throw ValidationException::withMessages(['file' => 'Un pago admite como máximo '.self::MAX_FILES.' comprobantes.']);
                }

                /** @var Attachment $attachment */
                $attachment = $payment->attachments()->create([
                    'original_name' => self::displayName($file),
                    'path' => $path,
                    'mime_type' => (string) $file->getMimeType(),
                    'size' => $file->getSize(),
                    'uploaded_by' => $actor->id,
                ]);

                $this->audit->record($payment, 'attachment_added', $attachment->original_name);

                return $attachment;
            });
        } catch (Throwable $exception) {
            Storage::disk(self::DISK)->delete($path);

            throw $exception;
        }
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

            DB::afterCommit(fn () => Storage::disk(self::DISK)->delete($attachment->path));
        });
    }

    public static function accepts(Payment $payment): bool
    {
        return ! in_array($payment->status, [PaymentStatus::Rejected, PaymentStatus::Voided], true);
    }

    /**
     * Reglas del archivo, compartidas por el registro del pago y su ficha.
     *
     * @return list<string>
     */
    public static function rules(): array
    {
        return ['file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:'.self::MAX_KB];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(string $field): array
    {
        return [
            "{$field}.mimes" => 'El comprobante debe ser PDF, JPG, PNG o WebP.',
            "{$field}.max" => 'El comprobante no puede superar los 20 MB.',
            "{$field}.uploaded" => 'No se pudo subir el archivo. Puede que supere el límite del servidor.',
        ];
    }

    private static function displayName(UploadedFile $file): string
    {
        $name = trim((string) preg_replace('/[\x00-\x1F\x7F\/\\\\]+/u', ' ', $file->getClientOriginalName()));
        $extension = pathinfo($name, PATHINFO_EXTENSION);
        $base = Str::limit(pathinfo($name, PATHINFO_FILENAME) ?: 'comprobante', 120, '');

        return $extension === '' ? $base : $base.'.'.Str::limit($extension, 10, '');
    }
}
