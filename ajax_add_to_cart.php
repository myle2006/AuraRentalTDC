<?php
session_start();
header('Content-Type: application/json'); // Bắt buộc để báo cho JS biết đây là JSON

// 1. API: Lấy số lượng hiện tại (Dành cho lúc vừa load trang)
if (isset($_GET['action']) && $_GET['action'] == 'get_count') {
    $count = 0;
    if (isset($_SESSION['cart'])) {
        foreach ($_SESSION['cart'] as $item) {
            $count += $item['soLuong']; // Cộng dồn số lượng từng món
        }
    }
    echo json_encode(['cart_count' => $count]);
    exit();
}

// 2. API: Xử lý Thêm vào giỏ hàng
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Nhận dữ liệu từ form (bạn tự map đúng tên thẻ input name="")
    $maQuanAo = $_POST['maQuanAo'] ?? '';
    $id_variant = $_POST['id_variant'] ?? '';
    $ngayThue = $_POST['ngayThue'] ?? '';
    $ngayTra = $_POST['ngayTraDuKien'] ?? '';
    $soLuongThem = 1; // Mặc định mỗi lần thêm 1 cái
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

    // Validate cơ bản
    if (empty($maQuanAo) || empty($id_variant)) {
        echo json_encode(['status' => 'error', 'message' => 'Thiếu thông tin sản phẩm.']);
        exit();
    }

    // Khởi tạo giỏ nếu chưa có
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    // Tạo key duy nhất cho sản phẩm (Gộp id + size + ngày thuê để phân biệt)
    $cart_key = $id_variant . '_' . $ngayThue . '_' . $ngayTra;

    // Logic cộng dồn hoặc thêm mới
    if (isset($_SESSION['cart'][$cart_key])) {
        $_SESSION['cart'][$cart_key]['soLuong'] += $soLuongThem;
    } else {
        // (Trong thực tế, bạn nên query Database ở đây để lấy Tên SP, Hình, Giá dựa vào $maQuanAo)
        // Dưới đây là code mô phỏng đưa vào session
        $_SESSION['cart'][$cart_key] = [
            'maQuanAo' => $maQuanAo,
            'id_variant' => $id_variant,
            'soLuong' => $soLuongThem,
            // 'tenQuanAo' => ...,
            // 'gia' => ...
        ];
    }

    // Đếm lại tổng số lượng trong giỏ
    $total_items = 0;
    foreach ($_SESSION['cart'] as $item) {
        $total_items += $item['soLuong'];
    }

    // Trả kết quả về cho JavaScript
    echo json_encode([
        'status' => 'success',
        'message' => 'Đã thêm trang phục vào giỏ!',
        'cart_count' => $total_items
    ]);
    exit();
}
?>