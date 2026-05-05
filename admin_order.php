<?php
session_start();
require_once "database.php";
$db = new Database();

if (!isset($_GET['id_don_hang'])) {
    header("Location: admin_orders.php");
    exit();
}

$id_don_hang = (int)$_GET['id_don_hang'];

// --- 1. XỬ LÝ CẬP NHẬT TRẠNG THÁI (POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    
    // A. XỬ LÝ GIAO ĐỒ
    if ($_POST['action'] === 'giao_do') {
        $db->execute("UPDATE don_hang SET trangThai = 'DangThue' WHERE id_don_hang = ?", [$id_don_hang]);
        $_SESSION['message'] = "Đã xác nhận giao đồ. Đơn hàng chuyển sang trạng thái Đang thuê.";
    }
    
    // B. XỬ LÝ TRẢ ĐỒ
    elseif ($_POST['action'] === 'tra_do') {
        $tienPhat = (int)($_POST['tienPhat'] ?? 0);
        $ghiChuPhat = trim($_POST['ghiChuPhat'] ?? '');
        
        $orderInfo = $db->select("SELECT ghiChu FROM don_hang WHERE id_don_hang = ?", [$id_don_hang]);
        $newNote = (!empty($orderInfo) && isset($orderInfo[0]['ghiChu'])) ? $orderInfo[0]['ghiChu'] : '';
        
        if ($tienPhat > 0) {
            $newNote .= "\n[Phạt: " . number_format($tienPhat) . "đ - Lý do: $ghiChuPhat]";
        }

        $db->execute("UPDATE don_hang SET trangThai = 'DaTra', trangThaiCoc = 'DaHoanCoc', ngayTraThucTe = NOW(), tienPhat = ?, ghiChu = ? WHERE id_don_hang = ?", [$tienPhat, $newNote, $id_don_hang]);
        
        $items_to_update = $db->select("SELECT id_variant FROM chi_tiet_don_hang WHERE id_don_hang = ?", [$id_don_hang]);
        if (!empty($items_to_update)) {
            foreach ($items_to_update as $it) {
                $db->execute("UPDATE quanao_variants SET soLuong_DangThue = soLuong_DangThue - 1, soLuong_BaoTri = soLuong_BaoTri + 1 WHERE id_variant = ?", [$it['id_variant']]);
            }
        }
        
        $_SESSION['message'] = "Đã hoàn thành kết toán trả đồ và hoàn cọc cho khách.";
    }
    header("Location: admin_order.php?id_don_hang=$id_don_hang");
    exit();
}

// --- 2. LẤY DỮ LIỆU HIỂN THỊ CHUẨN ---
$sql_order = "SELECT d.*, n.hoTen, n.soDienThoai, n.email, n.diaChi FROM don_hang d JOIN nguoidung n ON d.tenDangNhap = n.tenDangNhap WHERE d.id_don_hang = ?";
$order = $db->select($sql_order, [$id_don_hang]);

if (empty($order)) { 
    echo "<div style='text-align:center; margin-top:50px; font-family: sans-serif;'><h3>Đơn hàng không tồn tại hoặc đã bị xóa.</h3><br><a href='admin_orders.php' style='padding: 10px 20px; background: #e62117; color: white; text-decoration: none; border-radius: 5px;'>Quay lại Danh sách</a></div>"; 
    exit(); 
}
$o = $order[0];

// SỬA LỖI 500: Đổi q.hinhAnh thành q.hinhQuanAo (cho đúng với database)
$sql_items = "SELECT q.tenQuanAo, q.mauSac, v.kichThuoc, q.hinhQuanAo as hinhAnh, ct.giaThueTaiThoiDiem, COUNT(ct.id_chi_tiet) as soLuong
              FROM chi_tiet_don_hang ct
              JOIN quanao_variants v ON ct.id_variant = v.id_variant
              JOIN quanao q ON v.maQuanAo = q.maQuanAo
              WHERE ct.id_don_hang = ?
              GROUP BY v.id_variant, q.tenQuanAo, q.mauSac, v.kichThuoc, q.hinhQuanAo, ct.giaThueTaiThoiDiem";
$items = $db->select($sql_items, [$id_don_hang]);
if ($items == false) $items = [];

include_once "admin_header.php";
?>

<style>
    .order-detail-wrapper { background: #f4f7f6; min-height: 100vh; padding-top: 90px; padding-bottom: 50px; }
    .card-aura { border: none; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.05); background: #fff; }
    .section-label { font-size: 13px; font-weight: 800; color: #adb5bd; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 15px; }
    .info-box { margin-bottom: 20px; }
    .info-box label { color: #6c757d; font-size: 14px; margin-bottom: 2px; display: block; }
    .info-box span { font-weight: 700; color: #333; font-size: 15px; }
    
    .status-badge { padding: 8px 18px; border-radius: 30px; font-weight: 700; font-size: 13px; }
    .table-aura thead { background: #f8f9fa; }
    .table-aura th { border: none; font-size: 12px; text-transform: uppercase; color: #999; }
    
    .action-panel { border-left: 4px solid #e62117; padding-left: 20px; }
    .btn-aura { border-radius: 8px; font-weight: 700; padding: 12px 25px; transition: 0.3s; }
</style>

<div class="order-detail-wrapper">
    <div class="container">
        <div class="mb-4">
            <a href="admin_schedule.php" class="text-muted small font-weight-bold text-decoration-none"><i class="fa fa-chevron-left mr-1"></i> QUAY LẠI LỊCH TRÌNH</a>
            <div class="d-flex justify-content-between align-items-center mt-2">
                <h2 class="font-weight-bold mb-0">Hóa đơn #<?= $o['id_don_hang'] ?></h2>
                <div>
                    <?php 
                        $st = $o['trangThai'] ?? '';
                        if($st=='ChoXacNhanCoc') echo '<span class="status-badge badge-warning text-dark">Chờ xác nhận cọc</span>';
                        elseif($st=='DaDuyet') echo '<span class="status-badge badge-info text-white">Chờ khách nhận đồ</span>';
                        elseif($st=='DangThue') echo '<span class="status-badge badge-primary">Đang trong thời gian thuê</span>';
                        elseif($st=='DaTra') echo '<span class="status-badge badge-success">Đã hoàn tất trả đồ</span>';
                        elseif($st=='DaHuy') echo '<span class="status-badge badge-secondary">Đã hủy</span>';
                        else echo '<span class="status-badge badge-dark">'.$st.'</span>';
                    ?>
                </div>
            </div>
        </div>

        <?php if(isset($_SESSION['message'])): ?>
            <div class="alert alert-success border-0 shadow-sm mb-4 font-weight-bold"><?= $_SESSION['message']; unset($_SESSION['message']); ?></div>
        <?php endif; ?>

        <div class="row">
            <div class="col-lg-8">
                <div class="card-aura p-4 mb-4">
                    <div class="row">
                        <div class="col-md-6 border-right">
                            <div class="section-label">Thông tin khách hàng</div>
                            <div class="info-box">
                                <label>Họ và tên</label>
                                <span><?= htmlspecialchars($o['hoTen'] ?? 'Khách hàng') ?></span>
                            </div>
                            <div class="info-box">
                                <label>Số điện thoại</label>
                                <span><?= htmlspecialchars($o['soDienThoai'] ?? 'Chưa cập nhật') ?></span>
                            </div>
                            <div class="info-box">
                                <label>Email</label>
                                <span><?= htmlspecialchars($o['email'] ?? 'Chưa cập nhật') ?></span>
                            </div>
                            
                            <div class="info-box">
                                <label>Địa chỉ</label>
                                <span><?= htmlspecialchars($o['diaChi'] ?? 'Chưa cập nhật') ?></span>
                            </div>
                        </div>
                        <div class="col-md-6 pl-md-4">
                            <div class="section-label">Chi tiết thuê</div>
                            <div class="info-box">
                                <label>Ngày nhận đồ</label>
                                <span class="text-primary"><?= $o['ngayThue'] ? date('d/m/Y', strtotime($o['ngayThue'])) : 'N/A' ?></span>
                            </div>
                            <div class="info-box">
                                <label>Ngày trả dự kiến</label>
                                <span class="text-danger"><?= $o['ngayTraDuKien'] ? date('d/m/Y', strtotime($o['ngayTraDuKien'])) : 'N/A' ?></span>
                            </div>
                            <div class="info-box">
                                <label>Hình thức cọc</label>
                                <span><?= ($o['loaiCoc'] ?? '') == 'GiayTo' ? 'Giấy tờ tùy thân' : number_format((float)($o['tienCoc'] ?? 0)).'đ' ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card-aura p-4">
                    <div class="section-label">Danh sách sản phẩm</div>
                    <div class="table-responsive">
                        <table class="table table-aura align-middle">
                            <thead>
                                <tr>
                                    <th>Sản phẩm</th>
                                    <th>Phân loại</th>
                                    <th class="text-center">SL</th>
                                    <th class="text-right">Đơn giá</th>
                                    <th class="text-right">Thành tiền</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($items as $it): 
                                    $mau = htmlspecialchars($it['mauSac'] ?? '');
                                    if(strpos($mau, '#') === 0) {
                                        $mau = '<span style="display:inline-block; width:15px; height:15px; background:'.$mau.'; border-radius:50%; border:1px solid #ddd; vertical-align:middle;" title="'.$mau.'"></span>';
                                    }
                                ?>
                                <tr>
                                    <td class="d-flex align-items-center">
                                        <img src="hinh/<?= htmlspecialchars($it['hinhAnh'] ?? 'default.png') ?>" width="50" class="rounded mr-3 border">
                                        <span class="font-weight-bold"><?= htmlspecialchars($it['tenQuanAo'] ?? '') ?></span>
                                    </td>
                                    <td><small class="text-muted"><?= $mau ?> / Size <?= htmlspecialchars($it['kichThuoc'] ?? '') ?></small></td>
                                    <td class="text-center font-weight-bold"><?= (int)($it['soLuong'] ?? 0) ?></td>
                                    <td class="text-right"><?= number_format((float)($it['giaThueTaiThoiDiem'] ?? 0)) ?>đ</td>
                                    <td class="text-right font-weight-bold"><?= number_format((float)(($it['giaThueTaiThoiDiem'] ?? 0) * ($it['soLuong'] ?? 0))) ?>đ</td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="4" class="text-right font-weight-bold pt-4">TỔNG CỘNG TIỀN THUÊ:</td>
                                    <td class="text-right font-weight-bold text-danger pt-4" style="font-size: 1.2rem;"><?= number_format((float)($o['tongTienThue'] ?? 0)) ?>đ</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card-aura p-4 sticky-top" style="top: 100px;">
                    <div class="section-label">Hành động</div>
                    <div class="action-panel">
                        
                        <?php if(($o['trangThai'] ?? '') == 'DaDuyet'): ?>
                            <p class="small text-muted mb-4">Khách đã cọc tiền thành công. Vui lòng kiểm tra đồ và bàn giao cho khách.</p>
                            <button class="btn btn-primary btn-block btn-aura shadow-sm" data-toggle="modal" data-target="#modalGiaoDo">
                                <i class="fa fa-paper-plane mr-2"></i> GIAO ĐỒ CHO KHÁCH
                            </button>

                        <?php elseif(($o['trangThai'] ?? '') == 'DangThue'): ?>
                            <p class="small text-muted mb-4">Đơn hàng đang trong quá trình thuê. Hãy xác nhận khi khách mang đồ đến trả.</p>
                            <button class="btn btn-success btn-block btn-aura shadow-sm" data-toggle="modal" data-target="#modalTraDo">
                                <i class="fa fa-box-open mr-2"></i> KHÁCH TRẢ ĐỒ
                            </button>

                        <?php elseif(($o['trangThai'] ?? '') == 'DaTra'): ?>
                            <div class="alert alert-light border small">
                                <i class="fa fa-check-circle text-success mr-1"></i> Đơn hàng đã kết thúc vào <?= $o['ngayTraThucTe'] ? date('d/m/Y H:i', strtotime($o['ngayTraThucTe'])) : 'N/A' ?>.
                            </div>
                            <?php if(($o['tienPhat'] ?? 0) > 0): ?>
                                <div class="text-danger font-weight-bold mt-2"><i class="fa fa-exclamation-triangle"></i> Có phát sinh phạt: <?= number_format((float)$o['tienPhat']) ?>đ</div>
                            <?php endif; ?>
                        <?php else: ?>
                            <p class="small text-muted italic">Đơn hàng chưa đủ điều kiện để thực hiện hành động giao/nhận.</p>
                        <?php endif; ?>

                        <hr>
                        <a href="generate_invoice.php?id=<?= $o['id_don_hang'] ?>" target="_blank" class="btn btn-outline-dark btn-block btn-sm font-weight-bold mt-3">
                            <i class="fa fa-print mr-2"></i> IN HÓA ĐƠN
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalGiaoDo" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form action="" method="POST" class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title font-weight-bold">Xác nhận giao đồ</h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body p-4 text-center">
                <i class="fa fa-shipping-fast fa-3x text-primary mb-3"></i>
                <p>Xác nhận rằng bạn đã kiểm tra đầy đủ số lượng sản phẩm và đã bàn giao đồ cho khách hàng <b><?= htmlspecialchars($o['hoTen'] ?? 'khách') ?></b>?</p>
                <input type="hidden" name="action" value="giao_do">
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-light font-weight-bold" data-dismiss="modal">Hủy bỏ</button>
                <button type="submit" class="btn btn-primary font-weight-bold px-4">XÁC NHẬN GIAO</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="modalTraDo" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form action="" method="POST" class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title font-weight-bold">Kết toán trả đồ & Hoàn cọc</h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body p-4">
                <input type="hidden" name="action" value="tra_do">
                
                <div class="bg-light p-3 rounded mb-4">
                    <div class="small text-muted">Khoản cọc đang giữ:</div>
                    <div class="h5 font-weight-bold text-danger mb-0"><?= ($o['loaiCoc'] ?? '') == 'GiayTo' ? 'Giấy tờ tùy thân' : number_format((float)($o['tienCoc'] ?? 0)).'đ' ?></div>
                </div>

                <div class="form-group">
                    <label class="font-weight-bold">Tiền phạt phát sinh (đ)</label>
                    <input type="number" name="tienPhat" class="form-control border-danger text-danger font-weight-bold" value="0" min="0">
                    <small class="text-muted">Nhập 0 nếu đồ nguyên vẹn và đúng hạn.</small>
                </div>

                <div class="form-group">
                    <label class="font-weight-bold">Lý do phạt (nếu có)</label>
                    <textarea name="ghiChuPhat" class="form-control" rows="2" placeholder="Ví dụ: Rách viền áo, trễ hạn 1 ngày..."></textarea>
                </div>

                <div class="alert alert-warning small mb-0">
                    <i class="fa fa-info-circle mr-2"></i> Đồ sau khi xác nhận trả sẽ tự động được chuyển sang trạng thái <b>Bảo trì</b> (để mang đi giặt ủi).
                </div>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-light font-weight-bold" data-dismiss="modal">Hủy</button>
                <button type="submit" class="btn btn-success font-weight-bold px-4">XÁC NHẬN TRẢ & HOÀN CỌC</button>
            </div>
        </form>
    </div>
</div>

<?php include_once "footer.php"; ?>