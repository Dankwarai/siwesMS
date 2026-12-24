/**
 * SIWES Chat Widget - Floating chat button & compact panel
 * Works on all pages, independent of full chat page
 */
const ChatWidget = (function() {
    'use strict';

    const BASE_URL = window.SIWESMS ? window.SIWESMS.baseUrl : '';

    // State
    let currentUserId = 0;
    let isPanelOpen = false;
    let conversations = [];
    let pollingInterval = null;
    let unreadCount = 0;

    // DOM Elements
    const els = {};

    // Initialize
    function init() {
        cacheElements();
        if (!els.widget) return; // Not on page (no permission)

        bindEvents();
        loadInitialData();
        startPolling();

        // Close panel when clicking outside
        document.addEventListener('click', handleOutsideClick);
    }

    function cacheElements() {
        els.widget = document.getElementById('chat-widget');
        els.toggle = document.getElementById('chat-widget-toggle');
        els.panel = document.getElementById('chat-widget-panel');
        els.badge = document.getElementById('chat-widget-badge');
        els.minimizeBtn = document.getElementById('chat-widget-minimize');
        els.closeBtn = document.getElementById('chat-widget-close');
        els.search = document.getElementById('chat-widget-search');
        els.conversationsList = document.getElementById('chat-widget-conversations');
        els.unreadText = document.getElementById('chat-widget-unread-text');
        els.viewAllLink = document.getElementById('chat-widget-view-all');

        if (els.widget) {
            currentUserId = parseInt(els.widget.dataset.userId) || 0;
        }
    }

    function bindEvents() {
        // Toggle panel
        els.toggle?.addEventListener('click', togglePanel);
        els.minimizeBtn?.addEventListener('click', closePanel);
        els.closeBtn?.addEventListener('click', closePanel);

        // Search
        els.search?.addEventListener('input', debounce(filterConversations, 300));

        // Keyboard
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && isPanelOpen) {
                closePanel();
            }
        });
    }

    function loadInitialData() {
        loadConversations();
        updateUnreadBadge();
    }

    function startPolling() {
        // Poll every 10 seconds on all pages (less frequent than chat page)
        pollingInterval = setInterval(() => {
            loadConversations(true);
        }, 10000);
    }

    function stopPolling() {
        if (pollingInterval) {
            clearInterval(pollingInterval);
            pollingInterval = null;
        }
    }

    async function loadConversations(silent = false) {
        if (!currentUserId) return;

        try {
            const response = await fetch(`${BASE_URL}/chat/list`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await response.json();

            if (data.conversations) {
                conversations = data.conversations;
                renderConversations();

                // Update unread count
                const total = conversations.reduce((sum, c) => sum + (c.unread_count || 0), 0);
                if (total !== unreadCount) {
                    unreadCount = total;
                    updateUnreadBadge();
                }
            }
        } catch (e) {
            if (!silent) console.error('Failed to load conversations:', e);
        }
    }

    function renderConversations() {
        if (!els.conversationsList) return;

        if (conversations.length === 0) {
            els.conversationsList.innerHTML = `
                <div class="p-8 text-center text-slate-500">
                    <i class="fa-solid fa-comments text-4xl mb-3 text-slate-300"></i>
                    <p class="font-medium text-navy">No conversations yet</p>
                    <p class="text-sm mt-1">Click "New Chat" on the Messages page to start</p>
                    <a href="${BASE_URL}/chat" class="btn btn-primary mt-4 inline-flex">
                        <i class="fa-solid fa-plus mr-2"></i> Go to Messages
                    </a>
                </div>
            `;
            return;
        }

        els.conversationsList.innerHTML = conversations.map(conv => {
            const isGroup = conv.type === 'group';
            const participants = conv.participants || [];
            const otherParticipants = participants.filter(p => p.id !== currentUserId);
            const displayName = isGroup ? (conv.title || 'Group Chat') : (otherParticipants[0]?.name || 'Unknown');
            const displayAvatar = isGroup ? null : (otherParticipants[0]?.avatar || null);
            const lastMessageTime = conv.last_message_at ? formatTime(conv.last_message_at) : '';
            const unreadCount = conv.unread_count || 0;
            const isMuted = conv.is_muted || false;

            return `
                <a href="${BASE_URL}/chat?conversation=${conv.id}"
                   class="widget-conversation flex items-center gap-3 px-3 py-3 hover:bg-slate-50 transition
                          ${unreadCount > 0 ? 'bg-brand/5' : ''}"
                   data-conv-id="${conv.id}">
                    <div class="relative flex-shrink-0 w-11 h-11">
                        ${displayAvatar ?
                            `<img src="${BASE_URL}/${displayAvatar}" alt="${escapeHtml(displayName)}" class="w-full h-full rounded-full object-cover border border-slate-200">` :
                            `<div class="w-full h-full rounded-full bg-brand/10 flex items-center justify-center border border-brand/20">
                                <i class="fa-solid fa-users text-brand text-xl"></i>
                            </div>`
                        }
                        ${unreadCount > 0 ? `
                            <span class="absolute -bottom-1 -right-1 bg-brand text-white text-xs font-bold w-5 h-5 rounded-full flex items-center justify-center">
                                ${unreadCount > 9 ? '9+' : unreadCount}
                            </span>
                        ` : ''}
                        ${isMuted ? `<span class="absolute bottom-1 left-1 text-slate-400" title="Muted"><i class="fa-solid fa-bell-slash text-xs"></i></span>` : ''}
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between gap-2">
                            <h4 class="font-medium text-navy truncate">${escapeHtml(displayName)}</h4>
                            ${lastMessageTime ? `<span class="text-xs text-slate-400 whitespace-nowrap">${lastMessageTime}</span>` : ''}
                        </div>
                        <div class="flex items-center justify-between gap-2 mt-1">
                            <p class="text-sm text-slate-500 truncate flex-1">
                                ${conv.last_message_sender_name && isGroup ? `<span class="font-medium">${escapeHtml(conv.last_message_sender_name)}:</span> ` : ''}
                                ${escapeHtml(conv.last_message_preview || 'No messages yet')}
                            </p>
                        </div>
                    </div>
                </a>
            `;
        }).join('');

        // Add click handlers for conversation links
        els.conversationsList.querySelectorAll('.widget-conversation').forEach(link => {
            link.addEventListener('click', (e) => {
                // Allow normal navigation but close panel
                closePanel();
            });
        });
    }

    function updateUnreadBadge() {
        if (els.badge) {
            if (unreadCount > 0) {
                els.badge.textContent = unreadCount > 99 ? '99+' : unreadCount;
                els.badge.classList.remove('hidden');
            } else {
                els.badge.classList.add('hidden');
            }
        }

        if (els.unreadText) {
            if (unreadCount > 0) {
                els.unreadText.textContent = `${unreadCount} unread message${unreadCount !== 1 ? 's' : ''}`;
                els.unreadText.classList.remove('hidden');
            } else {
                els.unreadText.classList.add('hidden');
            }
        }
    }

    function togglePanel() {
        if (isPanelOpen) {
            closePanel();
        } else {
            openPanel();
        }
    }

    function openPanel() {
        if (isPanelOpen) return;
        isPanelOpen = true;
        els.panel.classList.remove('hidden');
        // Force reflow for animation
        els.panel.offsetHeight;
        els.panel.classList.remove('opacity-0', 'scale-95');
        els.panel.classList.add('opacity-100', 'scale-100');
        els.toggle.setAttribute('aria-expanded', 'true');
        els.minimizeBtn?.focus();

        // Refresh conversations when opening
        loadConversations();
    }

    function closePanel() {
        if (!isPanelOpen) return;
        isPanelOpen = false;
        els.panel.classList.add('opacity-0', 'scale-95');
        els.panel.classList.remove('opacity-100', 'scale-100');
        els.toggle.setAttribute('aria-expanded', 'false');

        setTimeout(() => {
            if (!isPanelOpen) {
                els.panel.classList.add('hidden');
            }
        }, 200);
    }

    function handleOutsideClick(e) {
        if (isPanelOpen &&
            !els.panel.contains(e.target) &&
            !els.toggle.contains(e.target)) {
            closePanel();
        }
    }

    function filterConversations() {
        const query = els.search.value.toLowerCase();
        els.conversationsList.querySelectorAll('.widget-conversation').forEach(item => {
            const name = item.querySelector('h4')?.textContent.toLowerCase() || '';
            const preview = item.querySelector('p.truncate')?.textContent.toLowerCase() || '';
            item.style.display = (name.includes(query) || preview.includes(query)) ? 'flex' : 'none';
        });
    }

    function formatTime(dateStr) {
        const date = new Date(dateStr);
        const now = new Date();
        const diff = now - date;

        if (diff < 60000) return 'Just now';
        if (diff < 3600000) return `${Math.floor(diff / 60000)}m`;
        if (diff < 86400000) return `${Math.floor(diff / 3600000)}h`;
        if (diff < 604800000) return `${Math.floor(diff / 86400000)}d`;

        return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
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

    // Expose public methods
    return {
        init,
        openPanel,
        closePanel,
        refresh: loadConversations
    };
})();

// Initialize on DOM ready
document.addEventListener('DOMContentLoaded', function() {
    ChatWidget.init();
});

// Expose globally for other scripts
window.ChatWidget = ChatWidget;