<?php
/**
 * Excepción personalizada para argumentos inválidos
 * Código de error 23000: Violación de constraint o datos inválidos
 */

namespace LuxorCollection\Exceptions;

class InvalidArgumentException extends \Exception
{
    public function __construct(
        string $message = "Argumento inválido",
        int $code = 23000,
        \Throwable $previous = null
    ) {
        parent::__construct($message, $code, $previous);
    }
}
