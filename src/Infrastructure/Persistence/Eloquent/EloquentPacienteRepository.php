<?php

declare(strict_types=1);

namespace ClinicaSantaRosa\Infrastructure\Persistence\Eloquent;

use ClinicaSantaRosa\Domain\Entities\Paciente;
use ClinicaSantaRosa\Domain\Repositories\PacienteRepositoryInterface;
use ClinicaSantaRosa\Domain\ValueObjects\Dni;
use ClinicaSantaRosa\Infrastructure\Persistence\Eloquent\Models\PacienteModel;

final class EloquentPacienteRepository implements PacienteRepositoryInterface
{
    public function listar(?string $filtroDni = null): array
    {
        $query = PacienteModel::query()->orderBy('apellidos')->orderBy('nombres');

        if ($filtroDni !== null && trim($filtroDni) !== '') {
            $query->where('dni', 'LIKE', trim($filtroDni) . '%');
        }

        $resultado = [];
        foreach ($query->get() as $registro) {
            $resultado[] = DominioMapper::aPaciente($registro);
        }

        return $resultado;
    }

    public function buscarPorId(int $id): ?Paciente
    {
        $registro = PacienteModel::query()->find($id);

        return $registro !== null ? DominioMapper::aPaciente($registro) : null;
    }

    public function buscarPorDni(Dni $dni): ?Paciente
    {
        $registro = PacienteModel::query()->where('dni', $dni->valor())->first();

        return $registro !== null ? DominioMapper::aPaciente($registro) : null;
    }

    public function guardar(Paciente $paciente): Paciente
    {
        if ($paciente->id() !== null) {
            $modelo = PacienteModel::query()->findOrFail($paciente->id());
        } else {
            $modelo = new PacienteModel();
            $modelo->dni = $paciente->dni()->valor();
            $modelo->nombres = $paciente->nombres();
            $modelo->apellidos = $paciente->apellidos();
        }

        $modelo->telefono = $paciente->telefono();
        $modelo->email = $paciente->email()->valor();
        $modelo->direccion = $paciente->direccion();
        $modelo->save();

        $paciente->asignarId((int) $modelo->id);

        return DominioMapper::aPaciente($modelo);
    }
}
