<?php

declare(strict_types=1);

namespace ClinicaSantaRosa\Domain\Factories;

use ClinicaSantaRosa\Domain\Entities\Cita;
use ClinicaSantaRosa\Domain\Entities\Medico;
use ClinicaSantaRosa\Domain\Entities\Paciente;
use ClinicaSantaRosa\Domain\Exceptions\ValidacionDominioException;
use ClinicaSantaRosa\Domain\Strategies\ResolvedorEstrategiaTarifa;
use ClinicaSantaRosa\Domain\ValueObjects\IntervaloTiempo;

/**
 * Patrón Creacional: Factory.
 * Construye una entidad Cita válida asegurando la jornada médica, el cálculo
 * inicial de tarifa mediante Strategy y el estado inicial estricto PENDIENTE.
 */
final class CitaFactory
{
    private ResolvedorEstrategiaTarifa $resolvedorTarifa;

    public function __construct(?ResolvedorEstrategiaTarifa $resolvedorTarifa = null)
    {
        $this->resolvedorTarifa = $resolvedorTarifa ?? new ResolvedorEstrategiaTarifa();
    }

    public function crear(
        Paciente $paciente,
        Medico $medico,
        IntervaloTiempo $intervalo,
        string $modalidadAtencion,
        ?string $observaciones = null
    ): Cita {
        if (!$medico->estaActivo()) {
            throw new ValidacionDominioException(
                "El médico {$medico->nombreCompleto()} no se encuentra activo para reservas."
            );
        }

        if (!$medico->trabajaEnIntervalo($intervalo)) {
            throw new ValidacionDominioException(
                sprintf(
                    'El horario %s - %s está fuera de la jornada del médico (%s a %s).',
                    $intervalo->horaInicio(),
                    $intervalo->horaFin(),
                    $medico->horaInicioJornada(),
                    $medico->horaFinJornada()
                )
            );
        }

        $estrategia = $this->resolvedorTarifa->resolver($modalidadAtencion);
        $tarifaBase = $medico->especialidad()->tarifaBase();
        $montoFinal = $estrategia->calcular($tarifaBase);
        $codigo = $this->generarCodigo($intervalo);

        return new Cita(
            null,
            $codigo,
            $paciente,
            $medico,
            $intervalo,
            $estrategia->modalidad(),
            $tarifaBase,
            $montoFinal,
            Cita::ESTADO_PENDIENTE,
            $observaciones
        );
    }

    private function generarCodigo(IntervaloTiempo $intervalo): string
    {
        $sufijo = strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
        return sprintf('CIT-%s-%s', $intervalo->inicio()->format('Ymd'), $sufijo);
    }
}
