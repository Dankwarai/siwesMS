<?php

declare(strict_types=1);

namespace App\Models;

use App\Database;

/**
 * Conversation model for chat system.
 */
class Conversation extends BaseModel
{
    protected static string $table = 'conversations';

    /**
     * Get all conversations for a user with participant info and unread counts.
     */
    public static function forUser(int $userId, int $limit = 50, int $offset = 0): array
    {
        $sql = '
            SELECT c.*, cp.last_read_at, cp.is_muted, cp.muted_until, cp.is_pinned,
                   (
                       SELECT COUNT(*)
                       FROM messages m
                       JOIN conversation_participants cp2 ON cp2.conversation_id = m.conversation_id AND cp2.user_id = ?
                       WHERE m.conversation_id = c.id
                       AND m.created_at > COALESCE(cp.last_read_at, c.created_at)
                       AND m.sender_id != ?
                       AND m.deleted_at IS NULL
                   ) AS unread_count,
                   (
                       SELECT m2.content
                       FROM messages m2
                       WHERE m2.conversation_id = c.id
                       AND m2.deleted_at IS NULL
                       ORDER BY m2.created_at DESC
                       LIMIT 1
                   ) AS last_message_content,
                   (
                       SELECT m2.created_at
                       FROM messages m2
                       WHERE m2.conversation_id = c.id
                       AND m2.deleted_at IS NULL
                       ORDER BY m2.created_at DESC
                       LIMIT 1
                   ) AS last_message_at,
                   (
                       SELECT m2.sender_id
                       FROM messages m2
                       WHERE m2.conversation_id = c.id
                       AND m2.deleted_at IS NULL
                       ORDER BY m2.created_at DESC
                       LIMIT 1
                   ) AS last_message_sender_id,
                   (
                       SELECT u.name
                       FROM users u
                       JOIN messages m2 ON m2.sender_id = u.id
                       WHERE m2.conversation_id = c.id
                       AND m2.deleted_at IS NULL
                       ORDER BY m2.created_at DESC
                       LIMIT 1
                   ) AS last_message_sender_name
            FROM conversations c
            JOIN conversation_participants cp ON cp.conversation_id = c.id AND cp.user_id = ?
            WHERE c.status = "active"
            AND cp.left_at IS NULL
            ORDER BY cp.is_pinned DESC, c.last_message_at DESC
            LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset;

        return array_map(
            fn($c) => $c + ['participants' => self::getParticipants((int) $c['id'])],
            Database::fetchAll($sql, [$userId, $userId, $userId])
        );
    }

    /**
     * Get a conversation by ID with participants.
     */
    public static function findWithParticipants(int $conversationId, int $userId): ?array
    {
        $conversation = self::find($conversationId);
        if (!$conversation || $conversation['status'] === 'deleted') {
            return null;
        }

        // Check if user is participant
        $participant = Database::fetch(
            'SELECT * FROM conversation_participants WHERE conversation_id = ? AND user_id = ? AND left_at IS NULL',
            [$conversationId, $userId]
        );
        if (!$participant) {
            return null;
        }

        $conversation['participants'] = self::getParticipants($conversationId);
        $conversation['current_user_participant'] = $participant;

        return $conversation;
    }

    /**
     * Get all participants for a conversation.
     */
    public static function getParticipants(int $conversationId): array
    {
        return Database::fetchAll(
            'SELECT cp.*, u.name, u.username, u.avatar, u.status as user_status
             FROM conversation_participants cp
             JOIN users u ON u.id = cp.user_id
             WHERE cp.conversation_id = ?
             AND cp.left_at IS NULL
             ORDER BY cp.role DESC, u.name',
            [$conversationId]
        );
    }

    /**
     * Create a direct conversation between two users.
     */
    public static function createDirect(int $creatorId, int $otherUserId): ?int
    {
        // Check if direct conversation already exists
        $existing = Database::fetch(
            'SELECT c.id
             FROM conversations c
             JOIN conversation_participants cp1 ON cp1.conversation_id = c.id AND cp1.user_id = ?
             JOIN conversation_participants cp2 ON cp2.conversation_id = c.id AND cp2.user_id = ?
             WHERE c.type = "direct"
             AND c.status = "active"',
            [$creatorId, $otherUserId]
        );
        if ($existing) {
            return (int) $existing['id'];
        }

        return Database::transaction(function () use ($creatorId, $otherUserId) {
            $convId = Database::insert('conversations', [
                'type' => 'direct',
                'created_by' => $creatorId,
                'status' => 'active',
            ]);

            // Add creator as owner
            Database::insert('conversation_participants', [
                'conversation_id' => $convId,
                'user_id' => $creatorId,
                'role' => 'owner',
                'joined_at' => date('Y-m-d H:i:s'),
            ]);

            // Add other user as member
            Database::insert('conversation_participants', [
                'conversation_id' => $convId,
                'user_id' => $otherUserId,
                'role' => 'member',
                'joined_at' => date('Y-m-d H:i:s'),
            ]);

            return $convId;
        });
    }

    /**
     * Create a group conversation.
     */
    public static function createGroup(int $creatorId, string $title, array $userIds): ?int
    {
        if (empty($userIds)) {
            return null;
        }

        return Database::transaction(function () use ($creatorId, $title, $userIds) {
            $convId = Database::insert('conversations', [
                'type' => 'group',
                'title' => $title,
                'created_by' => $creatorId,
                'status' => 'active',
            ]);

            // Add creator as owner
            Database::insert('conversation_participants', [
                'conversation_id' => $convId,
                'user_id' => $creatorId,
                'role' => 'owner',
                'joined_at' => date('Y-m-d H:i:s'),
            ]);

            // Add other users as members
            foreach ($userIds as $uid) {
                if ((int) $uid !== $creatorId) {
                    Database::insert('conversation_participants', [
                        'conversation_id' => $convId,
                        'user_id' => (int) $uid,
                        'role' => 'member',
                        'joined_at' => date('Y-m-d H:i:s'),
                    ]);
                }
            }

            return $convId;
        });
    }

    /**
     * Add participant to conversation.
     */
    public static function addParticipant(int $conversationId, int $userId, string $role = 'member'): bool
    {
        // Someone who left keeps their row, so bring it back
        Database::query(
            'INSERT INTO conversation_participants (conversation_id, user_id, role, joined_at) VALUES (?, ?, ?, NOW())
             ON DUPLICATE KEY UPDATE left_at = NULL',
            [$conversationId, $userId, $role]
        );
        return true;
    }

    /**
     * Remove participant from conversation.
     */
    public static function removeParticipant(int $conversationId, int $userId): bool
    {
        $result = Database::update(
            'conversation_participants',
            ['left_at' => date('Y-m-d H:i:s')],
            'conversation_id = ? AND user_id = ?',
            [$conversationId, $userId]
        );
        return $result > 0;
    }

    /**
     * Update participant role.
     */
    public static function updateParticipantRole(int $conversationId, int $userId, string $role): bool
    {
        $result = Database::update(
            'conversation_participants',
            ['role' => $role],
            'conversation_id = ? AND user_id = ?',
            [$conversationId, $userId]
        );
        return $result > 0;
    }

    /**
     * Update last read timestamp for user in conversation.
     */
    public static function updateLastRead(int $conversationId, int $userId): void
    {
        Database::update(
            'conversation_participants',
            ['last_read_at' => date('Y-m-d H:i:s')],
            'conversation_id = ? AND user_id = ?',
            [$conversationId, $userId]
        );
    }

    /**
     * Get unread count for user in conversation.
     */
    public static function getUnreadCount(int $conversationId, int $userId): int
    {
        $participant = Database::fetch(
            'SELECT last_read_at FROM conversation_participants WHERE conversation_id = ? AND user_id = ?',
            [$conversationId, $userId]
        );

        if (!$participant) {
            return 0;
        }

        $lastRead = $participant['last_read_at'] ?? date('Y-m-d H:i:s', strtotime('-1 year'));

        return (int) Database::scalar(
            'SELECT COUNT(*) FROM messages
             WHERE conversation_id = ? AND sender_id != ? AND created_at > ? AND deleted_at IS NULL',
            [$conversationId, $userId, $lastRead]
        );
    }

    /**
     * Mark conversation as archived for user.
     */
    public static function archiveForUser(int $conversationId, int $userId): bool
    {
        $result = Database::update(
            'conversation_participants',
            ['left_at' => date('Y-m-d H:i:s')],
            'conversation_id = ? AND user_id = ?',
            [$conversationId, $userId]
        );
        return $result > 0;
    }

    /**
     * SQL condition on users u: who the signed-in user may contact.
     * Admins: everyone. Managers and instructors: staff and their own students.
     * Students: admins and the staff assigned to them.
     */
    private static function contactScope(): string
    {
        if (is_admin()) {
            return '1=1';
        }
        $role = fn(string $test) => 'EXISTS (SELECT 1 FROM user_roles ur JOIN roles r ON r.id = ur.role_id WHERE ur.user_id = u.id AND ' . $test . ')';
        if (has_role('manager') || has_role('instructor')) {
            return '(' . $role('r.slug <> "student"') . ' OR u.id IN (SELECT st.user_id FROM students st WHERE st.deleted_at IS NULL AND ' . Student::scopeSql() . '))';
        }
        $me = 'st.deleted_at IS NULL AND st.user_id = ' . (int) auth_id();
        return '(' . $role('r.slug IN ("super_admin", "admin")') . '
            OR u.id IN (SELECT m.user_id FROM managers m JOIN students st ON st.primary_manager_id = m.id WHERE ' . $me . ')
            OR u.id IN (SELECT i.user_id FROM instructors i JOIN students st ON st.secondary_instructor_id = i.id WHERE ' . $me . '))';
    }

    /**
     * True when the signed-in user may contact every one of these users.
     */
    public static function canContact(array $userIds): bool
    {
        $userIds = array_values(array_unique(array_map('intval', $userIds)));
        return $userIds && count($userIds) === (int) Database::scalar(
            'SELECT COUNT(*) FROM users u WHERE u.id IN (' . implode(',', $userIds) . ')
             AND u.status = "active" AND u.deleted_at IS NULL AND ' . self::contactScope()
        );
    }

    /**
     * Get users available for starting a chat (excluding current user).
     */
    public static function getAvailableUsers(int $currentUserId, string $search = '', int $limit = 20): array
    {
        $where = ['u.id != ?', 'u.status = "active"', 'u.deleted_at IS NULL', self::contactScope()];
        $params = [$currentUserId];

        if ($search !== '') {
            $where[] = '(u.name LIKE ? OR u.username LIKE ?)';
            $params[] = '%' . $search . '%';
            $params[] = '%' . $search . '%';
        }

        return Database::fetchAll(
            'SELECT u.id, u.name, u.username, u.avatar
             FROM users u
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY u.name
             LIMIT ' . (int) $limit,
            $params
        );
    }

    /**
     * Get total unread count across all conversations for a user.
     */
    public static function getTotalUnreadCount(int $userId): int
    {
        return (int) Database::scalar(
            'SELECT COALESCE(SUM(unread), 0) FROM (
                SELECT COUNT(*) as unread
                FROM messages m
                JOIN conversation_participants cp ON cp.conversation_id = m.conversation_id AND cp.user_id = ?
                JOIN conversations c ON c.id = m.conversation_id
                WHERE m.sender_id != ?
                AND m.created_at > COALESCE(cp.last_read_at, c.created_at)
                AND m.deleted_at IS NULL
                AND c.status = "active"
                AND cp.left_at IS NULL
            ) as sub',
            [$userId, $userId]
        );
    }
}