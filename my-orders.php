<?php
session_start();
require_once 'database.php';
$db = new Database();

// Yêu cầu đăng nhập mới được xem đơn hàng
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

$tenDangNhap = $_SESSION['user']['tenDangNhap'];

// Lấy danh sách đơn hàng của khách hàng này, sắp xếp mới nhất lên đầu
$sql = "SELECT * FROM don_hang WHERE tenDangNhap = ? ORDER BY ngayTao DESC";
$orders = $db->select($sql, [$tenDangNhap]);

// Hàm hiển thị Badge trạng thái
function getStatusBadge($status) {
    switch ($status) {
        case 'ChoXacNhan': return '<span class="badge badge-warning p-2">Chờ xác nhận</span>';
        case 'DaDatCoc':   return '<span class="badge badge-info p-2">Đã đặt cọc</span>';
        case 'DangThue':   return '<span class="badge badge-primary p-2">Đang thuê</span>';
        case 'DaTra':      return '<span class="badge badge-success p-2">Đã hoàn thành</span>';
        case 'QuaHan':     return '<span class="badge badge-danger p-2">Quá hạn trả</span>';
        case 'DaHuy':      return '<span class="badge badge-secondary p-2">Đã hủy</span>';
        default:           return '<span class="badge badge-light p-2">Không xác định</span>';
    }
}

include 'header.php';
?>

<style>
    .order-card { transition: 0.3s; border-radius: 8px; border: 1px solid #eee; }
    .order-card:hover { box-shadow: 0 4px 15px rgba(0,0,0,0.05); border-color: #ddd; }
    .order-header { background-color: #f8f9fa; border-bottom: 1px solid #eee; border-radius: 8px 8px 0 0; padding: 15px 20px; }
    .order-body { padding: 20px; }
    .total-price { font-size: 1.1rem; font-weight: bold; color: #e62117; }
</style>

<div class="container" style="margin-top: 100px; min-height: 60vh; margin-bottom: 50px;">
    <?php if (isset($_SESSION['success_msg'])): ?>
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <i class="fa fa-check-circle mr-2"></i> <?= $_SESSION['success_msg']; ?>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
        <?php unset($_SESSION['success_msg']); ?>
    <?php endif; ?>

    <h3 class="font-weight-bold mb-4"><i class="fa fa-box-open mr-2 text-danger"></i> Lịch sử thuê đồ của bạn</h3>

    <?php if (empty($orders)): ?>
        <div class="text-center p-5 bg-light rounded" style="border: 1px dashed #ccc;">
            <i class="fa fa-shopping-bag text-muted mb-3" style="font-size: 3rem;"></i>
            <h5 class="text-muted">Bạn chưa có đơn thuê đồ nào.</h5>
            <a href="products.php" class="btn btn-dark mt-3">Đi thuê ngay</a>
        </div>
    <?php else: ?>
        <div class="row">
            <?php foreach ($orders as $o): 
                $tongThanhToan = $o['tongTienThue'] + $o['tienCoc'];
            ?>
            <div class="col-12 mb-4">
                <div class="order-card bg-white">
                    <div class="order-header d-flex justify-content-between align-items-center">
                        <div>
                            <span class="font-weight-bold mr-3">Đơn hàng #<?= $o['id_don_hang'] ?></span>
                            <span class="text-muted small"><i class="fa fa-calendar-alt mr-1"></i> Ngày đặt: <?= date('d/m/Y H:i', strtotime($o['ngayTao'])) ?></span>
                        </div>
                        <div>
                            <?= getStatusBadge($o['trangThai']) ?>
                        </div>
                    </div>
                    <div class="order-body d-flex justify-content-between align-items-center flex-wrap">
                        <div class="mb-2">
                            <div class="mb-1"><i class="fa fa-calendar-check text-success mr-1"></i> <strong>Lịch thuê:</strong> <?= date('d/m/Y', strtotime($o['ngayThue'])) ?> <i class="fa fa-arrow-right mx-1 text-muted"></i> <?= date('d/m/Y', strtotime($o['ngayTraDuKien'])) ?></div>
                            <div class="text-muted small mt-2" style="max-width: 500px;">
<strong>Ghi chú:</strong><br>
<div class="mt-1">
    <?= !empty($o['ghiChu']) ? nl2br(htmlspecialchars($o['ghiChu'])) : 'Không có' ?>
</div>                            </div>
                        </div>
                        <div class="text-right">
                            <div class="text-muted small">Tổng thanh toán</div>
                            <div class="total-price mb-2"><?= number_format($tongThanhToan) ?> đ</div>
                            <a href="user_order_detail.php?id=<?= $o['id_don_hang'] ?>" class="btn btn-outline-dark btn-sm">Xem chi tiết đơn</a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>