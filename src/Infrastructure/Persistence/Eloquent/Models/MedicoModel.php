<?php

declare(strict_types=1);

namespace ClinicaSantaRosa\Infrastructure\Persistence\Eloquent\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MedicoModel extends Model
{
    protected $table = 'medicos';

    protected $fillable = [
        'cmp',
        'nombres',
        'apellidos',
        'especialidad_id',
        'hora_inicio_jornada',
        'hora_fin_jornada',
        'activo',
    ];

    protected $casts = [
        'especialidad_id' => 'int',
        'activo' => 'bool',
    ];

    public function especialidad(): BelongsTo
    {
        return $this->belongsTo(EspecialidadModel::class, 'especialidad_id');
    }

    public function citas(): HasMany
    {
        return $this->hasMany(CitaModel::class, 'medico_id');
    }
}
