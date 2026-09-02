<?php

declare(strict_types=1);

namespace App\Middleware;

/**
 * Redirects already-authenticated users away from guest pages.
 */
class GuestMiddleware extends Middleware
{
    public function handle(): void
    {
        if (isset($_SESSION['user'])) {
            redirect('dashboard');
        }
    }
}