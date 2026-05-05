<?php
// --- KHỞI TẠO VÀ TRUY VẤN DỮ LIỆU ---
include_once 'database.php';
$db = new Database();

// Lấy danh sách tất cả các loại trang phục từ DB để đổ vào thẻ <select>
$loaiqa = $db->select("SELECT * FROM loaiqa");

// Sử dụng admin_header để có giao diện quản trị và Sidebar
include_once 'admin_header.php';
?>

<div class="admin-card-body">
    
    <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
        <h3 class="m-0 text-dark" style="font-weight: 800; border-left: 5px solid #e62117; padding-left: 15px;">
            THÊM TRANG PHỤC MỚI
        </h3>
        <a href="crud_aura.php" class="btn btn-outline-dark font-weight-bold shadow-sm">
            <i class="fa fa-arrow-left mr-1"></i> Quay lại kho
        </a>
    </div>

    <form id="formAddAura" method="POST" enctype="multipart/form-data" action="add_aura.php">
        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="font-weight-bold">Tên trang phục <span class="text-danger">*</span></label>
                <input name="tenQuanAo" type="text" class="form-control" placeholder="Ví dụ: Áo Dài Tứ Thân" required>
            </div>

            <div class="col-md-6 mb-3">
                <label class="font-weight-bold">Loại trang phục <span class="text-danger">*</span></label>
                <select class="form-control" name="maLoaiQuanAo" required>
                    <option value="">-- Chọn loại --</option>
                    <?php foreach ($loaiqa as $l) { ?>
                        <option value="<?= $l['maLoaiQuanAo'] ?>"><?= $l['tenLoaiQuanAo'] ?></option>
                    <?php } ?>
                </select>
            </div>

            <div class="col-md-4 mb-3">
                <label class="font-weight-bold">Giá thuê (VNĐ) <span class="text-danger">*</span></label>
                <input name="giaQuanAo" type="number" min="0" class="form-control" placeholder="0" required>
            </div>
            
            <div class="col-md-4 mb-3">
                <label class="font-weight-bold">Tình trạng niêm yết <span class="text-danger">*</span></label>
                <select class="form-control" name="tinhTrang" required>
                    <option value="Kinh Doanh">Kinh Doanh (Hiển thị cho thuê)</option>
                    <option value="Ngừng Kinh Doanh">Ngừng Kinh Doanh (Tạm ẩn khỏi web)</option>
                </select>
            </div>

            <div class="col-md-4 mb-3">
                <label class="font-weight-bold">Màu sắc chủ đạo <span class="text-danger">*</span></label>
                <div class="input-group">
                    <input name="mauSac" type="text" class="form-control" placeholder="Nhập tên màu (VD: red...)" required 
                           oninput="document.getElementById('colorPreviewAdd').style.backgroundColor = this.value || 'transparent';">
                    <div class="input-group-append">
                        <span class="input-group-text shadow-sm" id="colorPreviewAdd" style="width: 50px; background-color: transparent; transition: background-color 0.3s ease;"></span>
                    </div>
                </div>
            </div>

            <div class="col-md-12 mb-3 p-3 bg-light rounded border">
                <label class="font-weight-bold text-primary">Danh sách Kích thước & Số lượng <span class="text-danger">*</span></label>
                <div id="variant-container">
                    <div class="row mb-2 variant-row">
                        <div class="col-md-5">
                            <select class="form-control" name="variants[0][size]" required>
                                <option value="S">S</option>
                                <option value="M" selected>M</option>
                                <option value="L">L</option>
                                <option value="XL">XL</option>
                            </select>
                        </div>
                        <div class="col-md-5">
                            <input type="number" name="variants[0][stock]" class="form-control" placeholder="Số lượng kho" min="1" required>
                        </div>
                        <div class="col-md-2">
                            <button type="button" class="btn btn-danger btn-block remove-variant"><i class="fa fa-trash"></i> Xóa</button>
                        </div>
                    </div>
                </div>
                <button type="button" class="btn btn-sm btn-info mt-2 font-weight-bold" id="add-variant-btn">+ Thêm size khác</button>
            </div>

            <div class="col-md-6 mb-3">
                <label class="font-weight-bold">Năm sản xuất</label>
                <input name="namSanXuat" type="number" class="form-control" value="<?= date('Y') ?>">
            </div>

            <div class="col-md-6 mb-3">
                <label class="font-weight-bold">Thương hiệu / Xuất xứ <span class="text-danger">*</span></label>
                <input name="thuongHieu" type="text" class="form-control" placeholder="Ví dụ: Aura Heritage" required>
            </div>

            <div class="col-md-12 mb-3">
                <label class="font-weight-bold">Mô tả sản phẩm</label>
                <textarea name="moTa" class="form-control" rows="4" placeholder="Nhập giới thiệu chi tiết về chất liệu, kiểu dáng..."></textarea>
            </div>

            <div class="col-md-12 mb-4">
                <label class="font-weight-bold">Hình ảnh đại diện <span class="text-danger">*</span></label>
                <div class="custom-file">
                    <input type="file" name="hinhQuanAo" class="custom-file-input" id="customFile" accept="image/*" required>
                    <label class="custom-file-label" for="customFile">Chọn file ảnh từ máy tính...</label>
                </div>
            </div>
        </div>

        <div class="text-right border-top pt-4 mt-2">
            <a href="crud_aura.php" class="btn btn-light border px-4 mr-2 font-weight-bold">HỦY BỎ</a>
            <button type="submit" class="btn btn-danger px-5 font-weight-bold shadow-sm" name="add">
                XÁC NHẬN LƯU <i class="fa fa-save ml-1"></i>
            </button>
        </div>
    </form>
</div>

<script>
let variantCount = 1;
// Hàm thêm một dòng Size mới
document.getElementById('add-variant-btn').onclick = function() {
    let container = document.getElementById('variant-container');
    let html = `
        <div class="row mb-2 variant-row">
            <div class="col-md-5">
                <select class="form-control" name="variants[${variantCount}][size]" required>
                    <option value="S">S</option><option value="M">M</option><option value="L">L</option><option value="XL">XL</option>
                </select>
            </div>
            <div class="col-md-5">
                <input type="number" name="variants[${variantCount}][stock]" class="form-control" placeholder="Số lượng kho" min="1" required>
            </div>
            <div class="col-md-2">
                <button type="button" class="btn btn-danger btn-block remove-variant"><i class="fa fa-trash"></i> Xóa</button>
            </div>
        </div>`;
    container.insertAdjacentHTML('beforeend', html);
    variantCount++;
};

// Xử lý nút xóa biến thể bằng Event Delegation (Ủy quyền sự kiện)
document.getElementById('variant-container').addEventListener('click', function(e) {
    if(e.target.classList.contains('remove-variant') || e.target.closest('.remove-variant')) {
        let rows = document.querySelectorAll('.variant-row');
        // Luôn giữ lại ít nhất 1 dòng size
        if(rows.length > 1) {
            e.target.closest('.variant-row').remove();
        } else {
            alert('Phải có ít nhất 1 size!');
        }
    }
});

// Hiển thị tên file đã chọn lên thanh Input file
document.querySelector('.custom-file-input').addEventListener('change', function (e) {
    var fileName = e.target.files[0].name;
    var nextSibling = e.target.nextElementSibling;
    nextSibling.innerText = fileName;
});

// Kiểm tra dữ liệu trước khi submit (Validation)
document.getElementById('formAddAura').onsubmit = function () {
    var gia = document.getElementsByName('giaQuanAo')[0].value;
    if (gia < 0) {
        alert("Giá thuê không được để số âm!");
        return false;
    }
    return true;
};
</script>

<?php include_once 'footer.php'; ?>