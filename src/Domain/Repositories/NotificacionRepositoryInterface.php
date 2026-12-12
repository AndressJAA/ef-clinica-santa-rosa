<?php

declare(strict_types=1);

namespace ClinicaSantaRosa\Domain\Repositories;

interface NotificacionRepositoryInterface
{
    public function registrar(array $datos): int;

    public function listarRecientes(int $limite = 50): array;
}
