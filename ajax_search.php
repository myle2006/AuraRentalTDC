<?php
require_once "database.php";
$db = new Database();

if (isset($_GET['query']) && !empty(trim($_GET['query']))) {
    $keyword = addslashes(trim($_GET['query']));
    
    // Tìm tối đa 4 sản phẩm để gọn popup
    $sql = "SELECT * FROM quan_ao WHERE tenQA LIKE '%$keyword%' LIMIT 4";
    $products = $db->select($sql);

    // Đếm tổng số lượng kết quả (Để hiển thị "Xem thêm X sản phẩm")
    $sqlCount = "SELECT COUNT(*) as total FROM quan_ao WHERE tenQA LIKE '%$keyword%'";
    $countResult = $db->select($sqlCount);
    $totalCount = $countResult[0]['total'];

    if (!empty($products)) {
        foreach ($products as $p) {
            // Giá màu xám nhạt như ảnh: 1,500,000đ
            $gia_format = number_format($p['giaTien'], 0, ',', '.') . 'đ';
            
            // Link chuyển hướng sang single-product.php
            echo '
            <a href="single-product.php?id=' . $p['maQA'] . '" class="search-item">
                <div class="info">
                    <span class="name">' . htmlspecialchars($p['tenQA']) . '</span>
                    <span class="price">' . $gia_format . '</span>
                </div>
                <img src="assets/images/' . htmlspecialchars($p['hinhAnh']) . '" alt="">
            </a>';
        }
        
        // Nếu có nhiều hơn số lượng hiển thị (Ví dụ > 4)
        if ($totalCount > count($products)) {
            $remain = $totalCount - count($products);
            echo '<a href="products.php?search=' . urlencode($keyword) . '" class="view-all-btn">Xem thêm ' . $remain . ' sản phẩm</a>';
        } else {
            echo '<a href="products.php?search=' . urlencode($keyword) . '" class="view-all-btn">Xem tất cả kết quả</a>';
        }
        
    } else {
        echo '<div style="padding: 15px 0; text-align: center; color: #888; font-size: 13px;">Không tìm thấy sản phẩm.</div>';
    }
}
?>