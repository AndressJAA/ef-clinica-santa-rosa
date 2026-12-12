<?php

declare(strict_types=1);

namespace ClinicaSantaRosa\Domain\Repositories;

use ClinicaSantaRosa\Domain\Entities\Cita;
use ClinicaSantaRosa\Domain\ValueObjects\IntervaloTiempo;

interface CitaRepositoryInterface
{
    /**
     * @param array{fecha?: string, medico_id?: int, paciente_id?: int, estado?: string} $filtros
     * @return Cita[]
     */
    public function listar(array $filtros = []): array;

    public function buscarPorId(int $id): ?Cita;

    /**
     * @return Cita[]
     */
    public function listarPorPaciente(int $pacienteId): array;

    /**
     * Lista citas que ocupan horario (PENDIENTE o CONFIRMADA) para un médico y fecha.
     *
     * @return Cita[]
     */
    public function listarOcupadasPorMedicoYFecha(int $medicoId, string $fecha): array;

    public function existeSolapamiento(int $medicoId, IntervaloTiempo $intervalo, ?int $excluirCitaId = null): bool;

    public function existeSolapamientoPaciente(int $pacienteId, IntervaloTiempo $intervalo, ?int $excluirCitaId = null): bool;

    public function guardar(Cita $cita): Cita;

    /**
     * @return array{
     *     total_atendidas: int,
     *     total_canceladas: int,
     *     total_pendientes: int,
     *     total_confirmadas: int,
     *     monto_total_cobrado: float,
     *     citas: Cita[]
     * }
     */
    public function obtenerResumenCierreDia(int $medicoId, string $fecha): array;

    /**
     * Ejecuta una operación atómica transaccional.
     *
     * @template T
     * @param callable(): T $operacion
     * @return T
     */
    public function ejecutarEnTransaccion(callable $operacion);
}
