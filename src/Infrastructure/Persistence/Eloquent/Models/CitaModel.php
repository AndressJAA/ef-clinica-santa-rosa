<?php

declare(strict_types=1);

namespace ClinicaSantaRosa\Infrastructure\Persistence\Eloquent\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CitaModel extends Model
{
    protected $table = 'citas';

    protected $fillable = [
        'codigo',
        'paciente_id',
        'medico_id',
        'fecha_hora_inicio',
        'fecha_hora_fin',
        'modalidad_atencion',
        'tarifa_base',
        'monto_final',
        'estado',
        'observaciones',
        'motivo_cancelacion',
    ];

    protected $casts = [
        'paciente_id' => 'int',
        'medico_id' => 'int',
        'tarifa_base' => 'float',
        'monto_final' => 'float',
    ];

    public function paciente(): BelongsTo
    {
        return $this->belongsTo(PacienteModel::class, 'paciente_id');
    }

    public function medico(): BelongsTo
    {
        return $this->belongsTo(MedicoModel::class, 'medico_id');
    }
}
