<?php

declare(strict_types=1);

namespace ClinicaSantaRosa\Infrastructure\Persistence\Eloquent;

use ClinicaSantaRosa\Domain\Entities\Cita;
use ClinicaSantaRosa\Domain\Entities\Especialidad;
use ClinicaSantaRosa\Domain\Entities\Medico;
use ClinicaSantaRosa\Domain\Entities\Paciente;
use ClinicaSantaRosa\Domain\ValueObjects\Dinero;
use ClinicaSantaRosa\Domain\ValueObjects\Dni;
use ClinicaSantaRosa\Domain\ValueObjects\Email;
use ClinicaSantaRosa\Domain\ValueObjects\IntervaloTiempo;
use ClinicaSantaRosa\Infrastructure\Persistence\Eloquent\Models\CitaModel;
use ClinicaSantaRosa\Infrastructure\Persistence\Eloquent\Models\EspecialidadModel;
use ClinicaSantaRosa\Infrastructure\Persistence\Eloquent\Models\MedicoModel;
use ClinicaSantaRosa\Infrastructure\Persistence\Eloquent\Models\PacienteModel;
use DateTimeImmutable;

final class DominioMapper
{
    public static function aEspecialidad(EspecialidadModel $model): Especialidad
    {
        return new Especialidad(
            (int) $model->id,
            (string) $model->nombre,
            (string) $model->descripcion,
            Dinero::desdeFloat((float) $model->tarifa_base)
        );
    }

    public static function aMedico(MedicoModel $model): Medico
    {
        /** @var EspecialidadModel $espModel */
        $espModel = $model->especialidad;

        return new Medico(
            (int) $model->id,
            (string) $model->cmp,
            (string) $model->nombres,
            (string) $model->apellidos,
            self::aEspecialidad($espModel),
            (string) $model->hora_inicio_jornada,
            (string) $model->hora_fin_jornada,
            (bool) $model->activo
        );
    }

    public static function aPaciente(PacienteModel $model): Paciente
    {
        return new Paciente(
            (int) $model->id,
            new Dni((string) $model->dni),
            (string) $model->nombres,
            (string) $model->apellidos,
            (string) $model->telefono,
            new Email((string) $model->email),
            (string) $model->direccion
        );
    }

    public static function aCita(CitaModel $model): Cita
    {
        /** @var PacienteModel $pacModel */
        $pacModel = $model->paciente;
        /** @var MedicoModel $medModel */
        $medModel = $model->medico;

        $inicio = new DateTimeImmutable((string) $model->fecha_hora_inicio);
        $fin = new DateTimeImmutable((string) $model->fecha_hora_fin);

        return new Cita(
            (int) $model->id,
            (string) $model->codigo,
            self::aPaciente($pacModel),
            self::aMedico($medModel),
            IntervaloTiempo::desdeInicioYFin($inicio, $fin),
            (string) $model->modalidad_atencion,
            Dinero::desdeFloat((float) $model->tarifa_base),
            Dinero::desdeFloat((float) $model->monto_final),
            (string) $model->estado,
            $model->observaciones !== null ? (string) $model->observaciones : null,
            $model->motivo_cancelacion !== null ? (string) $model->motivo_cancelacion : null
        );
    }
}
