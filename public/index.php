<?php

declare(strict_types=1);

use ClinicaSantaRosa\Infrastructure\Container;
use ClinicaSantaRosa\Infrastructure\Database\ConexionEloquent;
use ClinicaSantaRosa\Infrastructure\Database\Migrator;
use ClinicaSantaRosa\Presentation\Http\JsonResponse;
use ClinicaSantaRosa\Presentation\Http\Request;
use ClinicaSantaRosa\Presentation\Router;

$uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

// Permitir servir archivos estáticos (JS, CSS, imágenes) con el servidor embebido de PHP
if (php_sapi_name() === 'cli-server' && $uriPath !== '/' && $uriPath !== '/index.php') {
    $archivoEstatico = __DIR__ . $uriPath;
    if (is_file($archivoEstatico)) {
        return false;
    }
}

$rootPath = dirname(__DIR__);
require_once $rootPath . '/vendor/autoload.php';

try {
    ConexionEloquent::inicializar($rootPath);
    Migrator::ejecutarSiNecesario();
} catch (Throwable $e) {
    if (str_starts_with($uriPath, '/api')) {
        JsonResponse::error(
            'Error al conectar o inicializar la base de datos MySQL: ' . $e->getMessage(),
            500,
            'ErrorBaseDatos'
        );
        exit;
    }

    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');
    echo '<h1>Error de conexión a MySQL</h1><p>' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</p>';
    exit;
}

if (str_starts_with($uriPath, '/api')) {
    $container = new Container();
    $router = new Router($container);
    $router->despachar(Request::desdeGlobals());
    exit;
}

// Vista principal MVC (Frontend HTML5 + TailwindCSS + Fetch API)
header('Content-Type: text/html; charset=utf-8');
readfile(__DIR__ . '/app.html');
