<?php

declare(strict_types=1);

namespace App\Middleware;

/**
 * Base middleware contract.
 */
abstract class Middleware
{
    abstract public function handle(): void;
}