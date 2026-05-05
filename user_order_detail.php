<?php
// --- KHỞI TẠO VÀ BẢO MẬT ---
session_start();
require_once 'database.php';
$db = new Database();

// 1. Kiểm tra đăng nhập: Nếu chưa đăng nhập thì không được xem chi tiết đơn
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

// Lấy mã đơn hàng từ URL và tên đăng nhập của người đang truy cập
$id_don_hang = $_GET['id'] ?? '';
$tenDangNhap = $_SESSION['user']['tenDangNhap'];

// 2. TRUY VẤN THÔNG TIN ĐƠN HÀNG
// Bảo mật: Chỉ lấy đơn hàng nếu ID đó khớp với tên đăng nhập của chính người dùng này
$sqlOrder = "SELECT * FROM don_hang WHERE id_don_hang = ? AND tenDangNhap = ?";
$orderList = $db->select($sqlOrder, [$id_don_hang, $tenDangNhap]);

// Nếu đơn hàng không tồn tại hoặc không phải của user này, báo lỗi và quay lại
if (empty($orderList)) {
    echo "<script>alert('Không tìm thấy đơn hàng hoặc bạn không có quyền xem!'); window.location.href='my-orders.php';</script>";
    exit();
}

$order = $orderList[0];

// 3. TRUY VẤN DANH SÁCH SẢN PHẨM TRONG ĐƠN (Join 3 bảng)
$sqlDetails = "SELECT ct.*, q.tenQuanAo, q.hinhQuanAo, v.kichThuoc 
               FROM chi_tiet_don_hang ct
               JOIN quanao_variants v ON ct.id_variant = v.id_variant
               JOIN quanao q ON v.maQuanAo = q.maQuanAo
               WHERE ct.id_don_hang = ?";
$details = $db->select($sqlDetails, [$id_don_hang]);

include 'header.php';
?>

<div class="container" style="margin-top: 100px; margin-bottom: 60px; min-height: 50vh;">
    <div class="mb-3">
        <a href="my-orders.php" class="text-dark text-decoration-none"><i class="fa fa-angle-left mr-1"></i> Quay lại danh sách đơn hàng</a>
    </div>
    
    <div class="row">
        <div class="col-lg-8">
            <h4 class="font-weight-bold mb-3">Chi Tiết Đơn Hàng #<?= $id_don_hang ?></h4>
            <div class="card shadow-sm border-0">
                <div class="card-body p-0">
                    <?php foreach ($details as $row): ?>
                    <div class="d-flex align-items-center border-bottom p-3">
                        <img src="./hinh/<?= $row['hinhQuanAo'] ?>" style="width: 80px; height: 100px; object-fit: cover; border-radius: 6px; border: 1px solid #eee;" class="mr-3">
                        
                        <div class="flex-grow-1">
                            <h6 class="font-weight-bold mb-1"><?= htmlspecialchars($row['tenQuanAo']) ?></h6>
                            <div class="mb-1"><span class="badge badge-dark">Size: <?= $row['kichThuoc'] ?></span></div>
                            <div class="text-muted small">Lịch thuê: <?= date('d/m/Y', strtotime($row['ngayThue'])) ?> đến <?= date('d/m/Y', strtotime($row['ngayTraDuKien'])) ?></div>
                        </div>
                        
                        <div class="text-right">
                            <span class="font-weight-bold"><?= number_format($row['giaThueTaiThoiDiem']) ?>đ</span><br>
                            <span class="text-muted small">x1</span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        
        <div class="col-lg-4 mt-4 mt-lg-0">
            <h4 class="font-weight-bold mb-3">Tóm Tắt</h4>
            <div class="card shadow-sm border-0 p-3 bg-light" style="border-radius: 8px;">
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Tổng tiền thuê:</span>
                    <span class="font-weight-bold"><?= number_format($order['tongTienThue']) ?>đ</span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Tiền cọc:</span>
                    <span class="font-weight-bold text-danger">+ <?= number_format($order['tienCoc']) ?>đ</span>
                </div>
                <hr>
                <div class="d-flex justify-content-between">
                    <span class="text-dark font-weight-bold">Tổng thanh toán:</span>
                    <span class="font-weight-bold" style="font-size: 1.2rem; color: #e62117;"><?= number_format($order['tongTienThue'] + $order['tienCoc']) ?>đ</span>
                </div>
                
                <div class="mt-4">
                    <h6 class="font-weight-bold border-bottom pb-2"><i class="fa fa-map-marker mr-1"></i> Thông tin nhận hàng</h6>
                    <p class="small text-muted mb-0" style="line-height: 1.6;">
                        <?= nl2br(htmlspecialchars($order['ghiChu'])) ?>
                    </p>
                </div>
                
                <div class="mt-3 p-2 text-center rounded bg-white border">
                    <span class="small font-weight-bold text-uppercase">Trạng thái: </span>
                    <span class="badge badge-info"><?= $order['trangThai'] ?></span>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>