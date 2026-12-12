<?php

declare(strict_types=1);

namespace ClinicaSantaRosa\Infrastructure\Database;

use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Schema\Blueprint;

/**
 * Auto-Setup idempotente para Railway y entorno local.
 * Crea las tablas si no existen e inserta datos de prueba en el primer arranque.
 */
final class Migrator
{
    private static bool $ejecutadoEnPeticion = false;

    public static function run(bool $forzar = false): array
    {
        return self::ejecutarSiNecesario($forzar);
    }

    public static function ejecutarSiNecesario(bool $forzar = false): array
    {
        $rutaMarcador = self::rutaMarcador();

        if (!$forzar && (self::$ejecutadoEnPeticion || is_file($rutaMarcador))) {
            self::$ejecutadoEnPeticion = true;
            return ['ejecutado' => false, 'mensaje' => 'Esquema ya verificado en caché local.'];
        }

        $schema = Capsule::schema();
        $tablasExistentes = self::obtenerTablasExistentes();
        $tablasCreadas = [];

        if (!isset($tablasExistentes['especialidades'])) {
            $schema->create('especialidades', function (Blueprint $table): void {
                $table->increments('id');
                $table->string('nombre', 100)->unique();
                $table->string('descripcion', 255)->default('');
                $table->decimal('tarifa_base', 10, 2);
                $table->timestamps();
            });
            $tablasCreadas[] = 'especialidades';
        }

        if (!isset($tablasExistentes['medicos'])) {
            $schema->create('medicos', function (Blueprint $table): void {
                $table->increments('id');
                $table->string('cmp', 20)->unique();
                $table->string('nombres', 100);
                $table->string('apellidos', 100);
                $table->unsignedInteger('especialidad_id');
                $table->string('hora_inicio_jornada', 5)->default('08:00');
                $table->string('hora_fin_jornada', 5)->default('18:00');
                $table->boolean('activo')->default(true);
                $table->timestamps();

                $table->foreign('especialidad_id')
                    ->references('id')
                    ->on('especialidades')
                    ->onDelete('restrict');
            });
            $tablasCreadas[] = 'medicos';
        }

        if (!isset($tablasExistentes['pacientes'])) {
            $schema->create('pacientes', function (Blueprint $table): void {
                $table->increments('id');
                $table->char('dni', 8)->unique();
                $table->string('nombres', 100);
                $table->string('apellidos', 100);
                $table->string('telefono', 20);
                $table->string('email', 150);
                $table->string('direccion', 255);
                $table->timestamps();
            });
            $tablasCreadas[] = 'pacientes';
        }

        if (!isset($tablasExistentes['citas'])) {
            $schema->create('citas', function (Blueprint $table): void {
                $table->increments('id');
                $table->string('codigo', 30)->unique();
                $table->unsignedInteger('paciente_id');
                $table->unsignedInteger('medico_id');
                $table->dateTime('fecha_hora_inicio');
                $table->dateTime('fecha_hora_fin');
                $table->string('modalidad_atencion', 20);
                $table->decimal('tarifa_base', 10, 2);
                $table->decimal('monto_final', 10, 2);
                $table->string('estado', 20)->default('PENDIENTE');
                $table->text('observaciones')->nullable();
                $table->text('motivo_cancelacion')->nullable();
                $table->timestamps();

                $table->foreign('paciente_id')
                    ->references('id')
                    ->on('pacientes')
                    ->onDelete('restrict');
                $table->foreign('medico_id')
                    ->references('id')
                    ->on('medicos')
                    ->onDelete('restrict');

                $table->index(['medico_id', 'fecha_hora_inicio', 'estado'], 'idx_medico_horario_estado');
                $table->index(['paciente_id', 'fecha_hora_inicio'], 'idx_paciente_horario');
            });
            $tablasCreadas[] = 'citas';
        }

        if (!isset($tablasExistentes['notificaciones_correo'])) {
            $schema->create('notificaciones_correo', function (Blueprint $table): void {
                $table->increments('id');
                $table->unsignedInteger('cita_id')->nullable();
                $table->string('evento', 40);
                $table->string('destinatario_email', 150);
                $table->string('destinatario_nombre', 150);
                $table->string('asunto', 200);
                $table->text('cuerpo');
                $table->string('estado_envio', 40);
                $table->text('detalle_error')->nullable();
                $table->dateTime('enviado_en');
                $table->timestamps();

                $table->foreign('cita_id')
                    ->references('id')
                    ->on('citas')
                    ->onDelete('set null');
            });
            $tablasCreadas[] = 'notificaciones_correo';
        }

        $datosInsertados = self::sembrarDatosInicialesSiVacio();
        self::$ejecutadoEnPeticion = true;
        @file_put_contents($rutaMarcador, date('c'));

        return [
            'ejecutado' => true,
            'tablas_creadas' => $tablasCreadas,
            'datos_sembrados' => $datosInsertados,
        ];
    }

    /**
     * Obtiene todas las tablas existentes en una sola consulta SHOW TABLES.
     *
     * @return array<string, true>
     */
    private static function obtenerTablasExistentes(): array
    {
        $filas = Capsule::select('SHOW TABLES');
        $existentes = [];

        foreach ($filas as $fila) {
            $valores = array_values((array) $fila);
            if (!empty($valores[0])) {
                $existentes[(string) $valores[0]] = true;
            }
        }

        return $existentes;
    }

    private static function rutaMarcador(): string
    {
        $conexion = Capsule::connection();
        $clave = md5(
            (string) $conexion->getConfig('host') . ':' .
            (string) $conexion->getConfig('port') . ':' .
            (string) $conexion->getConfig('database')
        );

        return rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'clinica_santa_rosa_migrated_' . $clave . '.flag';
    }

    private static function sembrarDatosInicialesSiVacio(): bool
    {
        if (Capsule::table('especialidades')->count() > 0) {
            return false;
        }

        $ahora = date('Y-m-d H:i:s');
        $hoy = date('Y-m-d');
        $manana = date('Y-m-d', strtotime('+1 day'));

        $especialidades = [
            [
                'id' => 1,
                'nombre' => 'Medicina General',
                'descripcion' => 'Atención médica primaria, diagnóstico integral y control preventivo.',
                'tarifa_base' => 60.00,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ],
            [
                'id' => 2,
                'nombre' => 'Pediatría',
                'descripcion' => 'Control de crecimiento, desarrollo infantil y atención pediátrica.',
                'tarifa_base' => 80.00,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ],
            [
                'id' => 3,
                'nombre' => 'Cardiología',
                'descripcion' => 'Evaluación cardiovascular, hipertensión y control electrocardiográfico.',
                'tarifa_base' => 120.00,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ],
            [
                'id' => 4,
                'nombre' => 'Ginecología y Obstetricia',
                'descripcion' => 'Salud integral de la mujer y control prenatal.',
                'tarifa_base' => 100.00,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ],
            [
                'id' => 5,
                'nombre' => 'Traumatología',
                'descripcion' => 'Diagnóstico y tratamiento de lesiones óseas, articulares y musculares.',
                'tarifa_base' => 110.00,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ],
        ];
        Capsule::table('especialidades')->insert($especialidades);

        $medicos = [
            [
                'id' => 1,
                'cmp' => '045821',
                'nombres' => 'Carlos Alberto',
                'apellidos' => 'Mendoza Yataco',
                'especialidad_id' => 1,
                'hora_inicio_jornada' => '08:00',
                'hora_fin_jornada' => '18:00',
                'activo' => 1,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ],
            [
                'id' => 2,
                'cmp' => '051290',
                'nombres' => 'Lucía Fernanda',
                'apellidos' => 'Tasayco Pachas',
                'especialidad_id' => 2,
                'hora_inicio_jornada' => '08:00',
                'hora_fin_jornada' => '16:00',
                'activo' => 1,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ],
            [
                'id' => 3,
                'cmp' => '038914',
                'nombres' => 'Jorge Luis',
                'apellidos' => 'Almeyda Saravia',
                'especialidad_id' => 3,
                'hora_inicio_jornada' => '09:00',
                'hora_fin_jornada' => '18:00',
                'activo' => 1,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ],
            [
                'id' => 4,
                'cmp' => '062340',
                'nombres' => 'María Elena',
                'apellidos' => 'Quispe Carbajal',
                'especialidad_id' => 4,
                'hora_inicio_jornada' => '08:00',
                'hora_fin_jornada' => '17:00',
                'activo' => 1,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ],
            [
                'id' => 5,
                'cmp' => '049105',
                'nombres' => 'Ricardo Andrés',
                'apellidos' => 'Castilla Muñoz',
                'especialidad_id' => 5,
                'hora_inicio_jornada' => '09:00',
                'hora_fin_jornada' => '18:00',
                'activo' => 1,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ],
            [
                'id' => 6,
                'cmp' => '057812',
                'nombres' => 'Patricia Isabel',
                'apellidos' => 'Huamán Torres',
                'especialidad_id' => 1,
                'hora_inicio_jornada' => '08:00',
                'hora_fin_jornada' => '14:00',
                'activo' => 1,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ],
        ];
        Capsule::table('medicos')->insert($medicos);

        $pacientes = [
            [
                'id' => 1,
                'dni' => '72345618',
                'nombres' => 'Juan Carlos',
                'apellidos' => 'Ramos Magallanes',
                'telefono' => '956123456',
                'email' => 'juan.ramos@correo.pe',
                'direccion' => 'Av. Benavides 450, Chincha Alta',
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ],
            [
                'id' => 2,
                'dni' => '45891234',
                'nombres' => 'Ana Sofía',
                'apellidos' => 'Torres Levano',
                'telefono' => '956789012',
                'email' => 'ana.torres@correo.pe',
                'direccion' => 'Calle Lima 218, Chincha Alta',
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ],
            [
                'id' => 3,
                'dni' => '70112233',
                'nombres' => 'Luis Miguel',
                'apellidos' => 'Pachas Villegas',
                'telefono' => '944556677',
                'email' => 'luis.pachas@correo.pe',
                'direccion' => 'Jr. Santo Domingo 120, Pueblo Nuevo, Chincha',
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ],
            [
                'id' => 4,
                'dni' => '41223344',
                'nombres' => 'Carmen Rosa',
                'apellidos' => 'Félix Napa',
                'telefono' => '987654321',
                'email' => 'carmen.felix@correo.pe',
                'direccion' => 'Av. Progreso 890, Sunampe, Chincha',
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ],
        ];
        Capsule::table('pacientes')->insert($pacientes);

        $fechaCompacta = date('Ymd');
        $citas = [
            [
                'id' => 1,
                'codigo' => "CIT-{$fechaCompacta}-DEMO1",
                'paciente_id' => 1,
                'medico_id' => 1,
                'fecha_hora_inicio' => "{$hoy} 09:00:00",
                'fecha_hora_fin' => "{$hoy} 09:30:00",
                'modalidad_atencion' => 'PARTICULAR',
                'tarifa_base' => 60.00,
                'monto_final' => 60.00,
                'estado' => 'ATENDIDA',
                'observaciones' => 'Control de presión arterial y chequeo general.',
                'motivo_cancelacion' => null,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ],
            [
                'id' => 2,
                'codigo' => "CIT-{$fechaCompacta}-DEMO2",
                'paciente_id' => 2,
                'medico_id' => 1,
                'fecha_hora_inicio' => "{$hoy} 09:30:00",
                'fecha_hora_fin' => "{$hoy} 10:00:00",
                'modalidad_atencion' => 'CONVENIO',
                'tarifa_base' => 60.00,
                'monto_final' => 48.00,
                'estado' => 'CONFIRMADA',
                'observaciones' => 'Evaluación por cuadro gripal.',
                'motivo_cancelacion' => null,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ],
            [
                'id' => 3,
                'codigo' => "CIT-{$fechaCompacta}-DEMO3",
                'paciente_id' => 3,
                'medico_id' => 1,
                'fecha_hora_inicio' => "{$hoy} 10:00:00",
                'fecha_hora_fin' => "{$hoy} 10:30:00",
                'modalidad_atencion' => 'SEGURO',
                'tarifa_base' => 60.00,
                'monto_final' => 30.00,
                'estado' => 'CANCELADA',
                'observaciones' => 'Consulta general.',
                'motivo_cancelacion' => 'Paciente solicitó cancelar por motivo laboral.',
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ],
            [
                'id' => 4,
                'codigo' => "CIT-{$fechaCompacta}-DEMO4",
                'paciente_id' => 4,
                'medico_id' => 3,
                'fecha_hora_inicio' => "{$hoy} 11:00:00",
                'fecha_hora_fin' => "{$hoy} 11:30:00",
                'modalidad_atencion' => 'CONVENIO',
                'tarifa_base' => 120.00,
                'monto_final' => 96.00,
                'estado' => 'PENDIENTE',
                'observaciones' => 'Chequeo cardiológico preventivo.',
                'motivo_cancelacion' => null,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ],
            [
                'id' => 5,
                'codigo' => "CIT-{$fechaCompacta}-DEMO5",
                'paciente_id' => 1,
                'medico_id' => 2,
                'fecha_hora_inicio' => "{$manana} 09:00:00",
                'fecha_hora_fin' => "{$manana} 09:30:00",
                'modalidad_atencion' => 'SEGURO',
                'tarifa_base' => 80.00,
                'monto_final' => 30.00,
                'estado' => 'CONFIRMADA',
                'observaciones' => 'Control pediátrico de rutina.',
                'motivo_cancelacion' => null,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ],
        ];
        Capsule::table('citas')->insert($citas);

        $notificaciones = [
            [
                'cita_id' => 2,
                'evento' => 'CONFIRMACION',
                'destinatario_email' => 'ana.torres@correo.pe',
                'destinatario_nombre' => 'Ana Sofía Torres Levano',
                'asunto' => "Confirmación de Cita CIT-{$fechaCompacta}-DEMO2 - Clínica Santa Rosa de Chincha",
                'cuerpo' => "Estimado(a) Ana Sofía Torres Levano, su cita con Dr(a). Carlos Alberto Mendoza Yataco (Medicina General) ha sido CONFIRMADA para el {$hoy} de 09:30 a 10:00. Importe: S/ 48.00 (CONVENIO).",
                'estado_envio' => 'SIMULADO_LOCAL',
                'detalle_error' => null,
                'enviado_en' => $ahora,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ],
            [
                'cita_id' => 3,
                'evento' => 'CANCELACION',
                'destinatario_email' => 'luis.pachas@correo.pe',
                'destinatario_nombre' => 'Luis Miguel Pachas Villegas',
                'asunto' => "Cancelación de Cita CIT-{$fechaCompacta}-DEMO3 - Clínica Santa Rosa de Chincha",
                'cuerpo' => "Estimado(a) Luis Miguel Pachas Villegas, su cita del {$hoy} (10:00 - 10:30) ha sido CANCELADA y el bloque horario fue liberado. Motivo: Paciente solicitó cancelar por motivo laboral.",
                'estado_envio' => 'SIMULADO_LOCAL',
                'detalle_error' => null,
                'enviado_en' => $ahora,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ],
        ];
        Capsule::table('notificaciones_correo')->insert($notificaciones);

        return true;
    }
}
