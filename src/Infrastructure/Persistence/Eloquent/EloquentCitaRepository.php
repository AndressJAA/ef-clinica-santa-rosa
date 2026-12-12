<?php

declare(strict_types=1);

namespace ClinicaSantaRosa\Infrastructure\Persistence\Eloquent;

use ClinicaSantaRosa\Domain\Entities\Cita;
use ClinicaSantaRosa\Domain\Repositories\CitaRepositoryInterface;
use ClinicaSantaRosa\Domain\ValueObjects\IntervaloTiempo;
use ClinicaSantaRosa\Infrastructure\Persistence\Eloquent\Models\CitaModel;
use Illuminate\Database\Capsule\Manager as Capsule;

final class EloquentCitaRepository implements CitaRepositoryInterface
{
    public function listar(array $filtros = []): array
    {
        $query = CitaModel::with(['paciente', 'medico.especialidad'])
            ->orderByDesc('fecha_hora_inicio');

        if (!empty($filtros['fecha'])) {
            $fecha = $filtros['fecha'];
            $query->whereBetween('fecha_hora_inicio', [$fecha . ' 00:00:00', $fecha . ' 23:59:59']);
        }

        if (!empty($filtros['medico_id'])) {
            $query->where('medico_id', (int) $filtros['medico_id']);
        }

        if (!empty($filtros['paciente_id'])) {
            $query->where('paciente_id', (int) $filtros['paciente_id']);
        }

        if (!empty($filtros['estado'])) {
            $query->where('estado', strtoupper((string) $filtros['estado']));
        }

        $resultado = [];
        foreach ($query->get() as $registro) {
            $resultado[] = DominioMapper::aCita($registro);
        }

        return $resultado;
    }

    public function buscarPorId(int $id): ?Cita
    {
        $registro = CitaModel::with(['paciente', 'medico.especialidad'])->find($id);

        return $registro !== null ? DominioMapper::aCita($registro) : null;
    }

    public function listarPorPaciente(int $pacienteId): array
    {
        return $this->listar(['paciente_id' => $pacienteId]);
    }

    public function listarOcupadasPorMedicoYFecha(int $medicoId, string $fecha): array
    {
        $registros = CitaModel::with(['paciente', 'medico.especialidad'])
            ->where('medico_id', $medicoId)
            ->whereBetween('fecha_hora_inicio', [$fecha . ' 00:00:00', $fecha . ' 23:59:59'])
            ->whereIn('estado', [Cita::ESTADO_PENDIENTE, Cita::ESTADO_CONFIRMADA])
            ->orderBy('fecha_hora_inicio')
            ->get();

        $resultado = [];
        foreach ($registros as $registro) {
            $resultado[] = DominioMapper::aCita($registro);
        }

        return $resultado;
    }

    public function existeSolapamiento(int $medicoId, IntervaloTiempo $intervalo, ?int $excluirCitaId = null): bool
    {
        return $this->existeSolapamientoPorColumna('medico_id', $medicoId, $intervalo, $excluirCitaId);
    }

    public function existeSolapamientoPaciente(int $pacienteId, IntervaloTiempo $intervalo, ?int $excluirCitaId = null): bool
    {
        return $this->existeSolapamientoPorColumna('paciente_id', $pacienteId, $intervalo, $excluirCitaId);
    }

    private function existeSolapamientoPorColumna(
        string $columna,
        int $entidadId,
        IntervaloTiempo $intervalo,
        ?int $excluirCitaId = null
    ): bool {
        $query = CitaModel::query()
            ->where($columna, $entidadId)
            ->whereIn('estado', [Cita::ESTADO_PENDIENTE, Cita::ESTADO_CONFIRMADA])
            ->where('fecha_hora_inicio', '<', $intervalo->finSql())
            ->where('fecha_hora_fin', '>', $intervalo->inicioSql());

        if ($excluirCitaId !== null) {
            $query->where('id', '!=', $excluirCitaId);
        }

        return $query->lockForUpdate()->exists();
    }

    public function guardar(Cita $cita): Cita
    {
        if ($cita->id() !== null) {
            $modelo = CitaModel::query()->findOrFail($cita->id());
        } else {
            $modelo = new CitaModel();
            $modelo->codigo = $cita->codigo();
            $modelo->paciente_id = $cita->paciente()->id();
        }

        $modelo->medico_id = $cita->medico()->id();
        $modelo->fecha_hora_inicio = $cita->intervalo()->inicioSql();
        $modelo->fecha_hora_fin = $cita->intervalo()->finSql();
        $modelo->modalidad_atencion = $cita->modalidadAtencion();
        $modelo->tarifa_base = $cita->tarifaBase()->aFloat();
        $modelo->monto_final = $cita->montoFinal()->aFloat();
        $modelo->estado = $cita->estado();
        $modelo->observaciones = $cita->observaciones();
        $modelo->motivo_cancelacion = $cita->motivoCancelacion();
        $modelo->save();

        $cita->asignarId((int) $modelo->id);
        $modelo->load(['paciente', 'medico.especialidad']);

        return DominioMapper::aCita($modelo);
    }

    public function obtenerResumenCierreDia(int $medicoId, string $fecha): array
    {
        $registros = CitaModel::with(['paciente', 'medico.especialidad'])
            ->where('medico_id', $medicoId)
            ->whereBetween('fecha_hora_inicio', [$fecha . ' 00:00:00', $fecha . ' 23:59:59'])
            ->orderBy('fecha_hora_inicio')
            ->get();

        $totalAtendidas = 0;
        $totalCanceladas = 0;
        $totalPendientes = 0;
        $totalConfirmadas = 0;
        $montoCentavos = 0;
        $citas = [];

        foreach ($registros as $registro) {
            $cita = DominioMapper::aCita($registro);
            $citas[] = $cita;

            switch ($cita->estado()) {
                case Cita::ESTADO_ATENDIDA:
                    $totalAtendidas++;
                    $montoCentavos += $cita->montoFinal()->centavos();
                    break;
                case Cita::ESTADO_CANCELADA:
                    $totalCanceladas++;
                    break;
                case Cita::ESTADO_PENDIENTE:
                    $totalPendientes++;
                    break;
                case Cita::ESTADO_CONFIRMADA:
                    $totalConfirmadas++;
                    break;
            }
        }

        return [
            'total_atendidas' => $totalAtendidas,
            'total_canceladas' => $totalCanceladas,
            'total_pendientes' => $totalPendientes,
            'total_confirmadas' => $totalConfirmadas,
            'monto_total_cobrado' => round($montoCentavos / 100, 2),
            'citas' => $citas,
        ];
    }

    public function ejecutarEnTransaccion(callable $operacion)
    {
        return Capsule::connection()->transaction($operacion);
    }
}
