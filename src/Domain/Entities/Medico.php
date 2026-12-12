<?php

declare(strict_types=1);

namespace ClinicaSantaRosa\Domain\Entities;

use ClinicaSantaRosa\Domain\Exceptions\ValidacionDominioException;
use ClinicaSantaRosa\Domain\ValueObjects\IntervaloTiempo;
use DateInterval;
use DateTimeImmutable;

final class Medico
{
    private ?int $id;
    private string $cmp;
    private string $nombres;
    private string $apellidos;
    private Especialidad $especialidad;
    private string $horaInicioJornada;
    private string $horaFinJornada;
    private bool $activo;

    public function __construct(
        ?int $id,
        string $cmp,
        string $nombres,
        string $apellidos,
        Especialidad $especialidad,
        string $horaInicioJornada = '08:00',
        string $horaFinJornada = '18:00',
        bool $activo = true
    ) {
        if (trim($cmp) === '' || trim($nombres) === '' || trim($apellidos) === '') {
            throw new ValidacionDominioException('CMP, nombres y apellidos del médico son obligatorios.');
        }

        if (!preg_match('/^\d{2}:\d{2}$/', $horaInicioJornada) || !preg_match('/^\d{2}:\d{2}$/', $horaFinJornada)) {
            throw new ValidacionDominioException('El horario de jornada del médico debe tener formato HH:MM.');
        }

        if ($horaInicioJornada >= $horaFinJornada) {
            throw new ValidacionDominioException('La hora de inicio de jornada debe ser menor que la hora de fin.');
        }

        $this->id = $id;
        $this->cmp = trim($cmp);
        $this->nombres = trim($nombres);
        $this->apellidos = trim($apellidos);
        $this->especialidad = $especialidad;
        $this->horaInicioJornada = $horaInicioJornada;
        $this->horaFinJornada = $horaFinJornada;
        $this->activo = $activo;
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function cmp(): string
    {
        return $this->cmp;
    }

    public function nombres(): string
    {
        return $this->nombres;
    }

    public function apellidos(): string
    {
        return $this->apellidos;
    }

    public function nombreCompleto(): string
    {
        return 'Dr(a). ' . $this->nombres . ' ' . $this->apellidos;
    }

    public function especialidad(): Especialidad
    {
        return $this->especialidad;
    }

    public function horaInicioJornada(): string
    {
        return $this->horaInicioJornada;
    }

    public function horaFinJornada(): string
    {
        return $this->horaFinJornada;
    }

    public function estaActivo(): bool
    {
        return $this->activo;
    }

    public function trabajaEnIntervalo(IntervaloTiempo $intervalo): bool
    {
        if (!$this->activo) {
            return false;
        }

        $fecha = $intervalo->fecha();
        $inicioJornada = DateTimeImmutable::createFromFormat('Y-m-d H:i', $fecha . ' ' . $this->horaInicioJornada);
        $finJornada = DateTimeImmutable::createFromFormat('Y-m-d H:i', $fecha . ' ' . $this->horaFinJornada);

        if ($inicioJornada === false || $finJornada === false) {
            return false;
        }

        return $intervalo->inicio() >= $inicioJornada && $intervalo->fin() <= $finJornada;
    }

    /**
     * Genera todos los bloques horarios de 30 minutos dentro de la jornada del médico para una fecha.
     *
     * @return IntervaloTiempo[]
     */
    public function generarBloquesDelDia(string $fecha): array
    {
        $inicio = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $fecha . ' ' . $this->horaInicioJornada . ':00');
        $finJornada = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $fecha . ' ' . $this->horaFinJornada . ':00');

        if ($inicio === false || $finJornada === false) {
            throw new ValidacionDominioException('Fecha inválida para generar bloques horarios.');
        }

        $bloques = [];
        $cursor = $inicio;
        while ($cursor->add(new DateInterval('PT30M')) <= $finJornada) {
            $bloques[] = IntervaloTiempo::desdeInicio($cursor);
            $cursor = $cursor->add(new DateInterval('PT30M'));
        }

        return $bloques;
    }

    public function aArray(): array
    {
        return [
            'id' => $this->id,
            'cmp' => $this->cmp,
            'nombres' => $this->nombres,
            'apellidos' => $this->apellidos,
            'nombre_completo' => $this->nombreCompleto(),
            'hora_inicio_jornada' => $this->horaInicioJornada,
            'hora_fin_jornada' => $this->horaFinJornada,
            'activo' => $this->activo,
            'especialidad' => $this->especialidad->aArray(),
        ];
    }
}
