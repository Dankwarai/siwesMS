<?php

declare(strict_types=1);

namespace App\Services;

use App\Database;
use App\Models\Setting;

/**
 * Notification service.
 */
class NotificationService
{
    public static function create(int $userId, string $type, string $title, string $message, ?string $link = null): void
    {
        if (Setting::get('notifications.enabled', 1) === '0') {
            return;
        }
        Database::insert('notifications', [
            'user_id'    => $userId,
            'notif_type' => $type,
            'title'      => $title,
            'message'    => $message,
            'link'       => $link,
        ]);
    }

    public static function forUser(int $userId, int $limit = 10): array
    {
        return Database::fetchAll('SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT ' . (int) $limit, [$userId]);
    }

    public static function unreadCount(int $userId): int
    {
        return (int) Database::scalar('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0', [$userId]);
    }

    public static function markRead(int $id, int $userId): void
    {
        Database::update('notifications', ['is_read' => 1], 'id = ? AND user_id = ?', [$id, $userId]);
    }

    public static function markAllRead(int $userId): void
    {
        Database::update('notifications', ['is_read' => 1], 'user_id = ?', [$userId]);
    }

    /**
     * Notify the manager for a given student's activity type.
     */
    public static function notifyManagerOfStudent(int $managerUserId, string $message, string $link): void
    {
        if ($managerUserId) {
            self::create($managerUserId, 'student_activity', 'Student Update', $message, $link);
        }
    }
}