<?php

declare(strict_types=1);

namespace ClinicaSantaRosa\Application\Services;

use ClinicaSantaRosa\Domain\Entities\Cita;
use ClinicaSantaRosa\Domain\Exceptions\EntidadNoEncontradaException;
use ClinicaSantaRosa\Domain\Exceptions\ValidacionDominioException;
use ClinicaSantaRosa\Domain\Repositories\CitaRepositoryInterface;
use ClinicaSantaRosa\Domain\Repositories\MedicoRepositoryInterface;
use ClinicaSantaRosa\Domain\Repositories\NotificacionRepositoryInterface;
use ClinicaSantaRosa\Domain\ValueObjects\Dinero;
use DateTimeImmutable;

final class ReporteService
{
    private CitaRepositoryInterface $citaRepo;
    private MedicoRepositoryInterface $medicoRepo;
    private NotificacionRepositoryInterface $notificacionRepo;

    public function __construct(
        CitaRepositoryInterface $citaRepo,
        MedicoRepositoryInterface $medicoRepo,
        NotificacionRepositoryInterface $notificacionRepo
    ) {
        $this->citaRepo = $citaRepo;
        $this->medicoRepo = $medicoRepo;
        $this->notificacionRepo = $notificacionRepo;
    }

    public function reporteCierreDia(int $medicoId, string $fecha): array
    {
        $medico = $this->medicoRepo->buscarPorId($medicoId);
        if ($medico === null) {
            throw new EntidadNoEncontradaException("Médico con ID {$medicoId} no encontrado.");
        }

        $fechaObj = DateTimeImmutable::createFromFormat('Y-m-d', $fecha);
        if ($fechaObj === false || $fechaObj->format('Y-m-d') !== $fecha) {
            throw new ValidacionDominioException('La fecha del reporte debe tener formato YYYY-MM-DD.');
        }

        $resumen = $this->citaRepo->obtenerResumenCierreDia($medicoId, $fecha);
        $montoDinero = Dinero::desdeFloat($resumen['monto_total_cobrado']);

        return [
            'fecha' => $fecha,
            'medico' => $medico->aArray(),
            'total_atendidas' => $resumen['total_atendidas'],
            'total_canceladas' => $resumen['total_canceladas'],
            'total_pendientes' => $resumen['total_pendientes'],
            'total_confirmadas' => $resumen['total_confirmadas'],
            'monto_total_cobrado' => $montoDinero->aFloat(),
            'monto_total_cobrado_formateado' => $montoDinero->formateado(),
            'citas' => array_map(
                static fn (Cita $c): array => $c->aArray(),
                $resumen['citas']
            ),
        ];
    }

    public function listarNotificaciones(int $limite = 50): array
    {
        return $this->notificacionRepo->listarRecientes($limite);
    }
}
