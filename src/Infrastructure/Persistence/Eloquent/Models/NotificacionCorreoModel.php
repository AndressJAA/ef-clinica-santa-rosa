<?php

declare(strict_types=1);

namespace ClinicaSantaRosa\Infrastructure\Persistence\Eloquent\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificacionCorreoModel extends Model
{
    protected $table = 'notificaciones_correo';

    protected $fillable = [
        'cita_id',
        'evento',
        'destinatario_email',
        'destinatario_nombre',
        'asunto',
        'cuerpo',
        'estado_envio',
        'detalle_error',
        'enviado_en',
    ];

    protected $casts = [
        'cita_id' => 'int',
    ];

    public function cita(): BelongsTo
    {
        return $this->belongsTo(CitaModel::class, 'cita_id');
    }
}
