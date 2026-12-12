<?php

declare(strict_types=1);

namespace ClinicaSantaRosa\Infrastructure\Persistence\Eloquent;

use ClinicaSantaRosa\Domain\Entities\Medico;
use ClinicaSantaRosa\Domain\Repositories\MedicoRepositoryInterface;
use ClinicaSantaRosa\Infrastructure\Persistence\Eloquent\Models\MedicoModel;

final class EloquentMedicoRepository implements MedicoRepositoryInterface
{
    public function listar(?int $especialidadId = null): array
    {
        $query = MedicoModel::with('especialidad')
            ->where('activo', true)
            ->orderBy('apellidos');

        if ($especialidadId !== null) {
            $query->where('especialidad_id', $especialidadId);
        }

        $resultado = [];
        foreach ($query->get() as $registro) {
            $resultado[] = DominioMapper::aMedico($registro);
        }

        return $resultado;
    }

    public function buscarPorId(int $id): ?Medico
    {
        $registro = MedicoModel::with('especialidad')->find($id);

        return $registro !== null ? DominioMapper::aMedico($registro) : null;
    }
}
