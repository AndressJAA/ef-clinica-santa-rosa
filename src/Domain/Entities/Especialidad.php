<?php

declare(strict_types=1);

namespace ClinicaSantaRosa\Domain\Entities;

use ClinicaSantaRosa\Domain\Exceptions\ValidacionDominioException;
use ClinicaSantaRosa\Domain\ValueObjects\Dinero;

final class Especialidad
{
    private ?int $id;
    private string $nombre;
    private string $descripcion;
    private Dinero $tarifaBase;

    public function __construct(?int $id, string $nombre, string $descripcion, Dinero $tarifaBase)
    {
        $nombreLimpio = trim($nombre);
        if ($nombreLimpio === '') {
            throw new ValidacionDominioException('El nombre de la especialidad es obligatorio.');
        }

        if ($tarifaBase->centavos() <= 0) {
            throw new ValidacionDominioException('La tarifa base de la especialidad debe ser mayor a cero.');
        }

        $this->id = $id;
        $this->nombre = $nombreLimpio;
        $this->descripcion = trim($descripcion);
        $this->tarifaBase = $tarifaBase;
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function nombre(): string
    {
        return $this->nombre;
    }

    public function descripcion(): string
    {
        return $this->descripcion;
    }

    public function tarifaBase(): Dinero
    {
        return $this->tarifaBase;
    }

    public function aArray(): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'descripcion' => $this->descripcion,
            'tarifa_base' => $this->tarifaBase->aFloat(),
            'tarifa_base_formateada' => $this->tarifaBase->formateado(),
        ];
    }
}
