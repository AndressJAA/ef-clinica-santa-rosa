<?php

declare(strict_types=1);

namespace ClinicaSantaRosa\Presentation;

use ClinicaSantaRosa\Domain\Exceptions\DominioException;
use ClinicaSantaRosa\Infrastructure\Container;
use ClinicaSantaRosa\Presentation\Http\JsonResponse;
use ClinicaSantaRosa\Presentation\Http\Request;
use Throwable;

final class Router
{
    private Container $container;

    public function __construct(Container $container)
    {
        $this->container = $container;
    }

    public function despachar(Request $request): void
    {
        try {
            $metodo = $request->metodo();
            $ruta = $request->ruta();

            if ($metodo === 'GET' && $ruta === '/api/health') {
                $this->container->reporteController->health();
                return;
            }

            if ($metodo === 'POST' && $ruta === '/api/setup') {
                $this->container->reporteController->setup();
                return;
            }

            // Catálogo clínico (Especialidades, Médicos y Disponibilidad 30 min)
            if ($metodo === 'GET' && $ruta === '/api/especialidades') {
                $this->container->catalogoController->listarEspecialidades();
                return;
            }

            if ($metodo === 'GET' && $ruta === '/api/medicos') {
                $this->container->catalogoController->listarMedicos($request);
                return;
            }

            if ($metodo === 'GET' && preg_match('#^/api/medicos/(\d+)/disponibilidad$#', $ruta, $m)) {
                $this->container->catalogoController->disponibilidadMedico((int) $m[1], $request);
                return;
            }

            // Pacientes
            if ($metodo === 'GET' && $ruta === '/api/pacientes') {
                $this->container->pacienteController->listar($request);
                return;
            }

            if ($metodo === 'GET' && preg_match('#^/api/pacientes/dni/([^/]+)$#', $ruta, $m)) {
                $this->container->pacienteController->buscarPorDni((string) $m[1]);
                return;
            }

            if ($metodo === 'GET' && preg_match('#^/api/pacientes/(\d+)/citas$#', $ruta, $m)) {
                $this->container->pacienteController->historialCitas((int) $m[1]);
                return;
            }

            if ($metodo === 'GET' && preg_match('#^/api/pacientes/(\d+)$#', $ruta, $m)) {
                $this->container->pacienteController->obtener((int) $m[1]);
                return;
            }

            if ($metodo === 'POST' && $ruta === '/api/pacientes') {
                $this->container->pacienteController->registrar($request);
                return;
            }

            if ($metodo === 'PUT' && preg_match('#^/api/pacientes/(\d+)$#', $ruta, $m)) {
                $this->container->pacienteController->actualizarContacto((int) $m[1], $request);
                return;
            }

            // Citas y Tarifas
            if ($metodo === 'GET' && $ruta === '/api/citas') {
                $this->container->citaController->listar($request);
                return;
            }

            if (($metodo === 'POST' || $metodo === 'GET') && $ruta === '/api/citas/cotizar') {
                $this->container->citaController->cotizar($request);
                return;
            }

            if ($metodo === 'GET' && preg_match('#^/api/citas/(\d+)$#', $ruta, $m)) {
                $this->container->citaController->obtener((int) $m[1]);
                return;
            }

            if ($metodo === 'POST' && $ruta === '/api/citas') {
                $this->container->citaController->reservar($request);
                return;
            }

            if ($metodo === 'PUT' && preg_match('#^/api/citas/(\d+)/confirmar$#', $ruta, $m)) {
                $this->container->citaController->confirmar((int) $m[1]);
                return;
            }

            if ($metodo === 'PUT' && preg_match('#^/api/citas/(\d+)/atender$#', $ruta, $m)) {
                $this->container->citaController->atender((int) $m[1]);
                return;
            }

            if ($metodo === 'PUT' && preg_match('#^/api/citas/(\d+)/reprogramar$#', $ruta, $m)) {
                $this->container->citaController->reprogramar((int) $m[1], $request);
                return;
            }

            if ($metodo === 'DELETE' && preg_match('#^/api/citas/(\d+)$#', $ruta, $m)) {
                $this->container->citaController->cancelar((int) $m[1], $request);
                return;
            }

            // Notificaciones y Reportes
            if ($metodo === 'GET' && $ruta === '/api/notificaciones') {
                $this->container->reporteController->notificaciones($request);
                return;
            }

            if ($metodo === 'GET' && $ruta === '/api/reportes/cierre-dia') {
                $this->container->reporteController->cierreDia($request);
                return;
            }

            JsonResponse::error("Ruta no encontrada: {$metodo} {$ruta}", 404, 'RutaNoEncontrada');
        } catch (DominioException $e) {
            $partesClase = explode('\\', get_class($e));
            $nombreCorto = end($partesClase);
            JsonResponse::error($e->getMessage(), $e->codigoHttp(), (string) $nombreCorto);
        } catch (Throwable $e) {
            JsonResponse::error(
                'Error interno del servidor: ' . $e->getMessage(),
                500,
                'ErrorServidor'
            );
        }
    }
}
