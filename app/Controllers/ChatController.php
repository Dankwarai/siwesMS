<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Controller;
use App\Database;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Setting;
use App\Services\UploadService;

class ChatController extends Controller
{
    /**
     * Show chat interface (conversation list + selected conversation).
     */
    public function index(): void
    {
        $conversationId = (int) ($_GET['conversation'] ?? 0);
        $userId = auth_id();

        $conversations = Conversation::forUser($userId, 50);
        $selectedConversation = null;

        if ($conversationId > 0) {
            $selectedConversation = Conversation::findWithParticipants($conversationId, $userId);
            if ($selectedConversation) {
                // Mark as read
                Conversation::updateLastRead($conversationId, $userId);
                // Get messages
                $messages = Message::forConversation($conversationId, 50);
                $selectedConversation['messages'] = array_map(
                    fn($m) => Message::formatForApi($m, $userId),
                    $messages
                );
            }
        }

        // Get available users for new chat
        $availableUsers = Conversation::getAvailableUsers($userId);

        $this->view('chat/index', [
            'pageTitle' => 'Messages',
            'conversations' => $conversations,
            'selectedConversation' => $selectedConversation,
            'availableUsers' => $availableUsers,
            'totalUnread' => Conversation::getTotalUnreadCount($userId),
        ]);
    }

    /**
     * API: Get conversation list (for sidebar/polling).
     */
    public function list(): void
    {
        $userId = auth_id();
        $conversations = Conversation::forUser($userId, 50);

        $formatted = array_map(function ($c) use ($userId) {
            return [
                'id' => (int) $c['id'],
                'type' => $c['type'],
                'title' => $c['title'],
                'last_message_at' => $c['last_message_at'],
                'last_message_preview' => $c['last_message_preview'],
                'last_message_sender_name' => $c['last_message_sender_name'] ?? '',
                'unread_count' => (int) ($c['unread_count'] ?? 0),
                'is_muted' => (bool) $c['is_muted'],
                'is_pinned' => (bool) $c['is_pinned'],
                'participants' => array_map(function ($p) use ($userId) {
                    return [
                        'id' => (int) $p['user_id'],
                        'name' => $p['name'],
                        'username' => $p['username'],
                        'avatar' => $p['avatar'],
                        'is_online' => $this->isUserOnline((int) $p['user_id']),
                    ];
                }, $c['participants'] ?? []),
            ];
        }, $conversations);

        $this->json(['conversations' => $formatted]);
    }

    /**
     * API: Get messages for a conversation.
     */
    public function messages(array $params): void
    {
        $conversationId = (int) $params['id'];
        $userId = auth_id();
        $afterId = (int) ($_GET['after'] ?? 0);
        $limit = (int) ($_GET['limit'] ?? 50);

        $conversation = Conversation::findWithParticipants($conversationId, $userId);
        if (!$conversation) {
            $this->json(['success' => false, 'error' => 'Conversation not found'], 404);
            return;
        }

        if ($afterId > 0) {
            $messages = Message::getNewMessages($conversationId, $afterId);
        } else {
            $messages = Message::forConversation($conversationId, $limit);
        }

        $formatted = array_map(
            fn($m) => Message::formatForApi($m, $userId),
            $messages
        );

        $this->json([
            'success' => true,
            'messages' => $formatted,
            'conversation' => [
                'id' => $conversation['id'],
                'type' => $conversation['type'],
                'title' => $conversation['title'],
                'participants' => array_map(function ($p) use ($userId) {
                    return [
                        'id' => (int) $p['user_id'],
                        'name' => $p['name'],
                        'username' => $p['username'],
                        'avatar' => $p['avatar'],
                        'role' => $p['role'],
                    ];
                }, $conversation['participants']),
                'current_user_role' => $conversation['current_user_participant']['role'] ?? 'member',
                'is_pinned' => (bool) $conversation['current_user_participant']['is_pinned'],
                'is_muted' => (bool) $conversation['current_user_participant']['is_muted'],
            ],
        ]);
    }

    /**
     * API: Send a message.
     */
    public function send(array $params): void
    {
        $this->requireCsrf();
        $conversationId = (int) $params['id'];
        $userId = auth_id();

        $conversation = Conversation::findWithParticipants($conversationId, $userId);
        if (!$conversation) {
            $this->json(['success' => false, 'error' => 'Conversation not found'], 404);
            return;
        }

        $content = trim((string) ($_POST['content'] ?? ''));
        $type = $_POST['type'] ?? 'text';
        $replyToId = !empty($_POST['reply_to_id']) ? (int) $_POST['reply_to_id'] : null;

        if (!in_array($type, ['text', 'image', 'file'], true)) {
            $this->json(['success' => false, 'error' => 'Invalid message type'], 400);
        }
        if ($replyToId && !Database::fetch('SELECT 1 FROM messages WHERE id = ? AND conversation_id = ?', [$replyToId, $conversationId])) {
            $replyToId = null;
        }

        if ($content === '' && $type === 'text') {
            $this->json(['success' => false, 'error' => 'Message cannot be empty'], 400);
            return;
        }

        // Handle file upload for image/file types
        $filePath = $fileName = $fileSize = $mimeType = null;
        if (in_array($type, ['image', 'file']) && isset($_FILES['file'])) {
            try {
                $upload = UploadService::file('file', 'chat');
                if ($upload) {
                    $filePath = $upload;
                    $fileName = $_FILES['file']['name'] ?? '';
                    $fileSize = (int) ($_FILES['file']['size'] ?? 0);
                    $mimeType = (string) (new \finfo(FILEINFO_MIME_TYPE))->file(UPLOAD_PATH . '/' . substr($upload, strlen('uploads/')));
                    $type = str_starts_with($mimeType, 'image/') ? 'image' : 'file';
                }
            } catch (\RuntimeException $e) {
                $this->json(['success' => false, 'error' => $e->getMessage()], 400);
                return;
            }
        }

        if ($type !== 'text' && !$filePath) {
            $this->json(['success' => false, 'error' => 'Please choose a file to send'], 400);
        }

        $messageId = Message::send($conversationId, $userId, $content, [
            'type' => $type,
            'reply_to_id' => $replyToId,
            'file_path' => $filePath,
            'file_name' => $fileName,
            'file_size' => $fileSize,
            'mime_type' => $mimeType,
        ]);

        if (!$messageId) {
            $this->json(['success' => false, 'error' => 'Failed to send message'], 500);
            return;
        }

        // Notify other participants
        $this->notifyParticipants($conversationId, $userId, $content !== '' ? $content : 'Sent a file');

        // Get the new message with full details
        $message = Database::fetch(
            'SELECT m.*, u.name as sender_name, u.username as sender_username, u.avatar as sender_avatar
             FROM messages m
             JOIN users u ON u.id = m.sender_id
             WHERE m.id = ?',
            [$messageId]
        );

        $this->json([
            'success' => true,
            'message' => Message::formatForApi($message, $userId),
        ]);
    }

    /**
     * API: Start a new direct conversation.
     */
    public function startDirect(): void
    {
        $this->requireCsrf();
        $userId = auth_id();
        $otherUserId = (int) ($_POST['user_id'] ?? 0);

        if ($otherUserId <= 0 || $otherUserId === $userId) {
            $this->json(['success' => false, 'error' => 'Invalid user'], 400);
            return;
        }

        if (!Conversation::canContact([$otherUserId])) {
            $this->json(['success' => false, 'error' => 'User not found'], 404);
            return;
        }

        $conversationId = Conversation::createDirect($userId, $otherUserId);

        if (!$conversationId) {
            $this->json(['success' => false, 'error' => 'Failed to create conversation'], 500);
            return;
        }

        $this->json([
            'success' => true,
            'conversation_id' => $conversationId,
        ]);
    }

    /**
     * API: Create a group conversation.
     */
    public function createGroup(): void
    {
        $this->requireCsrf();
        $userId = auth_id();
        $title = trim((string) ($_POST['title'] ?? ''));
        $userIds = $_POST['user_ids'] ?? [];

        if ($title === '') {
            $this->json(['success' => false, 'error' => 'Group title is required'], 400);
            return;
        }

        if (!is_array($userIds) || count($userIds) < 1) {
            $this->json(['success' => false, 'error' => 'At least one participant required'], 400);
            return;
        }

        // Validate user IDs
        $validIds = [];
        foreach ($userIds as $uid) {
            $uid = (int) $uid;
            if ($uid > 0 && $uid !== $userId) {
                $validIds[] = $uid;
            }
        }

        if (empty($validIds)) {
            $this->json(['success' => false, 'error' => 'No valid participants selected'], 400);
            return;
        }

        $validIds = array_values(array_unique($validIds));
        if (!Conversation::canContact($validIds)) {
            $this->json(['success' => false, 'error' => 'One or more users not found'], 400);
            return;
        }

        $conversationId = Conversation::createGroup($userId, $title, $validIds);

        if (!$conversationId) {
            $this->json(['success' => false, 'error' => 'Failed to create group'], 500);
            return;
        }

        $this->json([
            'success' => true,
            'conversation_id' => $conversationId,
        ]);
    }

    /**
     * API: Add participant to conversation.
     */
    public function addParticipant(array $params): void
    {
        $this->requireCsrf();
        $conversationId = (int) $params['id'];
        $userId = auth_id();
        $newUserId = (int) ($_POST['user_id'] ?? 0);

        $conversation = Conversation::findWithParticipants($conversationId, $userId);
        if (!$conversation) {
            $this->json(['success' => false, 'error' => 'Conversation not found'], 404);
            return;
        }

        // Check permission (owner or admin)
        $currentRole = $conversation['current_user_participant']['role'] ?? 'member';
        if (!in_array($currentRole, ['owner', 'admin'])) {
            $this->json(['success' => false, 'error' => 'Permission denied'], 403);
            return;
        }

        if ($conversation['type'] !== 'group' || $newUserId <= 0) {
            $this->json(['success' => false, 'error' => 'Invalid user'], 400);
            return;
        }

        if (!Conversation::canContact([$newUserId])) {
            $this->json(['success' => false, 'error' => 'User not found'], 404);
            return;
        }

        $success = Conversation::addParticipant($conversationId, $newUserId, 'member');

        $this->json(['success' => $success]);
    }

    /**
     * API: Remove participant from conversation.
     */
    public function removeParticipant(array $params): void
    {
        $this->requireCsrf();
        $conversationId = (int) $params['id'];
        $userId = auth_id();
        $targetUserId = (int) ($_POST['user_id'] ?? 0);

        $conversation = Conversation::findWithParticipants($conversationId, $userId);
        if (!$conversation) {
            $this->json(['success' => false, 'error' => 'Conversation not found'], 404);
            return;
        }

        if ($conversation['type'] !== 'group') {
            $this->json(['success' => false, 'error' => 'Only group members can be removed'], 400);
        }

        // Check permission
        $currentRole = $conversation['current_user_participant']['role'] ?? 'member';
        $targetRole = null;
        foreach ($conversation['participants'] as $p) {
            if ($p['user_id'] == $targetUserId) {
                $targetRole = $p['role'];
                break;
            }
        }

        if ($currentRole !== 'owner' && $targetUserId !== $userId) {
            $this->json(['success' => false, 'error' => 'Permission denied'], 403);
            return;
        }

        // Can't remove owner unless you're owner
        if ($targetRole === 'owner' && $currentRole !== 'owner') {
            $this->json(['success' => false, 'error' => 'Cannot remove group owner'], 403);
            return;
        }

        $success = Conversation::removeParticipant($conversationId, $targetUserId);

        $this->json(['success' => $success]);
    }

    /**
     * API: Leave conversation (current user).
     */
    public function leave(array $params): void
    {
        $this->requireCsrf();
        $conversationId = (int) $params['id'];
        $userId = auth_id();

        $conversation = Conversation::findWithParticipants($conversationId, $userId);
        if (!$conversation) {
            $this->json(['success' => false, 'error' => 'Conversation not found'], 404);
            return;
        }

        if ($conversation['type'] !== 'group') {
            $this->json(['success' => false, 'error' => 'You can only leave a group'], 400);
        }

        $currentRole = $conversation['current_user_participant']['role'] ?? 'member';

        // Owner must transfer ownership or delete group
        if ($currentRole === 'owner') {
            $others = array_filter($conversation['participants'], fn($p) => (int) $p['user_id'] !== $userId);
            if ($others) {
                // Hand over to an admin, or to any member if there is none
                usort($others, fn($a, $b) => ($b['role'] === 'admin') <=> ($a['role'] === 'admin'));
                $newOwner = $others[0];
                Conversation::updateParticipantRole($conversationId, $newOwner['user_id'], 'owner');
            } else {
                // Nobody is left
                Database::update('conversations', ['status' => 'deleted'], 'id = ?', [$conversationId]);
                $this->json(['success' => true, 'deleted' => true]);
                return;
            }
        }

        $success = Conversation::removeParticipant($conversationId, $userId);
        $this->json(['success' => $success]);
    }

    /**
     * API: Mark messages as read.
     */
    public function markRead(array $params): void
    {
        $this->requireCsrf();
        $conversationId = (int) $params['id'];
        $userId = auth_id();
        $upToMessageId = (int) ($_POST['up_to_message_id'] ?? 0);

        $conversation = Conversation::findWithParticipants($conversationId, $userId);
        if (!$conversation) {
            $this->json(['success' => false, 'error' => 'Conversation not found'], 404);
            return;
        }

        $count = Message::markAsReadBulk($conversationId, $userId, $upToMessageId);
        Conversation::updateLastRead($conversationId, $userId);

        $this->json(['success' => true, 'marked' => $count]);
    }

    /**
     * API: Edit a message.
     */
    public function edit(array $params): void
    {
        $this->requireCsrf();
        $messageId = (int) $params['id'];
        $userId = auth_id();
        $content = trim((string) ($_POST['content'] ?? ''));

        if ($content === '') {
            $this->json(['success' => false, 'error' => 'Content cannot be empty'], 400);
            return;
        }

        $success = Message::edit($messageId, $userId, $content);

        $this->json(['success' => $success]);
    }

    /**
     * API: Delete a message.
     */
    public function delete(array $params): void
    {
        $this->requireCsrf();
        $messageId = (int) $params['id'];
        $userId = auth_id();

        $success = Message::deleteOwn($messageId, $userId);

        $this->json(['success' => $success]);
    }

    /**
     * API: Add reaction to message.
     */
    public function react(array $params): void
    {
        $this->requireCsrf();
        $messageId = (int) $params['id'];
        $userId = auth_id();
        $reaction = (string) ($_POST['reaction'] ?? '');

        if ($reaction === '' || mb_strlen($reaction) > 10) {
            $this->json(['success' => false, 'error' => 'Reaction required'], 400);
            return;
        }
        $message = Message::find($messageId);
        $this->requireMember((int) ($message['conversation_id'] ?? 0));

        $success = Message::addReaction($messageId, $userId, $reaction);

        if ($success) {
            $reactions = Message::getReactions($messageId);
            $this->json(['success' => true, 'reactions' => $reactions]);
        } else {
            $this->json(['success' => false, 'error' => 'Failed to add reaction'], 500);
        }
    }

    /**
     * API: Remove reaction from message.
     */
    public function unreact(array $params): void
    {
        $this->requireCsrf();
        $messageId = (int) $params['id'];
        $userId = auth_id();
        $reaction = (string) ($_POST['reaction'] ?? '');

        $success = Message::removeReaction($messageId, $userId, $reaction);

        if ($success) {
            $reactions = Message::getReactions($messageId);
            $this->json(['success' => true, 'reactions' => $reactions]);
        } else {
            $this->json(['success' => false, 'error' => 'Failed to remove reaction'], 500);
        }
    }

    /**
     * API: Set typing indicator.
     */
    public function typing(array $params): void
    {
        $this->requireCsrf();
        $conversationId = (int) $params['id'];
        $userId = auth_id();
        $this->requireMember($conversationId);

        Message::setTyping($conversationId, $userId);
        $this->json(['success' => true]);
    }

    /**
     * API: Clear typing indicator.
     */
    public function stopTyping(array $params): void
    {
        $this->requireCsrf();
        $conversationId = (int) $params['id'];
        $userId = auth_id();

        Message::clearTyping($conversationId, $userId);
        $this->json(['success' => true]);
    }

    /**
     * API: Get typing users.
     */
    public function typingUsers(array $params): void
    {
        $conversationId = (int) $params['id'];
        $userId = auth_id();

        $this->requireMember($conversationId);
        $users = Message::getTypingUsers($conversationId, $userId);
        $this->json(['success' => true, 'users' => $users]);
    }

    /**
     * API: Search messages.
     */
    public function search(): void
    {
        $userId = auth_id();
        $conversationId = (int) ($_GET['conversation_id'] ?? 0);
        $query = trim((string) ($_GET['q'] ?? ''));

        if ($query === '' || $conversationId <= 0) {
            $this->json(['success' => true, 'results' => []]);
            return;
        }

        $conversation = Conversation::findWithParticipants($conversationId, $userId);
        if (!$conversation) {
            $this->json(['success' => false, 'error' => 'Conversation not found'], 404);
            return;
        }

        $results = Message::search($conversationId, $userId, $query);
        $formatted = array_map(fn($m) => Message::formatForApi($m, $userId), $results);

        $this->json(['success' => true, 'results' => $formatted]);
    }

    /**
     * API: Search users for new chat.
     */
    public function searchUsers(): void
    {
        $userId = auth_id();
        $query = trim((string) ($_GET['q'] ?? ''));

        if ($query === '') {
            $this->json(['success' => true, 'users' => []]);
            return;
        }

        $users = Conversation::getAvailableUsers($userId, $query, 20);
        $this->json(['success' => true, 'users' => $users]);
    }

    /**
     * API: Update conversation settings (pin, mute, title).
     */
    public function updateSettings(array $params): void
    {
        $this->requireCsrf();
        $conversationId = (int) $params['id'];
        $userId = auth_id();

        $conversation = Conversation::findWithParticipants($conversationId, $userId);
        if (!$conversation) {
            $this->json(['success' => false, 'error' => 'Conversation not found'], 404);
            return;
        }

        $currentRole = $conversation['current_user_participant']['role'] ?? 'member';

        // Pin/Unpin (any participant)
        if (isset($_POST['is_pinned'])) {
            Database::update('conversation_participants', ['is_pinned' => (int) $_POST['is_pinned']], 'conversation_id = ? AND user_id = ?', [$conversationId, $userId]);
        }

        // Mute/Unmute (any participant)
        if (isset($_POST['is_muted'])) {
            Database::update('conversation_participants', ['is_muted' => (int) $_POST['is_muted'], 'muted_until' => null], 'conversation_id = ? AND user_id = ?', [$conversationId, $userId]);
        }

        // Update title (owner/admin only)
        if (isset($_POST['title']) && in_array($currentRole, ['owner', 'admin'])) {
            $title = trim((string) $_POST['title']);
            if ($title !== '') {
                Database::update('conversations', ['title' => $title], 'id = ?', [$conversationId]);
            }
        }

        $this->json(['success' => true]);
    }

    /**
     * Notify participants of new message (creates in-app notifications).
     */
    private function notifyParticipants(int $conversationId, int $senderId, string $content): void
    {
        $participants = Database::fetchAll(
            'SELECT cp.user_id
             FROM conversation_participants cp
             WHERE cp.conversation_id = ?
             AND cp.user_id != ?
             AND cp.left_at IS NULL',
            [$conversationId, $senderId]
        );

        $sender = Database::fetch('SELECT name FROM users WHERE id = ?', [$senderId]);
        $senderName = $sender['name'] ?? 'Someone';

        foreach ($participants as $p) {
            // Skip if muted
            $part = Database::fetch('SELECT is_muted, muted_until FROM conversation_participants WHERE conversation_id = ? AND user_id = ?', [$conversationId, $p['user_id']]);
            if ($part && $part['is_muted'] && (!$part['muted_until'] || strtotime($part['muted_until']) > time())) {
                continue;
            }

            $this->notify(
                (int) $p['user_id'],
                'message',
                'New Message',
                $senderName . ': ' . mb_substr($content, 0, 100),
                '/chat?conversation=' . $conversationId
            );
        }
    }

    private function requireMember(int $conversationId): void
    {
        if (!Conversation::findWithParticipants($conversationId, auth_id())) {
            $this->json(['success' => false, 'error' => 'Conversation not found'], 404);
        }
    }

    /**
     * Check if user is online (last activity within 5 minutes).
     */
    private function isUserOnline(int $userId): bool
    {
        $lastActivity = Database::scalar(
            'SELECT MAX(created_at) FROM audit_logs WHERE user_id = ?',
            [$userId]
        );

        if (!$lastActivity) {
            return false;
        }

        return strtotime($lastActivity) > (time() - 300); // 5 minutes
    }
}