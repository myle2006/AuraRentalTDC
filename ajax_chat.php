<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

require_once 'database.php';
$db = new Database();

// Tạo bảng tin_nhan nếu chưa tồn tại
$db->getConn()->query("
    CREATE TABLE IF NOT EXISTS `tin_nhan` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `tenDangNhap` VARCHAR(100) NOT NULL,
        `nguoiGui` VARCHAR(100) NOT NULL,
        `noiDung` TEXT NOT NULL,
        `thoiGian` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `daDoc` TINYINT(1) NOT NULL DEFAULT 0,
        PRIMARY KEY (`id`),
        KEY `idx_tenDangNhap` (`tenDangNhap`),
        KEY `idx_thoiGian` (`thoiGian`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$isAdmin = isset($_SESSION['user']['quyen']) && $_SESSION['user']['quyen'] === 'admin';
$currentUser = $_SESSION['user']['tenDangNhap'] ?? null;

// Yêu cầu đăng nhập cho mọi hành động
if (!$currentUser) {
    echo json_encode(['status' => 'error', 'message' => 'Chưa đăng nhập']);
    exit();
}

// ── Gửi tin nhắn ────────────────────────────────────────────────
if ($action === 'send' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $noiDung = trim($_POST['noiDung'] ?? '');
    $tenDangNhap = $isAdmin ? (trim($_POST['tenDangNhap'] ?? '')) : $currentUser;

    if ($noiDung === '' || $tenDangNhap === '') {
        echo json_encode(['status' => 'error', 'message' => 'Nội dung không được trống']);
        exit();
    }

    $nguoiGui = $isAdmin ? 'admin' : $currentUser;

    // Đánh dấu đã đọc cho tin nhắn phía đối phương khi mình gửi
    if ($isAdmin) {
        $db->execute(
            "UPDATE tin_nhan SET daDoc = 1 WHERE tenDangNhap = ? AND nguoiGui != 'admin'",
            [$tenDangNhap]
        );
    } else {
        $db->execute(
            "UPDATE tin_nhan SET daDoc = 1 WHERE tenDangNhap = ? AND nguoiGui = 'admin'",
            [$currentUser]
        );
    }

    $db->execute(
        "INSERT INTO tin_nhan (tenDangNhap, nguoiGui, noiDung) VALUES (?, ?, ?)",
        [$tenDangNhap, $nguoiGui, $noiDung]
    );

    $id = $db->insert_id();
    echo json_encode(['status' => 'success', 'id' => $id]);
    exit();
}

// ── Lấy tin nhắn (polling) ───────────────────────────────────────
if ($action === 'get_messages') {
    $tenDangNhap = $isAdmin ? (trim($_GET['tenDangNhap'] ?? '')) : $currentUser;
    $lastId = (int)($_GET['last_id'] ?? 0);

    if ($tenDangNhap === '') {
        echo json_encode(['status' => 'error', 'message' => 'Thiếu tham số']);
        exit();
    }

    // Đánh dấu đã đọc tin nhắn vừa lấy
    if ($isAdmin) {
        $db->execute(
            "UPDATE tin_nhan SET daDoc = 1 WHERE tenDangNhap = ? AND nguoiGui != 'admin' AND daDoc = 0",
            [$tenDangNhap]
        );
    } else {
        $db->execute(
            "UPDATE tin_nhan SET daDoc = 1 WHERE tenDangNhap = ? AND nguoiGui = 'admin' AND daDoc = 0",
            [$currentUser]
        );
    }

    $rows = $db->select(
        "SELECT id, nguoiGui, noiDung, thoiGian, daDoc
         FROM tin_nhan
         WHERE tenDangNhap = ? AND id > ?
         ORDER BY thoiGian ASC
         LIMIT 50",
        [$tenDangNhap, $lastId]
    );

    echo json_encode(['status' => 'success', 'messages' => $rows]);
    exit();
}

// ── Lấy lịch sử tin nhắn lần đầu ────────────────────────────────
if ($action === 'get_history') {
    $tenDangNhap = $isAdmin ? (trim($_GET['tenDangNhap'] ?? '')) : $currentUser;

    if ($tenDangNhap === '') {
        echo json_encode(['status' => 'error', 'message' => 'Thiếu tham số']);
        exit();
    }

    $rows = $db->select(
        "SELECT id, nguoiGui, noiDung, thoiGian, daDoc
         FROM tin_nhan
         WHERE tenDangNhap = ?
         ORDER BY thoiGian ASC
         LIMIT 100",
        [$tenDangNhap]
    );

    // Đánh dấu đã đọc
    if ($isAdmin) {
        $db->execute(
            "UPDATE tin_nhan SET daDoc = 1 WHERE tenDangNhap = ? AND nguoiGui != 'admin'",
            [$tenDangNhap]
        );
    } else {
        $db->execute(
            "UPDATE tin_nhan SET daDoc = 1 WHERE tenDangNhap = ? AND nguoiGui = 'admin'",
            [$currentUser]
        );
    }

    echo json_encode(['status' => 'success', 'messages' => $rows]);
    exit();
}

// ── Admin: lấy danh sách cuộc hội thoại ─────────────────────────
if ($action === 'get_conversations' && $isAdmin) {
    $rows = $db->select(
        "SELECT t.tenDangNhap,
                MAX(t.thoiGian) AS lastTime,
                (SELECT noiDung FROM tin_nhan WHERE tenDangNhap = t.tenDangNhap ORDER BY thoiGian DESC LIMIT 1) AS lastMsg,
                SUM(CASE WHEN t.daDoc = 0 AND t.nguoiGui != 'admin' THEN 1 ELSE 0 END) AS unread
         FROM tin_nhan t
         GROUP BY t.tenDangNhap
         ORDER BY lastTime DESC"
    );
    echo json_encode(['status' => 'success', 'conversations' => $rows]);
    exit();
}

// ── Đếm tin nhắn chưa đọc (dùng cho badge) ──────────────────────
if ($action === 'unread_count') {
    if ($isAdmin) {
        $result = $db->select(
            "SELECT COUNT(*) as total FROM tin_nhan WHERE daDoc = 0 AND nguoiGui != 'admin'"
        );
    } else {
        $result = $db->select(
            "SELECT COUNT(*) as total FROM tin_nhan WHERE tenDangNhap = ? AND daDoc = 0 AND nguoiGui = 'admin'",
            [$currentUser]
        );
    }
    echo json_encode(['status' => 'success', 'count' => (int)($result[0]['total'] ?? 0)]);
    exit();
}

echo json_encode(['status' => 'error', 'message' => 'Hành động không hợp lệ']);
