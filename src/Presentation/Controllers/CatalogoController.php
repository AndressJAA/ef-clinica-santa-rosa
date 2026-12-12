<?php

declare(strict_types=1);

namespace ClinicaSantaRosa\Presentation\Controllers;

use ClinicaSantaRosa\Application\Services\CatalogoClinicoService;
use ClinicaSantaRosa\Presentation\Http\JsonResponse;
use ClinicaSantaRosa\Presentation\Http\Request;

final class CatalogoController
{
    private CatalogoClinicoService $catalogoService;

    public function __construct(CatalogoClinicoService $catalogoService)
    {
        $this->catalogoService = $catalogoService;
    }

    public function listarEspecialidades(): void
    {
        JsonResponse::exito(
            $this->catalogoService->listarEspecialidades(),
            'Especialidades médicas listadas.'
        );
    }

    public function listarMedicos(Request $request): void
    {
        $espId = $request->query('especialidad_id');
        $especialidadId = $espId !== null && $espId !== '' ? (int) $espId : null;

        JsonResponse::exito(
            $this->catalogoService->listarMedicos($especialidadId),
            'Médicos listados.'
        );
    }

    public function disponibilidadMedico(int $medicoId, Request $request): void
    {
        $fecha = (string) ($request->query('fecha') ?: date('Y-m-d'));

        JsonResponse::exito(
            $this->catalogoService->obtenerDisponibilidadMedico($medicoId, $fecha),
            'Disponibilidad de bloques de 30 minutos consultada.'
        );
    }
}
