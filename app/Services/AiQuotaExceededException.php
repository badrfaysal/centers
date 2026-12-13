<?php

namespace App\Services;

use RuntimeException;

class AiQuotaExceededException extends RuntimeException
{
    public array $triedModels;

    public function __construct(string $message, array $triedModels = [])
    {
        parent::__construct($message, 429);
        $this->triedModels = $triedModels;
    }
}
