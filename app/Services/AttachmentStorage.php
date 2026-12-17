<?php

namespace App\Services;

use App\Models\Attachment;
use App\Models\User;
use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * Guarda y entrega archivos adjuntos en el almacenamiento privado.
 */
class AttachmentStorage
{
    public const DISK = 'local';

    public const MAX_KB = 20480;

    /**
     * Guarda el archivo y ejecuta $save con sus datos. Si $save falla, el
     * archivo se borra.
     *
     * @param  Closure(array<string, mixed>): Attachment  $save
     */
    public function put(UploadedFile $file, string $directory, User $actor, Closure $save): Attachment
    {
        // El nombre guardado es aleatorio: el original solo se muestra.
        $path = $file->store("{$directory}/".now()->format('Y'), self::DISK);

        if ($path === false) {
            throw new RuntimeException('No se pudo guardar el archivo.');
        }

        return $this->saving($path, $save, [
            'original_name' => self::displayName($file),
            'mime_type' => (string) $file->getMimeType(),
            'size' => $file->getSize(),
            'uploaded_by' => $actor->id,
        ]);
    }

    /**
     * Igual que put(), para un PDF que generó el sistema.
     *
     * @param  Closure(array<string, mixed>): Attachment  $save
     */
    public function putContents(string $contents, string $name, string $directory, User $actor, Closure $save): Attachment
    {
        $path = "{$directory}/".now()->format('Y').'/'.Str::random(40).'.pdf';

        if (! Storage::disk(self::DISK)->put($path, $contents)) {
            throw new RuntimeException('No se pudo guardar el archivo.');
        }

        return $this->saving($path, $save, [
            'original_name' => $name,
            'mime_type' => 'application/pdf',
            'size' => strlen($contents),
            'uploaded_by' => $actor->id,
        ]);
    }

    /**
     * @param  Closure(array<string, mixed>): Attachment  $save
     * @param  array<string, mixed>  $data
     */
    private function saving(string $path, Closure $save, array $data): Attachment
    {
        try {
            return $save([...$data, 'path' => $path]);
        } catch (Throwable $exception) {
            $this->delete($path);

            throw $exception;
        }
    }

    public function delete(string $path): void
    {
        Storage::disk(self::DISK)->delete($path);
    }

    /**
     * Quien la llama debe haber comprobado el permiso.
     */
    public function response(Attachment $attachment): StreamedResponse
    {
        $disk = Storage::disk(self::DISK);

        abort_unless($disk->exists($attachment->path), 404);

        return $disk->response($attachment->path, $attachment->original_name, [
            'Content-Type' => $attachment->mime_type,
            ...self::HEADERS,
        ], in_array($attachment->mime_type, self::VIEWABLE, true) ? 'inline' : 'attachment');
    }

    /** Se abren en el navegador; los demás se descargan. */
    private const VIEWABLE = ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'];

    /** Un documento financiero no se guarda en cachés. */
    public const HEADERS = [
        'Cache-Control' => 'private, no-store',
        'X-Content-Type-Options' => 'nosniff',
    ];

    /**
     * @return list<string>
     */
    public static function rules(string $formats = 'pdf,jpg,jpeg,png,webp'): array
    {
        return ['file', "mimes:{$formats}", 'max:'.self::MAX_KB];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(string $field, string $formats = 'PDF, JPG, PNG o WebP'): array
    {
        return [
            "{$field}.mimes" => "El archivo debe ser {$formats}.",
            "{$field}.max" => 'El archivo no puede superar los 20 MB.',
            "{$field}.uploaded" => 'No se pudo subir el archivo. Puede que supere el límite del servidor.',
        ];
    }

    private static function displayName(UploadedFile $file): string
    {
        $name = trim((string) preg_replace('/[\x00-\x1F\x7F\/\\\\]+/u', ' ', $file->getClientOriginalName()));
        $extension = pathinfo($name, PATHINFO_EXTENSION);
        $base = Str::limit(pathinfo($name, PATHINFO_FILENAME) ?: 'archivo', 120, '');

        return $extension === '' ? $base : $base.'.'.Str::limit($extension, 10, '');
    }
}
