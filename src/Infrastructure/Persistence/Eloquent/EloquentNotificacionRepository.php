<?php

declare(strict_types=1);

namespace ClinicaSantaRosa\Infrastructure\Persistence\Eloquent;

use ClinicaSantaRosa\Domain\Repositories\NotificacionRepositoryInterface;
use ClinicaSantaRosa\Infrastructure\Persistence\Eloquent\Models\NotificacionCorreoModel;

final class EloquentNotificacionRepository implements NotificacionRepositoryInterface
{
    public function registrar(array $datos): int
    {
        $modelo = NotificacionCorreoModel::query()->create($datos);

        return (int) $modelo->id;
    }

    public function listarRecientes(int $limite = 50): array
    {
        return NotificacionCorreoModel::query()
            ->orderByDesc('enviado_en')
            ->orderByDesc('id')
            ->limit($limite)
            ->get()
            ->toArray();
    }
}
