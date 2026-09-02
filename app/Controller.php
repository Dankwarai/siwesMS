<?php

declare(strict_types=1);

namespace App;

use App\Models\Setting;
use App\Services\AuditService;
use App\Services\NotificationService;

/**
 * Base controller with shared rendering helpers.
 */
abstract class Controller
{
    protected function view(string $template, array $data = [], ?string $layout = 'app'): void
    {
        view($template, $data, $layout);
    }

    protected function json(mixed $data, int $status = 200): never
    {
        json_response($data, $status);
    }

    protected function audit(string $action, string $module, ?int $recordId = null, ?string $description = null): void
    {
        AuditService::log($action, $module, $recordId, $description);
    }

    protected function notify(int $userId, string $type, string $title, string $message, ?string $link = null): void
    {
        NotificationService::create($userId, $type, $title, $message, $link);
    }

    protected function setting(string $key, mixed $default = null): mixed
    {
        return Setting::get($key, $default);
    }

    protected function title(string $pageTitle): string
    {
        return $pageTitle . ' | ' . Setting::get('app.name', 'S&I IT Partners');
    }

    /**
     * Validate CSRF for mutating requests.
     */
    protected function csrf(string $token = null): bool
    {
        return csrf_verify($token ?? ($_POST['csrf_token'] ?? null));
    }

    /**
     * Reject cross-site request forgery attempts.
     */
    protected function requireCsrf(): void
    {
        if (!$this->csrf()) {
            abort(419, 'Page expired. Please try again.');
        }
    }

    /**
     * True when the current manager/instructor owns the given student.
     * Admins always pass.
     */
    protected function studentInScope(int $studentId): bool
    {
        if (is_admin()) {
            return true;
        }
        $row = Database::fetch(
            'SELECT id FROM students WHERE id = ?
             AND (primary_manager_id = (SELECT id FROM managers WHERE user_id = ?)
                  OR secondary_instructor_id IN (SELECT id FROM instructors WHERE user_id = ?))
             AND deleted_at IS NULL LIMIT 1',
            [$studentId, auth_id(), auth_id()]
        );
        return (bool) $row;
    }
}