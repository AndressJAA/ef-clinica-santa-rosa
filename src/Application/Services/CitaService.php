<?php

declare(strict_types=1);

namespace ClinicaSantaRosa\Application\Services;

use ClinicaSantaRosa\Domain\Entities\Cita;
use ClinicaSantaRosa\Domain\Exceptions\ConflictoHorarioException;
use ClinicaSantaRosa\Domain\Exceptions\EntidadNoEncontradaException;
use ClinicaSantaRosa\Domain\Exceptions\ValidacionDominioException;
use ClinicaSantaRosa\Domain\Factories\CitaFactory;
use ClinicaSantaRosa\Domain\Ports\NotificadorInterface;
use ClinicaSantaRosa\Domain\Repositories\CitaRepositoryInterface;
use ClinicaSantaRosa\Domain\Repositories\MedicoRepositoryInterface;
use ClinicaSantaRosa\Domain\Repositories\PacienteRepositoryInterface;
use ClinicaSantaRosa\Domain\Strategies\ResolvedorEstrategiaTarifa;
use ClinicaSantaRosa\Domain\ValueObjects\Dni;
use ClinicaSantaRosa\Domain\ValueObjects\IntervaloTiempo;

final class CitaService
{
    private CitaRepositoryInterface $citaRepo;
    private PacienteRepositoryInterface $pacienteRepo;
    private MedicoRepositoryInterface $medicoRepo;
    private CitaFactory $citaFactory;
    private ResolvedorEstrategiaTarifa $resolvedorTarifa;
    private NotificadorInterface $notificador;

    public function __construct(
        CitaRepositoryInterface $citaRepo,
        PacienteRepositoryInterface $pacienteRepo,
        MedicoRepositoryInterface $medicoRepo,
        CitaFactory $citaFactory,
        ResolvedorEstrategiaTarifa $resolvedorTarifa,
        NotificadorInterface $notificador
    ) {
        $this->citaRepo = $citaRepo;
        $this->pacienteRepo = $pacienteRepo;
        $this->medicoRepo = $medicoRepo;
        $this->citaFactory = $citaFactory;
        $this->resolvedorTarifa = $resolvedorTarifa;
        $this->notificador = $notificador;
    }

    public function listar(array $filtros = []): array
    {
        $citas = $this->citaRepo->listar($filtros);

        return array_map(
            static fn (Cita $c): array => $c->aArray(),
            $citas
        );
    }

    public function obtenerPorId(int $id): array
    {
        return $this->obtenerEntidadCita($id)->aArray();
    }

    public function cotizarTarifa(int $medicoId, string $modalidad): array
    {
        $medico = $this->medicoRepo->buscarPorId($medicoId);
        if ($medico === null) {
            throw new EntidadNoEncontradaException("Médico con ID {$medicoId} no encontrado.");
        }

        $estrategia = $this->resolvedorTarifa->resolver($modalidad);
        $tarifaBase = $medico->especialidad()->tarifaBase();
        $montoFinal = $estrategia->calcular($tarifaBase);

        return [
            'medico_id' => $medico->id(),
            'medico_nombre' => $medico->nombreCompleto(),
            'especialidad' => $medico->especialidad()->nombre(),
            'modalidad_atencion' => $estrategia->modalidad(),
            'regla_aplicada' => $estrategia->descripcion(),
            'tarifa_base' => $tarifaBase->aFloat(),
            'tarifa_base_formateada' => $tarifaBase->formateado(),
            'monto_final' => $montoFinal->aFloat(),
            'monto_final_formateado' => $montoFinal->formateado(),
        ];
    }

    public function reservar(array $datos): array
    {
        $paciente = $this->resolverPaciente($datos);

        $medicoId = (int) ($datos['medico_id'] ?? 0);
        $medico = $this->medicoRepo->buscarPorId($medicoId);
        if ($medico === null) {
            throw new EntidadNoEncontradaException("Médico con ID {$medicoId} no encontrado.");
        }

        $fecha = trim((string) ($datos['fecha'] ?? ''));
        $horaInicio = trim((string) ($datos['hora_inicio'] ?? ''));
        $modalidad = trim((string) ($datos['modalidad_atencion'] ?? Cita::MODALIDAD_PARTICULAR));
        $observaciones = isset($datos['observaciones']) ? (string) $datos['observaciones'] : null;

        $intervalo = IntervaloTiempo::desdeFechaYHora($fecha, $horaInicio);
        $citaNueva = $this->citaFactory->crear($paciente, $medico, $intervalo, $modalidad, $observaciones);

        $citaGuardada = $this->citaRepo->ejecutarEnTransaccion(function () use ($citaNueva, $paciente, $medico, $intervalo): Cita {
            if ($this->citaRepo->existeSolapamiento((int) $medico->id(), $intervalo)) {
                throw new ConflictoHorarioException(
                    sprintf(
                        'El médico %s ya tiene una cita PENDIENTE o CONFIRMADA en el bloque %s (%s - %s).',
                        $medico->nombreCompleto(),
                        $intervalo->fecha(),
                        $intervalo->horaInicio(),
                        $intervalo->horaFin()
                    )
                );
            }

            if ($this->citaRepo->existeSolapamientoPaciente((int) $paciente->id(), $intervalo)) {
                throw new ConflictoHorarioException(
                    sprintf(
                        'El paciente %s ya tiene otra cita PENDIENTE o CONFIRMADA en el bloque %s (%s - %s).',
                        $paciente->nombreCompleto(),
                        $intervalo->fecha(),
                        $intervalo->horaInicio(),
                        $intervalo->horaFin()
                    )
                );
            }

            return $this->citaRepo->guardar($citaNueva);
        });

        return $citaGuardada->aArray();
    }

    public function confirmar(int $id): array
    {
        $citaActualizada = $this->citaRepo->ejecutarEnTransaccion(function () use ($id): Cita {
            $cita = $this->obtenerEntidadCita($id);
            $cita->confirmar();

            return $this->citaRepo->guardar($cita);
        });

        $this->notificador->notificarCitaConfirmada($citaActualizada);

        return $citaActualizada->aArray();
    }

    public function atender(int $id): array
    {
        $citaActualizada = $this->citaRepo->ejecutarEnTransaccion(function () use ($id): Cita {
            $cita = $this->obtenerEntidadCita($id);
            $cita->atender();

            return $this->citaRepo->guardar($cita);
        });

        return $citaActualizada->aArray();
    }

    public function reprogramar(int $id, array $datos): array
    {
        $fecha = trim((string) ($datos['fecha'] ?? ''));
        $horaInicio = trim((string) ($datos['hora_inicio'] ?? ''));
        if ($fecha === '' || $horaInicio === '') {
            throw new ValidacionDominioException('Debe indicar la nueva fecha y hora de inicio para reprogramar.');
        }

        $nuevoIntervalo = IntervaloTiempo::desdeFechaYHora($fecha, $horaInicio);

        $resultado = $this->citaRepo->ejecutarEnTransaccion(function () use ($id, $datos, $nuevoIntervalo): array {
            $cita = $this->obtenerEntidadCita($id);

            $nuevoMedicoId = isset($datos['medico_id']) && (int) $datos['medico_id'] > 0
                ? (int) $datos['medico_id']
                : (int) $cita->medico()->id();

            $nuevoMedico = $this->medicoRepo->buscarPorId($nuevoMedicoId);
            if ($nuevoMedico === null) {
                throw new EntidadNoEncontradaException("Médico con ID {$nuevoMedicoId} no encontrado.");
            }

            if ($nuevoMedicoId === (int) $cita->medico()->id() && $nuevoIntervalo->equals($cita->intervalo())) {
                throw new ValidacionDominioException(
                    'El nuevo horario y médico coinciden con la cita actual. Seleccione un bloque diferente.'
                );
            }

            $horarioAnterior = sprintf(
                '%s (%s - %s) con %s',
                $cita->intervalo()->fecha(),
                $cita->intervalo()->horaInicio(),
                $cita->intervalo()->horaFin(),
                $cita->medico()->nombreCompleto()
            );

            // Regla estricta: verificar disponibilidad del nuevo bloque ANTES de liberar/modificar el anterior.
            if ($this->citaRepo->existeSolapamiento($nuevoMedicoId, $nuevoIntervalo, $id)) {
                throw new ConflictoHorarioException(
                    sprintf(
                        'El nuevo bloque %s (%s - %s) con %s ya se encuentra ocupado. Se conservó intacta la cita original.',
                        $nuevoIntervalo->fecha(),
                        $nuevoIntervalo->horaInicio(),
                        $nuevoIntervalo->horaFin(),
                        $nuevoMedico->nombreCompleto()
                    )
                );
            }

            if ($this->citaRepo->existeSolapamientoPaciente((int) $cita->paciente()->id(), $nuevoIntervalo, $id)) {
                throw new ConflictoHorarioException(
                    sprintf(
                        'El paciente %s ya tiene otra cita PENDIENTE o CONFIRMADA en el bloque %s (%s - %s). Se conservó intacta la cita original.',
                        $cita->paciente()->nombreCompleto(),
                        $nuevoIntervalo->fecha(),
                        $nuevoIntervalo->horaInicio(),
                        $nuevoIntervalo->horaFin()
                    )
                );
            }

            $estrategia = $this->resolvedorTarifa->resolver($cita->modalidadAtencion());
            $nuevaTarifaBase = $nuevoMedico->especialidad()->tarifaBase();
            $nuevoMontoFinal = $estrategia->calcular($nuevaTarifaBase);

            $cita->reprogramar($nuevoMedico, $nuevoIntervalo, $nuevaTarifaBase, $nuevoMontoFinal);
            $guardada = $this->citaRepo->guardar($cita);

            return [
                'cita' => $guardada,
                'horario_anterior' => $horarioAnterior,
            ];
        });

        /** @var Cita $citaReprogramada */
        $citaReprogramada = $resultado['cita'];
        $this->notificador->notificarCitaReprogramada($citaReprogramada, $resultado['horario_anterior']);

        return $citaReprogramada->aArray();
    }

    public function cancelar(int $id, string $motivo = ''): array
    {
        $citaCancelada = $this->citaRepo->ejecutarEnTransaccion(function () use ($id, $motivo): Cita {
            $cita = $this->obtenerEntidadCita($id);
            $cita->cancelar($motivo);

            return $this->citaRepo->guardar($cita);
        });

        $this->notificador->notificarCitaCancelada($citaCancelada);

        return $citaCancelada->aArray();
    }

    private function obtenerEntidadCita(int $id): Cita
    {
        $cita = $this->citaRepo->buscarPorId($id);
        if ($cita === null) {
            throw new EntidadNoEncontradaException("Cita con ID {$id} no encontrada.");
        }

        return $cita;
    }

    private function resolverPaciente(array $datos)
    {
        if (!empty($datos['paciente_id'])) {
            $pacienteId = (int) $datos['paciente_id'];
            $paciente = $this->pacienteRepo->buscarPorId($pacienteId);
            if ($paciente === null) {
                throw new EntidadNoEncontradaException("Paciente con ID {$pacienteId} no encontrado.");
            }
            return $paciente;
        }

        if (!empty($datos['dni'])) {
            $dni = new Dni((string) $datos['dni']);
            $paciente = $this->pacienteRepo->buscarPorDni($dni);
            if ($paciente === null) {
                throw new EntidadNoEncontradaException("No existe paciente registrado con DNI {$dni->valor()}.");
            }
            return $paciente;
        }

        throw new ValidacionDominioException('Debe especificar el paciente_id o el dni del paciente.');
    }
}
