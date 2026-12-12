<?php

declare(strict_types=1);

namespace ClinicaSantaRosa\Infrastructure\Persistence\Eloquent;

use ClinicaSantaRosa\Domain\Entities\Especialidad;
use ClinicaSantaRosa\Domain\Repositories\EspecialidadRepositoryInterface;
use ClinicaSantaRosa\Infrastructure\Persistence\Eloquent\Models\EspecialidadModel;

final class EloquentEspecialidadRepository implements EspecialidadRepositoryInterface
{
    public function listarTodas(): array
    {
        $registros = EspecialidadModel::query()->orderBy('nombre')->get();
        $resultado = [];

        foreach ($registros as $registro) {
            $resultado[] = DominioMapper::aEspecialidad($registro);
        }

        return $resultado;
    }

    public function buscarPorId(int $id): ?Especialidad
    {
        $registro = EspecialidadModel::query()->find($id);

        return $registro !== null ? DominioMapper::aEspecialidad($registro) : null;
    }
}
