<?php

declare(strict_types=1);

namespace ClinicaSantaRosa\Domain\Exceptions;

use RuntimeException;

abstract class DominioException extends RuntimeException
{
    public function codigoHttp(): int
    {
        return 400;
    }
}
