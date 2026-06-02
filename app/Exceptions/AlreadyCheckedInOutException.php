<?php

namespace App\Exceptions;

class AlreadyCheckedInOutException extends \RuntimeException
{
    public function __construct(string $message = 'Ya registraste entrada y salida para hoy')
    {
        parent::__construct($message);
    }
}
