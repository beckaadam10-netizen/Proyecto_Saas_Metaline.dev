<?php

namespace App\Http\Requests\Security;

use App\Concerns\ProfileValidationRules;
use App\Enums\Role;
use App\Models\User;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Alta o edición de una cuenta administrativa. Exige la contraseña de quien
 * lo hace: un rol da acceso a todo lo que ese rol permite.
 */
class UserRequest extends FormRequest
{
    use ProfileValidationRules;

    public function authorize(): bool
    {
        $target = $this->target();

        return $target ? $this->user()->can('update', $target) : $this->user()->can('create', User::class);
    }

    private function target(): ?User
    {
        $target = $this->route('user');

        return $target instanceof User ? $target : null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => Str::lower(trim((string) $this->input('email'))),
            // El propio rol no se edita.
            ...($this->target()?->is($this->user()) ? ['role' => $this->user()->role?->value] : []),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...$this->profileRules($this->target()?->id),
            'role' => ['required', Rule::enum(Role::class), function (string $attribute, mixed $value, Closure $fail) {
                if ($value === Role::SuperAdmin->value && ! $this->user()->isSuperAdmin()) {
                    $fail('Solo un superadministrador puede dar ese rol.');
                }
            }],
            'password' => ['required', 'current_password'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['name' => 'nombre', 'email' => 'correo electrónico', 'role' => 'rol', 'password' => 'contraseña'];
    }
}
