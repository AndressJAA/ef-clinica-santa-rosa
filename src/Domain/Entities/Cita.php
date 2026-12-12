<?php

declare(strict_types=1);

namespace ClinicaSantaRosa\Domain\Entities;

use ClinicaSantaRosa\Domain\Exceptions\TransicionEstadoInvalidaException;
use ClinicaSantaRosa\Domain\Exceptions\ValidacionDominioException;
use ClinicaSantaRosa\Domain\ValueObjects\Dinero;
use ClinicaSantaRosa\Domain\ValueObjects\IntervaloTiempo;

final class Cita
{
    public const ESTADO_PENDIENTE = 'PENDIENTE';
    public const ESTADO_CONFIRMADA = 'CONFIRMADA';
    public const ESTADO_ATENDIDA = 'ATENDIDA';
    public const ESTADO_CANCELADA = 'CANCELADA';

    public const MODALIDAD_PARTICULAR = 'PARTICULAR';
    public const MODALIDAD_CONVENIO = 'CONVENIO';
    public const MODALIDAD_SEGURO = 'SEGURO';
    public const MODALIDAD_OTROS = 'OTROS';

    public const ESTADOS_VALIDOS = [
        self::ESTADO_PENDIENTE,
        self::ESTADO_CONFIRMADA,
        self::ESTADO_ATENDIDA,
        self::ESTADO_CANCELADA,
    ];

    public const MODALIDADES_VALIDAS = [
        self::MODALIDAD_PARTICULAR,
        self::MODALIDAD_CONVENIO,
        self::MODALIDAD_SEGURO,
    ];

    private ?int $id;
    private string $codigo;
    private Paciente $paciente;
    private Medico $medico;
    private IntervaloTiempo $intervalo;
    private string $modalidadAtencion;
    private Dinero $tarifaBase;
    private Dinero $montoFinal;
    private string $estado;
    private ?string $observaciones;
    private ?string $motivoCancelacion;

    public function __construct(
        ?int $id,
        string $codigo,
        Paciente $paciente,
        Medico $medico,
        IntervaloTiempo $intervalo,
        string $modalidadAtencion,
        Dinero $tarifaBase,
        Dinero $montoFinal,
        string $estado = self::ESTADO_PENDIENTE,
        ?string $observaciones = null,
        ?string $motivoCancelacion = null
    ) {
        if (!in_array($estado, self::ESTADOS_VALIDOS, true)) {
            throw new ValidacionDominioException('Estado de cita inválido: ' . $estado);
        }

        $modalidadNormalizada = strtoupper(trim($modalidadAtencion));
        if (!in_array($modalidadNormalizada, self::MODALIDADES_VALIDAS, true)) {
            throw new ValidacionDominioException('Modalidad de atención inválida: ' . $modalidadAtencion);
        }

        $this->id = $id;
        $this->codigo = trim($codigo);
        $this->paciente = $paciente;
        $this->medico = $medico;
        $this->intervalo = $intervalo;
        $this->modalidadAtencion = $modalidadNormalizada;
        $this->tarifaBase = $tarifaBase;
        $this->montoFinal = $montoFinal;
        $this->estado = $estado;
        $this->observaciones = $observaciones !== null && trim($observaciones) !== '' ? trim($observaciones) : null;
        $this->motivoCancelacion = $motivoCancelacion !== null && trim($motivoCancelacion) !== '' ? trim($motivoCancelacion) : null;
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function asignarId(int $id): void
    {
        $this->id = $id;
    }

    public function codigo(): string
    {
        return $this->codigo;
    }

    public function paciente(): Paciente
    {
        return $this->paciente;
    }

    public function medico(): Medico
    {
        return $this->medico;
    }

    public function intervalo(): IntervaloTiempo
    {
        return $this->intervalo;
    }

    public function modalidadAtencion(): string
    {
        return $this->modalidadAtencion;
    }

    public function tarifaBase(): Dinero
    {
        return $this->tarifaBase;
    }

    public function montoFinal(): Dinero
    {
        return $this->montoFinal;
    }

    public function estado(): string
    {
        return $this->estado;
    }

    public function observaciones(): ?string
    {
        return $this->observaciones;
    }

    public function motivoCancelacion(): ?string
    {
        return $this->motivoCancelacion;
    }

    public function estaCerrada(): bool
    {
        return in_array($this->estado, [self::ESTADO_ATENDIDA, self::ESTADO_CANCELADA], true);
    }

    public function ocupaHorario(): bool
    {
        return in_array($this->estado, [self::ESTADO_PENDIENTE, self::ESTADO_CONFIRMADA], true);
    }

    /**
     * Transición estricta: PENDIENTE -> CONFIRMADA.
     */
    public function confirmar(): void
    {
        if ($this->estaCerrada()) {
            throw new TransicionEstadoInvalidaException(
                "La cita {$this->codigo} está en estado {$this->estado} (cerrada) y no puede modificarse."
            );
        }

        if ($this->estado !== self::ESTADO_PENDIENTE) {
            throw new TransicionEstadoInvalidaException(
                "Solo una cita en estado PENDIENTE puede confirmarse (estado actual: {$this->estado})."
            );
        }

        $this->estado = self::ESTADO_CONFIRMADA;
    }

    /**
     * Transición estricta: CONFIRMADA -> ATENDIDA.
     */
    public function atender(): void
    {
        if ($this->estaCerrada()) {
            throw new TransicionEstadoInvalidaException(
                "La cita {$this->codigo} está en estado {$this->estado} (cerrada) y es inmutable."
            );
        }

        if ($this->estado !== self::ESTADO_CONFIRMADA) {
            throw new TransicionEstadoInvalidaException(
                "Solo una cita CONFIRMADA puede pasar a ATENDIDA (estado actual: {$this->estado})."
            );
        }

        $this->estado = self::ESTADO_ATENDIDA;
    }

    /**
     * Transición estricta: PENDIENTE | CONFIRMADA -> CANCELADA.
     */
    public function cancelar(string $motivo = ''): void
    {
        if ($this->estaCerrada()) {
            throw new TransicionEstadoInvalidaException(
                "La cita {$this->codigo} ya se encuentra {$this->estado} (cerrada) y permanece inmutable en el historial."
            );
        }

        $this->estado = self::ESTADO_CANCELADA;
        $motivoLimpio = trim($motivo);
        $this->motivoCancelacion = $motivoLimpio !== '' ? $motivoLimpio : 'Cancelada por el usuario';
    }

    /**
     * Reprogramación: solo en estado PENDIENTE o CONFIRMADA.
     */
    public function reprogramar(
        Medico $nuevoMedico,
        IntervaloTiempo $nuevoIntervalo,
        Dinero $nuevaTarifaBase,
        Dinero $nuevoMontoFinal
    ): void {
        if ($this->estaCerrada()) {
            throw new TransicionEstadoInvalidaException(
                "No se puede reprogramar una cita cerrada en estado {$this->estado}."
            );
        }

        if (!$nuevoMedico->trabajaEnIntervalo($nuevoIntervalo)) {
            throw new ValidacionDominioException(
                sprintf(
                    'El horario %s - %s está fuera de la jornada del médico (%s a %s).',
                    $nuevoIntervalo->horaInicio(),
                    $nuevoIntervalo->horaFin(),
                    $nuevoMedico->horaInicioJornada(),
                    $nuevoMedico->horaFinJornada()
                )
            );
        }

        $this->medico = $nuevoMedico;
        $this->intervalo = $nuevoIntervalo;
        $this->tarifaBase = $nuevaTarifaBase;
        $this->montoFinal = $nuevoMontoFinal;
    }

    public function aArray(): array
    {
        return [
            'id' => $this->id,
            'codigo' => $this->codigo,
            'estado' => $this->estado,
            'esta_cerrada' => $this->estaCerrada(),
            'modalidad_atencion' => $this->modalidadAtencion,
            'fecha' => $this->intervalo->fecha(),
            'hora_inicio' => $this->intervalo->horaInicio(),
            'hora_fin' => $this->intervalo->horaFin(),
            'fecha_hora_inicio' => $this->intervalo->inicioSql(),
            'fecha_hora_fin' => $this->intervalo->finSql(),
            'tarifa_base' => $this->tarifaBase->aFloat(),
            'tarifa_base_formateada' => $this->tarifaBase->formateado(),
            'monto_final' => $this->montoFinal->aFloat(),
            'monto_final_formateado' => $this->montoFinal->formateado(),
            'observaciones' => $this->observaciones,
            'motivo_cancelacion' => $this->motivoCancelacion,
            'paciente' => $this->paciente->aArray(),
            'medico' => $this->medico->aArray(),
        ];
    }
}
