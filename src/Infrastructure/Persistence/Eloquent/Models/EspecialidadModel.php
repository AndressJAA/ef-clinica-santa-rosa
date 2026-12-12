<?php

declare(strict_types=1);

namespace ClinicaSantaRosa\Infrastructure\Persistence\Eloquent\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EspecialidadModel extends Model
{
    protected $table = 'especialidades';

    protected $fillable = [
        'nombre',
        'descripcion',
        'tarifa_base',
    ];

    protected $casts = [
        'tarifa_base' => 'float',
    ];

    public function medicos(): HasMany
    {
        return $this->hasMany(MedicoModel::class, 'especialidad_id');
    }
}
