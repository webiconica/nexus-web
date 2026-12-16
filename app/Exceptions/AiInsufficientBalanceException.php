<?php

namespace App\Exceptions;

use Exception;

class AiInsufficientBalanceException extends Exception
{
    public function __construct(
        string $message = 'Has agotado tu saldo de IA disponible. Recarga una bolsa en Panel → Saldo IA para continuar.',
        int $code = 402
    ) {
        parent::__construct($message, $code);
    }
}