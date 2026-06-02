<?php

namespace App\CrudGeneration\Exceptions;

use RuntimeException;

class SpecException extends RuntimeException
{
    /**
     * @param  list<string>  $errors
     */
    public function __construct(
        string $message,
        public readonly array $errors = [],
    ) {
        parent::__construct($message);
    }
}
