<?php
session_start();
require_once "database.php";
$db = new Database();
$conn = $db->getConn();

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

$id_user = $_SESSION['user']['id_user'];
$msg = ""; 
$errors = ['hoTen' => '', 'email' => '', 'soDienThoai' => '', 'diaChi' => '', 'ngaySinh' => '', 'avatar' => ''];

// 1. LẤY THÔNG TIN MỚI NHẤT
$stmt_get = $conn->prepare("SELECT * FROM nguoidung WHERE id_user = ? LIMIT 1");
$stmt_get->bind_param('i', $id_user);
$stmt_get->execute();
$user_info = $stmt_get->get_result()->fetch_assoc();

// 2. XỬ LÝ CẬP NHẬT
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_update_profile'])) {
    
    $hoTen = trim($_POST['hoTen']);
    $hoTen = preg_replace('/\s+/', ' ', $hoTen);
    $hoTen = mb_convert_case($hoTen, MB_CASE_TITLE, "UTF-8"); 
    
    $email = trim($_POST['email']);
    $soDienThoai = trim($_POST['soDienThoai']);
    $diaChi = trim($_POST['diaChi']);
    $gioiTinh = $_POST['gioiTinh'] ?? '';
    $ngaySinh = $_POST['ngaySinh'];

    // Kiểm tra trống
    if (empty($hoTen)) $errors['hoTen'] = "Họ và tên không được để trống";
    if (empty($email)) $errors['email'] = "Email không được để trống";
    if (empty($soDienThoai)) $errors['soDienThoai'] = "Số điện thoại không được để trống";
    if (empty($diaChi)) $errors['diaChi'] = "Vui lòng nhập địa chỉ để nhận hàng";

    // Xử lý UPLOAD ẢNH (Cho phép mọi đuôi ảnh, nhưng bảo mật chặn file độc hại)
    // Xử lý UPLOAD ẢNH (Có báo lỗi chi tiết)
    $avatarName = $user_info['anhDaiDien']; // Mặc định lấy tên ảnh cũ

    if (isset($_FILES['avatar_file'])) {
        // Kiểm tra xem có file tải lên mà không bị lỗi mạng/dung lượng
        if ($_FILES['avatar_file']['error'] === UPLOAD_ERR_OK) {
            $fileTmp = $_FILES['avatar_file']['tmp_name'];
            $fileExt = strtolower(pathinfo($_FILES['avatar_file']['name'], PATHINFO_EXTENSION));
            
            // BẢO MẬT: Kiểm tra file có thực sự là ảnh
            $check_is_image = getimagesize($fileTmp);
            
            if ($check_is_image !== false) { 
                $newFileName = "user_" . $id_user . "_" . time() . "." . $fileExt;
                $upload_dir = "hinh/"; 
                
                // Tự động tạo thư mục hinh/ nếu nó chưa tồn tại
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }

                // Chuyển file từ bộ nhớ tạm vào thư mục hinh/
                if (move_uploaded_file($fileTmp, $upload_dir . $newFileName)) {
                    $avatarName = $newFileName; // Thành công: Cập nhật tên mới để lưu DB
                } else {
                    // LỖI: Server từ chối cho lưu file vào thư mục
                    $errors['avatar'] = "Lỗi hệ thống: Không thể ghi file vào thư mục 'hinh/'. Vui lòng kiểm tra quyền (Permissions).";
                }
            } else {
                $errors['avatar'] = "File tải lên không hợp lệ. Vui lòng chỉ chọn file hình ảnh!";
            }
        } elseif ($_FILES['avatar_file']['error'] !== UPLOAD_ERR_NO_FILE) {
            // Có chọn file nhưng bị lỗi (VD: Quá nặng, vượt giới hạn server)
            $errors['avatar'] = "Lỗi Upload (Mã lỗi: " . $_FILES['avatar_file']['error'] . "). Thường do ảnh của bạn quá nặng, vượt giới hạn của server.";
        }
    }
    // Nếu không có lỗi form VÀ không có lỗi avatar thì tiến hành UPDATE DB
    if (empty(array_filter($errors))) {
        
        // Cập nhật Database
        $sql_update = "UPDATE nguoidung SET hoTen = ?, tenDangNhap = ?, email = ?, soDienThoai = ?, diaChi = ?, gioiTinh = ?, ngaySinh = ?, anhDaiDien = ? WHERE id_user = ?";
        $stmt = $conn->prepare($sql_update);
        $stmt->bind_param('ssssssssi', $hoTen, $hoTen, $email, $soDienThoai, $diaChi, $gioiTinh, $ngaySinh, $avatarName, $id_user);
        
        if ($stmt->execute()) {
            $msg = "Cập nhật hồ sơ thành công!";
            
            // Cập nhật lại Session
            $_SESSION['user']['tenDangNhap'] = $hoTen;
            $_SESSION['user']['anhDaiDien'] = $avatarName;
            
            // Refresh dữ liệu để hiển thị ngay lập tức
            $stmt_get->execute();
            $user_info = $stmt_get->get_result()->fetch_assoc();
        }
    }
}

// 3. XỬ LÝ ĐƯỜNG DẪN ẢNH ĐỂ HIỂN THỊ CHÍNH XÁC
$avatar_db = trim($user_info['anhDaiDien'] ?? '');
if (empty($avatar_db)) {
    $img_src = 'hinh/logo.jpeg'; 
} elseif (filter_var($avatar_db, FILTER_VALIDATE_URL)) {
    $img_src = $avatar_db; 
} elseif (strpos($avatar_db, '/') !== false || strpos($avatar_db, '\\') !== false) {
    $img_src = $avatar_db; 
} else {
    $img_src = 'hinh/' . $avatar_db; 
}

include_once "header.php"; 
?>

<style>
    body { background-color: #f5f5f5; }
    .profile-container { max-width: 1200px; margin: 40px auto; }
    .content-profile { background: #fff; padding: 30px; border-radius: 4px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
    .form-group-custom { display: flex; align-items: flex-start; margin-bottom: 20px; }
    .form-group-custom label { width: 140px; text-align: right; margin-right: 20px; color: #555; margin-top: 8px; font-size: 14px; }
    .input-box { flex: 1; }
    .form-control-custom { width: 100%; padding: 8px 12px; border: 1px solid #ddd; outline: none; border-radius: 2px; }
    .form-control-custom:focus { border-color: #e62117; }
    
    .form-control-custom::placeholder { color: #bbb; font-style: italic; font-size: 13px; }

    .err-input { border: 1px solid #e74c3c !important; background-color: #fff9f9; }
    .err-msg { color: #e74c3c; font-size: 12px; margin-top: 4px; font-weight: 500; }
    
    .btn-save { background: #e62117; color: #fff; border: none; padding: 10px 30px; cursor: pointer; border-radius: 2px; }
    .avatar-preview { width: 100px; height: 100px; border-radius: 50%; object-fit: cover; border: 1px solid #eee; margin-bottom: 10px; }
    .form-right { width: 280px; text-align: center; border-left: 1px solid #efefef; padding-left: 30px; }
</style>

<div class="container profile-container">
    <div class="row">
        <div class="col-md-3">
            <div class="d-flex align-items-center mb-4">
                <img src="<?= htmlspecialchars($img_src) ?>" onerror="this.src='hinh/logo.jpeg'" style="width:50px; height:50px; border-radius:50%; object-fit:cover;">
                <div class="ml-3">
                    <strong class="d-block text-truncate" style="max-width: 150px;"><?= htmlspecialchars($user_info['hoTen']) ?></strong>
                    <small class="text-muted">Sửa hồ sơ</small>
                </div>
            </div>
            <ul class="list-unstyled">
                <li class="mb-3"><a href="profile.php" class="text-danger font-weight-bold"><i class="fa fa-user mr-2"></i> Hồ sơ của tôi</a></li>
                <li class="mb-3"><a href="profile.php" class="text-dark"><i class="fa fa-list-alt mr-2"></i> Đơn thuê của tôi</a></li>
            </ul>
        </div>

        <div class="col-md-9">
            <div class="content-profile">
                <div class="mb-4 pb-2 border-bottom">
                    <h5 class="mb-1">Hồ Sơ Của Tôi</h5>
                    <p class="text-muted small">Vui lòng cập nhật đầy đủ thông tin để tiến hành thuê hàng</p>
                </div>

                <?php if($msg): ?>
                    <div class="alert alert-success py-2 small"><?= $msg ?></div>
                <?php endif; ?>
                
                <?php if(!empty($errors['avatar'])): ?>
                    <div class="alert alert-danger py-2 small"><?= $errors['avatar'] ?></div>
                <?php endif; ?>

                <form action="profile.php" method="POST" enctype="multipart/form-data" class="d-flex">
                    <div class="flex-grow-1 pr-4">
                        
                        <div class="form-group-custom">
                            <label>Họ và Tên</label>
                            <div class="input-box">
                                <input type="text" name="hoTen" id="hoTenInput"
                                       class="form-control-custom <?= !empty($errors['hoTen']) ? 'err-input' : '' ?>" 
                                       value="<?= htmlspecialchars($user_info['hoTen'] ?? '') ?>"
                                       placeholder="Hãy cập nhật để thuê hàng">
                                <div class="err-msg"><?= $errors['hoTen'] ?></div>
                            </div>
                        </div>

                        <div class="form-group-custom">
                            <label>Email</label>
                            <div class="input-box">
                                <input type="email" name="email" class="form-control-custom <?= !empty($errors['email']) ? 'err-input' : '' ?>" 
                                       value="<?= htmlspecialchars($user_info['email'] ?? '') ?>"
                                       placeholder="Hãy cập nhật để thuê hàng">
                                <div class="err-msg"><?= $errors['email'] ?></div>
                            </div>
                        </div>

                        <div class="form-group-custom">
                            <label>Số điện thoại</label>
                            <div class="input-box">
                                <input type="text" name="soDienThoai" class="form-control-custom <?= !empty($errors['soDienThoai']) ? 'err-input' : '' ?>" 
                                       value="<?= htmlspecialchars($user_info['soDienThoai'] ?? '') ?>"
                                       placeholder="Hãy cập nhật để thuê hàng">
                                <div class="err-msg"><?= $errors['soDienThoai'] ?></div>
                            </div>
                        </div>

                        <div class="form-group-custom">
                            <label>Địa chỉ nhận hàng</label>
                            <div class="input-box">
                                <textarea name="diaChi" rows="2" class="form-control-custom <?= !empty($errors['diaChi']) ? 'err-input' : '' ?>" 
                                          placeholder="Số nhà, tên đường, phường/xã, quận/huyện... (Hãy cập nhật để thuê hàng)"><?= htmlspecialchars($user_info['diaChi'] ?? '') ?></textarea>
                                <div class="err-msg"><?= $errors['diaChi'] ?></div>
                            </div>
                        </div>

                        <div class="form-group-custom">
                            <label>Giới tính</label>
                            <div class="input-box pt-1">
                                <label class="mr-3 font-weight-normal"><input type="radio" name="gioiTinh" value="Nam" <?= ($user_info['gioiTinh'] == 'Nam') ? 'checked' : '' ?>> Nam</label>
                                <label class="mr-3 font-weight-normal"><input type="radio" name="gioiTinh" value="Nữ" <?= ($user_info['gioiTinh'] == 'Nữ') ? 'checked' : '' ?>> Nữ</label>
                                <label class="font-weight-normal"><input type="radio" name="gioiTinh" value="Khác" <?= ($user_info['gioiTinh'] == 'Khác') ? 'checked' : '' ?>> Khác</label>
                            </div>
                        </div>

                        <div class="form-group-custom">
                            <label>Ngày sinh</label>
                            <div class="input-box">
                                <input type="date" name="ngaySinh" class="form-control-custom <?= !empty($errors['ngaySinh']) ? 'err-input' : '' ?>" 
                                       value="<?= $user_info['ngaySinh'] ?? '' ?>" max="<?= date('Y-m-d') ?>">
                                <div class="err-msg"><?= $errors['ngaySinh'] ?></div>
                            </div>
                        </div>

                        <div class="form-group-custom">
                            <label></label>
                            <button type="submit" name="btn_update_profile" class="btn-save">Lưu hồ sơ</button>
                        </div>
                    </div>

                    <div class="form-right">
                        <img id="preview" src="<?= htmlspecialchars($img_src) ?>" onerror="this.src='hinh/logo.jpeg'" class="avatar-preview">
                        <input type="file" name="avatar_file" id="fileAvatar" hidden accept="image/*">
                        <button type="button" class="btn btn-outline-secondary btn-sm d-block mx-auto mb-2" onclick="document.getElementById('fileAvatar').click()">Chọn Ảnh</button>
                        <p class="text-muted small">Dung lượng tối đa 1MB<br>Định dạng: Tất cả các loại ảnh<br>(JPG, PNG, WEBP, GIF...)</p>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    // Tự viết hoa chữ cái đầu cho Họ tên
    document.getElementById('hoTenInput').addEventListener('blur', function() {
        let val = this.value.trim().replace(/\s+/g, ' ');
        if(val !== "") {
            this.value = val.split(' ').map(w => w.charAt(0).toUpperCase() + w.slice(1).toLowerCase()).join(' ');
        }
    });

    // Preview ảnh
    document.getElementById('fileAvatar').onchange = function() {
        if (this.files && this.files[0]) {
            let reader = new FileReader();
            reader.onload = function(e) { document.getElementById('preview').src = e.target.result; };
            reader.readAsDataURL(this.files[0]);
        }
    };
</script>

<?php include_once "footer.php"; ?>