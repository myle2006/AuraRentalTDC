<?php
session_start();
require_once 'database.php';
$db = new Database();

// Kiểm tra quyền truy cập (Bảo mật)
if(!isset($_SESSION['user']['vaiTro']) || $_SESSION['user']['vaiTro'] != 1) {
    header("Location: index.php");
    exit();
}

// LẤY SỐ LIỆU THỐNG KÊ (Dựa trên logic file cũ của bạn)
$total_orders = $db->select("SELECT COUNT(*) as total FROM don_hang")[0]['total'];
$pending_orders = $db->select("SELECT COUNT(*) as total FROM don_hang WHERE trangThai = 'ChoXacNhanCoc'")[0]['total'];
$revenue = $db->select("SELECT SUM(tongTienThue) as total FROM don_hang WHERE trangThai != 'DaHuy'")[0]['total'];
$total_users = $db->select("SELECT COUNT(*) as total FROM nguoidung")[0]['total'];

include_once "admin_header.php"; 
?>

<style>
    .stat-card { border: none; border-radius: 15px; transition: all 0.3s ease; overflow: hidden; }
    .stat-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.1) !important; }
    .icon-box { width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; }
    .quick-link { border-radius: 12px; padding: 20px; text-decoration: none; color: #2b2b2b; background: #fff; border: 1px solid #eee; display: block; transition: 0.3s; }
    .quick-link:hover { background: #e62117; color: #fff; border-color: #e62117; }
</style>

<main class="content" style="margin-top: 80px; min-height: 90vh; background-color: #f8f9fa;">
    <div class="container-fluid p-4">
        <div class="row mb-4">
            <div class="col-12">
                <h3 class="fw-bold text-dark">Tổng quan hệ thống</h3>
                <p class="text-muted small">Chào mừng trở lại, Admin. Đây là tình hình kinh doanh của Aura Rental hôm nay.</p>
            </div>
        </div>

        <div class="row g-4 mb-5">
            <div class="col-md-3">
                <div class="card stat-card shadow-sm h-100 p-3">
                    <div class="d-flex align-items-center">
                        <div class="icon-box bg-warning bg-opacity-10 text-warning me-3"><i class="fa fa-hourglass-half"></i></div>
                        <div>
                            <div class="text-muted small fw-bold">CHỜ DUYỆT CỌC</div>
                            <h4 class="mb-0 fw-bold"><?= $pending_orders ?></h4>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card shadow-sm h-100 p-3">
                    <div class="d-flex align-items-center">
                        <div class="icon-box bg-primary bg-opacity-10 text-primary me-3"><i class="fa fa-shopping-cart"></i></div>
                        <div>
                            <div class="text-muted small fw-bold">TỔNG ĐƠN HÀNG</div>
                            <h4 class="mb-0 fw-bold"><?= $total_orders ?></h4>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card shadow-sm h-100 p-3">
                    <div class="d-flex align-items-center">
                        <div class="icon-box bg-success bg-opacity-10 text-success me-3"><i class="fa fa-money-bill-trend-up"></i></div>
                        <div>
                            <div class="text-muted small fw-bold">DOANH THU</div>
                            <h4 class="mb-0 fw-bold"><?= number_format($revenue) ?>đ</h4>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card shadow-sm h-100 p-3">
                    <div class="d-flex align-items-center">
                        <div class="icon-box bg-danger bg-opacity-10 text-danger me-3"><i class="fa fa-users"></i></div>
                        <div>
                            <div class="text-muted small fw-bold">NGƯỜI DÙNG</div>
                            <h4 class="mb-0 fw-bold"><?= $total_users ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm p-4 h-100" style="border-radius: 15px;">
                    <h5 class="fw-bold mb-4">Lối tắt quản lý</h5>
                    <div class="row g-3">
                        <div class="col-6">
                            <a href="crud_aura.php" class="quick-link text-center shadow-sm">
                                <i class="fa fa-tshirt fs-3 mb-2"></i><br><small>Sản phẩm</small>
                            </a>
                        </div>
                        <div class="col-6">
                            <a href="admin_orders.php" class="quick-link text-center shadow-sm">
                                <i class="fa fa-file-invoice fs-3 mb-2"></i><br><small>Đơn hàng</small>
                            </a>
                        </div>
                        <div class="col-6">
                            <a href="admin_schedule.php" class="quick-link text-center shadow-sm">
                                <i class="fa fa-calendar-alt fs-3 mb-2"></i><br><small>Lịch thuê</small>
                            </a>
                        </div>
                        <div class="col-6">
                            <a href="admin_users.php" class="quick-link text-center shadow-sm">
                                <i class="fa fa-user-gear fs-3 mb-2"></i><br><small>Người dùng</small>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card border-0 shadow-sm p-4 h-100" style="border-radius: 15px;">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h5 class="fw-bold mb-0">Đơn hàng mới nhất</h5>
                        <a href="admin_orders.php" class="btn btn-sm btn-light fw-bold text-danger">Xem tất cả</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="text-muted small">
                                <tr>
                                    <th>Mã đơn</th>
                                    <th>Khách hàng</th>
                                    <th>Ngày thuê</th>
                                    <th>Tổng tiền</th>
                                    <th>Trạng thái</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $recent_orders = $db->select("SELECT d.*, n.hoTen FROM don_hang d JOIN nguoidung n ON d.tenDangNhap = n.tenDangNhap ORDER BY d.ngayTao DESC LIMIT 5");
                                foreach($recent_orders as $ro): 
                                ?>
                                <tr>
                                    <td class="fw-bold text-danger">#<?= $ro['id_don_hang'] ?></td>
                                    <td><?= htmlspecialchars($ro['hoTen']) ?></td>
                                    <td class="small"><?= date('d/m/Y', strtotime($ro['ngayThue'])) ?></td>
                                    <td class="fw-bold"><?= number_format($ro['tongTienThue']) ?>đ</td>
                                    <td><span class="badge bg-danger bg-opacity-10 text-danger p-2 rounded-pill" style="font-size: 0.7rem;">Mới</span></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include_once "footer.php"; ?>