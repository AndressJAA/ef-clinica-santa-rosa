<?php

declare(strict_types=1);

namespace ClinicaSantaRosa\Domain\Repositories;

use ClinicaSantaRosa\Domain\Entities\Medico;

interface MedicoRepositoryInterface
{
    /**
     * @return Medico[]
     */
    public function listar(?int $especialidadId = null): array;

    public function buscarPorId(int $id): ?Medico;
}
