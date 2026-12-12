<?php

declare(strict_types=1);

namespace ClinicaSantaRosa\Domain\ValueObjects;

use ClinicaSantaRosa\Domain\Exceptions\ValidacionDominioException;
use DateInterval;
use DateTimeImmutable;

final class IntervaloTiempo
{
    public const DURACION_MINUTOS = 30;
    private const DURACION_SEGUNDOS = 1800;

    private DateTimeImmutable $inicio;
    private DateTimeImmutable $fin;

    private function __construct(DateTimeImmutable $inicio, DateTimeImmutable $fin)
    {
        $minuto = (int) $inicio->format('i');
        $segundo = (int) $inicio->format('s');

        if ($segundo !== 0 || !in_array($minuto, [0, 30], true)) {
            throw new ValidacionDominioException(
                'Las citas deben iniciar en bloques exactos de 30 minutos (:00 o :30).'
            );
        }

        $diferencia = $fin->getTimestamp() - $inicio->getTimestamp();
        if ($diferencia !== self::DURACION_SEGUNDOS) {
            throw new ValidacionDominioException(
                'Toda consulta médica debe tener una duración exacta de 30 minutos.'
            );
        }

        $this->inicio = $inicio;
        $this->fin = $fin;
    }

    public static function desdeInicio(DateTimeImmutable $inicio): self
    {
        $fin = $inicio->add(new DateInterval('PT30M'));
        return new self($inicio, $fin);
    }

    public static function desdeFechaYHora(string $fecha, string $horaInicio): self
    {
        $inicio = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $fecha . ' ' . $horaInicio . ':00');
        if ($inicio === false) {
            $inicio = DateTimeImmutable::createFromFormat('Y-m-d H:i', $fecha . ' ' . $horaInicio);
        }
        if ($inicio === false) {
            throw new ValidacionDominioException('Formato de fecha u hora inválido. Use YYYY-MM-DD y HH:MM.');
        }

        return self::desdeInicio($inicio);
    }

    public static function desdeInicioYFin(DateTimeImmutable $inicio, DateTimeImmutable $fin): self
    {
        return new self($inicio, $fin);
    }

    public function inicio(): DateTimeImmutable
    {
        return $this->inicio;
    }

    public function fin(): DateTimeImmutable
    {
        return $this->fin;
    }

    public function fecha(): string
    {
        return $this->inicio->format('Y-m-d');
    }

    public function horaInicio(): string
    {
        return $this->inicio->format('H:i');
    }

    public function horaFin(): string
    {
        return $this->fin->format('H:i');
    }

    public function inicioSql(): string
    {
        return $this->inicio->format('Y-m-d H:i:s');
    }

    public function finSql(): string
    {
        return $this->fin->format('Y-m-d H:i:s');
    }

    public function seSolapaCon(self $otro): bool
    {
        return $this->inicio < $otro->fin && $this->fin > $otro->inicio;
    }

    public function equals(self $otro): bool
    {
        return $this->inicio->getTimestamp() === $otro->inicio->getTimestamp()
            && $this->fin->getTimestamp() === $otro->fin->getTimestamp();
    }
}
