<?php
require_once 'admin_header.php';

$db = new Database();
?>

<style>
.chat-admin-wrap {
    display: flex;
    height: calc(100vh - 160px);
    min-height: 500px;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 4px 30px rgba(0,0,0,0.08);
    background: #fff;
}

/* Danh sách hội thoại */
.conv-list {
    width: 300px;
    flex-shrink: 0;
    border-right: 1px solid #f0f0f0;
    display: flex;
    flex-direction: column;
    background: #fafafa;
}
.conv-list-header {
    padding: 18px 20px 14px;
    font-weight: 700;
    font-size: 1rem;
    border-bottom: 1px solid #f0f0f0;
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.conv-search {
    padding: 10px 14px;
    border-bottom: 1px solid #f0f0f0;
}
.conv-search input {
    width: 100%;
    border: 1.5px solid #eee;
    border-radius: 20px;
    padding: 7px 14px;
    font-size: 0.87rem;
    outline: none;
}
.conv-search input:focus { border-color: #e62117; }

.conv-items { overflow-y: auto; flex: 1; }
.conv-item {
    padding: 13px 16px;
    cursor: pointer;
    border-bottom: 1px solid #f3f3f3;
    transition: background 0.15s;
    display: flex;
    align-items: center;
    gap: 11px;
}
.conv-item:hover, .conv-item.active { background: #fff5f5; }
.conv-item.active { border-left: 3px solid #e62117; }
.conv-avatar {
    width: 42px; height: 42px;
    background: #fce8e8;
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    font-size: 17px;
    color: #e62117;
    flex-shrink: 0;
}
.conv-info { flex: 1; min-width: 0; }
.conv-name { font-weight: 700; font-size: 0.9rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.conv-preview { font-size: 0.78rem; color: #888; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.conv-time { font-size: 0.72rem; color: #bbb; white-space: nowrap; }
.unread-badge {
    background: #e62117;
    color: #fff;
    border-radius: 20px;
    font-size: 0.7rem;
    padding: 2px 7px;
    font-weight: 700;
    min-width: 20px;
    text-align: center;
}

/* Khu vực chat */
.chat-panel {
    flex: 1;
    display: flex;
    flex-direction: column;
}
.chat-panel-header {
    padding: 16px 22px;
    border-bottom: 1px solid #f0f0f0;
    display: flex;
    align-items: center;
    gap: 12px;
    background: #fff;
}
.chat-panel-header .avatar {
    width: 42px; height: 42px;
    background: #fce8e8;
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    font-size: 18px;
    color: #e62117;
}
.chat-panel-header h6 { margin: 0; font-weight: 700; }
.chat-panel-header small { color: #aaa; font-size: 0.78rem; }

.chat-messages {
    flex: 1;
    overflow-y: auto;
    padding: 22px 20px;
    background: #f9f9fb;
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.chat-messages::-webkit-scrollbar { width: 5px; }
.chat-messages::-webkit-scrollbar-thumb { background: #ddd; border-radius: 10px; }

.msg-row { display: flex; }
.msg-row.from-customer { justify-content: flex-start; }
.msg-row.from-admin { justify-content: flex-end; }

.bubble {
    max-width: 65%;
    padding: 10px 15px;
    border-radius: 18px;
    font-size: 0.9rem;
    line-height: 1.5;
    word-break: break-word;
}
.from-customer .bubble {
    background: #fff;
    color: #333;
    border-bottom-left-radius: 4px;
    box-shadow: 0 1px 4px rgba(0,0,0,0.07);
}
.from-admin .bubble {
    background: #e62117;
    color: #fff;
    border-bottom-right-radius: 4px;
}
.bubble .time {
    font-size: 0.7rem;
    opacity: 0.6;
    margin-top: 4px;
    display: block;
}
.from-admin .bubble .time { text-align: right; }

.chat-input-bar {
    padding: 12px 18px;
    background: #fff;
    border-top: 1px solid #f0f0f0;
    display: flex;
    gap: 10px;
    align-items: flex-end;
}
#adminMsgInput {
    flex: 1;
    border: 1.5px solid #e0e0e0;
    border-radius: 22px;
    padding: 9px 18px;
    font-size: 0.9rem;
    resize: none;
    outline: none;
    max-height: 100px;
    transition: border 0.2s;
}
#adminMsgInput:focus { border-color: #e62117; }
.btn-admin-send {
    width: 44px; height: 44px;
    border-radius: 50%;
    background: #e62117;
    border: none;
    color: #fff;
    font-size: 1rem;
    display: flex; align-items: center; justify-content: center;
    cursor: pointer;
    flex-shrink: 0;
    transition: background 0.2s, transform 0.1s;
}
.btn-admin-send:hover { background: #c81d15; }
.btn-admin-send:active { transform: scale(0.93); }
.btn-admin-send:disabled { background: #ddd; cursor: not-allowed; }

.no-conv-selected {
    flex: 1;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    color: #bbb;
    gap: 10px;
}
.empty-chat {
    text-align: center;
    color: #bbb;
    font-size: 0.9rem;
    margin: auto;
}
</style>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-0"><i class="fa fa-comments text-danger me-2"></i> Quản lý Tin nhắn</h4>
        <p class="text-muted small mb-0">Trả lời tin nhắn từ khách hàng</p>
    </div>
</div>

<div class="chat-admin-wrap">
    <!-- Danh sách hội thoại -->
    <div class="conv-list">
        <div class="conv-list-header">
            Hội thoại
            <span class="badge bg-danger rounded-pill" id="totalUnreadBadge" style="display:none"></span>
        </div>
        <div class="conv-search">
            <input type="text" id="convSearch" placeholder="Tìm khách hàng...">
        </div>
        <div class="conv-items" id="convItems">
            <div class="text-center text-muted py-4" style="font-size:0.85rem">
                <i class="fa fa-spinner fa-spin"></i> Đang tải...
            </div>
        </div>
    </div>

    <!-- Panel chat -->
    <div class="chat-panel" id="chatPanel">
        <div class="no-conv-selected" id="noConvSelected">
            <i class="fa fa-comments fa-3x"></i>
            <span>Chọn một cuộc hội thoại để bắt đầu</span>
        </div>

        <div id="activeChatArea" style="display:none; flex-direction:column; flex:1; overflow:hidden;">
            <div class="chat-panel-header">
                <div class="avatar"><i class="fa fa-user"></i></div>
                <div>
                    <h6 id="activeName">-</h6>
                    <small id="activeStatus">Đang xem...</small>
                </div>
            </div>
            <div class="chat-messages" id="chatMessages">
                <div class="empty-chat" id="emptyChatMsg">Chưa có tin nhắn nào</div>
            </div>
            <div class="chat-input-bar">
                <textarea id="adminMsgInput" rows="1" placeholder="Nhập tin nhắn trả lời..." maxlength="1000"></textarea>
                <button class="btn-admin-send" id="btnAdminSend"><i class="fa fa-paper-plane"></i></button>
            </div>
        </div>
    </div>
</div>

<script>
let activeConv = null;
let lastMsgId = 0;
let pollTimer = null;
let convPollTimer = null;

function escHtml(s) {
    return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/\n/g,'<br>');
}

function formatTime(dtStr) {
    const d = new Date(dtStr.replace(' ', 'T'));
    const now = new Date();
    const isToday = d.toDateString() === now.toDateString();
    const hm = d.toLocaleTimeString('vi-VN', {hour:'2-digit', minute:'2-digit'});
    if (isToday) return hm;
    return d.toLocaleDateString('vi-VN', {day:'2-digit', month:'2-digit'}) + ' ' + hm;
}

function scrollBottom() {
    const el = document.getElementById('chatMessages');
    el.scrollTop = el.scrollHeight;
}

// ── Danh sách hội thoại ──────────────────────────────────────────
function loadConversations() {
    fetch('ajax_chat.php?action=get_conversations')
        .then(r => r.json())
        .then(data => {
            if (data.status !== 'success') return;
            renderConversations(data.conversations);
        })
        .finally(() => {
            convPollTimer = setTimeout(loadConversations, 5000);
        });
}

function renderConversations(convs) {
    const filter = document.getElementById('convSearch').value.toLowerCase();
    const container = document.getElementById('convItems');
    const totalUnread = convs.reduce((s, c) => s + parseInt(c.unread || 0), 0);

    const badge = document.getElementById('totalUnreadBadge');
    if (totalUnread > 0) {
        badge.textContent = totalUnread;
        badge.style.display = '';
    } else {
        badge.style.display = 'none';
    }

    if (convs.length === 0) {
        container.innerHTML = '<div class="text-center text-muted py-5" style="font-size:0.85rem">Chưa có tin nhắn nào</div>';
        return;
    }

    container.innerHTML = convs
        .filter(c => !filter || c.tenDangNhap.toLowerCase().includes(filter))
        .map(c => {
            const isActive = activeConv === c.tenDangNhap;
            const unread = parseInt(c.unread || 0);
            return `<div class="conv-item ${isActive ? 'active' : ''}" onclick="openConversation('${escHtml(c.tenDangNhap)}')">
                <div class="conv-avatar"><i class="fa fa-user"></i></div>
                <div class="conv-info">
                    <div class="conv-name">${escHtml(c.tenDangNhap)}</div>
                    <div class="conv-preview">${escHtml(c.lastMsg || '')}</div>
                </div>
                <div class="text-end">
                    <div class="conv-time">${c.lastTime ? formatTime(c.lastTime) : ''}</div>
                    ${unread > 0 ? `<span class="unread-badge">${unread}</span>` : ''}
                </div>
            </div>`;
        }).join('');
}

// ── Mở hội thoại ─────────────────────────────────────────────────
function openConversation(username) {
    activeConv = username;
    lastMsgId = 0;
    clearTimeout(pollTimer);

    document.getElementById('noConvSelected').style.display = 'none';
    const area = document.getElementById('activeChatArea');
    area.style.display = 'flex';
    document.getElementById('activeName').textContent = username;
    document.getElementById('activeStatus').textContent = 'Đang tải...';
    document.getElementById('chatMessages').innerHTML = '<div class="empty-chat"><i class="fa fa-spinner fa-spin"></i></div>';

    fetch(`ajax_chat.php?action=get_history&tenDangNhap=${encodeURIComponent(username)}`)
        .then(r => r.json())
        .then(data => {
            const container = document.getElementById('chatMessages');
            container.innerHTML = '';

            if (data.status === 'success' && data.messages.length > 0) {
                data.messages.forEach(m => {
                    appendMsgAdmin(m, container);
                    lastMsgId = Math.max(lastMsgId, parseInt(m.id));
                });
            } else {
                container.innerHTML = '<div class="empty-chat">Chưa có tin nhắn nào</div>';
            }
            scrollBottom();
            document.getElementById('activeStatus').textContent = 'Đang hoạt động';
            startMsgPolling();
        });
}

function appendMsgAdmin(msg, container) {
    const isAdmin = msg.nguoiGui === 'admin';
    const row = document.createElement('div');
    row.className = 'msg-row ' + (isAdmin ? 'from-admin' : 'from-customer');
    row.dataset.id = msg.id;
    row.innerHTML = `<div class="bubble">${escHtml(msg.noiDung)}<span class="time">${formatTime(msg.thoiGian)}</span></div>`;
    container.appendChild(row);
}

function startMsgPolling() {
    clearTimeout(pollTimer);
    pollTimer = setTimeout(pollMessages, 3000);
}

function pollMessages() {
    if (!activeConv) return;
    fetch(`ajax_chat.php?action=get_messages&tenDangNhap=${encodeURIComponent(activeConv)}&last_id=${lastMsgId}`)
        .then(r => r.json())
        .then(data => {
            if (data.status === 'success' && data.messages.length > 0) {
                const container = document.getElementById('chatMessages');
                const emptyEl = container.querySelector('.empty-chat');
                if (emptyEl) emptyEl.remove();

                let hasNew = false;
                data.messages.forEach(m => {
                    if (!document.querySelector(`[data-id="${m.id}"]`)) {
                        appendMsgAdmin(m, container);
                        lastMsgId = Math.max(lastMsgId, parseInt(m.id));
                        hasNew = true;
                    }
                });
                if (hasNew) scrollBottom();
            }
        })
        .catch(() => {})
        .finally(() => {
            pollTimer = setTimeout(pollMessages, 3000);
        });
}

// ── Gửi tin nhắn ─────────────────────────────────────────────────
function adminSend() {
    if (!activeConv) return;
    const input = document.getElementById('adminMsgInput');
    const text = input.value.trim();
    if (!text) return;

    document.getElementById('btnAdminSend').disabled = true;
    input.value = '';
    autoResize(input);

    const fd = new FormData();
    fd.append('action', 'send');
    fd.append('noiDung', text);
    fd.append('tenDangNhap', activeConv);

    fetch('ajax_chat.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.status === 'success') {
                const container = document.getElementById('chatMessages');
                const emptyEl = container.querySelector('.empty-chat');
                if (emptyEl) emptyEl.remove();

                appendMsgAdmin({
                    id: data.id,
                    nguoiGui: 'admin',
                    noiDung: text,
                    thoiGian: new Date().toISOString().slice(0,19).replace('T',' ')
                }, container);
                lastMsgId = Math.max(lastMsgId, parseInt(data.id));
                scrollBottom();
            }
        })
        .finally(() => {
            document.getElementById('btnAdminSend').disabled = false;
            input.focus();
        });
}

function autoResize(el) {
    el.style.height = 'auto';
    el.style.height = Math.min(el.scrollHeight, 100) + 'px';
}

document.getElementById('adminMsgInput').addEventListener('input', function() { autoResize(this); });
document.getElementById('adminMsgInput').addEventListener('keydown', function(e) {
    if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); adminSend(); }
});
document.getElementById('btnAdminSend').addEventListener('click', adminSend);
document.getElementById('convSearch').addEventListener('input', function() {
    fetch('ajax_chat.php?action=get_conversations')
        .then(r => r.json())
        .then(d => { if (d.status === 'success') renderConversations(d.conversations); });
});

loadConversations();
</script>

<?php
// Đóng layout admin (thay vì include footer riêng)
echo '</div></div>'; // .admin-main + .admin-layout
?>
