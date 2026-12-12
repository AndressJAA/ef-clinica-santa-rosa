<?php

declare(strict_types=1);

namespace ClinicaSantaRosa\Presentation\Http;

final class JsonResponse
{
    public static function enviar(array $datos, int $codigoHttp = 200): void
    {
        http_response_code($codigoHttp);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate');

        echo json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public static function exito($data, string $mensaje = 'Operación exitosa', int $codigoHttp = 200): void
    {
        self::enviar([
            'ok' => true,
            'mensaje' => $mensaje,
            'data' => $data,
        ], $codigoHttp);
    }

    public static function error(string $mensaje, int $codigoHttp = 400, ?string $tipo = null): void
    {
        $payload = [
            'ok' => false,
            'error' => $mensaje,
            'codigo_http' => $codigoHttp,
        ];
        if ($tipo !== null) {
            $payload['tipo'] = $tipo;
        }

        self::enviar($payload, $codigoHttp);
    }
}
