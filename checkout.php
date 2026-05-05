<?php
ob_start();
session_start();
require_once 'database.php';
$db = new Database();

// 1. Kiểm tra đăng nhập
if (!isset($_SESSION['user'])) {
    $_SESSION['redirect_to'] = 'checkout.php';
    header("Location: login.php");
    exit();
}

// 2. Xử lý dữ liệu từ giỏ hàng gửi qua
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['selected_items'])) {
    $_SESSION['checkout_keys'] = $_POST['selected_items'];
}

if (empty($_SESSION['checkout_keys'])) {
    header("Location: cart.php");
    exit();
}

// 3. Tính toán thông tin đơn hàng để hiển thị
$checkout_items = [];
$tongTienThue = 0;
$ngayThueMin = '9999-12-31'; 
$ngayTraMax = '0000-00-00';  

foreach ($_SESSION['checkout_keys'] as $key) {
    if (isset($_SESSION['cart'][$key])) {
        $item = $_SESSION['cart'][$key];
        $checkout_items[$key] = $item;
        
        $tienThueSanPham = ($item['giaQuanAo'] * $item['soNgay']) * $item['soLuong'];
        $tongTienThue += $tienThueSanPham;

        if ($item['ngayThue'] < $ngayThueMin) $ngayThueMin = $item['ngayThue'];
        if ($item['ngayTra'] > $ngayTraMax) $ngayTraMax = $item['ngayTra'];
    }
}

$tongTienCoc = $tongTienThue * 3;

// 4. XỬ LÝ KHI USER BẤM NÚT ĐẶT HÀNG
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['btn_place_order'])) {
    $tenDangNhap = $_SESSION['user']['tenDangNhap'];
    $hoTen = $_POST['hoTen'] ?? '';
    $soDienThoai = $_POST['soDienThoai'] ?? '';
    $loiNhan = $_POST['ghiChu'] ?? '';
    $phuongThucNhan = ($_POST['phuongThucNhan'] == 'ship') ? 'GiaoHang' : 'TaiTiem';
    $diaChiGiao = $_POST['diaChi'] ?? 'Nhận tại tiệm';
    $phiShip = ($phuongThucNhan == 'GiaoHang') ? 30000 : 0;
    
    $hinhThucDat = 'Online';
    $loaiCoc = 'TienMat'; 
    $trangThai = 'ChoXacNhanCoc';
    $trangThaiCoc = 'ChuaCoc';

    $ghiChuDonHang = "Tên: $hoTen\nSĐT: $soDienThoai\nĐC: $diaChiGiao\nPhí ship: " . number_format($phiShip) . "đ\nLời nhắn: $loiNhan";
    
    $conn = $db->getConn(); 
    $conn->begin_transaction();

    try {
        // --- VỊ TRÍ ĐÚNG: CẬP NHẬT HỒ SƠ KHÁCH HÀNG ---
        if ($phuongThucNhan === 'GiaoHang' && !empty(trim($_POST['diaChi']))) {
            // Cập nhật cả địa chỉ khi khách chọn Ship
            $db->execute("UPDATE nguoidung SET hoTen = ?, soDienThoai = ?, diaChi = ? WHERE tenDangNhap = ?", 
                        [$hoTen, $soDienThoai, trim($_POST['diaChi']), $tenDangNhap]);
        } else {
            // Chỉ cập nhật Tên và SĐT nếu nhận tại tiệm
            $db->execute("UPDATE nguoidung SET hoTen = ?, soDienThoai = ? WHERE tenDangNhap = ?", 
                        [$hoTen, $soDienThoai, $tenDangNhap]);
        }

        // KIỂM TRA TỒN KHO
        foreach ($checkout_items as $item) {
            $variant_id = $item['id_variant'];
            $sqlTotal = "SELECT (soLuong_CoSan + soLuong_DangThue + soLuong_BaoTri) as totalStock FROM quanao_variants WHERE id_variant = ? FOR UPDATE";
            $stockResult = $db->select($sqlTotal, [$variant_id]);
            $totalStock = isset($stockResult[0]['totalStock']) ? (int)$stockResult[0]['totalStock'] : 0;

            $sqlBooked = "SELECT COUNT(ct.id_chi_tiet) as booked FROM chi_tiet_don_hang ct JOIN don_hang d ON ct.id_don_hang = d.id_don_hang WHERE ct.id_variant = ? AND d.trangThai IN ('DaDuyet', 'DangThue', 'QuaHan') AND (IFNULL(ct.ngayThue, d.ngayThue) <= ? AND IFNULL(ct.ngayTraDuKien, d.ngayTraDuKien) >= ?)";
            $bookedResult = $db->select($sqlBooked, [$variant_id, $item['ngayTra'], $item['ngayThue']]);
            $alreadyBooked = isset($bookedResult[0]['booked']) ? (int)$bookedResult[0]['booked'] : 0;

            if (($totalStock - $alreadyBooked) < $item['soLuong']) {
                throw new Exception("Sản phẩm '" . $item['tenQuanAo'] . "' hiện đã hết hàng trong thời gian này.");
            }
        }

        // LƯU ĐƠN HÀNG
        $sql_don_hang = "INSERT INTO don_hang (tenDangNhap, hinhThucDat, phuongThucNhan, loaiCoc, trangThaiCoc, ngayThue, ngayTraDuKien, tongTienThue, tienCoc, trangThai, ghiChu) 
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $db->execute($sql_don_hang, [$tenDangNhap, $hinhThucDat, $phuongThucNhan, $loaiCoc, $trangThaiCoc, $ngayThueMin, $ngayTraMax, (int)$tongTienThue, (int)$tongTienCoc, $trangThai, $ghiChuDonHang]);
        $id_don_hang = $db->insert_id();

        if ($id_don_hang) {
            $sql_chi_tiet = "INSERT INTO chi_tiet_don_hang (id_don_hang, id_variant, giaThueTaiThoiDiem, ngayThue, ngayTraDuKien) VALUES (?, ?, ?, ?, ?)";
            foreach ($checkout_items as $key => $item) {
                for ($i = 0; $i < $item['soLuong']; $i++) {
                    $db->execute($sql_chi_tiet, [$id_don_hang, $item['id_variant'], $item['giaQuanAo'], $item['ngayThue'], $item['ngayTra']]);
                }
                unset($_SESSION['cart'][$key]);
            }
            unset($_SESSION['checkout_keys']);
            $conn->commit();
            $_SESSION['success_msg'] = "🎉 Đặt lịch thành công! Vui lòng chuyển khoản cọc để shop xác nhận đơn.";
            header("Location: my-orders.php");
            exit();
        }
    } catch (Exception $e) {
        $conn->rollback();
        echo "<script>alert('❌ Lỗi: " . $e->getMessage() . "'); window.location.href = 'cart.php';</script>";
        exit();
    }
}
include 'header.php';
?>

<div class="container" style="margin-top: 100px; margin-bottom: 50px;">
    <div class="row">
        <div class="col-lg-7">
            <h3 class="mb-4">Xác nhận thông tin & Đặt cọc</h3>
            <form action="checkout.php" method="POST">
                <div class="row">
                    <div class="col-md-6 mb-3"><input type="text" name="hoTen" class="form-control" placeholder="Họ và tên" required></div>
                    <div class="col-md-6 mb-3"><input type="tel" name="soDienThoai" class="form-control" placeholder="Số điện thoại" required></div>
                </div>
                
                <h5 class="mt-3">Phương thức nhận hàng</h5>
                <div class="mb-3">
                    <label class="d-block"><input type="radio" name="phuongThucNhan" value="pickup" checked onchange="toggleShip()"> Nhận tại cửa hàng (Miễn phí)</label>
                    <label class="d-block"><input type="radio" name="phuongThucNhan" value="ship" onchange="toggleShip()"> Giao hàng tận nơi (30,000đ)</label>
                </div>
                <div id="addressBlock" style="display:none;"><input type="text" name="diaChi" class="form-control" placeholder="Địa chỉ giao hàng chi tiết"></div>
                <textarea name="ghiChu" class="form-control mt-3" rows="2" placeholder="Ghi chú thêm cho shop..."></textarea>

                <div class="alert alert-warning mt-4 text-dark">
                    <strong>⚠️ Quy định đặt cọc:</strong> Để giữ đồ, bạn cần chuyển khoản trước <b>Tiền Cọc</b>. Tiền thuê thanh toán khi nhận đồ. Tiền cọc hoàn trả 100% khi trả đồ đúng hạn.
                </div>
                
                <div class="card p-3 bg-light border-info">
                    <h5 class="text-info">Thông tin chuyển khoản Cọc</h5>
                    <strong>Vietcombank: 0123456789 - AURA STORE</strong>
                    <p class="mb-0 text-danger">Nội dung: <b>CỌC + Số Điện Thoại</b></p>
                </div>

                <button type="submit" name="btn_place_order" class="btn btn-dark w-100 mt-4 py-3 font-weight-bold">XÁC NHẬN ĐẶT LỊCH</button>
            </form>
        </div>
        
        <div class="col-lg-5">
            <div class="card p-4 bg-light border-0 shadow-sm">
                <h5 class="mb-3 font-weight-bold">Tóm tắt đơn hàng</h5>
                <?php foreach ($checkout_items as $item): ?>
                    <div class="d-flex justify-content-between mb-2">
                        <span><?= htmlspecialchars($item['tenQuanAo']) ?> (x<?= $item['soLuong'] ?>)</span>
                        <span><?= number_format(($item['giaQuanAo'] * $item['soNgay']) * $item['soLuong']) ?>đ</span>
                    </div>
                <?php endforeach; ?>
                <hr>
                <div class="d-flex justify-content-between"><span>Tiền thuê đồ:</span><b><?= number_format($tongTienThue) ?>đ</b></div>
                <div class="d-flex justify-content-between text-danger mt-2">
                    <span><b>Cần chuyển khoản Cọc:</b></span>
                    <b style="font-size:1.2rem;"><?= number_format($tongTienCoc) ?>đ</b>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function toggleShip() {
        var isShip = document.querySelector('input[value="ship"]').checked;
        document.getElementById('addressBlock').style.display = isShip ? 'block' : 'none';
        if(isShip) {
            document.querySelector('input[name="diaChi"]').setAttribute('required', 'true');
        } else {
            document.querySelector('input[name="diaChi"]').removeAttribute('required');
        }
    }
</script>

<?php include 'footer.php'; ?>