<?php
session_start();
require_once 'database.php';
$db = new Database();

// --- 1. XỬ LÝ CẬP NHẬT TRẠNG THÁI ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $order_id = (int)$_POST['id_don_hang'];
    $next_status = $_POST['next_status'];

    $sql_update = "UPDATE don_hang SET trangThai = ? WHERE id_don_hang = ?";
    $affected = $db->execute($sql_update, [$next_status, $order_id]);

    if ($affected > 0) {
        $_SESSION['msg'] = "✅ Cập nhật đơn hàng #$order_id thành công!";
    } else {
        $_SESSION['err'] = "❌ Cập nhật thất bại.";
    }
    
    $redirect_url = "admin_orders.php?status=" . $_POST['current_tab'];
    if(!empty($_POST['current_search'])) $redirect_url .= "&search=" . urlencode($_POST['current_search']);
    
    header("Location: $redirect_url");
    exit();
}

// --- 2. CẤU HÌNH TABS (Thêm tab 'all') ---
$current_tab = isset($_GET['status']) ? $_GET['status'] : 'all'; // Mặc định chọn tab 'Tất cả'
$search_keyword = isset($_GET['search']) ? trim($_GET['search']) : '';

$tabs = [
    'all'           => ['label' => 'Tất cả', 'color' => 'dark', 'icon' => 'fa-list-ul'],
    'ChoXacNhanCoc' => ['label' => 'Chờ duyệt cọc', 'color' => 'warning', 'icon' => 'fa-hourglass-start'],
    'ChoLayDo'      => ['label' => 'Chờ lấy đồ', 'color' => 'info', 'icon' => 'fa-box'],
    'DangThue'      => ['label' => 'Đang thuê', 'color' => 'primary', 'icon' => 'fa-tshirt'],
    'DaTra'         => ['label' => 'Đã trả', 'color' => 'success', 'icon' => 'fa-check-circle'],
    'DaHuy'         => ['label' => 'Đã hủy', 'color' => 'secondary', 'icon' => 'fa-times']
];

// --- 3. XÂY DỰNG TRUY VẤN SQL ĐỘNG ---
$params = [];
$where_clauses = [];

// Nếu không phải tab 'Tất cả', thêm điều kiện lọc theo trạng thái
if ($current_tab !== 'all') {
    $where_clauses[] = "d.trangThai = ?";
    $params[] = $current_tab;
}

// Thêm điều kiện tìm kiếm nếu có
if (!empty($search_keyword)) {
    $where_clauses[] = "(d.id_don_hang LIKE ? OR n.hoTen LIKE ? OR n.soDienThoai LIKE ?)";
    $search_param = "%$search_keyword%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

$where_sql = "";
if (!empty($where_clauses)) {
    $where_sql = " WHERE " . implode(" AND ", $where_clauses);
}

$sql = "SELECT d.*, n.hoTen, n.soDienThoai 
        FROM don_hang d 
        JOIN nguoidung n ON d.tenDangNhap = n.tenDangNhap 
        $where_sql
        ORDER BY d.ngayTao DESC";

$orders = $db->select($sql, $params);

include_once "admin_header.php"; 
?>

<style>
    .nav-pills .nav-link { color: #6c757d; font-weight: 600; border-radius: 10px; padding: 12px 20px; transition: 0.3s; background: #fff; margin-right: 8px; border: 1px solid #eee; margin-bottom: 10px; }
    .nav-pills .nav-link.active { background-color: #e62117 !important; color: white !important; border-color: #e62117; box-shadow: 0 4px 15px rgba(230, 33, 23, 0.2); }
    .status-label { font-weight: 800; text-transform: uppercase; font-size: 0.72rem; letter-spacing: 0.5px; }
    .order-table-card { border: none; border-radius: 15px; box-shadow: 0 5px 25px rgba(0,0,0,0.05); }
</style>

<main class="content" style="margin-top: 100px; min-height: 80vh;">
    <div class="container-fluid p-4">
        
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
            <div>
                <h2 class="fw-bold mb-1"><i class="fa fa-shopping-bag me-2 text-danger"></i>ĐƠN HÀNG AURA</h2>
            </div>
            <a href="admin_create_order.php" class="btn btn-danger px-4 py-2 fw-bold shadow-sm" style="border-radius: 10px;">
                <i class="fa fa-plus-circle me-2"></i>TẠO ĐƠN HÀNG
            </a>
        </div>

        <div class="row g-3 mb-4 align-items-center">
            <div class="col-xl-9">
                <ul class="nav nav-pills flex-nowrap overflow-auto pb-1" style="white-space: nowrap;">
                    <?php foreach ($tabs as $key => $tab): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= $current_tab == $key ? 'active' : '' ?>" 
                               href="admin_orders.php?status=<?= $key ?><?= !empty($search_keyword) ? '&search='.urlencode($search_keyword) : '' ?>">
                                <i class="fa <?= $tab['icon'] ?> me-2"></i><?= $tab['label'] ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <div class="col-xl-3">
                <form method="GET" class="ms-auto">
                    <input type="hidden" name="status" value="<?= $current_tab ?>">
                    <div class="input-group shadow-sm" style="border-radius: 10px; overflow: hidden;">
                        <input type="text" name="search" class="form-control border-0 px-3" 
                               placeholder="Tìm mã, tên khách..." value="<?= htmlspecialchars($search_keyword) ?>">
                        <button class="btn btn-white border-0 text-muted" type="submit">
                            <i class="fa fa-search"></i>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card order-table-card">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light text-muted">
                            <tr>
                                <th class="ps-4 py-3">Mã đơn</th>
                                <th>Khách hàng</th>
                                <th>Lịch thuê</th>
                                <th>Tổng tiền</th>
                                <th>Trạng thái</th>
                                <th class="text-center pe-4">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($orders)): ?>
                                <?php foreach ($orders as $o): ?>
                                    <tr>
                                        <td class="ps-4 fw-bold text-danger">#<?= $o['id_don_hang'] ?></td>
                                        <td>
                                            <div class="fw-bold"><?= htmlspecialchars($o['hoTen']) ?></div>
                                            <div class="small text-muted"><?= $o['soDienThoai'] ?></div>
                                        </td>
                                        <td>
                                            <div class="small fw-bold text-primary"><?= date('d/m/Y', strtotime($o['ngayThue'])) ?></div>
                                            <div class="small text-muted"><?= date('d/m/Y', strtotime($o['ngayTraDuKien'])) ?></div>
                                        </td>
                                        <td>
                                            <div class="fw-bold text-success"><?= number_format($o['tongTienThue']) ?>đ</div>
                                        </td>
                                        <td>
                                            <span class="status-label text-<?= $tabs[$o['trangThai']]['color'] ?>">
                                                <i class="fa fa-circle me-1 small"></i> <?= $tabs[$o['trangThai']]['label'] ?>
                                            </span>
                                        </td>
                                        <td class="text-center pe-4">
                                            <div class="btn-group">
                                                <a href="admin_order.php?id_don_hang=<?= $o['id_don_hang'] ?>" class="btn btn-sm btn-light border" title="Xem">
                                                    <i class="fa fa-eye"></i>
                                                </a>
                                                <?php if ($o['trangThai'] === 'ChoXacNhanCoc'): ?>
                                                    <button onclick="updateStatus(<?= $o['id_don_hang'] ?>, 'ChoLayDo')" class="btn btn-sm btn-warning fw-bold px-2">DUYỆT</button>
                                                <?php elseif ($o['trangThai'] === 'ChoLayDo'): ?>
                                                    <button onclick="updateStatus(<?= $o['id_don_hang'] ?>, 'DangThue')" class="btn btn-sm btn-info text-white fw-bold px-2">GIAO</button>
                                                <?php elseif ($o['trangThai'] === 'DangThue'): ?>
                                                    <button onclick="updateStatus(<?= $o['id_don_hang'] ?>, 'DaTra')" class="btn btn-sm btn-success fw-bold px-2">TRẢ</button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="6" class="text-center py-5 text-muted">Không có dữ liệu.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</main>

<form id="statusForm" method="POST" style="display: none;">
    <input type="hidden" name="action" value="update_status">
    <input type="hidden" name="id_don_hang" id="input_order_id">
    <input type="hidden" name="next_status" id="input_next_status">
    <input type="hidden" name="current_tab" value="<?= $current_tab ?>">
    <input type="hidden" name="current_search" value="<?= htmlspecialchars($search_keyword) ?>">
</form>

<script>
function updateStatus(orderId, nextStatus) {
    if (confirm("Xác nhận chuyển trạng thái cho đơn hàng #" + orderId + "?")) {
        document.getElementById('input_order_id').value = orderId;
        document.getElementById('input_next_status').value = nextStatus;
        document.getElementById('statusForm').submit();
    }
}
</script>

<?php include_once "footer.php"; ?>