<?php

declare(strict_types=1);

namespace ClinicaSantaRosa\Infrastructure\Notifications;

use ClinicaSantaRosa\Domain\Entities\Cita;
use ClinicaSantaRosa\Domain\Ports\NotificadorInterface;
use ClinicaSantaRosa\Domain\Repositories\NotificacionRepositoryInterface;
use PHPMailer\PHPMailer\Exception as PHPMailerException;
use PHPMailer\PHPMailer\PHPMailer;

/**
 * Patrón Estructural: Adapter.
 * Adapta el envío de correos SMTP (PHPMailer) y la persistencia en la tabla
 * notificaciones_correo bajo el puerto de dominio NotificadorInterface.
 */
final class NotificadorCorreoAdapter implements NotificadorInterface
{
    private NotificacionRepositoryInterface $notificacionRepo;

    public function __construct(NotificacionRepositoryInterface $notificacionRepo)
    {
        $this->notificacionRepo = $notificacionRepo;
    }

    public function notificarCitaConfirmada(Cita $cita): void
    {
        $asunto = sprintf(
            'Confirmación de Cita %s - Clínica Santa Rosa de Chincha',
            $cita->codigo()
        );

        $cuerpo = sprintf(
            "Estimado(a) %s,\n\nSu cita médica ha sido CONFIRMADA.\n" .
            "• Código: %s\n" .
            "• Especialidad: %s\n" .
            "• Médico: %s\n" .
            "• Fecha y Hora: %s de %s a %s (30 min)\n" .
            "• Modalidad: %s\n" .
            "• Importe exacto: %s\n\n" .
            "Por favor acudir 15 minutos antes de su consulta.\nClínica Médica Santa Rosa de Chincha.",
            $cita->paciente()->nombreCompleto(),
            $cita->codigo(),
            $cita->medico()->especialidad()->nombre(),
            $cita->medico()->nombreCompleto(),
            $cita->intervalo()->fecha(),
            $cita->intervalo()->horaInicio(),
            $cita->intervalo()->horaFin(),
            $cita->modalidadAtencion(),
            $cita->montoFinal()->formateado()
        );

        $this->despachar($cita, 'CONFIRMACION', $asunto, $cuerpo);
    }

    public function notificarCitaReprogramada(Cita $cita, string $horarioAnterior): void
    {
        $asunto = sprintf(
            'Reprogramación de Cita %s - Clínica Santa Rosa de Chincha',
            $cita->codigo()
        );

        $cuerpo = sprintf(
            "Estimado(a) %s,\n\nSu cita médica ha sido REPROGRAMADA.\n" .
            "• Código: %s\n" .
            "• Horario anterior: %s\n" .
            "• Nuevo médico: %s (%s)\n" .
            "• Nuevo horario: %s de %s a %s (30 min)\n" .
            "• Modalidad: %s | Importe: %s\n\n" .
            "Clínica Médica Santa Rosa de Chincha.",
            $cita->paciente()->nombreCompleto(),
            $cita->codigo(),
            $horarioAnterior,
            $cita->medico()->nombreCompleto(),
            $cita->medico()->especialidad()->nombre(),
            $cita->intervalo()->fecha(),
            $cita->intervalo()->horaInicio(),
            $cita->intervalo()->horaFin(),
            $cita->modalidadAtencion(),
            $cita->montoFinal()->formateado()
        );

        $this->despachar($cita, 'REPROGRAMACION', $asunto, $cuerpo);
    }

    public function notificarCitaCancelada(Cita $cita): void
    {
        $asunto = sprintf(
            'Cancelación de Cita %s - Clínica Santa Rosa de Chincha',
            $cita->codigo()
        );

        $cuerpo = sprintf(
            "Estimado(a) %s,\n\nLe informamos que su cita ha sido CANCELADA y el bloque horario fue liberado.\n" .
            "• Código: %s\n" .
            "• Médico: %s (%s)\n" .
            "• Horario liberado: %s de %s a %s\n" .
            "• Motivo: %s\n\n" .
            "Puede reservar un nuevo horario cuando lo desee.\nClínica Médica Santa Rosa de Chincha.",
            $cita->paciente()->nombreCompleto(),
            $cita->codigo(),
            $cita->medico()->nombreCompleto(),
            $cita->medico()->especialidad()->nombre(),
            $cita->intervalo()->fecha(),
            $cita->intervalo()->horaInicio(),
            $cita->intervalo()->horaFin(),
            $cita->motivoCancelacion() ?? 'Cancelación solicitada'
        );

        $this->despachar($cita, 'CANCELACION', $asunto, $cuerpo);
    }

    private function despachar(Cita $cita, string $evento, string $asunto, string $cuerpo): void
    {
        $smtpHost = $this->env('SMTP_HOST');
        $smtpUser = $this->env('SMTP_USER');
        $smtpPass = $this->env('SMTP_PASS');

        $estadoEnvio = 'SIMULADO_LOCAL';
        $detalleError = null;

        if ($smtpHost !== '' && $smtpUser !== '' && $smtpPass !== '') {
            try {
                $this->enviarPorSmtp(
                    $smtpHost,
                    (int) ($this->env('SMTP_PORT') ?: 587),
                    $smtpUser,
                    $smtpPass,
                    $this->env('SMTP_ENCRYPTION') ?: 'tls',
                    $this->env('SMTP_FROM_EMAIL') ?: $smtpUser,
                    $this->env('SMTP_FROM_NAME') ?: 'Clínica Médica Santa Rosa de Chincha',
                    $cita->paciente()->email()->valor(),
                    $cita->paciente()->nombreCompleto(),
                    $asunto,
                    $cuerpo
                );
                $estadoEnvio = 'ENVIADO_SMTP';
            } catch (PHPMailerException $e) {
                $estadoEnvio = 'FALLO_SMTP_REGISTRADO';
                $detalleError = $e->getMessage();
            }
        }

        $this->notificacionRepo->registrar([
            'cita_id' => $cita->id(),
            'evento' => $evento,
            'destinatario_email' => $cita->paciente()->email()->valor(),
            'destinatario_nombre' => $cita->paciente()->nombreCompleto(),
            'asunto' => $asunto,
            'cuerpo' => $cuerpo,
            'estado_envio' => $estadoEnvio,
            'detalle_error' => $detalleError,
            'enviado_en' => date('Y-m-d H:i:s'),
        ]);
    }

    private function enviarPorSmtp(
        string $host,
        int $port,
        string $user,
        string $pass,
        string $encryption,
        string $fromEmail,
        string $fromName,
        string $toEmail,
        string $toName,
        string $subject,
        string $body
    ): void {
        $mail = new PHPMailer(true);
        $mail->CharSet = 'UTF-8';
        $mail->Timeout = 5;
        $mail->isSMTP();
        $mail->Host = $host;
        $mail->SMTPAuth = true;
        $mail->Username = $user;
        $mail->Password = $pass;
        $mail->SMTPSecure = $encryption === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = $port;

        $mail->setFrom($fromEmail, $fromName);
        $mail->addAddress($toEmail, $toName);
        $mail->Subject = $subject;
        $mail->Body = $body;

        $mail->send();
    }

    private function env(string $clave): string
    {
        $valor = $_ENV[$clave] ?? $_SERVER[$clave] ?? getenv($clave);
        return $valor !== false && $valor !== null ? trim((string) $valor) : '';
    }
}
