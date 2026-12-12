<?php

declare(strict_types=1);

namespace ClinicaSantaRosa\Presentation\Controllers;

use ClinicaSantaRosa\Application\Services\PacienteService;
use ClinicaSantaRosa\Presentation\Http\JsonResponse;
use ClinicaSantaRosa\Presentation\Http\Request;

final class PacienteController
{
    private PacienteService $pacienteService;

    public function __construct(PacienteService $pacienteService)
    {
        $this->pacienteService = $pacienteService;
    }

    public function listar(Request $request): void
    {
        $dni = $request->query('dni');

        JsonResponse::exito(
            $this->pacienteService->listar($dni !== null ? (string) $dni : null),
            'Pacientes listados.'
        );
    }

    public function buscarPorDni(string $dni): void
    {
        JsonResponse::exito(
            $this->pacienteService->buscarPorDni($dni),
            'Paciente localizado por DNI.'
        );
    }

    public function obtener(int $id): void
    {
        JsonResponse::exito(
            $this->pacienteService->obtenerPorIdConHistorial($id),
            'Detalle e historial del paciente.'
        );
    }

    public function historialCitas(int $id): void
    {
        JsonResponse::exito(
            $this->pacienteService->obtenerHistorialPorId($id),
            'Historial completo de citas del paciente.'
        );
    }

    public function registrar(Request $request): void
    {
        $creado = $this->pacienteService->registrar($request->body());

        JsonResponse::exito($creado, 'Paciente registrado correctamente.', 201);
    }

    public function actualizarContacto(int $id, Request $request): void
    {
        $actualizado = $this->pacienteService->actualizarContacto($id, $request->body());

        JsonResponse::exito($actualizado, 'Datos de contacto del paciente actualizados.');
    }
}
