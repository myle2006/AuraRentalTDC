<?php
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user'])) {
    header("Location: login.php?redirect=chat.php");
    exit();
}

// Admin thì chuyển sang trang quản lý chat
if (isset($_SESSION['user']['quyen']) && $_SESSION['user']['quyen'] === 'admin') {
    header("Location: admin_chat.php");
    exit();
}

$currentUser = $_SESSION['user']['tenDangNhap'];
$hoTen = $_SESSION['user']['hoTen'] ?? $currentUser;

include 'header.php';
?>

<style>
.chat-wrapper {
    max-width: 780px;
    margin: 40px auto 60px;
    padding: 0 15px;
}
.chat-card {
    border-radius: 18px;
    box-shadow: 0 8px 40px rgba(0,0,0,0.10);
    overflow: hidden;
    border: none;
}
.chat-header {
    background: linear-gradient(135deg, #e62117, #c81d15);
    color: #fff;
    padding: 18px 24px;
    display: flex;
    align-items: center;
    gap: 14px;
}
.chat-header .avatar {
    width: 46px; height: 46px;
    border-radius: 50%;
    background: rgba(255,255,255,0.25);
    display: flex; align-items: center; justify-content: center;
    font-size: 20px;
}
.chat-header .info h5 { margin: 0; font-size: 1rem; font-weight: 700; }
.chat-header .info small { opacity: 0.85; font-size: 0.8rem; }
.online-dot {
    width: 10px; height: 10px;
    background: #4cff91; border-radius: 50%;
    display: inline-block; margin-right: 5px;
    animation: pulse 1.8s infinite;
}
@keyframes pulse { 0%,100%{opacity:1} 50%{opacity:.4} }

.chat-body {
    height: 440px;
    overflow-y: auto;
    padding: 22px 20px;
    background: #f9f9fb;
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.chat-body::-webkit-scrollbar { width: 5px; }
.chat-body::-webkit-scrollbar-thumb { background: #ddd; border-radius: 10px; }

.msg-row { display: flex; }
.msg-row.from-me { justify-content: flex-end; }
.msg-row.from-admin { justify-content: flex-start; }

.bubble {
    max-width: 68%;
    padding: 10px 16px;
    border-radius: 18px;
    font-size: 0.93rem;
    line-height: 1.5;
    word-break: break-word;
}
.from-me .bubble {
    background: #e62117;
    color: #fff;
    border-bottom-right-radius: 4px;
}
.from-admin .bubble {
    background: #fff;
    color: #333;
    border-bottom-left-radius: 4px;
    box-shadow: 0 1px 4px rgba(0,0,0,0.07);
}
.bubble .time {
    font-size: 0.72rem;
    opacity: 0.65;
    margin-top: 4px;
    display: block;
}
.from-me .bubble .time { text-align: right; }

.chat-footer {
    padding: 14px 18px;
    background: #fff;
    border-top: 1px solid #f0f0f0;
    display: flex;
    gap: 10px;
    align-items: flex-end;
}
#msgInput {
    flex: 1;
    border: 1.5px solid #e0e0e0;
    border-radius: 24px;
    padding: 10px 18px;
    font-size: 0.93rem;
    resize: none;
    outline: none;
    max-height: 120px;
    transition: border 0.2s;
    line-height: 1.4;
}
#msgInput:focus { border-color: #e62117; }
.btn-send {
    width: 46px; height: 46px;
    border-radius: 50%;
    background: #e62117;
    border: none;
    color: #fff;
    font-size: 1.1rem;
    display: flex; align-items: center; justify-content: center;
    cursor: pointer;
    flex-shrink: 0;
    transition: background 0.2s, transform 0.1s;
}
.btn-send:hover { background: #c81d15; }
.btn-send:active { transform: scale(0.93); }
.empty-state {
    text-align: center;
    color: #aaa;
    font-size: 0.9rem;
    margin: auto;
}
.typing-indicator {
    font-size: 0.8rem;
    color: #aaa;
    padding: 0 24px 8px;
    min-height: 22px;
}
</style>

<div class="chat-wrapper">
    <div class="chat-card card">
        <div class="chat-header">
            <div class="avatar"><i class="fa fa-headset"></i></div>
            <div class="info">
                <h5><span class="online-dot"></span>Hỗ trợ Aura Rental</h5>
                <small>Chúng tôi thường trả lời trong vài phút</small>
            </div>
        </div>

        <div class="chat-body" id="chatBody">
            <div class="empty-state" id="emptyState">
                <i class="fa fa-comments fa-2x mb-2 d-block"></i>
                Gửi tin nhắn để bắt đầu cuộc trò chuyện
            </div>
        </div>

        <div class="typing-indicator" id="typingIndicator"></div>

        <div class="chat-footer">
            <textarea id="msgInput" rows="1" placeholder="Nhập tin nhắn..." maxlength="1000"></textarea>
            <button class="btn-send" id="btnSend" title="Gửi">
                <i class="fa fa-paper-plane"></i>
            </button>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>

<script>
const CURRENT_USER = <?= json_encode($currentUser) ?>;
let lastId = 0;
let pollTimer = null;

function formatTime(dtStr) {
    const d = new Date(dtStr.replace(' ', 'T'));
    const now = new Date();
    const isToday = d.toDateString() === now.toDateString();
    const hm = d.toLocaleTimeString('vi-VN', {hour:'2-digit', minute:'2-digit'});
    if (isToday) return hm;
    return d.toLocaleDateString('vi-VN', {day:'2-digit', month:'2-digit'}) + ' ' + hm;
}

function appendMessage(msg) {
    const isMe = msg.nguoiGui !== 'admin';
    const row = document.createElement('div');
    row.className = 'msg-row ' + (isMe ? 'from-me' : 'from-admin');
    row.dataset.id = msg.id;
    row.innerHTML = `<div class="bubble">${escHtml(msg.noiDung)}<span class="time">${formatTime(msg.thoiGian)}</span></div>`;
    document.getElementById('chatBody').appendChild(row);
}

function escHtml(s) {
    return s.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/\n/g,'<br>');
}

function scrollBottom() {
    const cb = document.getElementById('chatBody');
    cb.scrollTop = cb.scrollHeight;
}

function loadHistory() {
    fetch('ajax_chat.php?action=get_history')
        .then(r => r.json())
        .then(data => {
            if (data.status === 'success' && data.messages.length > 0) {
                document.getElementById('emptyState').style.display = 'none';
                data.messages.forEach(m => {
                    appendMessage(m);
                    lastId = Math.max(lastId, parseInt(m.id));
                });
                scrollBottom();
            }
            startPolling();
        });
}

function pollMessages() {
    fetch(`ajax_chat.php?action=get_messages&last_id=${lastId}`)
        .then(r => r.json())
        .then(data => {
            if (data.status === 'success' && data.messages.length > 0) {
                document.getElementById('emptyState').style.display = 'none';
                data.messages.forEach(m => {
                    // Chỉ thêm nếu chưa có trong DOM
                    if (!document.querySelector(`[data-id="${m.id}"]`)) {
                        appendMessage(m);
                        lastId = Math.max(lastId, parseInt(m.id));
                    }
                });
                scrollBottom();
            }
        })
        .catch(() => {})
        .finally(() => {
            pollTimer = setTimeout(pollMessages, 3000);
        });
}

function startPolling() {
    clearTimeout(pollTimer);
    pollTimer = setTimeout(pollMessages, 3000);
}

function sendMessage() {
    const input = document.getElementById('msgInput');
    const text = input.value.trim();
    if (!text) return;

    document.getElementById('btnSend').disabled = true;
    input.value = '';
    autoResize(input);

    const fd = new FormData();
    fd.append('action', 'send');
    fd.append('noiDung', text);

    fetch('ajax_chat.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.status === 'success') {
                document.getElementById('emptyState').style.display = 'none';
                appendMessage({
                    id: data.id,
                    nguoiGui: CURRENT_USER,
                    noiDung: text,
                    thoiGian: new Date().toISOString().slice(0,19).replace('T',' ')
                });
                lastId = Math.max(lastId, parseInt(data.id));
                scrollBottom();
            }
        })
        .finally(() => {
            document.getElementById('btnSend').disabled = false;
            input.focus();
        });
}

function autoResize(el) {
    el.style.height = 'auto';
    el.style.height = Math.min(el.scrollHeight, 120) + 'px';
}

document.getElementById('msgInput').addEventListener('input', function() {
    autoResize(this);
});

document.getElementById('msgInput').addEventListener('keydown', function(e) {
    if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        sendMessage();
    }
});

document.getElementById('btnSend').addEventListener('click', sendMessage);

loadHistory();
</script>
