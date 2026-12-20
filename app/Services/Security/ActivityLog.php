<?php

namespace App\Services\Security;

use App\Enums\SecurityEventType;
use App\Models\AuditLog;
use App\Models\SecurityEvent;
use App\Models\User;
use App\Support\AuditVocabulary;
use App\Support\UserAgentSummary;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;

/**
 * Registro de actividades: une lo que se hizo en los módulos (audit_logs)
 * con los accesos (security_events) en una sola lista de solo lectura.
 */
class ActivityLog
{
    private const PER_PAGE = 30;

    /** Campos que nunca se muestran, aunque algún módulo los registrara. */
    private const HIDDEN = '/password|contrase|secret|token|api_?key|recovery/i';

    /** Accesos que no se concretaron. */
    public const REJECTED = [
        SecurityEventType::LoginFailed, SecurityEventType::Lockout, SecurityEventType::TurnstileFailed,
        SecurityEventType::TwoFactorFailed, SecurityEventType::AccessDenied, SecurityEventType::ApiAuthFailed, SecurityEventType::ApiReplay,
    ];

    /**
     * @param  array{q?: string|null, modulo?: string|null, usuario?: int|string|null, resultado?: string|null, desde?: string|null, hasta?: string|null}  $filters
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function paginate(array $filters): LengthAwarePaginator
    {
        $page = Paginator::resolveCurrentPage();
        $sources = array_filter([$this->changes($filters), $this->accesses($filters)]);
        $total = 0;
        $keys = collect();

        // Cada tabla entrega solo lo que podría entrar hasta esta página: así
        // se aprovecha su índice por fecha en lugar de unir ambas completas.
        foreach ($sources as $source) {
            $total += (clone $source)->count();
            $keys = $keys->concat((clone $source)->latest('created_at')->latest('id')->limit($page * self::PER_PAGE)->get(['id', 'created_at'])
                ->map(fn (Model $record) => ['source' => $record::class, 'id' => $record->getKey(), 'at' => $record->getAttribute('created_at')->getTimestamp()]));
        }

        $keys = $keys->sort(fn (array $a, array $b) => [$b['at'], $b['source'], $b['id']] <=> [$a['at'], $a['source'], $a['id']])
            ->forPage($page, self::PER_PAGE)->values();

        return new LengthAwarePaginator($this->hydrate($keys), $total, self::PER_PAGE, $page, ['path' => Paginator::resolveCurrentPath(), 'query' => array_filter($filters)]);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<AuditLog>|null
     */
    private function changes(array $filters): ?Builder
    {
        $module = $filters['modulo'] ?? null;

        // Solo se registra lo que se completó: no hay cambios rechazados.
        if ($module === AuditVocabulary::ACCESS || ($filters['resultado'] ?? null) === 'rechazado') {
            return null;
        }

        return $this->common(AuditLog::query(), $filters, ['description', 'ip_address'])
            ->when($module, fn (Builder $query, string $module) => $query->whereIn('auditable_type', AuditVocabulary::typesOf($module)));
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<SecurityEvent>|null
     */
    private function accesses(array $filters): ?Builder
    {
        if (! in_array($filters['modulo'] ?? null, [null, AuditVocabulary::ACCESS], true)) {
            return null;
        }

        $rejected = array_map(fn (SecurityEventType $type) => $type->value, self::REJECTED);

        return $this->common(SecurityEvent::query(), $filters, ['email', 'ip_address'])
            // Lo que un superadministrador hace sobre otra cuenta ya está en audit_logs.
            ->where(fn (Builder $query) => $query->whereNull('metadata')->orWhere('metadata', 'not like', '%"responsable"%'))
            ->when($filters['resultado'] ?? null, fn (Builder $query, string $result) => $result === 'rechazado'
                ? $query->whereIn('event', $rejected)
                : $query->whereNotIn('event', $rejected));
    }

    /**
     * @template T of Model
     *
     * @param  Builder<T>  $query
     * @param  array<string, mixed>  $filters
     * @param  list<string>  $columns
     * @return Builder<T>
     */
    private function common(Builder $query, array $filters, array $columns): Builder
    {
        return $query
            ->when($filters['usuario'] ?? null, fn (Builder $query, int|string $id) => $query->where('user_id', $id))
            ->when($filters['desde'] ?? null, fn (Builder $query, string $date) => $query->where('created_at', '>=', $date))
            ->when($filters['hasta'] ?? null, fn (Builder $query, string $date) => $query->where('created_at', '<=', "{$date} 23:59:59"))
            ->when(trim((string) ($filters['q'] ?? '')), function (Builder $query, string $term) use ($columns) {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';
                $query->where(function (Builder $query) use ($columns, $like) {
                    foreach ($columns as $column) {
                        $query->orWhere($column, 'like', $like);
                    }

                    $query->orWhereIn('user_id', User::query()->where('name', 'like', $like)->orWhere('email', 'like', $like)->select('id'));
                });
            });
    }

    /**
     * @param  Collection<int, array{source: class-string<Model>, id: int, at: int}>  $keys
     * @return list<array<string, mixed>>
     */
    private function hydrate(Collection $keys): array
    {
        $ids = fn (string $source) => $keys->where('source', $source)->pluck('id');
        $logs = AuditLog::query()->with('user:id,name')->whereIn('id', $ids(AuditLog::class))->get()->keyBy('id');
        $events = SecurityEvent::query()->with('user:id,name,email')->whereIn('id', $ids(SecurityEvent::class))->get()->keyBy('id');
        $subjects = $this->subjects($logs);

        return $keys->map(fn (array $key) => $key['source'] === AuditLog::class
            ? $this->change($logs[$key['id']], $subjects)
            : $this->access($events[$key['id']]))->all();
    }

    /**
     * Registros afectados, una consulta por tipo. Los eliminados no están.
     *
     * @param  Collection<int, AuditLog>  $logs
     * @return array<string, Model>
     */
    private function subjects(Collection $logs): array
    {
        $found = [];

        foreach ($logs->groupBy('auditable_type') as $type => $group) {
            if (! is_subclass_of($type, Model::class)) {
                continue;
            }

            $query = $type::query();

            if (in_array(SoftDeletes::class, class_uses_recursive($type), true)) {
                $query->withoutGlobalScopes();
            }

            foreach ($query->whereKey($group->pluck('auditable_id')->unique())->get() as $model) {
                $found["{$type}:{$model->getKey()}"] = $model;
            }
        }

        return $found;
    }

    /**
     * @param  array<string, Model>  $subjects
     * @return array<string, mixed>
     */
    private function change(AuditLog $log, array $subjects): array
    {
        $type = AuditVocabulary::subject($log->auditable_type);
        $model = $subjects["{$log->auditable_type}:{$log->auditable_id}"] ?? null;
        $trashed = $model !== null && $model->getAttribute('deleted_at') !== null;

        return [
            ...$this->base($log, "c{$log->id}"),
            'action' => AuditVocabulary::event($log->event),
            'module' => AuditVocabulary::MODULES[$type['module']] ?? 'Otro',
            'rejected' => false,
            'description' => $log->description,
            'subject' => [
                'type' => $type['label'],
                'id' => $log->auditable_id,
                'name' => $this->nameOf($model),
                'href' => $model !== null && ! $trashed && $type['route'] ? route($type['route'], $model->getKey(), false) : null,
                'deleted' => $model === null || $trashed,
            ],
            'changes' => $this->changesOf($log),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function access(SecurityEvent $event): array
    {
        return [
            ...$this->base($event, "a{$event->id}"),
            'user' => $event->user?->name ?? $event->email ?? 'Desconocido',
            'action' => $event->event->label(),
            'module' => AuditVocabulary::MODULES[AuditVocabulary::ACCESS],
            'rejected' => in_array($event->event, self::REJECTED, true),
            'description' => $event->user !== null && $event->email !== $event->user->email ? $event->email : null,
            'subject' => null,
            'changes' => collect($event->metadata ?? [])
                ->map(fn (mixed $value, string $field) => ['field' => ucfirst(str_replace('_', ' ', $field)), 'old' => null, 'new' => $this->show($field, $value)])
                ->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function base(AuditLog|SecurityEvent $record, string $key): array
    {
        return [
            'key' => $key,
            'user' => $record->user?->name ?? 'Sistema',
            'userId' => $record->user_id,
            'ip' => $record->ip_address,
            'device' => $record->user_agent ? UserAgentSummary::from($record->user_agent)['label'] : null,
            'at' => $record->created_at->toIso8601String(),
        ];
    }

    private function nameOf(?Model $model): ?string
    {
        foreach (['code', 'number', 'trade_name', 'name', 'title', 'email'] as $attribute) {
            $value = $model?->getAttributes()[$attribute] ?? null;

            if ($value !== null && $value !== '') {
                $name = $model->getAttributes()['trade_name'] ?? $model->getAttributes()['name'] ?? null;

                return $name !== null && $name !== $value ? "{$value} · {$name}" : (string) $value;
            }
        }

        return null;
    }

    /**
     * @return list<array{field: string, old: string|null, new: string|null}>
     */
    private function changesOf(AuditLog $log): array
    {
        $old = $log->old_values ?? [];
        $new = $log->new_values ?? [];

        return array_values(array_map(fn (string $field) => [
            'field' => AuditVocabulary::field($field),
            'old' => $this->show($field, $old[$field] ?? null),
            'new' => $this->show($field, $new[$field] ?? null),
        ], array_unique([...array_keys($old), ...array_keys($new)])));
    }

    private function show(string $field, mixed $value): ?string
    {
        return match (true) {
            $value === null || $value === '' => null,
            // secret_reference dice dónde está guardado un acceso, no el acceso.
            $field !== 'secret_reference' && preg_match(self::HIDDEN, $field) === 1 => 'Oculto',
            is_bool($value) => $value ? 'Sí' : 'No',
            str_ends_with($field, '_id') => "N.º {$value}",
            is_scalar($value) => (string) $value,
            default => (string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        };
    }
}
