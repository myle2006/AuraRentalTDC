<?php
// --- KIỂM TRA QUYỀN TRUY CẬP (SECURITY) ---

// 1. Khởi động session để kiểm tra thông tin đăng nhập
session_start();

// 2. Kiểm tra nếu không có thông tin user trong session HOẶC user không phải là admin
// Nếu vi phạm, lập tức chuyển hướng về trang chủ để bảo vệ khu vực quản trị
if (!isset($_SESSION['user']) || $_SESSION['user']['quyen'] !== 'admin') { 
    header("Location: index.php"); 
    exit(); 
}

// Nhúng phần Header của trang (thường chứa CSS, Sidebar của Admin)
include "header.php";
?>

<div class="container" style="margin-top: 150px; max-width: 500px;">
    <div class="card shadow-sm p-4 border-0" style="border-radius: 10px;">
        <h3 class="font-weight-bold text-center mb-4" style="color: darkred;">THÊM DANH MỤC</h3>
        
        <form action="add_category.php" method="POST">
            
            <div class="form-group">
                <label class="small font-weight-bold">Mã loại danh mục</label>
                <input type="text" name="maLoai" placeholder="Ví dụ: L04" class="form-control mb-2" required>
            </div>

            <div class="form-group">
                <label class="small font-weight-bold">Tên danh mục</label>
                <input type="text" name="tenLoai" placeholder="Tên danh mục mới" class="form-control mb-2" required>
            </div>

            <div class="form-group">
                <label class="small font-weight-bold">Tên tệp hình ảnh / Icon</label>
                <input type="text" name="hinhLoai" placeholder="Ví dụ: icon_aodai.png" class="form-control mb-2" required>
            </div>

            <div class="d-flex justify-content-between mt-4">
                <button type="submit" class="btn btn-primary px-4 shadow-sm">
                    <i class="fa fa-save mr-1"></i> Lưu danh mục
                </button>
                <a href="crud_category.php" class="btn btn-secondary px-4">Hủy bỏ</a>
            </div>

        </form>
    </div>
</div>

<?php 
// Bạn có thể thêm footer.php ở đây nếu cần
?>