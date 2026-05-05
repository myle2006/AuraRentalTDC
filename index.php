<?php
// --- KHỞI TẠO HỆ THỐNG ---
error_reporting(E_ALL);
ini_set('display_errors', 1);
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once "database.php";
$db = new Database();

// 1. Hàm hỗ trợ chuyển đổi mã màu hoặc tên tiếng Anh sang tiếng Việt
$color_map = [
    'white' => 'Trắng', 'pink' => 'Hồng nhạt', 'black' => 'Đen', 
    'red' => 'Đỏ', 'blue' => 'Xanh biển', 'darkslategray' => 'Xám đậm', 
    'orange' => 'Vàng cam', 'gold' => 'Vàng kim', 'navy' => 'Xanh Navy'
];
function getColorName($hex) {
    global $color_map;
    $h = strtolower(trim($hex));
    return isset($color_map[$h]) ? $color_map[$h] : $hex;
}

// 2. Lấy danh sách loại để hiển thị menu
$dsloai = $db->select("SELECT * FROM loaiqa");
$current_page = basename($_SERVER['SCRIPT_NAME']);

// 3. XỬ LÝ PHÂN TRANG & LỌC
$maloai = isset($_GET['loai']) ? trim($_GET['loai']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 16; 
$offset = ($page - 1) * $per_page;

$where = $maloai !== '' ? "WHERE q.maLoaiQuanAo = ?" : "";
$params = $maloai !== '' ? [$maloai] : [];

// 4. TRUY VẤN SẢN PHẨM (Logic: Chỉ lấy SP còn tồn kho > 0 để khách thuê)
$sql_base = "SELECT q.*, SUM(v.soLuong_CoSan) as tongKhoCoSan 
             FROM quanao q 
             LEFT JOIN quanao_variants v ON q.maQuanAo = v.maQuanAo 
             $where 
             GROUP BY q.maQuanAo 
             HAVING SUM(v.soLuong_CoSan) > 0"; 

// Lấy danh sách hàng mới (theo mã giảm dần) và hàng hot (theo tồn kho nhiều)
$ds_moi = $db->select("$sql_base ORDER BY q.maQuanAo DESC LIMIT $per_page OFFSET $offset", $params);
$ds_hot = $db->select("$sql_base ORDER BY tongKhoCoSan DESC LIMIT $per_page OFFSET $offset", $params);
?>

<?php include_once "header.php" ?>

<style>
    .custom-indicators .active { background-color: red !important; }
    .section-heading .line-dec { background-color: red !important; }
    .text-aura-red { color: red !important; }
    .btn-aura-red { background-color: red; color: white; border: 1px solid red; transition: 0.3s; }
    .btn-aura-red:hover { background-color: darkred; color: white; }
    
    /* Hiệu ứng Banner Aura */
    .banner-slide {
        height: 350px;
        background: linear-gradient(135deg, #ff0000, #ffffff, #ffc0cb);
        display: flex; align-items: center; justify-content: center; text-align: center;
    }
    .banner-content h1 {
        font-family: "Times New Roman", Times, serif;
        text-shadow: 3px 3px 3px silver;
        font-size: 60px; font-weight: bold; color: darkred;
    }
    .banner-content p { font-size: 18px; color: darkslategray; margin-bottom: 5px; }
    
    /* Chấm tròn hiển thị màu sắc */
    .color-circle {
        width: 14px;
        height: 14px;
        border-radius: 50%;
        display: inline-block;
        border: 1px solid #ddd; /* Viền nhẹ để thấy rõ màu trắng/sáng */
        vertical-align: middle;
    }

    /* Thẻ danh mục phong cách hiện đại */
    .category-item-card {
        display: flex;
        align-items: center;
        background: #fff;
        padding: 10px;
        border-radius: 10px;
        border: 1px solid #eee;
        transition: all 0.3s ease;
        text-decoration: none !important;
        height: 100%; /* Đảm bảo các thẻ cao bằng nhau */
    }

    .category-item-card:hover {
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        border-color: red;
        transform: translateY(-2px);
    }

    .category-img-box {
        width: 60px;
        height: 60px;
        flex-shrink: 0;
        margin-right: 15px;
        overflow: hidden;
        border-radius: 8px;
    }

    .category-img-box img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .category-info-text {
        font-weight: bold;
        color: #333;
        font-size: 15px;
        line-height: 1.2;
    }

    /* Card sản phẩm */
    .featured-item { transition: all 0.3s ease; }
    .featured-item:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.1) !important; }
    
    @media (max-width: 768px) {
        .banner-content h1 { font-size: 40px; }
        .banner-slide { height: 250px; }
    }
</style>

<div id="heroSlider" class="carousel slide" data-ride="carousel">
    <div class="carousel-inner">
        <div class="carousel-item active">
            <div class="banner-slide">
                <div class="banner-content">
                    <h1>AURA RENTAL</h1>
                    <p><b>Hotline:</b> 0901 234 567</p>
                    <p>1267 Phạm Văn Đồng, Thủ Đức, HCM</p>
                    <p class="small italic">"Khơi Nguồn Vẻ Đẹp - Khẳng Định Phong Cách"</p>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="container mb-5 mt-5">
    <div class="section-heading mb-4 d-flex align-items-center">
        <div style="width: 5px; height: 25px; background: red; margin-right: 15px;"></div>
        <h4 class="font-weight-bold m-0">DANH MỤC TRANG PHỤC</h4>
    </div>

    <div class="row">
        <?php foreach ($dsloai as $l): 
            // Xử lý logic hiển thị hình ảnh từ database
            $hinh = $l['hinhLoaiQuanAo'];
            // Nếu trong DB chỉ nhập "L01" mà không có đuôi, mặc định là .jpg
            if (!empty($hinh) && !strpos($hinh, '.')) {
                $hinh .= ".jpg";
            }
            // Đường dẫn đến thư mục chứa hình danh mục
            $path = "./loaihinh/" . $hinh;
        ?>
        <div class="col-lg-3 col-md-4 col-6 mb-3">
            <a href="products.php?loai[]=<?= $l['maLoaiQuanAo'] ?>" class="category-item-card">
                <div class="category-img-box">
                    <img src="<?= $path ?>" alt="<?= htmlspecialchars($l['tenLoaiQuanAo']) ?>" loading="lazy" onerror="this.src='./hinh/t1.jpeg'">
                </div>
                <div class="category-info-text">
                    <?= htmlspecialchars($l['tenLoaiQuanAo']) ?>
                </div>
            </a>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<div class="container py-4">
    <?php
    // Cấu trúc nhóm sản phẩm để duyệt vòng lặp hiển thị
    $nhoms = ($maloai !== '') 
        ? [['ten' => 'KẾT QUẢ TÌM KIẾM', 'data' => $ds_moi]] 
        : [['ten' => 'HÀNG MỚI VỀ', 'data' => $ds_moi], ['ten' => 'SẢN PHẨM PHỔ BIẾN', 'data' => $ds_hot]];

    foreach ($nhoms as $n):
        if (!empty($n['data'])):
    ?>
    <div class="featured-items bg-white p-4 shadow-sm mb-5 rounded" style="border-top: 4px solid red;">
        <div class="section-heading mb-4 d-flex align-items-center">
            <div style="width: 5px; height: 25px; background: red; margin-right: 15px;"></div>
            <h4 class="font-weight-bold m-0"><?= $n['ten'] ?></h4>
        </div>
        
        <div class="row">
            <?php foreach ($n['data'] as $s): ?>
            <div class="col-lg-3 col-md-4 col-sm-6 mb-4">
                <div class="featured-item bg-white" style="border: 1px solid #eee; height: 100%; display: flex; flex-direction: column; border-radius: 8px; overflow: hidden;">
                    <div class="thumb" style="height: 280px; overflow: hidden; position: relative;">
                        <a href="single-product.php?id=<?= $s['maQuanAo'] ?>">
                            <img src="./hinh/<?= $s['hinhQuanAo'] ?>" style="width: 100%; height: 100%; object-fit: cover;" loading="lazy" onerror="this.src='./hinh/t1.jpeg'">
                        </a>
                    </div>
                    
                    <div class="p-3 d-flex flex-column flex-grow-1">
                        <h6 class="font-weight-bold text-dark mb-1" style="height: 40px; overflow: hidden;">
                            <?= htmlspecialchars($s['tenQuanAo']) ?>
                        </h6>
                        <div class="d-flex align-items-center mb-2">
                            <span class="small text-muted mr-2">Màu:</span>
                            <span class="color-circle" style="background-color: <?= htmlspecialchars($s['mauSac']) ?>;" title="<?= htmlspecialchars($s['mauSac']) ?>"></span>
                        </div>
                        <h6 class="text-aura-red font-weight-bold mt-auto" style="font-size: 18px;">
                            <?= number_format($s['giaQuanAo'], 0, ',', '.') ?> <small>đ/ngày</small>
                        </h6>
                        
                        <div class="mt-3 d-flex gap-2">
                            <a href="single-product.php?id=<?= $s['maQuanAo'] ?>" class="btn btn-outline-dark btn-sm flex-fill mr-1">Chi tiết</a>
                            <a href="single-product.php?id=<?= $s['maQuanAo'] ?>" class="btn btn-aura-red btn-sm flex-fill ml-1">Thuê ngay</a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; endforeach; ?>
</div>

<?php include_once "footer.php" ?>