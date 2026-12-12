<?php

declare(strict_types=1);

namespace ClinicaSantaRosa\Domain\Entities;

use ClinicaSantaRosa\Domain\Exceptions\ValidacionDominioException;
use ClinicaSantaRosa\Domain\ValueObjects\Dni;
use ClinicaSantaRosa\Domain\ValueObjects\Email;

final class Paciente
{
    private ?int $id;
    private Dni $dni;
    private string $nombres;
    private string $apellidos;
    private string $telefono;
    private Email $email;
    private string $direccion;

    public function __construct(
        ?int $id,
        Dni $dni,
        string $nombres,
        string $apellidos,
        string $telefono,
        Email $email,
        string $direccion
    ) {
        if (trim($nombres) === '' || trim($apellidos) === '') {
            throw new ValidacionDominioException('Los nombres y apellidos del paciente son obligatorios.');
        }

        $telefonoLimpio = trim($telefono);
        if (!preg_match('/^[0-9+\-\s]{7,20}$/', $telefonoLimpio)) {
            throw new ValidacionDominioException('El teléfono del paciente debe tener entre 7 y 20 caracteres numéricos válidos.');
        }

        $direccionLimpia = trim($direccion);
        if ($direccionLimpia === '') {
            throw new ValidacionDominioException('La dirección del paciente es obligatoria.');
        }

        $this->id = $id;
        $this->dni = $dni;
        $this->nombres = trim($nombres);
        $this->apellidos = trim($apellidos);
        $this->telefono = $telefonoLimpio;
        $this->email = $email;
        $this->direccion = $direccionLimpia;
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function asignarId(int $id): void
    {
        $this->id = $id;
    }

    public function dni(): Dni
    {
        return $this->dni;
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
        return $this->nombres . ' ' . $this->apellidos;
    }

    public function telefono(): string
    {
        return $this->telefono;
    }

    public function email(): Email
    {
        return $this->email;
    }

    public function direccion(): string
    {
        return $this->direccion;
    }

    public function actualizarContacto(string $telefono, Email $email, string $direccion): void
    {
        $telefonoLimpio = trim($telefono);
        if (!preg_match('/^[0-9+\-\s]{7,20}$/', $telefonoLimpio)) {
            throw new ValidacionDominioException('El teléfono del paciente debe tener entre 7 y 20 caracteres numéricos válidos.');
        }

        $direccionLimpia = trim($direccion);
        if ($direccionLimpia === '') {
            throw new ValidacionDominioException('La dirección del paciente es obligatoria.');
        }

        $this->telefono = $telefonoLimpio;
        $this->email = $email;
        $this->direccion = $direccionLimpia;
    }

    public function aArray(): array
    {
        return [
            'id' => $this->id,
            'dni' => $this->dni->valor(),
            'nombres' => $this->nombres,
            'apellidos' => $this->apellidos,
            'nombre_completo' => $this->nombreCompleto(),
            'telefono' => $this->telefono,
            'email' => $this->email->valor(),
            'direccion' => $this->direccion,
        ];
    }
}
