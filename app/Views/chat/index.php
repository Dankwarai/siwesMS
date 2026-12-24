<?php
use App\Models\Setting;
$appName = Setting::get('app.name', 'S&I IT Partners');
?>
<div class="h-full flex flex-col">
    <!-- Header -->
    <div class="flex items-center justify-between px-4 py-3 border-b border-slate-200 bg-white sticky top-0 z-10">
        <div class="flex items-center gap-3">
            <h1 class="text-xl font-bold text-navy">Messages</h1>
            <span id="unread-badge" class="hidden inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold text-white bg-brand rounded-full">0</span>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" id="new-chat-btn" class="btn btn-primary">
                <i class="fa-solid fa-plus mr-2"></i> New Chat
            </button>
        </div>
    </div>

    <div class="flex-1 flex overflow-hidden">
        <!-- Sidebar: Conversation List -->
        <div id="chat-sidebar" class="w-80 lg:w-96 border-r border-slate-200 bg-white flex flex-col hidden lg:flex">
            <!-- Search -->
            <div class="p-3 border-b border-slate-200">
                <div class="relative">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
                    <input type="search" id="conversation-search" placeholder="Search conversations..."
                           class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2 pl-10 pr-4 text-sm outline-none transition focus:border-brand focus:ring-2 focus:ring-brand/20 focus:bg-white">
                </div>
            </div>

            <!-- Conversation List -->
            <div id="conversation-list" class="flex-1 overflow-y-auto divide-y divide-slate-100">
                <?php if (empty($conversations)): ?>
                    <div class="p-8 text-center text-slate-500">
                        <i class="fa-solid fa-comments text-4xl mb-3 text-slate-300"></i>
                        <p class="font-medium text-navy">No conversations yet</p>
                        <p class="text-sm mt-1">Start a new chat to begin messaging</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($conversations as $conv): ?>
                        <?php
                        $participants = $conv['participants'] ?? [];
                        $otherParticipants = array_filter($participants, fn($p) => (int) $p['user_id'] !== auth_id());
                        $displayName = $conv['type'] === 'group' ? ($conv['title'] ?? 'Group Chat') : ($otherParticipants ? array_values($otherParticipants)[0]['name'] ?? 'Unknown' : 'Unknown');
                        $displayAvatar = $conv['type'] === 'group' ? null : ($otherParticipants ? (array_values($otherParticipants)[0]['avatar'] ?? null) : null);
                        $lastMessageTime = $conv['last_message_at'] ? date('M d, H:i', strtotime($conv['last_message_at'])) : '';
                        $unreadCount = (int) ($conv['unread_count'] ?? 0);
                        $isMuted = (bool) $conv['is_muted'];
                        $isPinned = (bool) $conv['is_pinned'];
                        ?>
                        <button type="button"
                                class="conversation-item w-full px-3 py-3 text-left transition hover:bg-slate-50
                                       <?= $selectedConversation && $selectedConversation['id'] == $conv['id'] ? 'bg-brand/5 border-l-2 border-brand' : '' ?>"
                                data-conv-id="<?= $conv['id'] ?>">
                            <div class="flex items-start gap-3">
                                <div class="relative flex-shrink-0 w-11 h-11">
                                    <?php if ($displayAvatar): ?>
                                        <img src="<?= e(BASE_URL . '/' . $displayAvatar) ?>"
                                             alt="<?= e($displayName) ?>"
                                             class="w-full h-full rounded-full object-cover border border-slate-200">
                                    <?php else: ?>
                                        <div class="w-full h-full rounded-full bg-brand/10 flex items-center justify-center border border-brand/20">
                                            <i class="fa-solid fa-users text-brand text-xl"></i>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ($unreadCount > 0): ?>
                                        <span class="absolute -bottom-1 -right-1 bg-brand text-white text-xs font-bold w-5 h-5 rounded-full flex items-center justify-center"><?= $unreadCount > 9 ? '9+' : $unreadCount ?></span>
                                    <?php endif; ?>
                                    <?php if ($isMuted): ?>
                                        <span class="absolute bottom-1 left-1 text-slate-400" title="Muted"><i class="fa-solid fa-bell-slash text-xs"></i></span>
                                    <?php endif; ?>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center justify-between gap-2">
                                        <h4 class="font-medium text-navy truncate"><?= e($displayName) ?></h4>
                                        <?php if ($lastMessageTime): ?>
                                            <span class="text-xs text-slate-400 whitespace-nowrap"><?= $lastMessageTime ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="flex items-center justify-between gap-2 mt-1">
                                        <p class="text-sm text-slate-500 truncate flex-1">
                                            <?php if ($conv['last_message_sender_name'] && $conv['type'] === 'group'): ?>
                                                <span class="font-medium"><?= e($conv['last_message_sender_name']) ?>:</span>
                                            <?php endif; ?>
                                            <?= e($conv['last_message_preview'] ?? 'No messages yet') ?>
                                        </p>
                                        <?php if ($isPinned): ?>
                                            <i class="fa-solid fa-thumbtack text-xs text-brand" title="Pinned"></i>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </button>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Mobile sidebar toggle -->
        <button type="button" id="sidebar-toggle" class="lg:hidden fixed bottom-6 right-4 z-50 btn btn-primary shadow-lg rounded-full w-12 h-12">
            <i class="fa-solid fa-comments"></i>
        </button>
        <div id="sidebar-overlay" class="lg:hidden fixed inset-0 bg-navy/50 z-40 hidden"></div>

        <!-- Main Chat Area -->
        <div id="chat-main" class="flex-1 flex flex-col bg-slate-50">
            <!-- Empty State -->
            <div id="empty-state" class="flex-1 flex items-center justify-center px-6 <?= $selectedConversation ? 'hidden' : '' ?>">
                <div class="text-center">
                    <div class="w-24 h-24 mx-auto mb-6 rounded-full bg-brand/10 flex items-center justify-center">
                        <i class="fa-solid fa-comments text-brand text-3xl"></i>
                    </div>
                    <h2 class="text-2xl font-bold text-navy mb-2">Welcome to Messages</h2>
                    <p class="text-slate-500 mb-6 max-w-md mx-auto">Select a conversation or start a new one to begin chatting</p>
                    <button type="button" id="empty-new-chat-btn" class="btn btn-primary">
                        <i class="fa-solid fa-plus mr-2"></i> Start New Chat
                    </button>
                </div>
            </div>

            <!-- Conversation View -->
            <div id="conversation-view" class="flex-1 flex flex-col <?= $selectedConversation ? '' : 'hidden' ?>">
                <!-- Conversation Header -->
                <div id="conv-header" class="flex items-center gap-3 px-4 py-3 border-b border-slate-200 bg-white sticky top-0 z-10">
                    <div id="conv-avatar" class="w-10 h-10 rounded-full flex items-center justify-center bg-brand/10 border border-brand/20">
                        <i class="fa-solid fa-users text-brand"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <h3 id="conv-title" class="font-semibold text-navy truncate">Conversation</h3>
                        <p id="conv-subtitle" class="text-xs text-slate-500 truncate">Loading...</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" id="conv-info-btn" class="p-2 rounded-lg text-slate-400 hover:bg-slate-100 hover:text-navy" title="Conversation Info">
                            <i class="fa-solid fa-circle-info"></i>
                        </button>
                    </div>
                </div>

                <!-- Messages -->
                <div id="messages-container" class="flex-1 overflow-y-auto p-4 space-y-4" style="background: linear-gradient(180deg, #f8fafc 0%, #f1f5f9 100%);">
                    <div id="messages-list" class="max-w-3xl mx-auto space-y-3">
                        <!-- Messages will be rendered here -->
                    </div>
                    <!-- Typing Indicator -->
                    <div id="typing-indicator" class="hidden px-4 py-2 text-sm text-slate-500 italic">
                        <span id="typing-text"></span>
                    </div>
                </div>

                <!-- Message Input -->
                <div class="border-t border-slate-200 bg-white p-3">
                    <form id="message-form" class="flex items-end gap-2" enctype="multipart/form-data">
                        <div class="flex-1 relative">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="reply_to_id" id="reply_to_id" value="">
                            <div id="reply-preview" class="hidden mb-2 p-2 bg-slate-50 rounded-xl border border-slate-200 text-sm">
                                <div class="flex items-center justify-between">
                                    <span class="text-slate-600">Replying to <span id="reply-preview-name" class="font-medium text-brand"></span></span>
                                    <button type="button" id="cancel-reply" class="text-slate-400 hover:text-navy"><i class="fa-solid fa-xmark"></i></button>
                                </div>
                                <p id="reply-preview-content" class="truncate"></p>
                            </div>
                            <div class="flex items-center gap-1">
                                <button type="button" id="attach-btn" class="p-2 rounded-lg text-slate-400 hover:bg-slate-100 hover:text-navy" title="Attach File">
                                    <i class="fa-solid fa-paperclip"></i>
                                </button>
                                <input type="file" id="file-input" class="hidden" accept="image/*,.pdf,.doc,.docx,.txt">
                                <textarea id="message-input" name="content" rows="1"
                                          placeholder="Type a message..."
                                          class="flex-1 px-4 py-2.5 text-sm border border-slate-200 rounded-2xl outline-none resize-none transition focus:border-brand focus:ring-2 focus:ring-brand/20"
                                          style="max-height: 150px;"></textarea>
                                <button type="button" id="emoji-btn" class="p-2 rounded-lg text-slate-400 hover:bg-slate-100 hover:text-navy" title="Emoji">
                                    <i class="fa-solid fa-face-smile"></i>
                                </button>
                            </div>
                        </div>
                        <button type="submit" id="send-btn" class="p-3 rounded-xl bg-brand text-white hover:bg-brand-600 transition disabled:opacity-50 disabled:cursor-not-allowed" title="Send">
                            <i class="fa-solid fa-paper-plane"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- New Chat Modal -->
<div id="new-chat-modal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-labelledby="newChatModalTitle" role="dialog" aria-modal="true">
    <div class="flex min-h-full items-center justify-center p-4">
        <div class="fixed inset-0 bg-navy/50 backdrop-blur-sm" onclick="closeNewChatModal()"></div>
        <div class="relative bg-white rounded-2xl shadow-xl max-w-md w-full max-h-[80vh] flex flex-col">
            <div class="flex items-center justify-between p-4 border-b border-slate-100 sticky top-0 bg-white z-10 rounded-t-2xl">
                <h2 id="newChatModalTitle" class="text-lg font-bold text-navy">New Chat</h2>
                <button type="button" onclick="closeNewChatModal()" class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-navy" aria-label="Close">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <div class="p-4 border-b border-slate-100">
                <div class="relative">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
                    <input type="search" id="new-chat-search" placeholder="Search users..."
                           class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2 pl-10 pr-4 text-sm outline-none transition focus:border-brand focus:ring-2 focus:ring-brand/20 focus:bg-white">
                </div>
            </div>
            <div id="user-search-results" class="flex-1 overflow-y-auto divide-y divide-slate-100 p-4">
                <p class="text-slate-500 text-sm text-center py-8">Type to search for users...</p>
            </div>
            <div class="p-4 border-t border-slate-100">
                <button type="button" onclick="openCreateGroupModal()" class="btn btn-secondary w-full">
                    <i class="fa-solid fa-users mr-2"></i> Create Group Chat
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Create Group Modal -->
<div id="create-group-modal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-labelledby="createGroupModalTitle" role="dialog" aria-modal="true">
    <div class="flex min-h-full items-center justify-center p-4">
        <div class="fixed inset-0 bg-navy/50 backdrop-blur-sm" onclick="closeCreateGroupModal()"></div>
        <div class="relative bg-white rounded-2xl shadow-xl max-w-md w-full">
            <form id="create-group-form" class="p-6">
                <div class="flex items-center justify-between mb-4 border-b border-slate-100 pb-4">
                    <h2 id="createGroupModalTitle" class="text-lg font-bold text-navy">Create Group Chat</h2>
                    <button type="button" onclick="closeCreateGroupModal()" class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-navy" aria-label="Close">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <div class="mb-4">
                    <label for="group_title" class="mb-1.5 block text-sm font-semibold text-navy">Group Name <span class="text-red-500">*</span></label>
                    <input type="text" id="group_title" name="title" required maxlength="100"
                           placeholder="Enter group name"
                           class="w-full rounded-xl border border-slate-200 bg-white py-3 px-4 text-sm outline-none transition focus:border-brand focus:ring-4 focus:ring-brand/15">
                </div>
                <div class="mb-4">
                    <label class="mb-1.5 block text-sm font-semibold text-navy">Add Participants <span class="text-red-500">*</span></label>
                    <div class="relative">
                        <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
                        <input type="search" id="group-user-search" placeholder="Search users to add..."
                               class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2 pl-10 pr-4 text-sm outline-none transition focus:border-brand focus:ring-2 focus:ring-brand/20 focus:bg-white">
                    </div>
                    <div id="group-user-results" class="mt-2 max-h-48 overflow-y-auto"></div>
                    <div id="selected-users" class="flex flex-wrap gap-2 mt-2 min-h-[40px]"></div>
                    <input type="hidden" name="user_ids[]" id="group_user_ids">
                </div>
                <div class="flex justify-end gap-3 pt-4 border-t border-slate-100">
                    <button type="button" onclick="closeCreateGroupModal()" class="btn btn-secondary">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-users mr-2"></i> Create Group
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Conversation Info Modal -->
<div id="conv-info-modal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-labelledby="convInfoModalTitle" role="dialog" aria-modal="true">
    <div class="flex min-h-full items-center justify-center p-4">
        <div class="fixed inset-0 bg-navy/50 backdrop-blur-sm" onclick="closeConvInfoModal()"></div>
        <div class="relative bg-white rounded-2xl shadow-xl max-w-md w-full max-h-[80vh] flex flex-col">
            <div class="flex items-center justify-between p-4 border-b border-slate-100 sticky top-0 bg-white z-10 rounded-t-2xl">
                <h2 id="convInfoModalTitle" class="text-lg font-bold text-navy">Conversation Info</h2>
                <button type="button" onclick="closeConvInfoModal()" class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-navy" aria-label="Close">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <div class="p-4 overflow-y-auto">
                <div id="conv-info-content" class="space-y-4">
                    <!-- Content loaded dynamically -->
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Emoji Picker -->
<div id="emoji-picker" class="hidden fixed bottom-20 right-4 z-50 bg-white rounded-xl shadow-xl border border-slate-200 p-2 w-64">
    <div id="emoji-grid" class="grid grid-cols-8 gap-1 max-h-60 overflow-y-auto"></div>
</div>

<!-- Context Menu for Messages -->
<div id="message-context-menu" class="hidden fixed z-50 bg-white rounded-xl shadow-xl border border-slate-200 py-1 min-w-[180px]">
    <button type="button" class="w-full px-4 py-2 text-left text-sm text-navy hover:bg-slate-50" data-action="reply"><i class="fa-solid fa-reply mr-2"></i> Reply</button>
    <button type="button" class="w-full px-4 py-2 text-left text-sm text-navy hover:bg-slate-50" data-action="react"><i class="fa-solid fa-face-smile mr-2"></i> React</button>
    <button type="button" class="w-full px-4 py-2 text-left text-sm text-navy hover:bg-slate-50" data-action="edit"><i class="fa-solid fa-pen mr-2"></i> Edit</button>
    <button type="button" class="w-full px-4 py-2 text-left text-sm text-red-600 hover:bg-red-50" data-action="delete"><i class="fa-solid fa-trash mr-2"></i> Delete</button>
</div>

<script>
    // Initialize chat system
    document.addEventListener('DOMContentLoaded', function() {
        ChatApp.init();
    });
</script>