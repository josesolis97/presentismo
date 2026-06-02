<?php

namespace App\Exceptions;

class InvalidQrException extends \RuntimeException
{
    public function __construct(string $message = 'QR inválido o expirado')
    {
        parent::__construct($message);
    }
}
