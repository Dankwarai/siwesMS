/**
 * SIWES Chat Application
 * Professional in-app messaging system
 */
const ChatApp = (function() {
    'use strict';

    const BASE_URL = window.SIWESMS ? window.SIWESMS.baseUrl : '';
    const csrfToken = () => window.SIWESMS ? window.SIWESMS.csrfToken : '';

    // Send a form-encoded POST and return the JSON reply
    async function post(path, fields = {}) {
        const response = await fetch(`${BASE_URL}/chat/${path}`, {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: new URLSearchParams({ ...fields, csrf_token: csrfToken() })
        });
        return response.json();
    }

    // State
    let currentUserId = 0;
    let currentConversationId = 0;
    let messages = [];
    let pollingInterval = null;
    let typingTimeout = null;
    let isTyping = false;
    let lastMessageId = 0;
    let unreadCounts = {};

    // DOM Elements
    const els = {};

    // Emoji data
    const emojis = [
        '😀','😃','😄','😁','😆','😅','😂','🤣','😊','😇','🙂','🙃','😉','😌','😍','🥰','😘','😗','😙','😚','😋','😛','😝','😜','🤪','🤨','🧐','🤓','😎','🤩','🥳','😏','😒','😞','😔','😟','😕','🙁','☹️','😣','😖','😫','😩','🥺','😢','😭','😤','😠','😡','🤬','🤯','😳','🥵','🥶','😱','😨','😰','😥','😓','🤗','🤔','🤭','🤫','🤥','😶','😐','😑','😬','🙄','😯','😦','😧','😮','😲','😴','🤤','😪','😵','🤐','🥴','🤢','🤮','🤧','😷','🤒','🤕','🤑','🤠','😈','👿','👹','👺','💀','☠️','👻','👽','👾','🤖','💩','😺','😸','😹','😻','😼','😽','🙀','😿','😾','👋','🤚','🖐️','✋','🖖','👌','🤏','✌️','🤞','🤟','🤘','🤙','👈','👉','👆','🖕','👇','☝️','👍','👎','✊','👊','🤛','🤜','👏','🙌','👐','🤲','🙏','✍️','💅','🤳','💪','🦾','🦿','🦵','🦶','👂','🦻','👃','🧠','🦷','🦴','👀','👁️','👅','👄','💋','🩸','🫀','🫁','💪','🦾','🦿','🦵','🦶','👂','🦻','👃','🧠','🦷','🦴','👀','👁️','👅','👄','💋','🩸','🫀','🫁','❤️','🧡','💛','💚','💙','💜','🤎','🖤','🤍','💔','❣️','💕','💞','💓','💗','💖','💘','💝','💟','☮️','✝️','☪️','🕉️','☸️','✡️','🔯','🕎','☯️','☦️','🛐','⛎','♈','♉','♊','♋','♌','♍','♎','♏','♐','♑','♒','♓','🔆','🔅','💯','💢','♨️','🚀','💫','✨','🌟','💥','💨','💦','💨','🕳️','💣','💬','👁️‍🗨️','🗯️','💭','💤','💤','💤'
    ];

    const reactions = ['👍','👎','❤️','😂','😮','😢','😡','🎉','👏','🔥','💯','🤔','🙏','👀','💪','🤝','✅','❌','❓','❗'];

    // Initialize
    function init() {
        cacheElements();
        bindEvents();
        loadInitialData();
        startPolling();
    }

    function cacheElements() {
        // Sidebar
        els.sidebar = document.getElementById('chat-sidebar');
        els.sidebarToggle = document.getElementById('sidebar-toggle');
        els.sidebarOverlay = document.getElementById('sidebar-overlay');
        els.conversationList = document.getElementById('conversation-list');
        els.conversationSearch = document.getElementById('conversation-search');
        els.newChatBtn = document.getElementById('new-chat-btn');
        els.emptyNewChatBtn = document.getElementById('empty-new-chat-btn');

        // Main
        els.emptyState = document.getElementById('empty-state');
        els.conversationView = document.getElementById('conversation-view');
        els.convHeader = document.getElementById('conv-header');
        els.convAvatar = document.getElementById('conv-avatar');
        els.convTitle = document.getElementById('conv-title');
        els.convSubtitle = document.getElementById('conv-subtitle');
        els.convInfoBtn = document.getElementById('conv-info-btn');
        els.convMenuBtn = document.getElementById('conv-menu-btn');
        els.messagesContainer = document.getElementById('messages-container');
        els.messagesList = document.getElementById('messages-list');
        els.typingIndicator = document.getElementById('typing-indicator');
        els.typingText = document.getElementById('typing-text');

        // Input
        els.messageForm = document.getElementById('message-form');
        els.messageInput = document.getElementById('message-input');
        els.sendBtn = document.getElementById('send-btn');
        els.attachBtn = document.getElementById('attach-btn');
        els.fileInput = document.getElementById('file-input');
        els.emojiBtn = document.getElementById('emoji-btn');
        els.replyPreview = document.getElementById('reply-preview');
        els.replyPreviewName = document.getElementById('reply-preview-name');
        els.replyPreviewContent = document.getElementById('reply-preview-content');
        els.cancelReply = document.getElementById('cancel-reply');
        els.replyToId = document.getElementById('reply_to_id');

        // Modals
        els.newChatModal = document.getElementById('new-chat-modal');
        els.newChatSearch = document.getElementById('new-chat-search');
        els.userSearchResults = document.getElementById('user-search-results');

        els.createGroupModal = document.getElementById('create-group-modal');
        els.createGroupForm = document.getElementById('create-group-form');
        els.groupTitle = document.getElementById('group_title');
        els.groupUserSearch = document.getElementById('group-user-search');
        els.groupUserResults = document.getElementById('group-user-results');
        els.selectedUsers = document.getElementById('selected-users');
        els.groupUserIds = document.getElementById('group_user_ids');

        els.convInfoModal = document.getElementById('conv-info-modal');
        els.convInfoContent = document.getElementById('conv-info-content');

        // Emoji
        els.emojiPicker = document.getElementById('emoji-picker');
        els.emojiGrid = document.getElementById('emoji-grid');

        // Context menu
        els.messageContextMenu = document.getElementById('message-context-menu');

        // Unread badge
        els.unreadBadge = document.getElementById('unread-badge');
    }

    function bindEvents() {
        // Sidebar toggle (mobile)
        els.sidebarToggle?.addEventListener('click', toggleSidebar);
        els.sidebarOverlay?.addEventListener('click', closeSidebar);

        // Conversation search
        els.conversationSearch?.addEventListener('input', debounce(filterConversations, 300));

        // New chat buttons
        els.newChatBtn?.addEventListener('click', openNewChatModal);
        els.emptyNewChatBtn?.addEventListener('click', openNewChatModal);

        // User search in new chat modal
        els.newChatSearch?.addEventListener('input', debounce(searchUsersForChat, 300));

        // Create group
        els.createGroupForm?.addEventListener('submit', createGroup);
        els.groupUserSearch?.addEventListener('input', debounce(searchUsersForGroup, 300));

        // Conversation selection
        els.conversationList?.addEventListener('click', (e) => {
            const item = e.target.closest('.conversation-item');
            if (item) {
                selectConversation(item.dataset.convId);
            }
        });

        // Message form
        els.messageForm?.addEventListener('submit', sendMessage);
        els.messageInput?.addEventListener('input', handleInputChange);
        els.messageInput?.addEventListener('keydown', handleInputKeydown);
        els.sendBtn?.addEventListener('click', (e) => {
            e.preventDefault();
            sendMessage(e);
        });

        // Attach file
        els.attachBtn?.addEventListener('click', () => els.fileInput?.click());
        els.fileInput?.addEventListener('change', handleFileSelect);

        // Emoji picker
        els.emojiBtn?.addEventListener('click', () => toggleEmojiPicker());
        document.addEventListener('click', (e) => {
            if (!e.target.closest('#emoji-picker, #emoji-btn, #message-context-menu')) {
                hideEmojiPicker();
            }
        });

        // Reply
        els.cancelReply?.addEventListener('click', cancelReply);

        // Conversation header buttons
        els.convInfoBtn?.addEventListener('click', openConvInfoModal);

        // Modals close on escape
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                closeAllModals();
                hideEmojiPicker();
                hideContextMenu();
            }
        });

        // Context menu
        document.addEventListener('click', (e) => {
            if (!e.target.closest('#message-context-menu')) {
                hideContextMenu();
            }
        });
        els.messageContextMenu?.addEventListener('click', (e) => {
            const btn = e.target.closest('button[data-action]');
            if (btn) {
                handleContextAction(btn.dataset.action);
            }
        });

        // Auto-resize textarea
        els.messageInput?.addEventListener('input', autoResizeTextarea);
    }

    function loadInitialData() {
        // Get current user ID from page
        const userIdEl = document.querySelector('[data-user-id]');
        if (userIdEl) {
            currentUserId = parseInt(userIdEl.dataset.userId);
        }

        // Check URL for conversation
        const urlParams = new URLSearchParams(window.location.search);
        const convId = urlParams.get('conversation');
        if (convId) {
            selectConversation(parseInt(convId));
        }

        // Render emoji grid
        renderEmojiGrid();

        // Load unread counts
        updateUnreadBadge();
    }

    function startPolling() {
        // Poll for new messages every 3 seconds
        pollingInterval = setInterval(() => {
            if (currentConversationId > 0) {
                pollMessages();
            }
            pollConversations();
            pollTyping();
        }, 3000);
    }

    function stopPolling() {
        if (pollingInterval) {
            clearInterval(pollingInterval);
            pollingInterval = null;
        }
    }

    // ==================== CONVERSATION MANAGEMENT ====================

    async function selectConversation(convId) {
        currentConversationId = parseInt(convId);
        lastMessageId = 0;
        messages = [];

        // Update URL
        const url = new URL(window.location);
        url.searchParams.set('conversation', convId);
        window.history.pushState({}, '', url);

        // Update UI
        document.querySelectorAll('.conversation-item').forEach(el => {
            ['bg-brand/5', 'border-l-2', 'border-brand'].forEach(c => el.classList.toggle(c, el.dataset.convId == convId));
        });

        // Show conversation view
        els.emptyState?.classList.add('hidden');
        els.conversationView?.classList.remove('hidden');

        // Load conversation data
        await loadConversation(convId);

        // Mark as read
        markAsRead(convId);

        // Close mobile sidebar
        closeSidebar();
    }

    async function loadConversation(convId) {
        try {
            const response = await fetch(`${BASE_URL}/chat/messages/${convId}`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await response.json();

            if (data.success) {
                // Update header
                els.convTitle.textContent = data.conversation.title || 'Conversation';
                updateConvHeader(data.conversation);

                // Render messages
                messages = data.messages;
                lastMessageId = messages.length > 0 ? Math.max(...messages.map(m => m.id)) : 0;
                renderMessages(messages);

                // Scroll to bottom
                scrollToBottom();
            }
        } catch (e) {
            console.error('Failed to load conversation:', e);
        }
    }

    async function pollMessages() {
        if (currentConversationId <= 0) return;

        try {
            const response = await fetch(`${BASE_URL}/chat/messages/${currentConversationId}?after=${lastMessageId}`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await response.json();

            if (data.success && data.messages.length > 0) {
                const newMessages = data.messages.filter(m => m.id > lastMessageId);
                if (newMessages.length > 0) {
                    messages = [...messages, ...newMessages];
                    lastMessageId = Math.max(lastMessageId, ...newMessages.map(m => m.id));
                    appendMessages(newMessages);
                    scrollToBottom();

                    // Mark as read automatically
                    if (newMessages.some(m => !m.is_own)) {
                        markAsRead(currentConversationId, lastMessageId);
                    }
                }
            }
        } catch (e) {
            console.error('Poll messages failed:', e);
        }
    }

    async function pollConversations() {
        try {
            const response = await fetch(`${BASE_URL}/chat/list`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await response.json();

            if (data.conversations) {
                updateConversationList(data.conversations);
                updateUnreadCounts(data.conversations);
            }
        } catch (e) {
            console.error('Poll conversations failed:', e);
        }
    }

    async function pollTyping() {
        if (currentConversationId <= 0) return;

        try {
            const response = await fetch(`${BASE_URL}/chat/typing/${currentConversationId}`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await response.json();

            if (data.success && data.users.length > 0) {
                showTypingIndicator(data.users);
            } else {
                hideTypingIndicator();
            }
        } catch (e) {
            // Ignore
        }
    }

    function updateConversationList(conversations) {
        // Update existing items or add new ones
        conversations.forEach(conv => {
            let item = document.querySelector(`.conversation-item[data-conv-id="${conv.id}"]`);
            if (!item && els.conversationList) item = addConversationItem(conv);
            if (item) {
                // Update unread count
                const badge = item.querySelector('.absolute.-bottom-1');
                if (conv.unread_count > 0) {
                    if (badge) {
                        badge.textContent = conv.unread_count > 9 ? '9+' : conv.unread_count;
                    } else {
                        const avatar = item.querySelector('.relative.flex-shrink-0');
                        if (avatar) {
                            const newBadge = document.createElement('span');
                            newBadge.className = 'absolute -bottom-1 -right-1 bg-brand text-white text-xs font-bold w-5 h-5 rounded-full flex items-center justify-center';
                            newBadge.textContent = conv.unread_count > 9 ? '9+' : conv.unread_count;
                            avatar.appendChild(newBadge);
                        }
                    }
                } else if (badge) {
                    badge.remove();
                }

                // Update last message preview
                const preview = item.querySelector('p.truncate');
                if (preview && conv.last_message_preview) {
                    preview.textContent = conv.last_message_preview;
                }

                // Update time
                const timeEl = item.querySelector('.text-xs.text-slate-400');
                if (timeEl && conv.last_message_at) {
                    timeEl.textContent = formatTime(conv.last_message_at);
                }
            }
        });
    }

    // Someone else started this conversation after the page loaded
    function addConversationItem(conv) {
        const other = (conv.participants || []).find(p => p.id !== currentUserId);
        const name = conv.type === 'group' ? (conv.title || 'Group Chat') : (other ? other.name : 'Unknown');
        const item = document.createElement('button');
        item.type = 'button';
        item.className = 'conversation-item w-full px-3 py-3 text-left transition hover:bg-slate-50';
        item.dataset.convId = conv.id;
        item.innerHTML = `
            <div class="flex items-start gap-3">
                <div class="relative flex-shrink-0 w-11 h-11">
                    <div class="w-full h-full rounded-full bg-brand/10 flex items-center justify-center border border-brand/20"><i class="fa-solid fa-users text-brand text-xl"></i></div>
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex items-center justify-between gap-2">
                        <h4 class="font-medium text-navy truncate">${escapeHtml(name)}</h4>
                        <span class="text-xs text-slate-400 whitespace-nowrap"></span>
                    </div>
                    <p class="text-sm text-slate-500 truncate mt-1">No messages yet</p>
                </div>
            </div>`;
        if (!els.conversationList.querySelector('.conversation-item')) els.conversationList.innerHTML = '';
        els.conversationList.prepend(item);
        return item;
    }

    function updateUnreadCounts(conversations) {
        let total = 0;
        conversations.forEach(c => {
            total += c.unread_count || 0;
        });
        unreadCounts = conversations.reduce((acc, c) => {
            acc[c.id] = c.unread_count || 0;
            return acc;
        }, {});
        updateUnreadBadge(total);
    }

    function updateUnreadBadge(total = 0) {
        if (els.unreadBadge) {
            if (total > 0) {
                els.unreadBadge.textContent = total > 99 ? '99+' : total;
                els.unreadBadge.classList.remove('hidden');
            } else {
                els.unreadBadge.classList.add('hidden');
            }
        }
    }

    // ==================== MESSAGE HANDLING ====================

    function renderMessages(messageList) {
        els.messagesList.innerHTML = '';
        messageList.forEach(msg => appendMessage(msg));
    }

    function appendMessages(messageList) {
        messageList.forEach(msg => appendMessage(msg));
    }

    function appendMessage(msg) {
        const isOwn = msg.is_own;
        const wrapper = document.createElement('div');
        wrapper.className = `message ${isOwn ? 'own' : ''} flex ${isOwn ? 'justify-end' : 'justify-start'}`;
        wrapper.dataset.messageId = msg.id;

        let avatarHtml = '';
        if (!isOwn) {
            avatarHtml = `
                <div class="w-8 h-8 rounded-full flex-shrink-0 flex items-center justify-center bg-brand/10 border border-brand/20">
                    ${msg.sender_avatar ?
                        `<img src="${BASE_URL}/${msg.sender_avatar}" alt="" class="w-full h-full rounded-full object-cover">` :
                        `<i class="fa-solid fa-user text-brand text-sm"></i>`
                    }
                </div>
            `;
        }

        let contentHtml = '';
        if (msg.type === 'text') {
            contentHtml = `<p class="whitespace-pre-wrap">${escapeHtml(msg.content)}</p>`;
        } else if (msg.type === 'image') {
            contentHtml = `
                <div class="relative">
                    <a href="${BASE_URL}/${msg.file_path}" target="_blank" rel="noopener">
                        <img src="${BASE_URL}/${msg.file_path}" alt="${escapeHtml(msg.file_name || 'Image')}" class="max-w-xs rounded-xl border border-slate-200 cursor-zoom-in">
                    </a>
                    ${msg.content ? `<p class="mt-1 text-sm">${escapeHtml(msg.content)}</p>` : ''}
                </div>
            `;
        } else if (msg.type === 'file') {
            const icon = getFileIcon(msg.mime_type);
            contentHtml = `
                <a href="${BASE_URL}/${msg.file_path}" target="_blank" rel="noopener" class="flex items-center gap-3 p-3 bg-slate-50 rounded-xl border border-slate-200 hover:bg-slate-100 transition max-w-xs">
                    <i class="${icon} text-2xl text-brand"></i>
                    <div class="flex-1 min-w-0">
                        <p class="font-medium text-navy truncate">${escapeHtml(msg.file_name || 'File')}</p>
                        <p class="text-xs text-slate-500">${formatFileSize(msg.file_size)}</p>
                    </div>
                    <i class="fa-solid fa-download text-slate-400"></i>
                </a>
            `;
        } else if (msg.type === 'system') {
            contentHtml = `<p class="text-xs text-slate-500 italic">${escapeHtml(msg.content)}</p>`;
        }

        let replyHtml = '';
        if (msg.reply_to) {
            const r = msg.reply_to;
            replyHtml = `
                <div class="reply-preview mb-2 p-2 bg-slate-100 rounded-lg border-l-2 border-brand text-sm">
                    <div class="flex items-center gap-1 mb-1">
                        <span class="text-xs text-brand font-medium">${escapeHtml(r.sender_name)}</span>
                        <span class="text-xs text-slate-500">${r.type === 'image' ? '📷' : r.type === 'file' ? '📎' : ''}</span>
                    </div>
                    <p class="truncate">${escapeHtml(r.content || '')}</p>
                </div>
            `;
        }

        let reactionsHtml = '';
        if (msg.reactions && msg.reactions.length > 0) {
            reactionsHtml = `
                <div class="reactions flex gap-1 mt-2">
                    ${msg.reactions.map(r => `
                        <button type="button" class="reaction-btn px-2 py-0.5 rounded-full text-xs border transition ${msg.user_reaction === r.reaction ? 'bg-brand/20 border-brand' : 'bg-white border-slate-200'}" data-reaction="${r.reaction}" data-message-id="${msg.id}">
                            ${r.reaction} <span class="ml-1">${r.count}</span>
                        </button>
                    `).join('')}
                </div>
            `;
        }

        let editedHtml = '';
        if (msg.is_edited) {
            editedHtml = `<span class="ml-2 text-xs text-slate-400">edited</span>`;
        }

        wrapper.innerHTML = `
            <div class="message-bubble flex ${isOwn ? 'flex-row-reverse' : ''} gap-2 max-w-[70%]">
                ${avatarHtml}
                <div class="${isOwn ? 'text-right' : ''}">
                    ${!isOwn ? `<p class="text-xs text-slate-500 mb-1 ml-1">${escapeHtml(msg.sender_name)}${editedHtml}</p>` : ''}
                    <div class="inline-block rounded-2xl px-4 py-2 ${isOwn ? 'bg-brand text-white rounded-br-md' : 'bg-white text-navy rounded-bl-md shadow-sm'}">
                        ${replyHtml}
                        ${contentHtml}
                        <div class="flex items-center justify-end gap-1 mt-1">
                            <span class="text-[10px] text-slate-400">${formatTime(msg.created_at)}</span>
                            ${isOwn ? `
                                <span class="text-[10px] text-white/80">
                                    ${(msg.read_receipts || []).some(r => r.user_id != currentUserId) ? '<i class="fa-solid fa-check-double" title="Read"></i>' : '<i class="fa-solid fa-check" title="Sent"></i>'}
                                </span>
                            ` : ''}
                        </div>
                        ${reactionsHtml}
                    </div>
                </div>
            </div>
        `;

        // Add context menu on right click
        wrapper.querySelector('.message-bubble')?.addEventListener('contextmenu', (e) => {
            e.preventDefault();
            els.messageContextMenu.querySelectorAll('[data-action=edit], [data-action=delete]').forEach(b => b.classList.toggle('hidden', !isOwn));
            els.messageContextMenu.querySelector('[data-action=edit]').classList.toggle('hidden', !isOwn || msg.type !== 'text');
            showContextMenu(e.clientX, e.clientY, msg.id);
        });

        // Reaction buttons
        wrapper.querySelectorAll('.reaction-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                toggleReaction(btn.dataset.messageId, btn.dataset.reaction);
            });
        });

        // Double click to reply
        wrapper.querySelector('.message-bubble')?.addEventListener('dblclick', () => {
            if (!isOwn) startReply(msg);
        });

        els.messagesList.appendChild(wrapper);
    }

    function scrollToBottom() {
        els.messagesContainer.scrollTop = els.messagesContainer.scrollHeight;
    }

    async function sendMessage(e) {
        e.preventDefault();

        const content = els.messageInput.value.trim();
        const file = els.fileInput?.files[0];
        const replyToId = parseInt(els.replyToId.value) || null;

        if (!content && !file) return;

        // Disable input
        els.messageInput.disabled = true;
        els.sendBtn.disabled = true;

        const formData = new FormData();
        formData.append('content', content);
        formData.append('type', file ? (file.type.startsWith('image/') ? 'image' : 'file') : 'text');
        if (replyToId) formData.append('reply_to_id', replyToId);
        if (file) formData.append('file', file);
        formData.append('csrf_token', csrfToken());

        try {
            const response = await fetch(`${BASE_URL}/chat/send/${currentConversationId}`, {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await response.json();

            if (data.success) {
                // Clear input
                els.messageInput.value = '';
                els.messageInput.style.height = 'auto';
                els.fileInput.value = '';
                els.messageInput.placeholder = 'Type a message...';
                cancelReply();
                stopTyping();
                pollMessages();
            } else {
                showToast(data.error || 'Failed to send message', 'error');
            }
        } catch (err) {
            showToast('An error occurred', 'error');
        } finally {
            els.messageInput.disabled = false;
            els.sendBtn.disabled = false;
            els.messageInput.focus();
        }
    }

    function handleInputChange() {
        autoResizeTextarea();
        const hasContent = els.messageInput.value.trim().length > 0;
        els.sendBtn.disabled = !hasContent && !els.fileInput?.files?.length;

        // Typing indicator
        if (hasContent && !isTyping) {
            startTyping();
        } else if (!hasContent && isTyping) {
            stopTyping();
        }

        // Reset typing timeout
        clearTimeout(typingTimeout);
        typingTimeout = setTimeout(() => {
            if (isTyping) stopTyping();
        }, 2000);
    }

    function handleInputKeydown(e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            sendMessage(e);
        }
    }

    function autoResizeTextarea() {
        els.messageInput.style.height = 'auto';
        els.messageInput.style.height = Math.min(els.messageInput.scrollHeight, 150) + 'px';
    }

    async function startTyping() {
        isTyping = true;
        try { await post(`typing/${currentConversationId}`); } catch (e) {}
    }

    async function stopTyping() {
        isTyping = false;
        try { await post(`stop-typing/${currentConversationId}`); } catch (e) {}
    }

    function showTypingIndicator(users) {
        if (users.length === 0) {
            hideTypingIndicator();
            return;
        }

        const names = users.map(u => u.name).join(', ');
        const text = users.length === 1 ? `${names} is typing...` : `${names} are typing...`;
        els.typingText.textContent = text;
        els.typingIndicator.classList.remove('hidden');
    }

    function hideTypingIndicator() {
        els.typingIndicator.classList.add('hidden');
    }

    // ==================== REPLY HANDLING ====================

    function startReply(message) {
        const replyMsg = messages.find(m => m.id === message.id);
        if (!replyMsg) return;

        els.replyToId.value = message.id;
        els.replyPreviewName.textContent = replyMsg.sender_name;
        els.replyPreviewContent.textContent = replyMsg.content?.substring(0, 100) || (replyMsg.type === 'image' ? '📷 Image' : replyMsg.type === 'file' ? '📎 File' : '');
        els.replyPreview.classList.remove('hidden');
        els.messageInput.focus();
    }

    function cancelReply() {
        els.replyToId.value = '';
        els.replyPreview.classList.add('hidden');
    }

    // ==================== REACTIONS ====================

    async function toggleReaction(messageId, reaction) {
        try {
            // Check if user already has this reaction
            const existing = messages.find(m => m.id == messageId);
            const hasReaction = existing?.user_reaction === reaction;

            const url = hasReaction ?
                `${BASE_URL}/chat/unreact/${messageId}` :
                `${BASE_URL}/chat/react/${messageId}`;

            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: `reaction=${encodeURIComponent(reaction)}&csrf_token=${csrfToken()}`
            });
            const data = await response.json();

            if (data.success) {
                // Update local message
                const msgIndex = messages.findIndex(m => m.id == messageId);
                if (msgIndex >= 0) {
                    messages[msgIndex].reactions = data.reactions;
                    messages[msgIndex].user_reaction = hasReaction ? null : reaction;
                    renderMessages(messages);
                    scrollToBottom(false);
                }
            }
        } catch (e) {
            console.error('Reaction failed:', e);
        }
    }

    // ==================== MODALS ====================

    function openNewChatModal() {
        els.newChatModal.classList.remove('hidden');
        els.newChatSearch.value = '';
        els.newChatSearch.focus();
        searchUsersForChat();
    }

    function closeNewChatModal() {
        els.newChatModal.classList.add('hidden');
    }

    function openCreateGroupModal() {
        closeNewChatModal();
        els.createGroupModal.classList.remove('hidden');
        els.groupTitle.value = '';
        els.groupUserSearch.value = '';
        els.selectedUsers.innerHTML = '';
        els.groupUserResults.innerHTML = '';
        els.groupUserIds.value = '';
        els.groupTitle.focus();
    }

    function closeCreateGroupModal() {
        els.createGroupModal.classList.add('hidden');
    }

    function openConvInfoModal() {
        if (!currentConversationId) return;

        fetch(`${BASE_URL}/chat/messages/${currentConversationId}?limit=1`, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                renderConvInfo(data.conversation);
                els.convInfoModal.classList.remove('hidden');
            }
        });
    }

    function closeConvInfoModal() {
        els.convInfoModal.classList.add('hidden');
    }

    function closeAllModals() {
        closeNewChatModal();
        closeCreateGroupModal();
        closeConvInfoModal();
    }

    // ==================== USER SEARCH ====================

    async function searchUsersForChat() {
        const query = els.newChatSearch.value.trim();
        if (!query) {
            els.userSearchResults.innerHTML = '<p class="text-slate-500 text-sm text-center py-8">Type to search for users...</p>';
            return;
        }

        try {
            const response = await fetch(`${BASE_URL}/chat/search-users?q=${encodeURIComponent(query)}`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await response.json();

            if (data.success) {
                renderUserSearchResults(data.users, 'chat');
            }
        } catch (e) {
            console.error('Search failed:', e);
        }
    }

    async function searchUsersForGroup() {
        const query = els.groupUserSearch.value.trim();
        if (!query) return;

        try {
            const response = await fetch(`${BASE_URL}/chat/search-users?q=${encodeURIComponent(query)}`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await response.json();

            if (data.success) {
                renderUserSearchResults(data.users, 'group');
            }
        } catch (e) {
            console.error('Search failed:', e);
        }
    }

    function renderUserSearchResults(users, mode) {
        const container = mode === 'chat' ? els.userSearchResults : els.groupUserResults;
        const selectedIds = mode === 'group' ? (els.groupUserIds.value ? els.groupUserIds.value.split(',').map(Number) : []) : [];

        container.innerHTML = users.length === 0 ?
            '<p class="text-slate-500 text-sm text-center py-8">No users found</p>' :
            users.map(user => {
                const isSelected = selectedIds.includes(user.id);
                return `
                    <button type="button" class="user-search-item w-full flex items-center gap-3 px-3 py-2 rounded-xl hover:bg-slate-50 transition ${isSelected ? 'bg-brand/5' : ''}" data-user-id="${user.id}" data-mode="${mode}">
                        <div class="w-10 h-10 rounded-full flex items-center justify-center bg-brand/10 border border-brand/20">
                            ${user.avatar ? `<img src="${BASE_URL}/${user.avatar}" alt="" class="w-full h-full rounded-full object-cover">` : `<i class="fa-solid fa-user text-brand"></i>`}
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="font-medium text-navy truncate">${escapeHtml(user.name)}</p>
                            <p class="text-xs text-slate-500 truncate">@${escapeHtml(user.username)}</p>
                        </div>
                        ${isSelected ? '<i class="fa-solid fa-check-circle text-brand"></i>' : ''}
                    </button>
                `;
            }).join('');

        if (mode === 'chat') {
            // Add click handlers
            container.querySelectorAll('.user-search-item').forEach(item => {
                item.addEventListener('click', () => {
                    startDirectChat(item.dataset.userId);
                });
            });
        } else {
            container.querySelectorAll('.user-search-item').forEach(item => {
                item.addEventListener('click', () => {
                    toggleGroupUser(item);
                });
            });
        }
    }

    const groupNames = {};

    function toggleGroupUser(item) {
        const userId = parseInt(item.dataset.userId);
        const name = item.querySelector('p').textContent;
        groupNames[userId] = name;

        let selectedIds = els.groupUserIds.value ? els.groupUserIds.value.split(',').map(Number) : [];

        if (selectedIds.includes(userId)) {
            selectedIds = selectedIds.filter(id => id !== userId);
            item.classList.remove('bg-brand/5');
            item.querySelector('.fa-check-circle')?.remove();
        } else {
            selectedIds.push(userId);
            item.classList.add('bg-brand/5');
            const check = document.createElement('i');
            check.className = 'fa-solid fa-check-circle text-brand';
            item.appendChild(check);
        }

        els.groupUserIds.value = selectedIds.join(',');
        renderSelectedUsers(selectedIds);
    }

    function renderSelectedUsers(userIds) {
        els.selectedUsers.innerHTML = userIds.map(id => `
            <span class="inline-flex items-center gap-1 px-2 py-1 bg-brand/10 text-brand text-sm rounded-full">
                ${escapeHtml(groupNames[id] || '')}
                <button type="button" class="ml-1 hover:text-brand/70" onclick="removeGroupUser(${id})"><i class="fa-solid fa-xmark text-xs"></i></button>
            </span>
        `).join('');
    }

    window.removeGroupUser = function(id) {
        let selectedIds = els.groupUserIds.value ? els.groupUserIds.value.split(',').map(Number) : [];
        selectedIds = selectedIds.filter(uid => uid !== id);
        els.groupUserIds.value = selectedIds.join(',');
        renderSelectedUsers(selectedIds);
    };

    // ==================== CHAT CREATION ====================

    async function startDirectChat(userId) {
        try {
            const response = await fetch(`${BASE_URL}/chat/start-direct`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: `user_id=${userId}&csrf_token=${csrfToken()}`
            });
            const data = await response.json();

            if (data.success) {
                window.location.href = `${BASE_URL}/chat?conversation=${data.conversation_id}`;
            } else {
                showToast(data.error || 'Failed to start chat', 'error');
            }
        } catch (e) {
            showToast('An error occurred', 'error');
        }
    }

    async function createGroup(e) {
        e.preventDefault();

        const title = els.groupTitle.value.trim();
        const userIds = els.groupUserIds.value.split(',').filter(id => id).map(Number);

        if (!title) {
            showToast('Group name is required', 'error');
            return;
        }

        if (userIds.length === 0) {
            showToast('At least one participant is required', 'error');
            return;
        }

        const formData = new FormData();
        formData.append('title', title);
        userIds.forEach(id => formData.append('user_ids[]', id));
        formData.append('csrf_token', csrfToken());

        try {
            const response = await fetch(`${BASE_URL}/chat/create-group`, {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await response.json();

            if (data.success) {
                window.location.href = `${BASE_URL}/chat?conversation=${data.conversation_id}`;
            } else {
                showToast(data.error || 'Failed to create group', 'error');
            }
        } catch (e) {
            showToast('An error occurred', 'error');
        }
    }

    // ==================== CONVERSATION INFO ====================

    function renderConvInfo(conversation) {
        const participants = conversation.participants || [];
        const currentUserRole = conversation.current_user_role || 'member';

        els.convInfoContent.innerHTML = `
            <div class="text-center mb-4">
                <div class="w-20 h-20 mx-auto mb-3 rounded-full bg-brand/10 flex items-center justify-center border border-brand/20">
                    ${conversation.type === 'group' ? '<i class="fa-solid fa-users text-brand text-2xl"></i>' : '<i class="fa-solid fa-user text-brand text-2xl"></i>'}
                </div>
                <h3 class="font-bold text-navy">${escapeHtml(conversation.title || 'Conversation')}</h3>
                <p class="text-sm text-slate-500">${conversation.type} • ${participants.length} member${participants.length !== 1 ? 's' : ''}</p>
            </div>

            <div class="space-y-2">
                ${participants.map(p => `
                    <div class="flex items-center gap-3 p-2 rounded-xl hover:bg-slate-50">
                        <div class="w-8 h-8 rounded-full flex items-center justify-center bg-brand/10 border border-brand/20">
                            ${p.avatar ? `<img src="${BASE_URL}/${p.avatar}" alt="" class="w-full h-full rounded-full object-cover">` : `<i class="fa-solid fa-user text-brand text-sm"></i>`}
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="font-medium text-navy truncate">${escapeHtml(p.name)}</p>
                            <p class="text-xs text-slate-500 truncate">@${escapeHtml(p.username)}</p>
                        </div>
                        <span class="text-xs px-2 py-0.5 rounded ${p.role === 'owner' ? 'bg-purple-100 text-purple-700' : p.role === 'admin' ? 'bg-blue-100 text-blue-700' : 'bg-slate-100 text-slate-600'}">${p.role}</span>
                        ${conversation.type === 'group' && p.id !== currentUserId && currentUserRole === 'owner' ? `
                            <button type="button" class="p-1 text-slate-400 hover:text-red-600" onclick="removeParticipant(${p.id})" title="Remove">
                                <i class="fa-solid fa-user-minus"></i>
                            </button>
                        ` : ''}
                    </div>
                `).join('')}
            </div>

            <div class="pt-4 border-t border-slate-100 space-y-2">
                <label class="flex items-center gap-2">
                    <input type="checkbox" id="pin-conv" ${conversation.is_pinned ? 'checked' : ''} onchange="togglePin(${conversation.id}, this.checked)">
                    <span class="text-sm text-navy">Pin conversation</span>
                </label>
                <label class="flex items-center gap-2">
                    <input type="checkbox" id="mute-conv" ${conversation.is_muted ? 'checked' : ''} onchange="toggleMute(${conversation.id}, this.checked)">
                    <span class="text-sm text-navy">Mute notifications</span>
                </label>
                ${conversation.type === 'group' ? `
                    <button type="button" class="btn btn-danger w-full justify-center" onclick="leaveConversation(${conversation.id})">
                        <i class="fa-solid fa-door-open mr-2"></i> Leave Conversation
                    </button>
                ` : ''}
            </div>
        `;
    }

    // ==================== CONTEXT MENU ====================

    let contextMessageId = null;

    function showContextMenu(x, y, messageId) {
        contextMessageId = messageId;
        els.messageContextMenu.style.left = `${x}px`;
        els.messageContextMenu.style.top = `${y}px`;
        els.messageContextMenu.classList.remove('hidden');
    }

    function hideContextMenu() {
        els.messageContextMenu.classList.add('hidden');
        contextMessageId = null;
    }

    function handleContextAction(action) {
        if (!contextMessageId) return;

        switch (action) {
            case 'reply':
                const msg = messages.find(m => m.id == contextMessageId);
                if (msg) startReply(msg);
                break;
            case 'react':
                // Show emoji picker for reactions
                toggleEmojiPicker(contextMessageId);
                break;
            case 'edit':
                editMessage(contextMessageId);
                break;
            case 'delete':
                deleteMessage(contextMessageId);
                break;
        }
        hideContextMenu();
    }

    async function editMessage(messageId) {
        const msg = messages.find(m => m.id == messageId);
        if (!msg) return;

        const newContent = prompt('Edit message:', msg.content);
        if (newContent === null || newContent.trim() === msg.content.trim()) return;

        try {
            const response = await fetch(`${BASE_URL}/chat/edit/${messageId}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: `content=${encodeURIComponent(newContent)}&csrf_token=${csrfToken()}`
            });
            const data = await response.json();

            if (data.success) {
                msg.content = newContent;
                msg.is_edited = true;
                msg.edited_at = new Date().toISOString();
                renderMessages(messages);
            } else {
                showToast(data.error || 'Failed to edit message', 'error');
            }
        } catch (e) {
            showToast('An error occurred', 'error');
        }
    }

    async function deleteMessage(messageId) {
        if (!confirm('Delete this message?')) return;

        try {
            const response = await fetch(`${BASE_URL}/chat/delete/${messageId}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: `csrf_token=${csrfToken()}`
            });
            const data = await response.json();

            if (data.success) {
                messages = messages.filter(m => m.id != messageId);
                renderMessages(messages);
            } else {
                showToast(data.error || 'Failed to delete message', 'error');
            }
        } catch (e) {
            showToast('An error occurred', 'error');
        }
    }

    // ==================== MARK AS READ ====================

    async function markAsRead(conversationId, upToMessageId = 0) {
        try {
            await fetch(`${BASE_URL}/chat/mark-read/${conversationId}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: `up_to_message_id=${upToMessageId}&csrf_token=${csrfToken()}`
            });
        } catch (e) {}
    }

    // ==================== SIDEBAR ====================

    function toggleSidebar() {
        els.sidebar.classList.toggle('hidden');
        els.sidebarOverlay.classList.toggle('hidden');
    }

    function closeSidebar() {
        els.sidebar.classList.add('hidden');
        els.sidebarOverlay.classList.add('hidden');
    }

    function filterConversations() {
        const query = els.conversationSearch.value.toLowerCase();
        document.querySelectorAll('.conversation-item').forEach(item => {
            const name = item.querySelector('h4')?.textContent.toLowerCase() || '';
            const preview = item.querySelector('p.truncate')?.textContent.toLowerCase() || '';
            item.style.display = (name.includes(query) || preview.includes(query)) ? 'flex' : 'none';
        });
    }

    // ==================== EMOJI PICKER ====================

    let emojiTargetMessageId = null;

    function renderEmojiGrid() {
        els.emojiGrid.innerHTML = emojis.map(emoji => `
            <button type="button" class="emoji-btn p-2 text-2xl rounded hover:bg-slate-100 transition" data-emoji="${emoji}">${emoji}</button>
        `).join('');

        els.emojiGrid.querySelectorAll('.emoji-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                insertEmoji(btn.dataset.emoji);
            });
        });
    }

    function toggleEmojiPicker(messageId = null) {
        emojiTargetMessageId = messageId;
        const rect = els.emojiBtn.getBoundingClientRect();
        els.emojiPicker.style.bottom = `${window.innerHeight - rect.top + 8}px`;
        els.emojiPicker.style.right = '16px';
        els.emojiPicker.classList.toggle('hidden');
    }

    function hideEmojiPicker() {
        els.emojiPicker.classList.add('hidden');
    }

    function insertEmoji(emoji) {
        if (emojiTargetMessageId) {
            toggleReaction(emojiTargetMessageId, emoji);
            emojiTargetMessageId = null;
        } else {
            els.messageInput.value += emoji;
            els.messageInput.focus();
            handleInputChange();
        }
        hideEmojiPicker();
    }

    // ==================== FILE HANDLING ====================

    function handleFileSelect() {
        const file = els.fileInput.files[0];
        if (!file) return;

        // Validate file size (max 10MB)
        if (file.size > 5 * 1024 * 1024) {
            showToast('File size must be less than 5MB', 'error');
            els.fileInput.value = '';
            return;
        }

        // Update input placeholder
        els.messageInput.placeholder = `Attach: ${file.name} (${formatFileSize(file.size)})`;
        handleInputChange();
    }

    // ==================== UTILITIES ====================

    function updateConvHeader(conversation) {
        const participants = conversation.participants || [];
        const otherParticipants = participants.filter(p => p.id !== currentUserId);

        if (conversation.type === 'group') {
            els.convAvatar.innerHTML = '<i class="fa-solid fa-users text-brand"></i>';
            els.convTitle.textContent = conversation.title || 'Group Chat';
            els.convSubtitle.textContent = `${participants.length} members`;
        } else {
            const other = otherParticipants[0];
            if (other) {
                if (other.avatar) {
                    els.convAvatar.innerHTML = `<img src="${BASE_URL}/${other.avatar}" alt="" class="w-full h-full rounded-full object-cover">`;
                } else {
                    els.convAvatar.innerHTML = '<i class="fa-solid fa-user text-brand"></i>';
                }
                els.convTitle.textContent = other.name;
                els.convSubtitle.textContent = other.username ? `@${other.username}` : 'Direct message';
            }
        }
    }

    function formatTime(dateStr) {
        const date = new Date(dateStr);
        const now = new Date();
        const diff = now - date;

        if (diff < 60000) return 'Just now';
        if (diff < 3600000) return `${Math.floor(diff / 60000)}m ago`;
        if (diff < 86400000) return `${Math.floor(diff / 3600000)}h ago`;
        if (diff < 604800000) return `${Math.floor(diff / 86400000)}d ago`;

        return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
    }

    function formatFileSize(bytes) {
        if (!bytes) return 'Unknown size';
        if (bytes < 1024) return `${bytes} B`;
        if (bytes < 1048576) return `${(bytes / 1024).toFixed(1)} KB`;
        return `${(bytes / 1048576).toFixed(1)} MB`;
    }

    function getFileIcon(mimeType) {
        if (!mimeType) return 'fa-solid fa-file';
        if (mimeType.startsWith('image/')) return 'fa-solid fa-file-image';
        if (mimeType.startsWith('video/')) return 'fa-solid fa-file-video';
        if (mimeType.startsWith('audio/')) return 'fa-solid fa-file-audio';
        if (mimeType.includes('pdf')) return 'fa-solid fa-file-pdf';
        if (mimeType.includes('word') || mimeType.includes('document')) return 'fa-solid fa-file-word';
        if (mimeType.includes('spreadsheet') || mimeType.includes('excel')) return 'fa-solid fa-file-excel';
        if (mimeType.includes('presentation') || mimeType.includes('powerpoint')) return 'fa-solid fa-file-powerpoint';
        if (mimeType.includes('zip') || mimeType.includes('compressed')) return 'fa-solid fa-file-zipper';
        if (mimeType.startsWith('text/')) return 'fa-solid fa-file-lines';
        return 'fa-solid fa-file';
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML.replace(/"/g, '&quot;').replace(/'/g, '&#39;'); // also safe inside attributes
    }

    function debounce(fn, delay) {
        let timeoutId;
        return (...args) => {
            clearTimeout(timeoutId);
            timeoutId = setTimeout(() => fn.apply(this, args), delay);
        };
    }

    function showToast(message, type = 'success') {
        const toast = document.createElement('div');
        toast.className = `fixed bottom-6 right-6 z-50 px-6 py-4 rounded-xl shadow-xl text-white font-medium animate-slide-in ${
            type === 'success' ? 'bg-green-600' : type === 'error' ? 'bg-red-600' : type === 'info' ? 'bg-blue-600' : 'bg-amber-600'
        }`;
        toast.innerHTML = `<i class="fa-solid fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'} mr-2"></i>${escapeHtml(message)}`;
        document.body.appendChild(toast);
        setTimeout(() => {
            toast.style.opacity = '0';
            toast.style.transition = 'opacity 0.3s';
            setTimeout(() => toast.remove(), 300);
        }, 3000);
    }

    // Used by inline onclick handlers
    Object.assign(window, {
        closeNewChatModal, openCreateGroupModal, closeCreateGroupModal, closeConvInfoModal,
        togglePin: (id, on) => post(`settings/${id}`, { is_pinned: on ? 1 : 0 }),
        toggleMute: (id, on) => post(`settings/${id}`, { is_muted: on ? 1 : 0 }),
        async removeParticipant(userId) {
            if (!confirm('Remove this participant?')) return;
            const data = await post(`remove-participant/${currentConversationId}`, { user_id: userId });
            data.success ? openConvInfoModal() : showToast(data.error || 'Could not remove this person', 'error');
        },
        async leaveConversation(id) {
            if (!confirm('Leave this group?')) return;
            const data = await post(`leave/${id}`);
            if (data.success) window.location.href = `${BASE_URL}/chat`;
            else showToast(data.error || 'Could not leave the group', 'error');
        }
    });

    // Expose public methods
    return {
        init,
        selectConversation,
        startDirectChat,
        showToast
    };
})();
