<?php

namespace App\Exceptions;

use RuntimeException;

class AutoValidationInterditeException extends RuntimeException
{
    public function __construct(string $message = "Un utilisateur ne peut pas valider une évidence qu'il a lui-même chargée.")
    {
        parent::__construct($message);
    }
}