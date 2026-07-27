<?php

declare(strict_types=1);

namespace Modules\MasterData\App\Http\Controllers\Concerns;

use App\Services\AdminLogService;
use Illuminate\Database\Eloquent\Model;

/**
 * Plumbing bersama controller master data: mencatat jejak perubahan dengan
 * kalimat yang seragam, dan menyaring atribut yang layak masuk log.
 *
 * Controller yang memakainya wajib menyediakan `$this->logger`.
 */
trait LogsMasterData
{
    abstract protected function logger(): AdminLogService;

    protected function logCreated(Model $model, string $entity, string $module): void
    {
        $this->logger()->log(
            'created',
            "Menambah {$entity} {$this->describe($model)}",
            $model,
            [],
            $this->loggable($model),
            $module,
        );
    }

    /**
     * @param  array<string, mixed>  $old
     */
    protected function logUpdated(Model $model, array $old, string $entity, string $module): void
    {
        $this->logger()->log(
            'updated',
            "Mengubah {$entity} {$this->describe($model)}",
            $model,
            $old,
            $this->loggable($model),
            $module,
        );
    }

    protected function logDeleted(Model $model, string $entity, string $module): void
    {
        $this->logger()->log(
            'deleted',
            "Menghapus {$entity} {$this->describe($model)}",
            $model,
            [],
            [],
            $module,
        );
    }

    private function describe(Model $model): string
    {
        $code = $model->getAttribute('code');
        $name = $model->getAttribute('name');

        return $code ? "{$code} — {$name}" : (string) $name;
    }

    /**
     * @return array<string, mixed>
     */
    private function loggable(Model $model): array
    {
        return $model->only(['code', 'name', 'is_active']);
    }
}
