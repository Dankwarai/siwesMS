<?php

declare(strict_types=1);

namespace App\Models;

use App\Database;

/**
 * Message model for chat system.
 */
class Message extends BaseModel
{
    protected static string $table = 'messages';

    /**
     * Get messages for a conversation with pagination.
     */
    public static function forConversation(int $conversationId, int $limit = 50, int $offset = 0): array
    {
        // Newest page, returned oldest first
        return array_reverse(Database::fetchAll(
            'SELECT m.*, u.name as sender_name, u.username as sender_username, u.avatar as sender_avatar,
                    mr.id as reply_id, mr.content as reply_content, mr.type as reply_type,
                    mr.sender_id as reply_sender_id, ru.name as reply_sender_name
             FROM messages m
             JOIN users u ON u.id = m.sender_id
             LEFT JOIN messages mr ON mr.id = m.reply_to_id
             LEFT JOIN users ru ON ru.id = mr.sender_id
             WHERE m.conversation_id = ?
             AND m.deleted_at IS NULL
             ORDER BY m.id DESC
             LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset,
            [$conversationId]
        ));
    }

    /**
     * Get messages after a specific ID (for polling).
     */
    public static function getNewMessages(int $conversationId, int $afterId): array
    {
        return Database::fetchAll(
            'SELECT m.*, u.name as sender_name, u.username as sender_username, u.avatar as sender_avatar,
                    mr.id as reply_id, mr.content as reply_content, mr.type as reply_type,
                    mr.sender_id as reply_sender_id, ru.name as reply_sender_name
             FROM messages m
             JOIN users u ON u.id = m.sender_id
             LEFT JOIN messages mr ON mr.id = m.reply_to_id
             LEFT JOIN users ru ON ru.id = mr.sender_id
             WHERE m.conversation_id = ?
             AND m.id > ?
             AND m.deleted_at IS NULL
             ORDER BY m.id ASC',
            [$conversationId, $afterId]
        );
    }

    /**
     * Send a message.
     */
    public static function send(int $conversationId, int $senderId, string $content, array $options = []): ?int
    {
        // Verify user is participant
        $participant = Database::fetch(
            'SELECT 1 FROM conversation_participants WHERE conversation_id = ? AND user_id = ? AND left_at IS NULL',
            [$conversationId, $senderId]
        );
        if (!$participant) {
            return null;
        }

        $type = $options['type'] ?? 'text';
        $replyToId = $options['reply_to_id'] ?? null;
        $filePath = $options['file_path'] ?? null;
        $fileName = $options['file_name'] ?? null;
        $fileSize = $options['file_size'] ?? null;
        $mimeType = $options['mime_type'] ?? null;

        $messageId = Database::insert('messages', [
            'conversation_id' => $conversationId,
            'sender_id' => $senderId,
            'type' => $type,
            'content' => $content,
            'file_path' => $filePath,
            'file_name' => $fileName,
            'file_size' => $fileSize,
            'mime_type' => $mimeType,
            'reply_to_id' => $replyToId,
            'status' => 'sent',
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        // Update conversation last message
        $preview = $type === 'text' ? $content : '[' . ucfirst($type) . ']';
        if (mb_strlen($preview) > 100) {
            $preview = mb_substr($preview, 0, 100) . '...';
        }

        Database::update('conversations', [
            'last_message_at' => date('Y-m-d H:i:s'),
            'last_message_preview' => $preview,
        ], 'id = ?', [$conversationId]);

        // Auto-mark as read for sender
        self::markAsRead($messageId, $senderId);

        return $messageId;
    }

    /**
     * Mark message as read by user.
     */
    public static function markAsRead(int $messageId, int $userId): bool
    {
        try {
            Database::insert('message_reads', [
                'message_id' => $messageId,
                'user_id' => $userId,
                'read_at' => date('Y-m-d H:i:s'),
            ]);
            return true;
        } catch (\PDOException $e) {
            return false;
        }
    }

    /**
     * Mark multiple messages as read.
     */
    public static function markAsReadBulk(int $conversationId, int $userId, int $upToMessageId = 0): int
    {
        $where = 'm.conversation_id = ? AND m.sender_id != ? AND m.id NOT IN (
            SELECT mr.message_id FROM message_reads mr WHERE mr.user_id = ?
        )';

        $params = [$conversationId, $userId, $userId];

        if ($upToMessageId > 0) {
            $where .= ' AND m.id <= ?';
            $params[] = $upToMessageId;
        }

        $messageIds = Database::fetchAll(
            'SELECT m.id FROM messages m WHERE ' . $where . ' AND m.deleted_at IS NULL',
            $params
        );

        $count = 0;
        foreach ($messageIds as $msg) {
            try {
                Database::insert('message_reads', [
                    'message_id' => $msg['id'],
                    'user_id' => $userId,
                    'read_at' => date('Y-m-d H:i:s'),
                ]);
                $count++;
            } catch (\PDOException $e) {
                // Ignore duplicates
            }
        }

        return $count;
    }

    /**
     * Get read receipts for a message.
     */
    public static function getReadReceipts(int $messageId): array
    {
        return Database::fetchAll(
            'SELECT mr.*, u.name, u.username
             FROM message_reads mr
             JOIN users u ON u.id = mr.user_id
             WHERE mr.message_id = ?
             ORDER BY mr.read_at',
            [$messageId]
        );
    }

    /**
     * Edit a message.
     */
    public static function edit(int $messageId, int $userId, string $newContent): bool
    {
        $message = self::find($messageId);
        if (!$message || $message['sender_id'] != $userId) {
            return false;
        }

        $result = Database::update('messages', [
            'content' => $newContent,
            'is_edited' => 1,
            'edited_at' => date('Y-m-d H:i:s'),
        ], 'id = ?', [$messageId]);

        return $result > 0;
    }

    /**
     * Soft delete a message.
     */
    public static function deleteOwn(int $messageId, int $userId): bool
    {
        $message = self::find($messageId);
        if (!$message || $message['sender_id'] != $userId) {
            return false;
        }

        $result = Database::update('messages', [
            'deleted_at' => date('Y-m-d H:i:s'),
            'content' => 'This message was deleted',
        ], 'id = ?', [$messageId]);

        return $result > 0;
    }

    /**
     * Add reaction to message.
     */
    public static function addReaction(int $messageId, int $userId, string $reaction): bool
    {
        try {
            Database::insert('message_reactions', [
                'message_id' => $messageId,
                'user_id' => $userId,
                'reaction' => $reaction,
            ]);
            return true;
        } catch (\PDOException $e) {
            return false;
        }
    }

    /**
     * Remove reaction from message.
     */
    public static function removeReaction(int $messageId, int $userId, string $reaction): bool
    {
        $result = Database::delete(
            'message_reactions',
            'message_id = ? AND user_id = ? AND reaction = ?',
            [$messageId, $userId, $reaction]
        );
        return $result > 0;
    }

    /**
     * Get reactions for a message.
     */
    public static function getReactions(int $messageId): array
    {
        return Database::fetchAll(
            'SELECT mr.reaction, COUNT(*) as count,
                    GROUP_CONCAT(u.name) as users
             FROM message_reactions mr
             JOIN users u ON u.id = mr.user_id
             WHERE mr.message_id = ?
             GROUP BY mr.reaction
             ORDER BY count DESC',
            [$messageId]
        );
    }

    /**
     * Get user's reaction to a message.
     */
    public static function getUserReaction(int $messageId, int $userId): ?string
    {
        $reaction = Database::fetch(
            'SELECT reaction FROM message_reactions WHERE message_id = ? AND user_id = ?',
            [$messageId, $userId]
        );
        return $reaction ? $reaction['reaction'] : null;
    }

    /**
     * Search messages in conversation.
     */
    public static function search(int $conversationId, int $userId, string $query, int $limit = 20): array
    {
        return Database::fetchAll(
            'SELECT m.*, u.name as sender_name, u.avatar as sender_avatar
             FROM messages m
             JOIN users u ON u.id = m.sender_id
             WHERE m.conversation_id = ?
             AND m.deleted_at IS NULL
             AND MATCH(m.content) AGAINST(? IN NATURAL LANGUAGE MODE)
             ORDER BY m.created_at DESC
             LIMIT ' . (int) $limit,
            [$conversationId, $query]
        );
    }

    /**
     * Set typing indicator.
     */
    public static function setTyping(int $conversationId, int $userId): void
    {
        Database::query(
            'INSERT INTO typing_indicators (conversation_id, user_id, updated_at) VALUES (?, ?, NOW())
             ON DUPLICATE KEY UPDATE updated_at = NOW()',
            [$conversationId, $userId]
        );
    }

    /**
     * Clear typing indicator.
     */
    public static function clearTyping(int $conversationId, int $userId): void
    {
        Database::delete('typing_indicators', 'conversation_id = ? AND user_id = ?', [$conversationId, $userId]);
    }

    /**
     * Get users currently typing in conversation.
     */
    public static function getTypingUsers(int $conversationId, int $excludeUserId = 0): array
    {
        $where = 'ti.conversation_id = ? AND ti.updated_at > DATE_SUB(NOW(), INTERVAL 5 SECOND)';
        $params = [$conversationId];

        if ($excludeUserId > 0) {
            $where .= ' AND ti.user_id != ?';
            $params[] = $excludeUserId;
        }

        return Database::fetchAll(
            'SELECT ti.user_id, u.name, u.avatar
             FROM typing_indicators ti
             JOIN users u ON u.id = ti.user_id
             WHERE ' . $where,
            $params
        );
    }

    /**
     * Format message for API response.
     */
    public static function formatForApi(array $message, int $currentUserId): array
    {
        $isOwn = $message['sender_id'] == $currentUserId;
        $readReceipts = [];

        if ($isOwn && isset($message['id'])) {
            $readReceipts = self::getReadReceipts((int) $message['id']);
        }

        return [
            'id' => (int) $message['id'],
            'conversation_id' => (int) $message['conversation_id'],
            'sender_id' => (int) $message['sender_id'],
            'sender_name' => $message['sender_name'],
            'sender_username' => $message['sender_username'] ?? '',
            'sender_avatar' => $message['sender_avatar'] ?? null,
            'is_own' => $isOwn,
            'type' => $message['type'],
            'content' => $message['content'],
            'file_path' => $message['file_path'],
            'file_name' => $message['file_name'],
            'file_size' => $message['file_size'] ? (int) $message['file_size'] : null,
            'mime_type' => $message['mime_type'],
            'reply_to' => !empty($message['reply_id']) ? [
                'id' => (int) $message['reply_id'],
                'content' => $message['reply_content'],
                'type' => $message['reply_type'],
                'sender_id' => (int) $message['reply_sender_id'],
                'sender_name' => $message['reply_sender_name'],
            ] : null,
            'status' => $message['status'],
            'is_edited' => (bool) $message['is_edited'],
            'edited_at' => $message['edited_at'],
            'created_at' => $message['created_at'],
            'read_receipts' => $readReceipts,
            'reactions' => isset($message['id']) ? self::getReactions((int) $message['id']) : [],
            'user_reaction' => isset($message['id']) ? self::getUserReaction((int) $message['id'], $currentUserId) : null,
        ];
    }
}