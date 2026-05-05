<?php
session_start();
require_once 'database.php';
$db = new Database();

$id = $_GET['id'] ?? '';

// Lấy thông tin đơn hàng
$order = $db->select("SELECT * FROM don_hang WHERE id_don_hang = ?", [$id])[0];

// Lấy danh sách món đồ trong đơn
$sql = "SELECT ct.*, q.tenQuanAo, q.hinhQuanAo, v.kichThuoc 
        FROM chi_tiet_don_hang ct
        JOIN quanao_variants v ON ct.id_variant = v.id_variant
        JOIN quanao q ON v.maQuanAo = q.maQuanAo
        WHERE ct.id_don_hang = ?";
$details = $db->select($sql, [$id]);

include 'admin_header.php';
?>

<div class="container" style="margin-top: 120px; margin-bottom: 50px;">
    <div class="row">
        <div class="col-md-8">
            <h4 class="font-weight-bold mb-4">CHI TIẾT ĐƠN HÀNG #<?= $id ?></h4>
            <div class="card shadow-sm border-0 p-3">
                <?php foreach ($details as $row): ?>
                <div class="d-flex align-items-center border-bottom py-3">
                    <img src="./hinh/<?= $row['hinhQuanAo'] ?>" style="width: 70px; height: 90px; object-fit: cover;" class="rounded mr-3">
                    <div class="flex-grow-1">
                        <h6 class="font-weight-bold mb-1"><?= $row['tenQuanAo'] ?></h6>
                        <span class="badge badge-dark">Size: <?= $row['kichThuoc'] ?></span>
                        <div class="text-muted small">Giá thuê lúc đặt: <?= number_format($row['giaThueTaiThoiDiem']) ?>đ</div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <a href="admin_orders.php" class="btn btn-secondary mt-4"><i class="fa fa-arrow-left"></i> Quay lại danh sách</a>
        </div>
        
        <div class="col-md-4">
            <h4 class="font-weight-bold mb-4">THÔNG TIN KHÁCH</h4>
            <div class="card shadow-sm border-0 p-3 bg-light">
                <p><?= nl2br(htmlspecialchars($order['ghiChu'])) ?></p>
                <hr>
                <div class="d-flex justify-content-between">
                    <span>Tiền thuê:</span>
                    <span class="font-weight-bold"><?= number_format($order['tongTienThue']) ?>đ</span>
                </div>
                <div class="d-flex justify-content-between text-danger">
                    <span>Tiền cọc:</span>
                    <span class="font-weight-bold"><?= number_format($order['tienCoc']) ?>đ</span>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>