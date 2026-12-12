<?php

declare(strict_types=1);

namespace ClinicaSantaRosa\Application\Services;

use ClinicaSantaRosa\Domain\Entities\Especialidad;
use ClinicaSantaRosa\Domain\Entities\Medico;
use ClinicaSantaRosa\Domain\Exceptions\EntidadNoEncontradaException;
use ClinicaSantaRosa\Domain\Exceptions\ValidacionDominioException;
use ClinicaSantaRosa\Domain\Repositories\CitaRepositoryInterface;
use ClinicaSantaRosa\Domain\Repositories\EspecialidadRepositoryInterface;
use ClinicaSantaRosa\Domain\Repositories\MedicoRepositoryInterface;
use DateTimeImmutable;

final class CatalogoClinicoService
{
    private EspecialidadRepositoryInterface $especialidadRepo;
    private MedicoRepositoryInterface $medicoRepo;
    private CitaRepositoryInterface $citaRepo;

    public function __construct(
        EspecialidadRepositoryInterface $especialidadRepo,
        MedicoRepositoryInterface $medicoRepo,
        CitaRepositoryInterface $citaRepo
    ) {
        $this->especialidadRepo = $especialidadRepo;
        $this->medicoRepo = $medicoRepo;
        $this->citaRepo = $citaRepo;
    }

    public function listarEspecialidades(): array
    {
        $especialidades = $this->especialidadRepo->listarTodas();

        return array_map(
            static fn (Especialidad $e): array => $e->aArray(),
            $especialidades
        );
    }

    public function listarMedicos(?int $especialidadId = null): array
    {
        $medicos = $this->medicoRepo->listar($especialidadId);

        return array_map(
            static fn (Medico $m): array => $m->aArray(),
            $medicos
        );
    }

    public function obtenerDisponibilidadMedico(int $medicoId, string $fecha): array
    {
        $medico = $this->medicoRepo->buscarPorId($medicoId);
        if ($medico === null) {
            throw new EntidadNoEncontradaException("Médico con ID {$medicoId} no encontrado.");
        }

        $fechaObj = DateTimeImmutable::createFromFormat('Y-m-d', $fecha);
        if ($fechaObj === false || $fechaObj->format('Y-m-d') !== $fecha) {
            throw new ValidacionDominioException('La fecha debe tener formato YYYY-MM-DD.');
        }

        $bloques = $medico->generarBloquesDelDia($fecha);
        $citasOcupadas = $this->citaRepo->listarOcupadasPorMedicoYFecha($medicoId, $fecha);

        $slots = [];
        foreach ($bloques as $bloque) {
            $ocupadoPor = null;
            foreach ($citasOcupadas as $cita) {
                if ($bloque->seSolapaCon($cita->intervalo())) {
                    $ocupadoPor = $cita;
                    break;
                }
            }

            $slots[] = [
                'fecha' => $fecha,
                'hora_inicio' => $bloque->horaInicio(),
                'hora_fin' => $bloque->horaFin(),
                'disponible' => $ocupadoPor === null,
                'estado_bloque' => $ocupadoPor === null ? 'LIBRE' : 'OCUPADO',
                'cita_codigo' => $ocupadoPor?->codigo(),
                'cita_estado' => $ocupadoPor?->estado(),
            ];
        }

        return [
            'medico' => $medico->aArray(),
            'fecha' => $fecha,
            'duracion_bloque_minutos' => 30,
            'bloques' => $slots,
        ];
    }
}
