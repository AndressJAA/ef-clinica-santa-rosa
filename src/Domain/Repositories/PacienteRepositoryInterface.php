<?php

declare(strict_types=1);

namespace ClinicaSantaRosa\Domain\Repositories;

use ClinicaSantaRosa\Domain\Entities\Paciente;
use ClinicaSantaRosa\Domain\ValueObjects\Dni;

interface PacienteRepositoryInterface
{
    /**
     * @return Paciente[]
     */
    public function listar(?string $filtroDni = null): array;

    public function buscarPorId(int $id): ?Paciente;

    public function buscarPorDni(Dni $dni): ?Paciente;

    public function guardar(Paciente $paciente): Paciente;
}
