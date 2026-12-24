<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Services\AuthService;

/**
 * Requires an authenticated user. Optionally enforces a permission.
 */
class AuthMiddleware extends Middleware
{
    public function handle(): void
    {
        if (!isset($_SESSION['user'])) {
            if (!AuthService::tryRememberMe()) {
                redirect('login');
            }
        }

        // Deactivated or deleted accounts lose access straight away
        if (!\App\Models\User::isActive((int) auth_id())) {
            AuthService::logout();
            redirect('login');
        }

        // Session security: regenerate id periodically to prevent fixation
        if (!isset($_SESSION['fingerprint']) || $_SESSION['fingerprint'] !== $this->fingerprint()) {
            session_regenerate_id(true);
            $_SESSION['fingerprint'] = $this->fingerprint();
        }

        // Session timeout
        AuthService::checkSessionTimeout();

        // Force password change for accounts flagged as must_change_password
        AuthService::enforcePasswordChange();
    }

    public function permission(string $permission): void
    {
        $this->handle();
        if (!can($permission)) {
            abort(403, 'You do not have permission to access this page.');
        }
    }

    private function fingerprint(): string
    {
        return hash('sha256', ($_SERVER['HTTP_USER_AGENT'] ?? '') . '|' . ($_SERVER['REMOTE_ADDR'] ?? ''));
    }
}