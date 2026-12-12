<?php

declare(strict_types=1);

namespace ClinicaSantaRosa\Domain\Strategies;

use ClinicaSantaRosa\Domain\Exceptions\ValidacionDominioException;

final class ResolvedorEstrategiaTarifa
{
    /** @var array<string, EstrategiaTarifaInterface> */
    private array $estrategias = [];

    /**
     * @param EstrategiaTarifaInterface[] $estrategias
     */
    public function __construct(array $estrategias = [])
    {
        if ($estrategias === []) {
            $estrategias = [
                new TarifaParticularStrategy(),
                new TarifaConvenioStrategy(),
                new TarifaSeguroStrategy(),
                new TarifaOtrosStrategy(),
            ];
        }

        foreach ($estrategias as $estrategia) {
            $this->registrar($estrategia);
        }
    }

    public function registrar(EstrategiaTarifaInterface $estrategia): void
    {
        $this->estrategias[strtoupper($estrategia->modalidad())] = $estrategia;
    }

    public function resolver(string $modalidad): EstrategiaTarifaInterface
    {
        $clave = strtoupper(trim($modalidad));
        if (!isset($this->estrategias[$clave])) {
            throw new ValidacionDominioException(
                "No existe estrategia de tarifa configurada para la modalidad '{$modalidad}'."
            );
        }

        return $this->estrategias[$clave];
    }

    /**
     * @return EstrategiaTarifaInterface[]
     */
    public function listar(): array
    {
        return array_values($this->estrategias);
    }
}
