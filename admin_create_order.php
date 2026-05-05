<?php
session_start();
require_once "database.php";
$db = new Database();

// --- 1. XỬ LÝ LƯU ĐƠN HÀNG (KHI SUBMIT FORM) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_order') {
    try {
        $phone = trim($_POST['kh_phone']);
        $name = trim($_POST['kh_name']);
        $address = trim($_POST['kh_address'] ?? '');

        if (empty($phone) || empty($name)) {
            throw new Exception("Vui lòng nhập đủ Tên và Số điện thoại khách hàng!");
        }

        $user_check = $db->select("SELECT tenDangNhap FROM nguoidung WHERE soDienThoai = ? OR tenDangNhap = ?", [$phone, $phone]);
        if (count($user_check) > 0) {
            $tenDangNhap = $user_check[0]['tenDangNhap'];
            
            // THÊM MỚI: Cập nhật lại Họ tên và Địa chỉ mới nhất từ form POS cho khách cũ
            $db->execute("UPDATE nguoidung SET hoTen = ?, diaChi = ? WHERE tenDangNhap = ?", [$name, $address, $tenDangNhap]);
        } else {
            $tenDangNhap = $phone;
            $matKhau = md5($phone);
            
            // SỬA LỖI: Đổi 'vaiTro' thành 'quyen', và truyền giá trị 'user' thay vì 0
            $db->execute("INSERT INTO nguoidung (tenDangNhap, matKhau, hoTen, soDienThoai, diaChi, quyen) VALUES (?, ?, ?, ?, ?, 'user')", 
                        [$tenDangNhap, $matKhau, $name, $phone, $address]);
        }

        // Dữ liệu luồng Tại Tiệm
        $hinhThucDat = 'TaiTiem'; // Cố định đặt tại tiệm
        $phuongThucNhanForm = $_POST['phuongThucNhan']; // Lấy giá trị NhanNgay hoặc DatTruoc từ form
        $loaiCoc = $_POST['loaiCoc']; // TienMat hoặc GiayTo
        
        $ngayThue = $_POST['ngayThue'];
        $ngayTraDuKien = $_POST['ngayTraDuKien'];
        
        // Tiền cọc: Nếu cọc giấy tờ thì set 0
        $tienCoc = ($loaiCoc === 'GiayTo') ? 0 : (int)str_replace(',', '', $_POST['tienCoc']);
        $trangThaiCoc = ($loaiCoc === 'GiayTo' || $tienCoc > 0) ? 'DaNhanCoc' : 'ChuaCoc';

        $tongTienThue = (int)str_replace(',', '', $_POST['tongTienThueHidden']);
        $ghiChu = trim($_POST['ghiChu']);
        
        // Xử lý Phương thức nhận lưu vào DB và Trạng thái
        if ($phuongThucNhanForm === 'NhanNgay') {
            $phuongThucNhanDB = 'TaiTiem'; // Khách tự lấy ngay
            $trangThai = 'DangThue'; // Chuyển sang đang thuê luôn
        } else {
            // DatTruoc (Giao sau)
            $phuongThucNhanDB = 'GiaoHang'; // Hệ thống ship sau
            $trangThai = 'DaDuyet'; // Chờ đến ngày giao
        }
        
        $ngayTao = date('Y-m-d H:i:s');

        $variants = $_POST['variants'] ?? [];
        if (count($variants) === 0) {
            throw new Exception("Vui lòng thêm ít nhất 1 sản phẩm vào đơn hàng!");
        }

        // Tạo đơn hàng lớn
        $sql_insert_order = "INSERT INTO don_hang (tenDangNhap, hinhThucDat, phuongThucNhan, loaiCoc, trangThaiCoc, ngayTao, ngayThue, ngayTraDuKien, tongTienThue, tienCoc, tienPhat, trangThai, ghiChu) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?)";
        $db->select($sql_insert_order, [$tenDangNhap, $hinhThucDat, $phuongThucNhanDB, $loaiCoc, $trangThaiCoc, $ngayTao, $ngayThue, $ngayTraDuKien, $tongTienThue, $tienCoc, $trangThai, $ghiChu]);
        
        $last_order = $db->select("SELECT MAX(id_don_hang) as max_id FROM don_hang WHERE tenDangNhap = ?", [$tenDangNhap]);
        $id_don_hang = $last_order[0]['max_id'];

        // Thêm chi tiết và trừ kho
        foreach ($variants as $id_variant) {
            $variant_info = $db->select("SELECT q.giaQuanAo FROM quanao_variants v JOIN quanao q ON v.maQuanAo = q.maQuanAo WHERE v.id_variant = ?", [$id_variant]);
            $donGia = $variant_info[0]['giaQuanAo'];

            $db->select("INSERT INTO chi_tiet_don_hang (id_don_hang, id_variant, giaThueTaiThoiDiem, ngayThue, ngayTraDuKien) VALUES (?, ?, ?, ?, ?)", 
                        [$id_don_hang, $id_variant, $donGia, $ngayThue, $ngayTraDuKien]);
            
            // Nếu khách LẤY NGAY thì cập nhật tồn kho chuyển sang Đang Thuê
            if($trangThai === 'DangThue') {
                $db->select("UPDATE quanao_variants SET soLuong_CoSan = soLuong_CoSan - 1, soLuong_DangThue = soLuong_DangThue + 1 WHERE id_variant = ?", [$id_variant]);
            }
        }

        $_SESSION['message'] = "Đã tạo thành công Đơn hàng #$id_don_hang cho khách $name.";
        header("Location: admin_orders.php");
        exit();

    } catch (Exception $e) {
        $_SESSION['error'] = $e->getMessage();
    }
}

// --- 2. LẤY DANH SÁCH SẢN PHẨM CÒN TỒN KHO ---
$sql_products = "SELECT v.id_variant, q.tenQuanAo, q.mauSac, v.kichThuoc, q.giaQuanAo, v.soLuong_CoSan, q.hinhQuanAo 
                 FROM quanao_variants v 
                 JOIN quanao q ON v.maQuanAo = q.maQuanAo 
                 WHERE v.soLuong_CoSan > 0 
                 ORDER BY v.soLuong_CoSan DESC";
$available_variants = $db->select($sql_products);
?>

<?php include_once "admin_header.php"; ?>

<style>
    .pos-product-card { border: 1px solid #ddd; border-radius: 8px; padding: 10px; margin-bottom: 15px; cursor: pointer; transition: all 0.2s ease; display: flex; align-items: center; background: #fff; }
    .pos-product-card:hover { border-color: red; box-shadow: 0 4px 10px rgba(0,0,0,0.1); transform: translateY(-2px); }
    .pos-product-img { width: 60px; height: 60px; border-radius: 6px; object-fit: cover; margin-right: 15px; }
    .pos-product-info h6 { margin: 0 0 5px 0; font-size: 14px; font-weight: bold; line-height: 1.2; }
    .color-dot { width: 12px; height: 12px; border-radius: 50%; display: inline-block; border: 1px solid #ccc; vertical-align: middle; }
    .product-list-container { max-height: 600px; overflow-y: auto; padding-right: 5px; transition: max-height 0.3s ease; }
    .product-list-container.collapsed { max-height: 200px; }
    .product-list-container::-webkit-scrollbar { width: 6px; }
    .product-list-container::-webkit-scrollbar-thumb { background-color: #bbb; border-radius: 4px; }
</style>

<div class="container-fluid mt-5 pt-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="font-weight-bold">Tạo Đơn Hàng Tại Quầy (POS)</h3>
        <a href="admin_orders.php" class="btn btn-outline-dark"><i class="fa fa-arrow-left"></i> Quay lại DS Đơn</a>
    </div>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger font-weight-bold"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
    <?php endif; ?>

    <form action="admin_create_order.php" method="POST" id="createOrderForm">
        <input type="hidden" name="action" value="create_order">
        <div class="row">
            <div class="col-md-7 col-lg-8">
                
                <div class="card shadow-sm mb-4 border-dark">
                    <div class="card-header bg-dark text-white font-weight-bold d-flex justify-content-between align-items-center">
                        <span><i class="fa fa-shopping-cart"></i> Giỏ Hàng & Kết Toán</span>
                        <span class="badge badge-danger" id="cart_count">0 sản phẩm</span>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0" id="cart_table">
                                <thead class="bg-light">
                                    <tr>
                                        <th>Trang phục đã chọn</th>
                                        <th width="12%" class="text-center">Size</th>
                                        <th width="15%">Màu</th>
                                        <th width="20%">Giá/Ngày</th>
                                        <th width="8%" class="text-center">Xóa</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr id="empty_cart_row">
                                        <td colspan="5" class="text-center text-muted font-italic py-4">Chưa có trang phục nào. Hãy chọn từ danh sách bên phải.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="card-footer bg-light">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="font-weight-bold">TỔNG TIỀN THUÊ (<span id="display_days">2 ngày</span>):</span>
                            <span class="font-weight-bold text-danger" style="font-size: 24px;" id="display_total">0 đ</span>
                            <input type="hidden" name="tongTienThueHidden" id="hidden_total" value="0">
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-lg-6">
                        <div class="card shadow-sm mb-4">
                            <div class="card-header bg-secondary text-white font-weight-bold">1. Thông Tin Khách Hàng</div>
                            <div class="card-body">
                                <div class="form-group">
                                    <label class="font-weight-bold small">Số điện thoại <span class="text-danger">*</span></label>
                                    <input type="text" name="kh_phone" class="form-control form-control-sm border-danger" required>
                                </div>
                                <div class="form-group">
                                    <label class="font-weight-bold small">Họ và Tên <span class="text-danger">*</span></label>
                                    <input type="text" name="kh_name" class="form-control form-control-sm" required>
                                </div>
                                <div class="form-group mb-0">
                                    <label class="font-weight-bold small">Địa chỉ / Link FB</label>
                                    <input type="text" name="kh_address" class="form-control form-control-sm">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <div class="card shadow-sm mb-4">
                            <div class="card-header bg-secondary text-white font-weight-bold">2. Giao Hàng & Cọc (Tại Tiệm)</div>
                            <div class="card-body">
                                
                                <div class="form-group">
                                    <label class="font-weight-bold small">Trạng thái lấy</label>
                                    <select name="phuongThucNhan" id="phuongThucNhan" class="form-control form-control-sm text-primary font-weight-bold">
                                        <option value="NhanNgay">LẤY NGAY</option>
                                        <option value="DatTruoc">GIAO SAU</option>
                                    </select>
                                </div>

                                <div class="row">
                                    <div class="col-6 form-group">
                                        <label class="font-weight-bold small">Ngày nhận</label>
                                        <input type="date" name="ngayThue" id="ngay_thue" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" onchange="calculateTotal()" required>
                                    </div>
                                    <div class="col-6 form-group">
                                        <label class="font-weight-bold small">Ngày trả</label>
                                        <input type="date" name="ngayTraDuKien" id="ngay_tra" class="form-control form-control-sm" value="<?= date('Y-m-d', strtotime('+2 days')) ?>" onchange="calculateTotal()" required>
                                    </div>
                                </div>

                                <hr>
                                
                                <div class="form-group">
                                    <label class="font-weight-bold small">Hình thức cọc</label>
                                    <select name="loaiCoc" id="loaiCoc" class="form-control form-control-sm" onchange="toggleDepositMode()">
                                        <option value="GiayTo">Cọc bằng Giấy tờ (CCCD/GPLX/Cavet...)</option>
                                        <option value="TienMat">Cọc bằng Tiền mặt / Chuyển khoản</option>
                                    </select>
                                </div>

                                <div class="form-group mb-0" id="tienCocWrapper" style="display:none;">
                                    <label class="font-weight-bold small text-dark">Tiền Cọc (Đề xuất gấp 3 lần) <span class="text-danger">*</span></label>
                                    <div class="input-group input-group-sm">
                                        <input type="number" name="tienCoc" id="input_tien_coc" class="form-control font-weight-bold text-success" value="0">
                                        <div class="input-group-append"><span class="input-group-text bg-success text-white">VNĐ</span></div>
                                    </div>
                                </div>

                            </div>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <textarea name="ghiChu" class="form-control" rows="2" placeholder="Ghi chú đơn hàng..."></textarea>
                </div>

                <button type="submit" class="btn btn-danger btn-block btn-lg font-weight-bold shadow mb-5" id="btn_submit_order" disabled>
                    <i class="fa fa-check-circle"></i> TẠO ĐƠN HÀNG NGAY
                </button>

            </div>

            <div class="col-md-5 col-lg-4">
                <div class="card shadow-sm border-danger sticky-top" style="top: 80px; z-index: 100;">
                    <div class="card-header bg-danger text-white font-weight-bold d-flex justify-content-between align-items-center">
                        <span><i class="fa fa-search"></i> Chọn Trang Phục</span>
                        <button type="button" class="btn btn-sm btn-light text-danger font-weight-bold" id="btn_toggle_list" onclick="toggleProductList()">Thu gọn</button>
                    </div>
                    <div class="card-body bg-light p-2">
                        <div class="input-group mb-3">
                            <div class="input-group-prepend"><span class="input-group-text bg-white"><i class="fa fa-search text-muted"></i></span></div>
                            <input type="text" class="form-control border-left-0" id="search_product" placeholder="Nhập tên áo, màu hoặc size..." onkeyup="filterProducts()">
                        </div>

                        <div class="product-list-container" id="product_list">
                            <?php 
                            $count = 0;
                            foreach ($available_variants as $v): 
                                $img_path = !empty($v['hinhQuanAo']) ? "./hinh/" . $v['hinhQuanAo'] : "./hinh/t1.jpeg";
                                $is_hot = ($count < 5) ? '<span class="badge badge-warning ml-2 small">HOT</span>' : '';
                                $count++;
                            ?>
                            
                            <div class="pos-product-card" data-search="<?= strtolower($v['tenQuanAo'] . ' ' . $v['mauSac'] . ' ' . $v['kichThuoc']) ?>"
                                 onclick="addItemToCart('<?= $v['id_variant'] ?>', '<?= htmlspecialchars(addslashes($v['tenQuanAo'])) ?>', '<?= $v['kichThuoc'] ?>', '<?= $v['mauSac'] ?>', <?= $v['giaQuanAo'] ?>)">
                                
                                <img src="<?= $img_path ?>" class="pos-product-img" onerror="this.src='./hinh/t1.jpeg'">
                                
                                <div class="pos-product-info w-100">
                                    <h6><?= htmlspecialchars($v['tenQuanAo']) ?> <?= $is_hot ?></h6>
                                    <div class="d-flex justify-content-between align-items-center mt-1">
                                        <div>
                                            <span class="badge badge-dark"><?= $v['kichThuoc'] ?></span>
                                            <span class="small text-muted ml-1"><span class="color-dot" style="background-color: <?= $v['mauSac'] ?>;"></span></span>
                                        </div>
                                        <div class="text-danger font-weight-bold small">
                                            <?= number_format($v['giaQuanAo'], 0, ',', '.') ?> đ
                                        </div>
                                    </div>
                                    <div class="small text-success mt-1"><i class="fa fa-check-circle"></i> Sẵn sàng: <?= $v['soLuong_CoSan'] ?></div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
    let cartItems = [];

    function formatCurrency(number) {
        return new Intl.NumberFormat('vi-VN').format(number) + ' đ';
    }

    function filterProducts() {
        let input = document.getElementById('search_product').value.toLowerCase();
        let cards = document.querySelectorAll('.pos-product-card');
        cards.forEach(card => {
            card.style.display = card.getAttribute('data-search').includes(input) ? "flex" : "none";
        });
    }

    function toggleProductList() {
        let list = document.getElementById('product_list');
        let btn = document.getElementById('btn_toggle_list');
        if (list.classList.contains('collapsed')) {
            list.classList.remove('collapsed'); btn.innerText = "Thu gọn";
        } else {
            list.classList.add('collapsed'); btn.innerText = "Mở rộng";
        }
    }

    function addItemToCart(id, name, size, color, price) {
        if (cartItems.some(item => item.id === id)) {
            alert(`Trang phục "${name}" (Size ${size}) đã có trong đơn hàng!`);
            return;
        }

        let item = { id: id, name: name, size: size, color: color, price: parseInt(price) };
        cartItems.push(item);
        
        let card = document.querySelector(`.pos-product-card[onclick*="'${id}'"]`);
        if(card) {
            let originalBg = card.style.backgroundColor;
            card.style.backgroundColor = "#d4edda";
            setTimeout(() => { card.style.backgroundColor = originalBg; }, 300);
        }

        renderCart();
    }

    function removeItem(id) {
        cartItems = cartItems.filter(item => item.id !== id);
        renderCart();
    }

    function renderCart() {
        let tbody = document.querySelector('#cart_table tbody');
        let btnSubmit = document.getElementById('btn_submit_order');
        let cartCount = document.getElementById('cart_count');
        
        tbody.innerHTML = '';
        cartCount.innerText = cartItems.length + " sản phẩm";

        if (cartItems.length === 0) {
            tbody.innerHTML = '<tr id="empty_cart_row"><td colspan="5" class="text-center text-muted font-italic py-4">Chưa có trang phục nào.</td></tr>';
            btnSubmit.disabled = true; 
            calculateTotal();
            return;
        }

        btnSubmit.disabled = false; 

        cartItems.forEach(item => {
            let tr = document.createElement('tr');
            tr.innerHTML = `
                <td class="font-weight-bold text-dark align-middle">
                    <input type="hidden" name="variants[]" value="${item.id}">
                    ${item.name}
                </td>
                <td class="text-center align-middle"><span class="badge badge-dark">${item.size}</span></td>
                <td class="align-middle"><span class="color-dot" style="background-color: ${item.color};"></span></td>
                <td class="text-danger font-weight-bold align-middle">${formatCurrency(item.price)}</td>
                <td class="text-center align-middle">
                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeItem('${item.id}')"><i class="fa fa-times"></i></button>
                </td>
            `;
            tbody.appendChild(tr);
        });

        calculateTotal();
    }

    function toggleDepositMode() {
        let loaiCoc = document.getElementById('loaiCoc').value;
        let tienCocWrapper = document.getElementById('tienCocWrapper');
        let inputTienCoc = document.getElementById('input_tien_coc');

        if (loaiCoc === 'GiayTo') {
            tienCocWrapper.style.display = 'none';
            inputTienCoc.value = 0;
            inputTienCoc.readOnly = true;
        } else {
            tienCocWrapper.style.display = 'flex';
            inputTienCoc.readOnly = false;
            calculateTotal(); 
        }
    }

    function calculateTotal() {
        let ngayThue = new Date(document.getElementById('ngay_thue').value);
        let ngayTra = new Date(document.getElementById('ngay_tra').value);
        
        ngayThue.setHours(0,0,0,0);
        ngayTra.setHours(0,0,0,0);

        let days = Math.ceil((ngayTra - ngayThue) / (1000 * 60 * 60 * 24));
        if (days < 1) days = 1; 

        document.getElementById('display_days').innerText = days + ' ngày';

        // TÍNH TỔNG TIỀN THUÊ
        let totalPerDay = cartItems.reduce((sum, item) => sum + item.price, 0);
        let grandTotal = totalPerDay * days;
        document.getElementById('display_total').innerText = formatCurrency(grandTotal);
        document.getElementById('hidden_total').value = grandTotal;

        // TÍNH TIỀN CỌC ĐỀ XUẤT NẾU LÀ TIỀN MẶT
        let loaiCoc = document.getElementById('loaiCoc').value;
        if(loaiCoc === 'TienMat') {
            document.getElementById('input_tien_coc').value = grandTotal * 3;
        }
    }
</script>

<?php include_once "footer.php"; ?>