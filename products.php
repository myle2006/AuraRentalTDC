<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
if (session_status() === PHP_SESSION_NONE) { session_start(); }

require_once "database.php";
if (!isset($db)) { $db = new Database(); }

// --- NHẬN DỮ LIỆU BỘ LỌC ---
$keyword      = isset($_GET['timkiem']) ? trim($_GET['timkiem']) : '';
$maloai       = isset($_GET['loai']) ? (array)$_GET['loai'] : [];
$thuong_hieu  = isset($_GET['thuong_hieu']) ? (array)$_GET['thuong_hieu'] : [];
$mau          = isset($_GET['mau']) ? (array)$_GET['mau'] : [];
$gia_min      = isset($_GET['gia_min']) && $_GET['gia_min'] !== '' ? (int)$_GET['gia_min'] : 0;
$gia_max      = isset($_GET['gia_max']) && $_GET['gia_max'] !== '' ? (int)$_GET['gia_max'] : 0;

$page         = isset($_GET['page']) ? (int) $_GET['page'] : 1;
$per_page     = 12; 
$offset       = ($page - 1) * $per_page;

// --- XÂY DỰNG ĐIỀU KIỆN WHERE ---
$where = " WHERE 1=1";
$params = [];
$where .= " AND (SELECT SUM(soLuong_CoSan) FROM quanao_variants WHERE maQuanAo = q.maQuanAo) > 0";

if ($keyword !== '') {
    $where .= " AND (q.tenQuanAo LIKE ? OR q.maQuanAo LIKE ? OR m.tenMau LIKE ?)";
    $params[] = "%$keyword%"; $params[] = "%$keyword%"; $params[] = "%$keyword%";
}

if ($gia_min > 0) { $where .= " AND q.giaQuanAo >= ?"; $params[] = $gia_min; }
if ($gia_max > 0) { $where .= " AND q.giaQuanAo <= ?"; $params[] = $gia_max; }

function buildInClause(&$where, &$params, $data, $column) {
    if (!empty($data)) {
        $placeholders = implode(',', array_fill(0, count($data), '?'));
        $where .= " AND $column IN ($placeholders)";
        foreach ($data as $val) $params[] = $val;
    }
}
buildInClause($where, $params, $maloai, "q.maLoaiQuanAo");
buildInClause($where, $params, $thuong_hieu, "q.thuongHieu");
buildInClause($where, $params, $mau, "q.mauSac");

// --- TRUY VẤN DỮ LIỆU ---
$sql_count = "SELECT COUNT(*) as total FROM quanao q LEFT JOIN mau_sac m ON q.mauSac = m.maMau $where";
$total_items = $db->select($sql_count, $params)[0]['total'];
$total_pages = ceil($total_items / $per_page);

$sql = "SELECT q.*, l.tenLoaiQuanAo, m.tenMau, m.maHex,
        (SELECT SUM(soLuong_CoSan) FROM quanao_variants WHERE maQuanAo = q.maQuanAo) as tongKho 
        FROM quanao q 
        LEFT JOIN loaiqa l ON q.maLoaiQuanAo = l.maLoaiQuanAo 
        LEFT JOIN mau_sac m ON q.mauSac = m.maMau 
        $where ORDER BY q.maQuanAo DESC LIMIT $per_page OFFSET $offset";
$dssach = $db->select($sql, $params);

$dsloai = $db->select("SELECT * FROM loaiqa");
$dsthuonghieu = $db->select("SELECT DISTINCT thuongHieu FROM quanao WHERE thuongHieu != '' ORDER BY thuongHieu ASC");


?>
<?php include_once "header.php" ?>

<style>
    body { background-color: #fff; color: #333; }
    
    /* Sử dụng container chuẩn để thu gọn bề ngang */
    .main-wrapper { 
        display: flex; 
        margin-top: 80px; 
        gap: 40px; /* Khoảng cách vừa phải */
        padding-bottom: 60px;
    }
    
    /* Sidebar Filter - Gọn gàng và thanh lịch */
    .filter-sidebar {
        width: 240px;
        flex-shrink: 0;
        padding-right: 20px;
        height: fit-content;
        position: sticky;
        top: 120px;
    }
    .filter-title { font-size: 16px; font-weight: 700; margin-bottom: 25px; text-transform: uppercase; letter-spacing: 1px; }
    .filter-group { margin-bottom: 30px; border-bottom: 1px solid #f5f5f5; padding-bottom: 20px; }
    .filter-group:last-child { border-bottom: none; }
    .filter-group-label { font-size: 12px; font-weight: 700; color: #222; text-transform: uppercase; margin-bottom: 15px; display: block; }
    
    .filter-list { list-style: none; padding: 0; margin: 0; }
    .filter-list li { margin-bottom: 10px; font-size: 13.5px; display: flex; align-items: center; color: #555; }
    .filter-list input { margin-right: 10px; accent-color: #000; cursor: pointer; }

    .price-inputs { display: flex; gap: 8px; }
    .price-inputs input { width: 100%; border: 1px solid #eee; padding: 6px 10px; font-size: 12px; border-radius: 2px; }

    /* Product Grid */
    .product-grid { flex-grow: 1; }
    .product-card-aura { text-align: center; margin-bottom: 45px; transition: 0.3s; }
    
    .img-container { 
        width: 100%; 
        aspect-ratio: 3 / 4; 
        overflow: hidden; 
        margin-bottom: 15px; 
        background-color: #fcfcfc; 
    }
    .img-container img { width: 100%; height: 100%; object-fit: cover; transition: 0.5s; }
    .product-card-aura:hover img { transform: scale(1.03); }

    .brand-name { font-size: 10px; text-transform: uppercase; letter-spacing: 1px; color: #bbb; margin-bottom: 5px; }
    .product-title { font-size: 14px; font-weight: 500; color: #000; margin-bottom: 5px; height: 40px; overflow: hidden; }
    .price-main { font-weight: 700; color: #000; font-size: 13px; }
    .deposit-text { color: #999; font-size: 11px; }

    /* Button Group - Chỉ hiện nhẹ nhàng khi hover */
    .btn-group-aura { display: flex; gap: 5px; justify-content: center; margin-top: 12px; opacity: 0; transition: 0.3s; }
    .product-card-aura:hover .btn-group-aura { opacity: 1; }
    
    .btn-aura { font-size: 10px; text-transform: uppercase; font-weight: 700; padding: 10px 5px; flex: 1; text-decoration: none; border: 1px solid #000; transition: 0.3s; }
    .btn-detail { background: #fff; color: #000; }
    .btn-rent { background: #000; color: #fff; }
    
    .search-input { border: 1px solid #eee; padding: 10px 15px; font-size: 13px; width: 100%; margin-bottom: 20px; border-radius: 4px; }
    .btn-apply { background: #000; color: #fff; border: none; width: 100%; padding: 12px; font-weight: bold; font-size: 11px; cursor: pointer; letter-spacing: 1px; }
</style>

<div class="container main-wrapper"> <aside class="filter-sidebar">
        <form action="products.php" method="GET">
            <div class="filter-title">Lọc sản phẩm</div>
            
            <input type="text" name="timkiem" class="search-input" placeholder="Tìm tên sản phẩm..." value="<?= htmlspecialchars($keyword) ?>">

            <div class="filter-group">
                <span class="filter-group-label">Giá thuê</span>
                <div class="price-inputs">
                    <input type="number" name="gia_min" placeholder="Từ" value="<?= $gia_min > 0 ? $gia_min : '' ?>">
                    <input type="number" name="gia_max" placeholder="Đến" value="<?= $gia_max > 0 ? $gia_max : '' ?>">
                </div>
            </div>

            <div class="filter-group">
                <span class="filter-group-label">Danh mục</span>
                <ul class="filter-list">
                    <?php foreach ($dsloai as $l): ?>
                        <li>
                            <input type="checkbox" name="loai[]" value="<?= $l['maLoaiQuanAo'] ?>" <?= in_array($l['maLoaiQuanAo'], $maloai) ? 'checked' : '' ?>>
                            <?= htmlspecialchars($l['tenLoaiQuanAo']) ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <div class="filter-group">
                <span class="filter-group-label">Thương hiệu</span>
                <ul class="filter-list">
                    <?php foreach ($dsthuonghieu as $th): ?>
                        <li>
                            <input type="checkbox" name="thuong_hieu[]" value="<?= $th['thuongHieu'] ?>" <?= in_array($th['thuongHieu'], $thuong_hieu) ? 'checked' : '' ?>>
                            <?= htmlspecialchars($th['thuongHieu']) ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <button type="submit" class="btn-apply">ÁP DỤNG</button>
            <div class="text-center mt-3">
                <a href="products.php" class="text-muted" style="font-size: 11px;">Xóa lọc</a>
            </div>
        </form>
    </aside>

    <section class="product-grid">
        <div class="row g-3"> <?php if (!empty($dssach)): ?>
                <?php foreach ($dssach as $s): ?>
                <div class="col-lg-3 col-md-4 col-6"> 
                    <div class="product-card-aura">
                        <a href="single-product.php?id=<?= $s['maQuanAo'] ?>" style="text-decoration: none;">
                            <div class="img-container">
                                <img src="./hinh/<?= $s['hinhQuanAo'] ?>" alt="<?= htmlspecialchars($s['tenQuanAo']) ?>">
                            </div>
                            <div class="brand-name"><?= htmlspecialchars($s['thuongHieu'] ?? 'AURA') ?></div>
                            <div class="product-title"><?= htmlspecialchars($s['tenQuanAo']) ?></div>
                            <div class="price-main"><?= number_format($s['giaQuanAo'], 0, ',', '.') ?> đ</div>
                            <div class="deposit-text">Cọc: <?= number_format($s['giaQuanAo'] * 0.5, 0, ',', '.') ?> đ</div>
                        </a>
                        <div class="btn-group-aura">
                            <a href="single-product.php?id=<?= $s['maQuanAo'] ?>" class="btn-aura btn-detail">Chi tiết</a>
                            <a href="single-product.php?id=<?= $s['maQuanAo'] ?>" class="btn-aura btn-rent">Thuê</a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12 text-center py-5">
                    <p class="text-muted">Không tìm thấy sản phẩm.</p>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($total_pages > 1): ?>
        <nav class="mt-4">
            <ul class="pagination justify-content-center pagination-sm">
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <?php 
                        $query = $_GET; $query['page'] = $i;
                    ?>
                    <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
                        <a class="page-link border-0 text-dark" href="products.php?<?= http_build_query($query) ?>"><?= $i ?></a>
                    </li>
                <?php endfor; ?>
            </ul>
        </nav>
        <?php endif; ?>
    </section>
</div>

<?php include_once "footer.php"; ?>