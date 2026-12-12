<?php

declare(strict_types=1);

namespace ClinicaSantaRosa\Application\Services;

use ClinicaSantaRosa\Domain\Entities\Cita;
use ClinicaSantaRosa\Domain\Entities\Paciente;
use ClinicaSantaRosa\Domain\Exceptions\ConflictoHorarioException;
use ClinicaSantaRosa\Domain\Exceptions\EntidadNoEncontradaException;
use ClinicaSantaRosa\Domain\Repositories\CitaRepositoryInterface;
use ClinicaSantaRosa\Domain\Repositories\PacienteRepositoryInterface;
use ClinicaSantaRosa\Domain\ValueObjects\Dni;
use ClinicaSantaRosa\Domain\ValueObjects\Email;

final class PacienteService
{
    private PacienteRepositoryInterface $pacienteRepo;
    private CitaRepositoryInterface $citaRepo;

    public function __construct(
        PacienteRepositoryInterface $pacienteRepo,
        CitaRepositoryInterface $citaRepo
    ) {
        $this->pacienteRepo = $pacienteRepo;
        $this->citaRepo = $citaRepo;
    }

    public function listar(?string $filtroDni = null): array
    {
        $pacientes = $this->pacienteRepo->listar($filtroDni);

        return array_map(
            static fn (Paciente $p): array => $p->aArray(),
            $pacientes
        );
    }

    public function buscarPorDni(string $dniStr): array
    {
        $dni = new Dni($dniStr);
        $paciente = $this->pacienteRepo->buscarPorDni($dni);

        if ($paciente === null) {
            throw new EntidadNoEncontradaException("No se encontró ningún paciente con DNI {$dni->valor()}.");
        }

        $datos = $paciente->aArray();
        $datos['historial_citas'] = $this->obtenerHistorialPorId((int) $paciente->id());

        return $datos;
    }

    public function obtenerPorIdConHistorial(int $id): array
    {
        $paciente = $this->pacienteRepo->buscarPorId($id);
        if ($paciente === null) {
            throw new EntidadNoEncontradaException("Paciente con ID {$id} no encontrado.");
        }

        $datos = $paciente->aArray();
        $datos['historial_citas'] = $this->obtenerHistorialPorId($id);

        return $datos;
    }

    public function obtenerHistorialPorId(int $pacienteId): array
    {
        $paciente = $this->pacienteRepo->buscarPorId($pacienteId);
        if ($paciente === null) {
            throw new EntidadNoEncontradaException("Paciente con ID {$pacienteId} no encontrado.");
        }

        $citas = $this->citaRepo->listarPorPaciente($pacienteId);

        return array_map(
            static fn (Cita $c): array => $c->aArray(),
            $citas
        );
    }

    public function registrar(array $datos): array
    {
        $dni = new Dni((string) ($datos['dni'] ?? ''));

        $existente = $this->pacienteRepo->buscarPorDni($dni);
        if ($existente !== null) {
            throw new ConflictoHorarioException(
                "Ya existe un paciente registrado con el DNI {$dni->valor()}."
            );
        }

        $paciente = new Paciente(
            null,
            $dni,
            (string) ($datos['nombres'] ?? ''),
            (string) ($datos['apellidos'] ?? ''),
            (string) ($datos['telefono'] ?? ''),
            new Email((string) ($datos['email'] ?? '')),
            (string) ($datos['direccion'] ?? '')
        );

        $guardado = $this->pacienteRepo->guardar($paciente);

        return $guardado->aArray();
    }

    public function actualizarContacto(int $id, array $datos): array
    {
        $paciente = $this->pacienteRepo->buscarPorId($id);
        if ($paciente === null) {
            throw new EntidadNoEncontradaException("Paciente con ID {$id} no encontrado.");
        }

        $telefono = array_key_exists('telefono', $datos) ? (string) $datos['telefono'] : $paciente->telefono();
        $email = array_key_exists('email', $datos) ? new Email((string) $datos['email']) : $paciente->email();
        $direccion = array_key_exists('direccion', $datos) ? (string) $datos['direccion'] : $paciente->direccion();

        $paciente->actualizarContacto($telefono, $email, $direccion);
        $actualizado = $this->pacienteRepo->guardar($paciente);

        return $actualizado->aArray();
    }
}
