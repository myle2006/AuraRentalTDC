<?php
include_once 'database.php';
$db = new Database();
$id = isset($_GET['id']) ? $_GET['id'] : '';
$result = $db->select("SELECT * FROM quanao WHERE maQuanAo = ?", [$id]);
$variants = $db->select("SELECT * FROM quanao_variants WHERE maQuanAo = ?", [$id]);
$loaiqa = $db->select("SELECT * FROM loaiqa");

if (count($result) > 0) { $item = $result[0]; } 
else { echo "<script>alert('Không tìm thấy trang phục!'); window.location.href='crud_aura.php';</script>"; exit(); }
include_once 'admin_header.php';
?>

<main class="content" style="margin-top: 100px; min-height: 80vh;">
    <div class="container">
        <div class="row mb-4">
            <div class="col-md-12">
                <h3 style="font-weight: 800; border-left: 5px solid #28a745; padding-left: 15px;">
                    CẬP NHẬT TRANG PHỤC: #<?= $item['maQuanAo'] ?>
                </h3>
            </div>
        </div>

        <div class="card p-4 shadow-sm border-0" style="background-color: #fdfdfd;">
            <form method="POST" enctype="multipart/form-data" action="edit_aura.php">
                <input type="hidden" name="maQuanAo" value="<?= $item['maQuanAo'] ?>">
                <input type="hidden" name="old_image" value="<?= $item['hinhQuanAo'] ?>">

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="font-weight-bold">Tên trang phục <span class="text-danger">*</span></label>
                        <input name="tenQuanAo" type="text" class="form-control" value="<?= htmlspecialchars($item['tenQuanAo']) ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="font-weight-bold">Loại trang phục <span class="text-danger">*</span></label>
                        <select class="form-control" name="maLoaiQuanAo" required>
                            <?php foreach ($loaiqa as $l) { ?>
                                <option value="<?= $l['maLoaiQuanAo'] ?>" <?= ($l['maLoaiQuanAo'] == $item['maLoaiQuanAo']) ? 'selected' : '' ?>>
                                    <?= $l['tenLoaiQuanAo'] ?>
                                </option>
                            <?php } ?>
                        </select>
                    </div>

                    <div class="col-md-4 mb-3">
                        <label class="font-weight-bold">Giá thuê (VNĐ) <span class="text-danger">*</span></label>
                        <input name="giaQuanAo" type="number" class="form-control" value="<?= $item['giaQuanAo'] ?>" required>
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <label class="font-weight-bold">Tình trạng niêm yết <span class="text-danger">*</span></label>
                        <select class="form-control" name="tinhTrang">
                            <option value="Kinh Doanh" <?= ($item['tinhTrang'] == 'Kinh Doanh') ? 'selected' : '' ?>>Kinh Doanh (Hiển thị cho thuê)</option>
                            <option value="Ngừng Kinh Doanh" <?= ($item['tinhTrang'] == 'Ngừng Kinh Doanh') ? 'selected' : '' ?>>Ngừng Kinh Doanh (Tạm ẩn khỏi web)</option>
                        </select>
                    </div>

                    <div class="col-md-12 mb-3">
                        <label class="font-weight-bold text-primary">Quản lý kho chi tiết theo Size & Trạng thái:</label>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered bg-white text-center">
                                <thead class="thead-light">
                                    <tr class="small">
                                        <th>Kích thước</th>
                                        <th class="text-success">Có sẵn (Trong kho)</th>
                                        <th class="text-primary">Đang thuê (Khách giữ)</th>
                                        <th class="text-warning">Bảo trì (Giặt/Ủi)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($variants as $v): ?>
                                        <tr>
                                            <td class="align-middle font-weight-bold">
                                                Size <?= $v['kichThuoc'] ?>
                                                <input type="hidden" name="old_variants[<?= $v['id_variant'] ?>][size]" value="<?= $v['kichThuoc'] ?>">
                                            </td>
                                            <td>
                                                <input type="number" class="form-control form-control-sm text-center" name="old_variants[<?= $v['id_variant'] ?>][co_san]" value="<?= $v['soLuong_CoSan'] ?>" min="0">
                                            </td>
                                            <td>
                                                <input type="number" class="form-control form-control-sm text-center" name="old_variants[<?= $v['id_variant'] ?>][dang_thue]" value="<?= $v['soLuong_DangThue'] ?>" min="0">
                                            </td>
                                            <td>
                                                <input type="number" class="form-control form-control-sm text-center" name="old_variants[<?= $v['id_variant'] ?>][bao_tri]" value="<?= $v['soLuong_BaoTri'] ?>" min="0">
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="col-md-4 mb-3">
                        <label class="font-weight-bold">Màu sắc</label>
                        <input name="mauSac" type="color" class="form-control p-1" style="height: 40px; cursor:pointer;" value="<?= htmlspecialchars($item['mauSac']) ?>">
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <label class="font-weight-bold">Năm sản xuất</label>
                        <input name="namSanXuat" type="number" class="form-control" value="<?= $item['namSanXuat'] ?>">
                    </div>

                    <div class="col-md-12 mb-3">
                        <label class="font-weight-bold">Thương hiệu / Xuất xứ <span class="text-danger">*</span></label>
                        <input name="thuongHieu" type="text" class="form-control" value="<?= htmlspecialchars($item['thuongHieu']) ?>" required>
                    </div>

                    <div class="col-md-12 mb-3">
                        <label class="font-weight-bold">Mô tả sản phẩm</label>
                        <textarea name="moTa" class="form-control" rows="4" placeholder="Nhập giới thiệu chi tiết..."><?= htmlspecialchars($item['moTa'] ?? '') ?></textarea>
                    </div>

                    <div class="col-md-12 mb-4">
                        <label class="font-weight-bold">Hình ảnh sản phẩm</label>
                        <div class="d-flex align-items-center p-2" style="border: 1px solid #ddd; border-radius: 5px; background: #fff;">
                            <img src="./hinh/<?= $item['hinhQuanAo'] ?>" style="width: 80px; height: 100px; object-fit: cover; margin-right: 15px; border-radius: 4px;">
                            <div>
                                <input type="file" name="hinhQuanAo" class="form-control-file" accept="image/*">
                                <small class="text-muted d-block mt-1 italic">Để trống nếu muốn giữ nguyên ảnh cũ.</small>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="text-right border-top pt-3">
                    <a href="crud_aura.php" class="btn btn-secondary px-4 mr-2">HỦY BỎ</a>
                    <button type="submit" class="btn btn-success px-5" name="edit" style="font-weight: bold; background-color: #28a745; border: none;">
                        LƯU THAY ĐỔI
                    </button>
                </div>
            </form>
        </div>
    </div>
</main>