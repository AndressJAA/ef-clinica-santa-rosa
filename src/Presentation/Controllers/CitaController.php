<?php

declare(strict_types=1);

namespace ClinicaSantaRosa\Presentation\Controllers;

use ClinicaSantaRosa\Application\Services\CitaService;
use ClinicaSantaRosa\Presentation\Http\JsonResponse;
use ClinicaSantaRosa\Presentation\Http\Request;

final class CitaController
{
    private CitaService $citaService;

    public function __construct(CitaService $citaService)
    {
        $this->citaService = $citaService;
    }

    public function listar(Request $request): void
    {
        $filtros = [
            'fecha' => $request->query('fecha'),
            'medico_id' => $request->query('medico_id'),
            'paciente_id' => $request->query('paciente_id'),
            'estado' => $request->query('estado'),
        ];

        JsonResponse::exito(
            $this->citaService->listar(array_filter($filtros, static fn ($v) => $v !== null && $v !== '')),
            'Citas médicas listadas.'
        );
    }

    public function obtener(int $id): void
    {
        JsonResponse::exito(
            $this->citaService->obtenerPorId($id),
            'Detalle de la cita médica.'
        );
    }

    public function cotizar(Request $request): void
    {
        $body = $request->body();
        $medicoId = (int) ($body['medico_id'] ?? $request->query('medico_id', 0));
        $modalidad = (string) ($body['modalidad_atencion'] ?? $request->query('modalidad_atencion', 'PARTICULAR'));

        JsonResponse::exito(
            $this->citaService->cotizarTarifa($medicoId, $modalidad),
            'Importe exacto calculado según modalidad de atención.'
        );
    }

    public function reservar(Request $request): void
    {
        $cita = $this->citaService->reservar($request->body());

        JsonResponse::exito(
            $cita,
            'Cita reservada en estado PENDIENTE. Confírmela para notificar al paciente.',
            201
        );
    }

    public function confirmar(int $id): void
    {
        $cita = $this->citaService->confirmar($id);

        JsonResponse::exito($cita, 'Cita CONFIRMADA y notificación enviada al paciente.');
    }

    public function atender(int $id): void
    {
        $cita = $this->citaService->atender($id);

        JsonResponse::exito($cita, 'Cita marcada como ATENDIDA (cerrada en historial).');
    }

    public function reprogramar(int $id, Request $request): void
    {
        $cita = $this->citaService->reprogramar($id, $request->body());

        JsonResponse::exito($cita, 'Cita REPROGRAMADA y notificación enviada al paciente.');
    }

    public function cancelar(int $id, Request $request): void
    {
        $body = $request->body();
        $motivo = (string) ($body['motivo'] ?? $request->query('motivo', ''));

        $cita = $this->citaService->cancelar($id, $motivo);

        JsonResponse::exito($cita, 'Cita CANCELADA lógicamente (horario liberado y conservada en historial).');
    }
}
