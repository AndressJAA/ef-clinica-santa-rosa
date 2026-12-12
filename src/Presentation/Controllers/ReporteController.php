<?php

declare(strict_types=1);

namespace ClinicaSantaRosa\Presentation\Controllers;

use ClinicaSantaRosa\Application\Services\ReporteService;
use ClinicaSantaRosa\Infrastructure\Database\Migrator;
use ClinicaSantaRosa\Presentation\Http\JsonResponse;
use ClinicaSantaRosa\Presentation\Http\Request;

final class ReporteController
{
    private ReporteService $reporteService;

    public function __construct(ReporteService $reporteService)
    {
        $this->reporteService = $reporteService;
    }

    public function cierreDia(Request $request): void
    {
        $medicoId = (int) $request->query('medico_id', 0);
        $fecha = (string) ($request->query('fecha') ?: date('Y-m-d'));

        JsonResponse::exito(
            $this->reporteService->reporteCierreDia($medicoId, $fecha),
            'Reporte de cierre del día generado.'
        );
    }

    public function notificaciones(Request $request): void
    {
        $limite = (int) $request->query('limite', 50);
        if ($limite <= 0 || $limite > 200) {
            $limite = 50;
        }

        JsonResponse::exito(
            $this->reporteService->listarNotificaciones($limite),
            'Bandeja de correos enviados.'
        );
    }

    public function health(): void
    {
        JsonResponse::exito([
            'servicio' => 'Clínica Médica Santa Rosa de Chincha',
            'estado' => 'OPERATIVO',
            'php_version' => PHP_VERSION,
            'fecha_servidor' => date('Y-m-d H:i:s'),
        ], 'Sistema operativo.');
    }

    public function setup(): void
    {
        $resultado = Migrator::ejecutarSiNecesario();
        JsonResponse::exito($resultado, 'Auto-setup de base de datos verificado.');
    }
}
