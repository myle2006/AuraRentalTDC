<?php
// Sử dụng ob_start() để tránh lỗi "headers already sent" khi trả về JSON hoặc redirect
ob_start();
session_start();
require_once 'database.php';
$db = new Database();

// 1. Khởi tạo giỏ hàng trong session nếu chưa tồn tại
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// 2. XỬ LÝ THÊM VÀO GIỎ HÀNG (POST)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'add_to_cart') {
    $maQuanAo = $_POST['maQuanAo'] ?? '';
    $id_variant = $_POST['id_variant'] ?? '';
    $ngayThue = $_POST['ngayThue'] ?? '';
    $ngayTra = $_POST['ngayTraDuKien'] ?? '';

    // KIỂM TRA LOGIC NGÀY THUÊ: Ngày trả không được trước ngày nhận
    if ($ngayThue && $ngayTra) {
        if (strtotime($ngayTra) < strtotime($ngayThue)) {
            if (isset($_POST['is_ajax']) && $_POST['is_ajax'] == 1) {
                ob_clean();
                header('Content-Type: application/json');
                echo json_encode(['status' => 'error', 'message' => 'Lỗi: Ngày trả phải sau hoặc bằng ngày nhận!']);
                exit();
            } else {
                echo "<script>alert('Lỗi: Ngày trả đồ không hợp lệ!'); window.history.back();</script>";
                exit();
            }
        }
    }

    // KIỂM TRA DỮ LIỆU ĐẦU VÀO ĐỦ (Size và Ngày)
    if ($maQuanAo && $id_variant && $ngayThue && $ngayTra) {
        // Tạo key duy nhất cho món đồ dựa trên ID biến thể và lịch thuê (để tách các lần thuê khác ngày)
        $cart_key = $id_variant . '_' . $ngayThue . '_' . $ngayTra;

        if (isset($_SESSION['cart'][$cart_key])) {
            // Nếu đã có món này với cùng lịch này thì tăng số lượng
            $_SESSION['cart'][$cart_key]['soLuong']++;
        } else {
            // Truy vấn thông tin chi tiết sản phẩm từ DB
            $sql = "SELECT q.tenQuanAo, q.hinhQuanAo, q.giaQuanAo, q.mauSac, v.kichThuoc, v.soLuong_CoSan 
                    FROM quanao q 
                    JOIN quanao_variants v ON q.maQuanAo = v.maQuanAo 
                    WHERE q.maQuanAo = ? AND v.id_variant = ?";
            $itemInfo = $db->select($sql, [$maQuanAo, $id_variant]);

            if (count($itemInfo) > 0) {
                $info = $itemInfo[0];
                
                // KIỂM TRA TỒN KHO THỰC TẾ
                if ($info['soLuong_CoSan'] <= 0) {
                    if (isset($_POST['is_ajax']) && $_POST['is_ajax'] == 1) {
                        ob_clean();
                        header('Content-Type: application/json');
                        echo json_encode(['status' => 'error', 'message' => 'Rất tiếc, sản phẩm này vừa hết hàng!']);
                        exit();
                    }
                    echo "<script>alert('Sản phẩm đã hết hàng!'); window.location.href='index.php';</script>";
                    exit();
                }
                
                // Tính số ngày thuê (diff + 1 để tính cả ngày đầu tiên)
                $date1 = new DateTime($ngayThue);
                $date2 = new DateTime($ngayTra);
                $soNgay = $date1->diff($date2)->days + 1;
                
                // Lưu vào session cart
                $_SESSION['cart'][$cart_key] = [
                    'maQuanAo' => $maQuanAo,
                    'id_variant' => $id_variant,
                    'tenQuanAo' => $info['tenQuanAo'],
                    'hinhQuanAo' => $info['hinhQuanAo'],
                    'kichThuoc' => $info['kichThuoc'],
                    'giaQuanAo' => $info['giaQuanAo'],
                    'mauSac' => $info['mauSac'] ?? '', 
                    'ngayThue' => $ngayThue,
                    'ngayTra' => $ngayTra,
                    'soNgay' => $soNgay,
                    'soLuong' => 1
                ];
            }
        }
        
        // Trả về kết quả cho AJAX
        if (isset($_POST['is_ajax']) && $_POST['is_ajax'] == 1) {
            ob_clean(); 
            header('Content-Type: application/json');
            echo json_encode(['status' => 'success']);
            exit();
        }
    } else {
        // Trường hợp người dùng chưa chọn đủ thông tin
        if (isset($_POST['is_ajax']) && $_POST['is_ajax'] == 1) {
            ob_clean();
            header('Content-Type: application/json');
            echo json_encode(['status' => 'error', 'message' => 'Vui lòng chọn đầy đủ Size và Lịch thuê!']);
            exit();
        }
    }
    
    // Nếu không phải AJAX, chuyển hướng về trang giỏ hàng
    header("Location: cart.php");
    exit();
}

// 3. XỬ LÝ XÓA MÓN ĐỒ (GET)
if (isset($_GET['action']) && $_GET['action'] == 'remove' && isset($_GET['key'])) {
    $key = $_GET['key'];
    if (isset($_SESSION['cart'][$key])) {
        unset($_SESSION['cart'][$key]);
    }
    header("Location: cart.php");
    exit();
}

include 'header.php';
?>

<style>
    .cart-header { background: #000; color: #ffd596; padding: 15px; border-radius: 8px 8px 0 0; font-weight: bold; }
    .cart-item { border-bottom: 1px solid #eee; padding: 15px 0; transition: background-color 0.2s; }
    .cart-item:hover { background-color: #fcfcfc; }
    .cart-item img { width: 80px; height: 100px; object-fit: cover; border-radius: 6px; }
    .btn-remove { color: #dc3545; background: none; border: none; font-size: 1.2rem; cursor: pointer; transition: 0.2s; }
    .btn-remove:hover { color: #a71d2a; transform: scale(1.1); }
    .summary-box { background: #f8f9fa; padding: 25px; border-radius: 8px; border: 1px solid #dee2e6; position: sticky; top: 100px; }
    .btn-checkout { background: #e62117; color: white; font-weight: bold; width: 100%; padding: 12px; border-radius: 6px; text-transform: uppercase; transition: 0.3s; border: none; }
    .btn-checkout:hover { background: #c51b12; color: white; }
    .btn-checkout:disabled { background: #cccccc; cursor: not-allowed; }
    .custom-checkbox { width: 22px; height: 22px; cursor: pointer; accent-color: #e62117; }
</style>

<div class="container" style="margin-top: 120px; margin-bottom: 80px; min-height: 50vh;">
    <h2 class="font-weight-bold mb-4">Giỏ Hàng Của Bạn</h2>

    <?php if (empty($_SESSION['cart'])): ?>
        <div class="text-center p-5 shadow-sm rounded bg-white">
            <i class="fa fa-shopping-bag mb-3 text-muted" style="font-size: 50px;"></i>
            <h5>Giỏ hàng đang trống</h5>
            <p class="text-muted">Bạn chưa chọn trang phục nào để thuê cả.</p>
            <a href="products.php" class="btn btn-dark mt-2 px-4">ĐI THUÊ ĐỒ NGAY</a>
        </div>
    <?php else: ?>
        
        <form action="checkout.php" method="POST" id="form-cart">
            <div class="row">
                <div class="col-lg-8 mb-4">
                    <div class="card shadow-sm border-0">
                        <div class="cart-header d-none d-md-block">
                            <div class="row text-center align-items-center">
                                <div class="col-md-1"><input type="checkbox" id="check-all" class="custom-checkbox" checked></div>
                                <div class="col-md-4 text-left">Sản Phẩm</div>
                                <div class="col-md-3">Lịch Thuê</div>
                                <div class="col-md-3">Tạm Tính</div>
                                <div class="col-md-1"></div>
                            </div>
                        </div>
                        <div class="card-body p-0 px-3">
                            <?php foreach ($_SESSION['cart'] as $key => $item): 
                                // Phí thuê = Giá/ngày * Số ngày * Số lượng
                                $tienThueItem = ($item['giaQuanAo'] * $item['soNgay']) * $item['soLuong'];
                                // Tiền cọc = Giá/ngày * 3 (Aura Rental quy định cọc gấp 3 lần giá thuê 1 ngày)
                                $tienCocItem = ($item['giaQuanAo'] * 3) * $item['soLuong'];
                            ?>
                            <div class="cart-item">
                                <div class="row align-items-center text-center">
                                    <div class="col-md-1 col-2 text-center">
                                        <input type="checkbox" name="selected_items[]" value="<?= $key ?>" 
                                            class="custom-checkbox item-check" 
                                            data-thue="<?= $tienThueItem ?>" 
                                            data-coc="<?= $tienCocItem ?>" checked>
                                    </div>
                                    <div class="col-md-4 col-10 text-left d-flex align-items-center">
                                        <img src="./hinh/<?= $item['hinhQuanAo'] ?>" alt="IMG" class="mr-3 shadow-sm">
                                        <div>
                                            <h6 class="font-weight-bold mb-1"><?= htmlspecialchars($item['tenQuanAo']) ?></h6>
                                            <span class="badge badge-dark">Size: <?= $item['kichThuoc'] ?></span>
                                            <p class="mb-0 mt-1 small text-muted">Giá: <?= number_format($item['giaQuanAo']) ?>đ/ngày</p>
                                        </div>
                                    </div>
                                    <div class="col-md-3 mt-3 mt-md-0">
                                        <div class="small bg-light p-2 rounded border">
                                            <div><strong>Nhận:</strong> <?= date('d/m/Y', strtotime($item['ngayThue'])) ?></div>
                                            <div><strong>Trả:</strong> <?= date('d/m/Y', strtotime($item['ngayTra'])) ?></div>
                                            <div class="text-danger mt-1"><strong><?= $item['soNgay'] ?> ngày</strong> (x<?= $item['soLuong'] ?>)</div>
                                        </div>
                                    </div>
                                    <div class="col-md-3 mt-3 mt-md-0">
                                        <div class="font-weight-bold text-dark"><?= number_format($tienThueItem) ?>đ</div>
                                        <div class="small text-danger">+ <?= number_format($tienCocItem) ?>đ cọc</div>
                                    </div>
                                    <div class="col-md-1 mt-3 mt-md-0 text-right text-md-center">
                                        <a href="cart.php?action=remove&key=<?= $key ?>" class="btn-remove" title="Xóa" onclick="return confirm('Xóa món này khỏi giỏ?')">
                                            <i class="fa fa-trash"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="summary-box shadow-sm">
                        <h5 class="font-weight-bold border-bottom pb-3 mb-3">Tóm tắt đơn hàng</h5>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Tổng tiền thuê:</span>
                            <span class="font-weight-bold" id="summary-thue">0đ</span>
                        </div>
                        <div class="d-flex justify-content-between mb-3 border-bottom pb-3">
                            <span class="text-muted">Tổng tiền cọc:</span>
                            <span class="font-weight-bold text-danger" id="summary-coc">0đ</span>
                        </div>
                        <div class="d-flex justify-content-between mb-4">
                            <span class="font-weight-bold" style="font-size: 1.1rem;">CẦN THANH TOÁN:</span>
                            <span class="font-weight-bold text-danger" id="summary-total" style="font-size: 1.3rem;">0đ</span>
                        </div>
                        <button type="submit" id="btn-checkout" class="btn-checkout">Tiến hành đặt đồ <i class="fa fa-arrow-right ml-2"></i></button>
                        <a href="products.php" class="btn btn-outline-dark w-100 mt-2">Tiếp tục chọn đồ</a>
                    </div>
                </div>
            </div>
        </form>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>

<script>
    function formatMoney(amount) { return amount.toLocaleString('vi-VN') + 'đ'; }
    
    // Hàm tính lại tổng tiền dựa trên các sản phẩm được tích chọn (Checkbox)
    function calculateTotal() {
        let totalThue = 0; let totalCoc = 0; let countChecked = 0;
        $('.item-check:checked').each(function() {
            totalThue += parseInt($(this).data('thue'));
            totalCoc += parseInt($(this).data('coc'));
            countChecked++;
        });
        $('#summary-thue').text(formatMoney(totalThue));
        $('#summary-coc').text(formatMoney(totalCoc));
        $('#summary-total').text(formatMoney(totalThue + totalCoc));
        
        // Vô hiệu hóa nút đặt hàng nếu không có món nào được chọn
        if(countChecked === 0) {
            $('#btn-checkout').prop('disabled', true).text('Vui lòng chọn món');
        } else {
            $('#btn-checkout').prop('disabled', false).html('Tiến hành đặt đồ <i class="fa fa-arrow-right ml-2"></i>');
        }
    }

    $(document).ready(function() {
        calculateTotal();
        
        // Khi thay đổi checkbox từng món
        $('.item-check').change(function() {
            calculateTotal();
            $('#check-all').prop('checked', $('.item-check').length === $('.item-check:checked').length);
        });
        
        // Khi bấm Check All
        $('#check-all').change(function() {
            $('.item-check').prop('checked', $(this).prop('checked'));
            calculateTotal();
        });
    });
</script>