<?php
session_start();
require_once "database.php";
$db = new Database();

// 1. LẤY DỮ LIỆU SẢN PHẨM
$id = $_GET['id'] ?? '';
// Join với bảng loại để lấy tên danh mục (Áo dài, Vest, Cosplay...)
$sql = "SELECT q.*, l.tenLoaiQuanAo 
        FROM quanao q 
        JOIN loaiqa l ON q.maLoaiQuanAo = l.maLoaiQuanAo 
        WHERE q.maQuanAo = ?";
$result = $db->select($sql, [$id]);

if (count($result) > 0) {
    $item = $result[0];
    // Lấy các size (biến thể) hiện có của trang phục này
    $variants = $db->select("SELECT * FROM quanao_variants WHERE maQuanAo = ?", [$id]);
} else { 
    header("Location: products.php"); 
    exit(); 
}
include "header.php";
?>

<style>
    /* CSS dành riêng cho trang chi tiết sản phẩm */
    .product-card { background: white; border-radius: 12px; box-shadow: 0 4px 20px lightgray; padding: 30px; margin-top: 30px; }
    .price-tag { color: red; font-size: 28px; font-weight: 800; }
    .deposit-info { background: mistyrose; border-left: 4px solid red; padding: 10px 15px; margin-bottom: 20px; border-radius: 4px; }
    .deposit-amount { color: firebrick; font-weight: 700; font-size: 1.1rem; }
    .btn-aura { background: red; color: white; border: none; padding: 12px 30px; border-radius: 6px; font-weight: 700; transition: 0.3s; width: 100%; text-transform: uppercase; }
    .btn-aura:disabled { background: silver; cursor: not-allowed; }
    .check-box { background: whitesmoke; border: 1px dashed lightgray; border-radius: 10px; padding: 20px; }
    .calc-box { display: none; background: honeydew; border: 1px solid darkseagreen; border-radius: 8px; padding: 15px; margin-top: 15px; }
    .calc-box.active { display: block; } /* Hiển thị khi đã tính toán xong xuôi */
</style>

<div class="container" style="margin-top: 120px; margin-bottom: 60px;">
    <div class="product-card">
        <div class="row">
            <div class="col-md-5">
                <div class="text-center border rounded p-2">
                    <img src="./hinh/<?= $item['hinhQuanAo'] ?>" class="img-fluid" style="max-height: 500px; object-fit: contain;">
                </div>
            </div>

            <div class="col-md-7">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb bg-transparent p-0">
                        <li class="breadcrumb-item"><a href="index.php">Trang chủ</a></li>
                        <li class="breadcrumb-item active"><?= $item['tenLoaiQuanAo'] ?></li>
                    </ol>
                </nav>
                <h2 class="font-weight-bold mb-1"><?= htmlspecialchars($item['tenQuanAo']) ?></h2>
                

                <div class="mb-3">
                    <div class="price-tag"><span id="base_price" data-price="<?= $item['giaQuanAo'] ?>"><?= number_format($item['giaQuanAo']) ?></span> <small>VNĐ/ngày</small></div>
                    <div class="deposit-info mt-2">
                        <i class="fa fa-shield-alt mr-2"></i> 
                        <span>Tiền cọc cố định/sản phẩm: </span>
                        <span class="deposit-amount"><?= number_format($item['giaQuanAo'] * 3) ?> VNĐ</span>
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-6">
                        <p class="mb-1 text-muted small text-uppercase">Thương hiệu</p>
                        <p class="font-weight-bold"><?= $item['thuongHieu'] ?></p>
                    </div>
                    <div class="col-6">
    <p class="mb-1 text-muted small text-uppercase">Màu sắc</p>
    <div class="color-circle" style="width:20px; height:20px; background-color:<?= htmlspecialchars($item['mauSac']) ?>;"></div>
</div>
                </div>

                <div class="check-box mb-4">
                    <h6 class="font-weight-bold mb-3"><i class="fa fa-calendar-check mr-2"></i>Chọn lịch thuê & Size</h6>
                    <div class="row g-2">
                        <div class="col-md-12 mb-2">
                            <label class="small font-weight-bold">Kích cỡ (Size):</label>
                            <select id="select_variant" class="form-control">
                                <option value="">-- Vui lòng chọn Size --</option>
                                <?php foreach ($variants as $v): 
                                    // Kiểm tra tổng số lượng của size này để hiển thị
                                    $tong = $v['soLuong_CoSan'] + $v['soLuong_DangThue'] + $v['soLuong_BaoTri'];
                                    if ($tong > 0):
                                ?>
                                    <option value="<?= $v['id_variant'] ?>">Size <?= $v['kichThuoc'] ?></option>
                                <?php endif; endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="small font-weight-bold">Ngày nhận đồ:</label>
                            <input type="date" id="start_date" class="form-control" min="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="small font-weight-bold">Ngày trả đồ:</label>
                            <input type="date" id="end_date" class="form-control" min="<?= date('Y-m-d') ?>">
                        </div>
                    </div>
                    
                    <p id="check_status" class="mt-2 mb-0 small font-weight-bold text-center"></p>
                    
                    <div id="price_calculation" class="calc-box">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="small text-secondary">Số ngày thuê:</span>
                            <span class="font-weight-bold" id="txt_days">0 ngày</span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="small text-secondary">Tổng tiền thuê:</span>
                            <span class="font-weight-bold text-danger" id="txt_total_rent">0 VNĐ</span>
                        </div>
                    </div>
                </div>

                <form action="cart.php" method="post" id="form_add_cart">
                    <input type="hidden" name="action" value="add_to_cart">
                    <input type="hidden" name="maQuanAo" value="<?= $item['maQuanAo'] ?>">
                    <input type="hidden" name="id_variant" id="hidden_variant">
                    <input type="hidden" name="ngayThue" id="hidden_start">
                    <input type="hidden" name="ngayTraDuKien" id="hidden_end">
                    
                    <button type="submit" id="btn_submit_rent" class="btn btn-aura" disabled>
                        <i class="fa fa-shopping-cart mr-2"></i> Thêm vào giỏ hàng
                    </button>
                </form>
            </div>
        </div>
        
        <div class="mt-5">
            <h5 class="font-weight-bold border-bottom pb-2">Mô tả sản phẩm</h5>
            <div class="p-3 text-secondary" style="line-height: 1.8;">
                <?= nl2br(htmlspecialchars($item['moTa'] ?? 'Đang cập nhật mô tả...')) ?>
            </div>
        </div>
    </div>
</div>

<?php include "footer.php"; ?>

<script>
    $(document).ready(function() {
        // Khi người dùng thay đổi Size hoặc Ngày nhận/trả
        $('#select_variant, #start_date, #end_date').on('change', function() {
            let start_date = $('#start_date').val();
            let end_date = $('#end_date').val();
            let variant_id = $('#select_variant').val();
            let btn_submit = $('#btn_submit_rent');
            
            // Reset trạng thái ban đầu
            btn_submit.prop('disabled', true);
            $('#price_calculation').removeClass('active');
            let status_msg = $('#check_status');
            status_msg.html('');

            // Ràng buộc: Ngày trả không được trước ngày nhận
            if ($(this).attr('id') === 'start_date') {
                $('#end_date').attr('min', start_date);
                if ($('#end_date').val() < start_date) $('#end_date').val(start_date);
                end_date = $('#end_date').val();
            }

            // Nếu đã chọn đủ 3 thông tin -> Gọi AJAX kiểm tra tồn kho theo lịch
            if (start_date && end_date && variant_id) {
                status_msg.html('<i class="fa fa-spinner fa-spin"></i> Đang kiểm tra lịch...');
                $.ajax({
                    url: 'check_availability.php',
                    type: 'GET',
                    dataType: 'json',
                    data: { variant_id: variant_id, start_date: start_date, end_date: end_date },
                    success: function(res) {
                        let base_price = $('#base_price').data('price');
                        if (res.status === 'available') {
                            status_msg.html('<i class="fa fa-check-circle text-success"></i> <span class="text-success">' + res.message + '</span>');
                            // Hiển thị tiền tạm tính
                            $('#txt_days').text(res.days + ' ngày');
                            $('#txt_total_rent').text((base_price * res.days).toLocaleString('vi-VN') + ' VNĐ');
                            $('#price_calculation').addClass('active');
                            
                            // Gán dữ liệu vào input ẩn của form
                            $('#hidden_variant').val(variant_id);
                            $('#hidden_start').val(start_date);
                            $('#hidden_end').val(end_date);
                            btn_submit.prop('disabled', false);
                        } else {
                            status_msg.html('<i class="fa fa-times-circle text-danger"></i> <span class="text-danger">' + res.message + '</span>');
                        }
                    }
                });
            }
        });
    });

    // Xử lý thêm vào giỏ hàng bằng Fetch API (AJAX POST)
    document.getElementById('form_add_cart').addEventListener('submit', function(e) {
        e.preventDefault();
        let btn = document.getElementById('btn_submit_rent');
        let originalHTML = btn.innerHTML;
        btn.innerHTML = 'Đang xử lý...'; btn.disabled = true;
        
        let formData = new URLSearchParams(new FormData(this));
        formData.append('is_ajax', '1');

        fetch(this.getAttribute('action'), { 
            method: 'POST', 
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, 
            body: formData.toString() 
        })
        .then(res => res.json())
        .then(data => {
            btn.innerHTML = originalHTML;
            if (data.status === 'success') {
                alert("Thêm vào giỏ hàng thành công!");
                // Cập nhật số lượng trên icon giỏ hàng ở header (nếu có hàm)
                if (typeof updateCartCount === "function") updateCartCount();
                // Reset form
                $('#price_calculation').removeClass('active'); 
                $('#check_status').html(''); 
                $('#select_variant').val(''); 
            } else { 
                alert('Lỗi: ' + data.message); 
                btn.disabled = false; 
            }
        });
    });
</script>