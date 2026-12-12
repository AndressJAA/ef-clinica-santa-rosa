<?php

declare(strict_types=1);

namespace ClinicaSantaRosa\Infrastructure\Persistence\Eloquent\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PacienteModel extends Model
{
    protected $table = 'pacientes';

    protected $fillable = [
        'dni',
        'nombres',
        'apellidos',
        'telefono',
        'email',
        'direccion',
    ];

    public function citas(): HasMany
    {
        return $this->hasMany(CitaModel::class, 'paciente_id');
    }
}
