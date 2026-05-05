<?php
// Bật báo lỗi để hỗ trợ debug trong quá trình phát triển
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (session_status() === PHP_SESSION_NONE) session_start();

// --- BƯỚC 1: KIỂM TRA BẢO MẬT ---
// Chỉ cho phép tài khoản có quyền 'admin' truy cập
if (!isset($_SESSION['user']) || $_SESSION['user']['quyen'] !== 'admin') {
    header("Location: index.php");
    exit();
}

require_once "database.php";
$db = new Database();

// --- BƯỚC 2: XỬ LÝ CẬP NHẬT THÔNG TIN KHÁCH HÀNG (POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_customer') {
    $id_user = $_POST['id_user'];
    $email = trim($_POST['email']);
    $soDienThoai = trim($_POST['soDienThoai']);
    $diaChi = trim($_POST['diaChi']);
    
    // Nếu để trống SĐT hoặc Địa chỉ, chuyển thành null để database lưu đẹp hơn
    $soDienThoai = !empty($soDienThoai) ? $soDienThoai : null;
    $diaChi = !empty($diaChi) ? $diaChi : null;

    $params = [$email, $soDienThoai, $diaChi, $id_user];
    $sql_update = "UPDATE nguoidung SET email = ?, soDienThoai = ?, diaChi = ? WHERE id_user = ? AND quyen = 'user'";
    
    if ($db->execute($sql_update, $params)) {
        header("Location: admin_users.php?msg=Cập nhật khách hàng thành công!");
        exit();
    }
}

// --- BƯỚC 3: XỬ LÝ TÌM KIẾM VÀ TRUY VẤN DANH SÁCH USER ---
$searchKeyword = "";
$whereClause = "WHERE quyen = 'user'";
$params = [];

if (isset($_GET['search']) && trim($_GET['search']) !== '') {
    $searchKeyword = trim($_GET['search']);
    // Tìm kiếm tương đối (LIKE) theo họ tên hoặc số điện thoại
    $whereClause .= " AND (hoTen LIKE ? OR soDienThoai LIKE ?)";
    $params = ["%$searchKeyword%", "%$searchKeyword%"];
}

$sql = "SELECT * FROM nguoidung $whereClause ORDER BY id_user DESC";
$customers = $db->select($sql, $params);

include_once "admin_header.php";
?>

<style>
    /* CSS Định dạng Badge trạng thái khách hàng */
    .status-badge { padding: 5px 12px; border-radius: 20px; font-size: 0.85rem; font-weight: 600; display: inline-block;}
    .status-good { background: #d4edda; color: #155724; }    /* Xanh lá: Khách uy tín */
    .status-bad { background: #f8d7da; color: #721c24; }     /* Đỏ: Khách nợ đồ/trễ hạn */
    .status-info { background: #cce5ff; color: #004085; }    /* Xanh nước: Khách cũ lâu chưa quay lại */
    .status-warning { background: #fff3cd; color: #856404; } /* Vàng: Khách mới chưa có đơn */
    
    .customer-card { transition: 0.3s; border-bottom: 1px solid #eee; }
    .customer-card:hover { box-shadow: 0 5px 15px rgba(0,0,0,0.1); z-index: 1; position: relative; }
    .cus-avatar { width: 45px; height: 45px; border-radius: 50%; object-fit: cover; border: 1px solid #ddd; background-color: #f1f1f1;}
    .empty-info { color: #aaa; font-style: italic; font-size: 0.85rem; }
</style>

<main class="content" style="margin-top: 100px; min-height: 80vh;">
    <div class="container-fluid p-4">
        
        <?php if(isset($_GET['msg'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?= htmlspecialchars($_GET['msg']) ?>
                <button type="button" class="close" data-dismiss="alert">&times;</button>
            </div>
        <?php endif; ?>

        <div class="row mb-4 align-items-center">
            <div class="col-md-5">
                <h2 class="font-weight-bold mb-0">QUẢN LÝ KHÁCH HÀNG (Tổng: <?= count($customers) ?>)</h2>
            </div>
            <div class="col-md-7 text-right">
                <form method="GET" action="admin_users.php" class="form-inline justify-content-end">
                    <?php if ($searchKeyword !== ''): ?>
                        <span class="mr-3">
                            Kết quả cho: <strong><?= htmlspecialchars($searchKeyword) ?></strong>
                            <a href="admin_users.php" class="text-danger ml-2" title="Xóa tìm kiếm"><i class="fa fa-times-circle"></i> Xóa</a>
                        </span>
                    <?php endif; ?>
                    <div class="input-group" style="width: 300px;">
                        <input type="text" name="search" class="form-control" 
                               style="background-color: #e9ecef; border: 1px solid #ced4da;" 
                               placeholder="Tìm tên hoặc SĐT..." 
                               value="<?= htmlspecialchars($searchKeyword) ?>">
                        <div class="input-group-append">
                            <button class="btn btn-secondary" type="submit">
                                <i class="fa fa-search"></i>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="card shadow-sm border-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0 text-center">
                    <thead class="thead-dark">
                        <tr>
                            <th>STT</th>
                            <th class="text-left">Khách Hàng</th>
                            <th>Email</th>
                            <th class="text-left">Liên Hệ</th>
                            <th>Số Đơn</th>
                            <th>Xếp Loại</th>
                            <th>Thao Tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($customers) > 0): ?>
                            <?php 
                            $stt = 1; 
                            $modals_html = ""; // Biến tạm lưu mã HTML của các Modal để render cuối trang
                            $today_date = strtotime(date('Y-m-d'));

                            foreach ($customers as $cus): 
                                // 1. Lấy số lượng đơn hàng của khách
                                $order_data = $db->select("SELECT COUNT(*) as total FROM don_hang WHERE tenDangNhap = ?", [$cus['tenDangNhap']]);
                                $order_count = (!empty($order_data)) ? $order_data[0]['total'] : 0;

                                // 2. Kiểm tra danh tiếng: Có đơn nào đang quá hạn không?
                                $bad_data = $db->select("SELECT COUNT(*) as bad FROM don_hang WHERE tenDangNhap = ? AND (trangThai = 'QuaHan' OR (trangThai IN ('ChoXacNhan', 'DaDatCoc', 'DangThue') AND ngayTraDuKien < CURDATE()))", [$cus['tenDangNhap']]);
                                $is_bad = (!empty($bad_data) && $bad_data[0]['bad'] > 0);

                                // 3. Tính ngày từ lần thuê cuối (để nhắc khách quay lại nếu > 30 ngày)
                                $days_since_last_order = 0;
                                if ($order_count > 0) {
                                    $latest_order = $db->select("SELECT ngayTao FROM don_hang WHERE tenDangNhap = ? ORDER BY ngayTao DESC LIMIT 1", [$cus['tenDangNhap']]);
                                    if (!empty($latest_order)) {
                                        $last_date = strtotime($latest_order[0]['ngayTao']);
                                        $days_since_last_order = floor(($today_date - $last_date) / (60 * 60 * 24));
                                    }
                                }

                                // 4. LOGIC XẾP LOẠI TỰ ĐỘNG
                                if ($order_count == 0) {
                                    $status_text = "Mới - Chưa Có Đơn"; $status_class = "status-warning";
                                } elseif ($is_bad) {
                                    $status_text = "Có Đơn Trễ Hẹn"; $status_class = "status-bad";
                                } elseif ($days_since_last_order >= 30) {
                                    $status_text = "Lâu Chưa Quay Lại"; $status_class = "status-info";
                                } else {
                                    $status_text = "Hoàn Thành Tốt"; $status_class = "status-good";
                                }

                                // Xử lý hiển thị ảnh đại diện
                                $avatar_db = trim($cus['anhDaiDien'] ?? '');
                                $img_src = !empty($avatar_db) ? 'hinh/' . $avatar_db : 'hinh/logo.jpeg'; 
                            ?>
                            <tr class="customer-card">
                                <td><strong>#<?= $stt ?></strong></td>
                                <td class="text-left">
                                    <div class="d-flex align-items-center">
                                        <img src="<?= htmlspecialchars($img_src) ?>" class="cus-avatar mr-3">
                                        <div>
                                            <div class="font-weight-bold"><?= htmlspecialchars($cus['hoTen'] ?: $cus['tenDangNhap']) ?></div>
                                            <small class="text-muted">@<?= $cus['tenDangNhap'] ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td><small><?= htmlspecialchars($cus['email']) ?></small></td>
                                <td class="text-left">
                                    <div style="font-size: 0.85rem;">
                                        <i class="fa fa-phone mr-1"></i> <?= $cus['soDienThoai'] ?: '<span class="empty-info">Trống</span>' ?><br>
                                        <i class="fa fa-map-marker mr-1"></i> <?= $cus['diaChi'] ?: '<span class="empty-info">Trống</span>' ?>
                                    </div>
                                </td>
                                <td><span class="badge badge-light border"><?= $order_count ?> đơn</span></td>
                                <td><span class="status-badge <?= $status_class ?>"><?= $status_text ?></span></td>
                                <td>
                                    <div class="btn-group">
                                        <button class="btn btn-sm btn-outline-secondary dropdown-toggle" data-toggle="dropdown">Xử lý</button>
                                        <div class="dropdown-menu">
                                            <a class="dropdown-item" href="#" data-toggle="modal" data-target="#viewOrders<?= $cus['id_user'] ?>">Lịch sử thuê</a>
                                            <a class="dropdown-item" href="#" data-toggle="modal" data-target="#editCustomer<?= $cus['id_user'] ?>">Sửa thông tin</a>
                                            <div class="dropdown-divider"></div>
                                            <a class="dropdown-item text-danger" href="delete_customer.php?id=<?= $cus['id_user'] ?>" onclick="return confirm('Xóa khách hàng này?')">Xóa</a>
                                        </div>
                                    </div>
                                </td>
                            </tr>

                            <?php 
                            // Dùng Output Buffering để thu thập HTML của các Modal, tránh làm vỡ layout bảng
                            ob_start();
                            ?>
                            <div class="modal fade" id="viewOrders<?= $cus['id_user'] ?>" tabindex="-1">
                                <div class="modal-dialog modal-lg">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title">Lịch sử: <?= htmlspecialchars($cus['hoTen']) ?></h5>
                                            <button class="close" data-dismiss="modal">&times;</button>
                                        </div>
                                        <div class="modal-body p-0">
                                            <table class="table mb-0 small">
                                                <thead><tr><th>Mã Đơn</th><th>Ngày Thuê</th><th>Hạn Trả</th><th>Trạng Thái</th></tr></thead>
                                                <tbody>
                                                    <?php 
                                                    $history = $db->select("SELECT * FROM don_hang WHERE tenDangNhap = ? ORDER BY ngayTao DESC", [$cus['tenDangNhap']]);
                                                    foreach($history as $h): ?>
                                                        <tr>
                                                            <td>#<?= $h['id_don_hang'] ?></td>
                                                            <td><?= date('d/m/Y', strtotime($h['ngayTao'])) ?></td>
                                                            <td><?= date('d/m/Y', strtotime($h['ngayTraDuKien'])) ?></td>
                                                            <td><?= $h['trangThai'] ?></td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="modal fade" id="editCustomer<?= $cus['id_user'] ?>" tabindex="-1">
                                <div class="modal-dialog">
                                    <form class="modal-content" method="POST">
                                        <input type="hidden" name="action" value="edit_customer">
                                        <input type="hidden" name="id_user" value="<?= $cus['id_user'] ?>">
                                        <div class="modal-header"><h5 class="modal-title">Sửa khách hàng</h5></div>
                                        <div class="modal-body">
                                            <div class="form-group"><label>Email</label><input type="email" name="email" class="form-control" value="<?= $cus['email'] ?>" required></div>
                                            <div class="form-group"><label>SĐT</label><input type="text" name="soDienThoai" class="form-control" value="<?= $cus['soDienThoai'] ?>"></div>
                                            <div class="form-group"><label>Địa chỉ</label><textarea name="diaChi" class="form-control"><?= $cus['diaChi'] ?></textarea></div>
                                        </div>
                                        <div class="modal-footer"><button type="submit" class="btn btn-primary">Lưu</button></div>
                                    </form>
                                </div>
                            </div>
                            <?php 
                            $modals_html .= ob_get_clean(); 
                            $stt++; 
                            endforeach; 
                            ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center py-4 font-italic text-muted">Không tìm thấy khách hàng nào phù hợp với từ khóa!</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<?= isset($modals_html) ? $modals_html : '' ?>
<?php include 'footer.php'; ?>