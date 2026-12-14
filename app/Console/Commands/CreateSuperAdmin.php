<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Enums\SecurityEventType;
use App\Models\User;
use App\Services\SecurityLogger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

/**
 * Procedimiento seguro para crear (o promover) un superadministrador.
 *
 * - Es interactivo: la contraseña nunca se pasa como argumento, para que
 *   no quede en el historial de la terminal ni en la lista de procesos.
 * - La contraseña se valida con la política del panel y se guarda con hash.
 * - El 2FA es obligatorio: se exigirá configurarlo en el primer acceso.
 */
class CreateSuperAdmin extends Command
{
    protected $signature = 'metaline:crear-superadmin
                            {--promover= : Correo de una cuenta existente que se convertirá en superadministrador}';

    protected $description = 'Crea un superadministrador de Metaline.dev (o promueve una cuenta existente)';

    public function handle(SecurityLogger $logger): int
    {
        if (! $this->input->isInteractive()) {
            $this->components->error('Este comando debe ejecutarse de forma interactiva.');

            return self::FAILURE;
        }

        return $this->option('promover')
            ? $this->promote((string) $this->option('promover'), $logger)
            : $this->create($logger);
    }

    private function create(SecurityLogger $logger): int
    {
        $this->components->info('Nuevo superadministrador de Metaline.dev');

        if (User::where('role', Role::SuperAdmin)->exists()
            && ! confirm('Ya existe al menos un superadministrador. ¿Crear otro?', default: false)) {
            $this->components->warn('Operación cancelada.');

            return self::FAILURE;
        }

        $name = text(
            label: 'Nombre completo',
            required: true,
            validate: fn (string $value) => $this->firstError(['name' => $value], ['name' => ['required', 'string', 'max:255']]),
        );

        $email = Str::lower(text(
            label: 'Correo electrónico',
            required: true,
            validate: fn (string $value) => $this->firstError(
                ['email' => Str::lower($value)],
                ['email' => ['required', 'string', 'email', 'max:255', 'unique:users,email']],
            ),
        ));

        $password = password(
            label: 'Contraseña',
            required: true,
            validate: fn (string $value) => $this->firstError(['password' => $value], ['password' => ['required', Password::defaults()]]),
            hint: 'Mínimo 12 caracteres, con mayúsculas, minúsculas, números y símbolos.',
        );

        $confirmation = password(label: 'Confirma la contraseña', required: true);

        if (! hash_equals($password, $confirmation)) {
            $this->components->error('Las contraseñas no coinciden. No se creó ninguna cuenta.');

            return self::FAILURE;
        }

        $user = new User;
        $user->forceFill([
            'name' => $name,
            'email' => $email,
            'password' => $password, // El cast "hashed" del modelo la guarda con hash.
            'role' => Role::SuperAdmin,
            // Cuenta creada por un operador con acceso al servidor.
            'email_verified_at' => now(),
        ])->save();

        $logger->record(SecurityEventType::RoleChanged, $user, metadata: [
            'origen' => 'consola',
            'accion' => 'cuenta creada',
            'rol_nuevo' => Role::SuperAdmin->value,
        ]);

        $this->components->info("Superadministrador creado: {$user->email}");
        $this->components->warn('En el primer acceso se exigirá configurar la autenticación en dos pasos (2FA).');

        return self::SUCCESS;
    }

    private function promote(string $email, SecurityLogger $logger): int
    {
        $user = User::where('email', Str::lower($email))->first();

        if (! $user) {
            $this->components->error("No existe ninguna cuenta con el correo {$email}.");

            return self::FAILURE;
        }

        if ($user->isSuperAdmin()) {
            $this->components->info("{$user->email} ya es superadministrador.");

            return self::SUCCESS;
        }

        $current = $user->role?->label() ?? 'sin rol';

        if (! confirm("¿Convertir a {$user->name} <{$user->email}> ({$current}) en superadministrador?", default: false)) {
            $this->components->warn('Operación cancelada.');

            return self::FAILURE;
        }

        $previous = $user->role?->value;

        $user->forceFill(['role' => Role::SuperAdmin])->save();

        $logger->record(SecurityEventType::RoleChanged, $user, metadata: [
            'origen' => 'consola',
            'accion' => 'promoción',
            'rol_anterior' => $previous,
            'rol_nuevo' => Role::SuperAdmin->value,
        ]);

        $this->components->info("{$user->email} ahora es superadministrador.");

        if (! $user->hasEnabledTwoFactorAuthentication()) {
            $this->components->warn('En su próximo acceso se le exigirá configurar la autenticación en dos pasos (2FA).');
        }

        return self::SUCCESS;
    }

    /**
     * Devuelve el primer error de validación o null si es válido.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $rules
     */
    private function firstError(array $data, array $rules): ?string
    {
        $validator = Validator::make($data, $rules);

        return $validator->fails() ? $validator->errors()->first() : null;
    }
}
