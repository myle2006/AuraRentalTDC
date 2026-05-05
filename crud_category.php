<?php
session_start();
require_once "database.php";
$db = new Database();
function generateNextID($db, $table, $column, $prefix) {
    $sql = "SELECT $column FROM $table ORDER BY $column DESC LIMIT 1";
    $result = $db->select($sql);
    if (empty($result)) return $prefix . "01";
    
    $lastID = $result[0][$column]; // Ví dụ: "L03"
    $number = (int)substr($lastID, strlen($prefix)); // Lấy phần số: 3
    $nextNumber = $number + 1;
    return $prefix . str_pad($nextNumber, 2, '0', STR_PAD_LEFT); // Trả về "L04"
}
// Tự động sinh mã loại mới cho form thêm
$nextCatID = generateNextID($db, 'loaiqa', 'maLoaiQuanAo', 'L');

$categories = $db->select("SELECT * FROM loaiqa");
include_once "admin_header.php";
?>

<div class="container" style="margin-top: 150px; margin-bottom: 50px;">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 style="font-weight: 800;">QUẢN LÝ DANH MỤC</h2>
        <button class="btn btn-success" data-toggle="modal" data-target="#addCategoryModal">
            <i class="fa fa-plus"></i> THÊM DANH MỤC
        </button>
    </div>

    <table class="table table-bordered table-hover text-center shadow-sm">
        <thead class="thead-dark">
            <tr>
                <th>Mã Loại</th>
                <th>Tên Loại</th>
                <th>Hình Ảnh</th>
                <th>Thao tác</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($categories as $cat): ?>
            <tr>
                <td><span class="badge badge-dark">#<?= $cat['maLoaiQuanAo'] ?></span></td>
                <td><strong><?= $cat['tenLoaiQuanAo'] ?></strong></td>
                <td>
                    <?php if(!empty($cat['hinhLoaiQuanAo'])): ?>
                        <img src="./hinh/<?= $cat['hinhLoaiQuanAo'] ?>" width="50" class="rounded">
                    <?php else: ?>
                        <span class="text-muted">Không có ảnh</span>
                    <?php endif; ?>
                </td>
                <td>
                    <button class="btn btn-warning btn-sm edit-cat-btn" 
                            data-id="<?= $cat['maLoaiQuanAo'] ?>" 
                            data-name="<?= $cat['tenLoaiQuanAo'] ?>"
                            data-toggle="modal" data-target="#editCategoryModal">Sửa</button>
                    <a href="delete_category.php?id=<?= $cat['maLoaiQuanAo'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Xóa danh mục sẽ xóa toàn bộ sản phẩm liên quan?')">Xóa</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="modal fade" id="addCategoryModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form action="add_category.php" method="POST" enctype="multipart/form-data">
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title">THÊM DANH MỤC MỚI</h5>
                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>Mã loại (Tự động):</label>
                        <input type="text" name="maLoai" class="form-control" value="<?= $nextCatID ?>" readonly>
                    </div>
                    <div class="form-group">
                        <label>Tên danh mục <span class="text-danger">*</span>:</label>
                        <input type="text" name="tenLoai" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Hình ảnh (Không bắt buộc):</label>
                        <input type="file" name="hinhLoai" class="form-control-file">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-success">Lưu danh mục</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="editCategoryModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form action="edit_category.php" method="POST" enctype="multipart/form-data">
                <div class="modal-header bg-warning">
                    <h5 class="modal-title">SỬA DANH MỤC</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="maLoai" id="edit_id">
                    <div class="form-group">
                        <label>Tên danh mục <span class="text-danger">*</span>:</label>
                        <input type="text" name="tenLoai" id="edit_name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Thay đổi hình ảnh:</label>
                        <input type="file" name="hinhLoai" class="form-control-file">
                        <small class="text-muted">Để trống nếu muốn giữ ảnh cũ.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">Cập nhật</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Javascript để đổ dữ liệu vào modal sửa khi nhấn nút
$(document).on("click", ".edit-cat-btn", function () {
     var catId = $(this).data('id');
     var catName = $(this).data('name');
     $("#edit_id").val(catId);
     $("#edit_name").val(catName);
});
</script>

