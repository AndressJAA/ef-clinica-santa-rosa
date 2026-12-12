<?php

declare(strict_types=1);

namespace ClinicaSantaRosa\Domain\ValueObjects;

use ClinicaSantaRosa\Domain\Exceptions\ValidacionDominioException;

final class Dinero
{
    private int $centavos;

    private function __construct(int $centavos)
    {
        if ($centavos < 0) {
            throw new ValidacionDominioException('El monto monetario no puede ser negativo.');
        }
        $this->centavos = $centavos;
    }

    public static function desdeFloat(float $monto): self
    {
        return new self((int) round($monto * 100));
    }

    public static function desdeCentavos(int $centavos): self
    {
        return new self($centavos);
    }

    public static function cero(): self
    {
        return new self(0);
    }

    public function aFloat(): float
    {
        return round($this->centavos / 100, 2);
    }

    public function centavos(): int
    {
        return $this->centavos;
    }

    public function sumar(self $otro): self
    {
        return new self($this->centavos + $otro->centavos);
    }

    public function aplicarDescuentoPorcentaje(float $porcentaje): self
    {
        if ($porcentaje < 0 || $porcentaje > 100) {
            throw new ValidacionDominioException('El porcentaje de descuento debe estar entre 0 y 100.');
        }

        $factor = (100.0 - $porcentaje) / 100.0;
        $nuevosCentavos = (int) round($this->centavos * $factor);

        return new self($nuevosCentavos);
    }

    public function formateado(): string
    {
        return 'S/ ' . number_format($this->aFloat(), 2, '.', '');
    }

    public function equals(self $otro): bool
    {
        return $this->centavos === $otro->centavos;
    }

    public function __toString(): string
    {
        return $this->formateado();
    }
}
