<?php

declare(strict_types=1);

namespace ClinicaSantaRosa\Domain\Repositories;

use ClinicaSantaRosa\Domain\Entities\Especialidad;

interface EspecialidadRepositoryInterface
{
    /**
     * @return Especialidad[]
     */
    public function listarTodas(): array;

    public function buscarPorId(int $id): ?Especialidad;
}
