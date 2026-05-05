<?php
session_start();
require_once 'database.php';
$db = new Database();

// 1. XỬ LÝ LOGIC "NHẬP KHO ĐỒ BẢO TRÌ/GIẶT ỦI" TẠI CHỖ
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'restock') {
    $id_variant = isset($_POST['id_variant']) ? (int)$_POST['id_variant'] : 0;
    $soLuongNhap = isset($_POST['soLuongNhap']) ? (int)$_POST['soLuongNhap'] : 0;

    if ($id_variant > 0 && $soLuongNhap > 0) {
        $sql_update = "UPDATE quanao_variants 
                SET soLuong_BaoTri = soLuong_BaoTri - ?, 
                    soLuong_CoSan = soLuong_CoSan + ? 
                WHERE id_variant = ?";
        
        $affected = $db->execute($sql_update, [$soLuongNhap, $soLuongNhap, $id_variant]);
        
        if ($affected > 0) {
            $_SESSION['msg'] = "🎉 Đã nhập lại kho thành công $soLuongNhap sản phẩm!";
        } else {
            $_SESSION['err'] = "❌ Cập nhật thất bại. Không tìm thấy mã sản phẩm trong hệ thống.";
        }
    } else {
        $_SESSION['err'] = "❌ Lỗi: ID hoặc Số lượng không hợp lệ ($id_variant - $soLuongNhap).";
    }
    
    header("Location: crud_aura.php");
    exit();
}

// Lấy thông báo từ session để hiển thị
$msg = "";
$err = "";
if (isset($_SESSION['msg'])) { $msg = $_SESSION['msg']; unset($_SESSION['msg']); }
if (isset($_SESSION['err'])) { $err = $_SESSION['err']; unset($_SESSION['err']); }

// Xử lý tìm kiếm
$searchKeyword = "";
$whereClause = "";
$params = [];
if (isset($_GET['search']) && trim($_GET['search']) !== '') {
    $searchKeyword = trim($_GET['search']);
    $whereClause = " WHERE q.tenQuanAo LIKE ? OR q.maQuanAo = ? ";
    $params = ["%$searchKeyword%", $searchKeyword];
}

// 2. CẬP NHẬT SQL LẤY DANH SÁCH CHUNG
$sql = "SELECT q.*, l.tenLoaiQuanAo, 
        (SELECT SUM(soLuong_CoSan) FROM quanao_variants WHERE maQuanAo = q.maQuanAo) as tongKho,
        (SELECT SUM(soLuong_BaoTri) FROM quanao_variants WHERE maQuanAo = q.maQuanAo) as tongBaoTri,
        (SELECT GROUP_CONCAT(CONCAT(kichThuoc, '(', soLuong_CoSan, ')') SEPARATOR ', ') 
         FROM quanao_variants WHERE maQuanAo = q.maQuanAo) as chiTietSize
        FROM quanao q 
        LEFT JOIN loaiqa l ON q.maLoaiQuanAo = l.maLoaiQuanAo 
        $whereClause
        ORDER BY q.maQuanAo DESC";

$items = $db->select($sql, $params);

// 3. LẤY DANH SÁCH CHI TIẾT BẢO TRÌ
$sql_baotri = "SELECT v.*, q.tenQuanAo 
               FROM quanao_variants v 
               JOIN quanao q ON v.maQuanAo = q.maQuanAo 
               WHERE v.soLuong_BaoTri > 0";
$list_baotri = $db->select($sql_baotri);

$baotri_by_product = [];
foreach ($list_baotri as $bt) {
    $baotri_by_product[$bt['maQuanAo']][] = $bt;
}

include_once "admin_header.php"; 
?>

<main class="content" style="margin-top: 100px; min-height: 80vh;">
    <div class="container-fluid p-4">
        
        <?php if (!empty($msg)): ?>
            <div class="alert alert-success alert-dismissible fade show font-weight-bold shadow-sm">
                <?= htmlspecialchars($msg) ?>
                <button type="button" class="close" data-dismiss="alert">&times;</button>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($err)): ?>
            <div class="alert alert-danger alert-dismissible fade show font-weight-bold shadow-sm">
                <?= htmlspecialchars($err) ?>
                <button type="button" class="close" data-dismiss="alert">&times;</button>
            </div>
        <?php endif; ?>

        <div class="row mb-3 align-items-center">
            <div class="col-md-6">
                <h2>QUẢN TRỊ KHO AURA</h2>
            </div>
            <div class="col-md-6 text-right">
                <a href="form_add_aura.php" class="btn btn-warning border border-dark font-weight-bold shadow-sm">
                    <i class="fa fa-plus mr-1"></i> THÊM MỚI
                </a>
            </div>
        </div>

        <div class="row mb-4">
            <div class="col-12 d-flex justify-content-end align-items-center">
                <?php if ($searchKeyword !== ''): ?>
                    <span class="mr-3">
                        Kết quả cho: <strong><?= htmlspecialchars($searchKeyword) ?></strong>
                        <a href="crud_aura.php" class="text-danger ml-2" title="Xóa tìm kiếm"><i class="fa fa-times-circle"></i> Xóa</a>
                    </span>
                <?php endif; ?>
                
                <form method="GET" action="crud_aura.php" class="form-inline">
                    <div class="input-group" style="width: 300px;">
                        <input type="text" name="search" class="form-control" 
                               style="background-color: #e9ecef; border: 1px solid #ced4da;" 
                               placeholder="Tìm tên hoặc mã..." 
                               value="<?= htmlspecialchars($searchKeyword) ?>">
                        <div class="input-group-append">
                            <button class="btn btn-secondary" type="submit">
                                <i class="fa fa-search"></i>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="card shadow-sm border-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 text-center">
                    <thead class="bg-dark text-warning">
                        <tr>
                            <th>Ảnh</th>
                            <th>Mã SP</th>
                            <th>Tên Trang Phục</th>
                            <th>Biến thể (Size: Kho)</th> 
                            <th>Giá Thuê</th>
                            <th>Sẵn Sàng</th>
                            <th>Đang Bảo Trì</th>
                            <th>Tình Trạng</th>
                            <th>Thao Tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($items) > 0): ?>
                            <?php foreach ($items as $item) { ?>
                                <tr>
                                    <td><img src="./hinh/<?= $item['hinhQuanAo'] ?>" style="width: 50px; height: 70px; object-fit: cover; border-radius: 4px;"></td>
                                    <td><span class="badge badge-dark">#<?= $item['maQuanAo'] ?></span></td>
                                    <td class="text-left" style="font-weight: 600;"><?= htmlspecialchars($item['tenQuanAo']) ?></td>
                                    <td><small class="text-primary font-weight-bold"><?= $item['chiTietSize'] ?? 'Chưa có size' ?></small></td>
                                    <td class="font-weight-bold"><?= number_format($item['giaQuanAo']) ?>đ</td>
                                    <td><strong class="text-success"><?= $item['tongKho'] ?? 0 ?></strong></td>
                                    <td>
                                        <?php if(($item['tongBaoTri'] ?? 0) > 0): ?>
                                            <strong class="text-danger"><?= $item['tongBaoTri'] ?></strong>
                                        <?php else: ?>
                                            <span class="text-muted">0</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php
                                        $hienThi = ($item['tinhTrang'] == 'Ngừng Kinh Doanh') ? 'Ngừng Kinh Doanh' : (($item['tongKho'] > 0) ? 'Kinh Doanh' : 'Hết hàng');
                                        $class = ($item['tinhTrang'] == 'Ngừng Kinh Doanh') ? 'badge-secondary' : (($item['tongKho'] > 0) ? 'badge-success' : 'badge-danger');
                                        ?>
                                        <span class="badge <?= $class ?> px-2 py-1"><?= $hienThi ?></span>
                                    </td>
                                    <td>
                                        <div class="d-flex justify-content-center">
                                            <a href="form_edit_aura.php?id=<?= $item['maQuanAo'] ?>" class="btn btn-sm btn-success mr-1" title="Chỉnh sửa">
                                                <i class="fa fa-edit"></i>
                                            </a>
                                            
                                            <?php $hasBaoTri = ($item['tongBaoTri'] ?? 0) > 0; ?>
                                            <button type="button" class="btn btn-sm btn-warning font-weight-bold mr-1" 
                                                <?= $hasBaoTri ? 'data-toggle="modal" data-target="#modalRestock_'.$item['maQuanAo'].'" data-bs-toggle="modal" data-bs-target="#modalRestock_'.$item['maQuanAo'].'"' : 'disabled style="opacity: 0.5; cursor: not-allowed;"' ?> 
                                                title="Hoàn tất giặt ủi, nhập lại kho">
                                                <i class="fa fa-recycle"></i>
                                            </button>

                                            <a href="delete_aura.php?id=<?= $item['maQuanAo'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Xóa sản phẩm này?')">
                                                <i class="fa fa-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php } ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="9" class="text-center py-4">Không tìm thấy sản phẩm nào!</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<?php foreach ($baotri_by_product as $maQA => $variants): ?>
<div class="modal fade" id="modalRestock_<?= $maQA ?>" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-warning">
                <h5 class="modal-title font-weight-bold text-dark"><i class="fa fa-recycle mr-2"></i> NHẬP KHO ĐỒ ĐÃ GIẶT</h5>
                <button type="button" class="close btn-close" data-dismiss="modal" data-bs-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body text-left">
                <p>Tên trang phục: <strong><?= htmlspecialchars($variants[0]['tenQuanAo']) ?></strong></p>
                <table class="table table-sm table-bordered text-center">
                    <thead class="bg-light">
                        <tr>
                            <th width="20%">Size</th>
                            <th width="25%">Đang giặt</th>
                            <th>Số lượng nhập & Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($variants as $v): ?>
                        <tr>
                            <td class="align-middle font-weight-bold"><?= $v['kichThuoc'] ?></td>
                            <td class="text-danger font-weight-bold align-middle"><?= $v['soLuong_BaoTri'] ?></td>
                            
                            <td class="align-middle">
                                <div class="d-flex justify-content-center align-items-center">
                                    <input type="number" id="sl_<?= $v['id_variant'] ?>" 
                                           class="form-control form-control-sm mr-2 font-weight-bold text-success" 
                                           style="width: 70px;" 
                                           value="<?= $v['soLuong_BaoTri'] ?>" 
                                           min="1" max="<?= $v['soLuong_BaoTri'] ?>" 
                                           onkeypress="if(event.key === 'Enter') submitRestock(<?= $v['id_variant'] ?>)">
                                    
                                    <button type="button" onclick="submitRestock(<?= $v['id_variant'] ?>)" class="btn btn-sm btn-success font-weight-bold px-3 shadow-sm">Lưu</button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php endforeach; ?>

<script>
function submitRestock(idVariant) {
    // Fix 2: Bổ sung parseInt để đảm bảo lấy ra số nguyên hợp lệ thay vì chuỗi Text
    var inputVal = document.getElementById('sl_' + idVariant).value;
    var sl = parseInt(inputVal);
    
    if(isNaN(sl) || sl <= 0) {
        alert("Vui lòng nhập số lượng hợp lệ (lớn hơn 0)!");
        return;
    }

    // Tự động tạo form ảo và Submit để tránh hoàn toàn lỗi HTML của trình duyệt
    var form = document.createElement("form");
    form.method = "POST";
    form.action = "crud_aura.php";
    form.style.display = "none";
    
    var inputAction = document.createElement("input");
    inputAction.type = "hidden";
    inputAction.name = "action";
    inputAction.value = "restock";
    form.appendChild(inputAction);
    
    var inputId = document.createElement("input");
    inputId.type = "hidden";
    inputId.name = "id_variant";
    inputId.value = idVariant;
    form.appendChild(inputId);
    
    var inputSl = document.createElement("input");
    inputSl.type = "hidden";
    inputSl.name = "soLuongNhap";
    inputSl.value = sl;
    form.appendChild(inputSl);
    
    document.body.appendChild(form);
    form.submit(); // Lệnh này sẽ gọi POST về chính trang này và kích hoạt Logic CSDL ở dòng 6
}
</script>

<?php include_once "footer.php"; ?>