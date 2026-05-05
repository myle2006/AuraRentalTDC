<?php
// Luôn để báo lỗi ở đầu để dễ debug
ini_set('display_errors', 1);
error_reporting(E_ALL);

include_once 'database.php';
$db = new Database();

// Lấy id từ URL
if (isset($_GET['id']) && !empty($_GET['id'])) {
    $id = $_GET['id'];

    // Nhờ cấu hình ON DELETE CASCADE, khi xóa Quần Áo thì các biến thể (variants) sẽ tự động bị xóa theo
    $sql = "DELETE FROM quanao WHERE maQuanAo = ?";
    $params = [$id];

    if ($db->execute($sql, $params)) {
        // Xóa thành công quay về trang quản lý
        header("Location: crud_aura.php");
        exit();
    } else {
        // Lỗi thường gặp nhất là do khóa ngoại (sản phẩm đã có khách đang thuê / nằm trong đơn hàng)
        echo "<script>
                alert('Lỗi: Không thể xóa trang phục này!\\nLý do: Trang phục này đã từng được khách thuê và đang được lưu trong Lịch sử Đơn Hàng. Để đảm bảo sổ sách, bạn chỉ có thể chuyển Tình Trạng sang Ngừng Kinh Doanh thay vì xóa!');
                window.location.href='crud_aura.php';
              </script>";
    }
} else {
    header("Location: crud_aura.php");
    exit();
}
?>