<?php

declare(strict_types=1);

namespace ClinicaSantaRosa\Presentation\Http;

use ClinicaSantaRosa\Domain\Exceptions\ValidacionDominioException;

final class Request
{
    private string $metodo;
    private string $ruta;
    private array $query;
    private array $body;

    public function __construct(string $metodo, string $ruta, array $query, array $body)
    {
        $this->metodo = strtoupper($metodo);
        $this->ruta = $ruta;
        $this->query = $query;
        $this->body = $body;
    }

    public static function desdeGlobals(): self
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $ruta = parse_url($uri, PHP_URL_PATH) ?: '/';
        $ruta = '/' . ltrim($ruta, '/');
        if ($ruta !== '/' && str_ends_with($ruta, '/')) {
            $ruta = rtrim($ruta, '/');
        }

        $metodo = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $rawBody = file_get_contents('php://input');
        $body = [];

        if (is_string($rawBody) && trim($rawBody) !== '') {
            $decodificado = json_decode($rawBody, true);
            if (json_last_error() !== JSON_ERROR_NONE || !is_array($decodificado)) {
                throw new ValidacionDominioException('El cuerpo de la petición debe ser un JSON válido.');
            }
            $body = $decodificado;
        } elseif (!empty($_POST)) {
            $body = $_POST;
        }

        return new self($metodo, $ruta, $_GET, $body);
    }

    public function metodo(): string
    {
        return $this->metodo;
    }

    public function ruta(): string
    {
        return $this->ruta;
    }

    public function query(string $clave, $default = null)
    {
        return $this->query[$clave] ?? $default;
    }

    public function allQuery(): array
    {
        return $this->query;
    }

    public function body(): array
    {
        return $this->body;
    }
}
