<?php

declare(strict_types=1);

namespace ClinicaSantaRosa\Infrastructure;

use ClinicaSantaRosa\Application\Services\CatalogoClinicoService;
use ClinicaSantaRosa\Application\Services\CitaService;
use ClinicaSantaRosa\Application\Services\PacienteService;
use ClinicaSantaRosa\Application\Services\ReporteService;
use ClinicaSantaRosa\Domain\Factories\CitaFactory;
use ClinicaSantaRosa\Domain\Strategies\ResolvedorEstrategiaTarifa;
use ClinicaSantaRosa\Infrastructure\Notifications\NotificadorCorreoAdapter;
use ClinicaSantaRosa\Infrastructure\Persistence\Eloquent\EloquentCitaRepository;
use ClinicaSantaRosa\Infrastructure\Persistence\Eloquent\EloquentEspecialidadRepository;
use ClinicaSantaRosa\Infrastructure\Persistence\Eloquent\EloquentMedicoRepository;
use ClinicaSantaRosa\Infrastructure\Persistence\Eloquent\EloquentNotificacionRepository;
use ClinicaSantaRosa\Infrastructure\Persistence\Eloquent\EloquentPacienteRepository;
use ClinicaSantaRosa\Presentation\Controllers\CatalogoController;
use ClinicaSantaRosa\Presentation\Controllers\CitaController;
use ClinicaSantaRosa\Presentation\Controllers\PacienteController;
use ClinicaSantaRosa\Presentation\Controllers\ReporteController;

final class Container
{
    public CatalogoController $catalogoController;
    public PacienteController $pacienteController;
    public CitaController $citaController;
    public ReporteController $reporteController;

    public function __construct()
    {
        $especialidadRepo = new EloquentEspecialidadRepository();
        $medicoRepo = new EloquentMedicoRepository();
        $pacienteRepo = new EloquentPacienteRepository();
        $citaRepo = new EloquentCitaRepository();
        $notificacionRepo = new EloquentNotificacionRepository();

        $resolvedorTarifa = new ResolvedorEstrategiaTarifa();
        $citaFactory = new CitaFactory($resolvedorTarifa);
        $notificadorAdapter = new NotificadorCorreoAdapter($notificacionRepo);

        $catalogoService = new CatalogoClinicoService($especialidadRepo, $medicoRepo, $citaRepo);
        $pacienteService = new PacienteService($pacienteRepo, $citaRepo);
        $citaService = new CitaService(
            $citaRepo,
            $pacienteRepo,
            $medicoRepo,
            $citaFactory,
            $resolvedorTarifa,
            $notificadorAdapter
        );
        $reporteService = new ReporteService($citaRepo, $medicoRepo, $notificacionRepo);

        $this->catalogoController = new CatalogoController($catalogoService);
        $this->pacienteController = new PacienteController($pacienteService);
        $this->citaController = new CitaController($citaService);
        $this->reporteController = new ReporteController($reporteService);
    }
}
