<?php
session_start();
require_once "database.php";
$db = new Database();
$conn = $db->getConn();

$err = ""; 
$success = "";
$step = 1; // Mặc định ở bước 1: Nhập Email

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // ==========================================
    // BƯỚC 1: XÁC MINH EMAIL VÀ TẠO MÃ OTP
    // ==========================================
    if (isset($_POST['action']) && $_POST['action'] === 'send_otp') {
        $email = trim($_POST['email']);
        
        $stmt = $conn->prepare("SELECT tenDangNhap FROM nguoidung WHERE email = ? LIMIT 1");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            
            // Tạo mã OTP ngẫu nhiên 6 số
            $otp = rand(100000, 999999);
            
            // Lưu vào session để kiểm tra ở bước sau
            $_SESSION['reset_user'] = $user['tenDangNhap'];
            $_SESSION['reset_otp'] = $otp;
            
            // HIỆN THÔNG BÁO MÔ PHỎNG GỬI EMAIL (Thực tế mã này sẽ được gửi vào mail)
            $success = "HỆ THỐNG MÔ PHỎNG: Mã OTP của bạn là <b>$otp</b>. Hãy dùng mã này để xác minh!";
            $step = 2; // Chuyển sang bước nhập OTP
        } else {
            $err = "Email này chưa được đăng ký trong hệ thống!";
        }
    }
    
    // ==========================================
    // BƯỚC 2: KIỂM TRA MÃ OTP
    // ==========================================
    elseif (isset($_POST['action']) && $_POST['action'] === 'verify_otp') {
        $user_otp = trim($_POST['otp']);
        
        if (isset($_SESSION['reset_otp']) && $user_otp == $_SESSION['reset_otp']) {
            $success = "Xác thực thành công! Mời bạn nhập mật khẩu mới.";
            $step = 3; // Chuyển sang bước đổi mật khẩu
        } else {
            $err = "Mã OTP không chính xác!";
            $step = 2; // Giữ lại ở bước 2
        }
    }
    
    // ==========================================
    // BƯỚC 3: CẬP NHẬT MẬT KHẨU MỚI
    // ==========================================
    elseif (isset($_POST['action']) && $_POST['action'] === 'reset_password') {
        $matKhauMoi = trim($_POST['matKhauMoi']);
        $reMatKhauMoi = trim($_POST['reMatKhauMoi']);
        $resetUser = $_SESSION['reset_user'] ?? '';

        $password_pattern = '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@#$%!^&*()_+\-=\[\]{};\':"\\|,.<>\/?]).{8,20}$/';

        if (empty($resetUser)) {
            $err = "Phiên làm việc hết hạn, vui lòng quay lại từ đầu!";
            $step = 1;
        } elseif (!preg_match($password_pattern, $matKhauMoi)) {
            $err = "Mật khẩu phải từ 8-20 ký tự, gồm ít nhất 1 chữ HOA, 1 chữ thường, 1 số và 1 ký tự đặc biệt.";
            $step = 3;
        } elseif ($matKhauMoi !== $reMatKhauMoi) {
            $err = "Mật khẩu nhập lại không khớp!";
            $step = 3;
        } else {
            // Cập nhật vào Database
            $stmt = $conn->prepare("UPDATE nguoidung SET matKhau = ? WHERE tenDangNhap = ?");
            $stmt->bind_param('ss', $matKhauMoi, $resetUser);
            if ($stmt->execute()) {
                // Xóa session để bảo mật
                unset($_SESSION['reset_user']);
                unset($_SESSION['reset_otp']);
                
                $success = "Đổi mật khẩu thành công! Đang chuyển hướng về Đăng nhập...";
                header("refresh:3;url=login.php");
                $step = 4; // Hoàn tất
            } else {
                $err = "Có lỗi xảy ra, vui lòng thử lại!";
                $step = 3;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Quên mật khẩu</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.5.0/font/bootstrap-icons.css" rel="stylesheet" />
    <style>
        body { height: 100vh; background-color: #f4f5f7; display: flex; align-items: center; justify-content: center; }
        .auth-box { max-width: 420px; width: 100%; }
        .card { border: none; border-radius: 8px; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1); padding: 30px; }
        .btn-submit { background-color: #d94b4b; color: white; font-weight: bold; font-size: 16px; padding: 12px; border-radius: 4px; }
        .btn-submit:hover { background-color: #c43c3c; color: white; }
        .back-to-login { display: block; text-align: center; margin-top: 20px; color: #6c757d; text-decoration: none; font-size: 14px; }
        .back-to-login:hover { color: #333; }
        /* CSS cho icon con mắt */
        .password-wrapper { position: relative; }
        .password-wrapper input { padding-right: 40px; }
        .password-wrapper i { position: absolute; top: 50%; right: 15px; transform: translateY(-50%); cursor: pointer; color: #6c757d; font-size: 1.2rem; }
    </style>
</head>
<body>
    <div class="auth-box">
        <div class="card bg-white">
            <h4 class="text-center font-weight-bold mb-2">Khôi Phục Mật Khẩu</h4>
            <p class="text-center text-muted mb-4" style="font-size: 14px;">Lấy lại quyền truy cập vào tài khoản của bạn</p>

            <?php if ($err !== ""): ?>
                <div class="alert alert-danger text-center p-2" style="font-size: 14px;"><?= $err ?></div>
            <?php endif; ?>
            <?php if ($success !== ""): ?>
                <div class="alert alert-success text-center p-2" style="font-size: 14px;"><?= $success ?></div>
            <?php endif; ?>

            <?php if ($step === 1): ?>
                <form method="POST" action="">
                    <input type="hidden" name="action" value="send_otp">
                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">Nhập Email bạn đã đăng ký</label>
                        <input type="email" class="form-control p-2" name="email" required placeholder="ví dụ: user@gmail.com">
                    </div>
                    <button type="submit" class="btn btn-submit w-100">Gửi mã xác minh</button>
                </form>
            <?php endif; ?>

            <?php if ($step === 2): ?>
                <form method="POST" action="">
                    <input type="hidden" name="action" value="verify_otp">
                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">Nhập mã OTP gồm 6 chữ số</label>
                        <input type="text" class="form-control p-2 text-center fs-4 letter-spacing" name="otp" required placeholder="------" maxlength="6">
                    </div>
                    <button type="submit" class="btn btn-submit w-100">Xác thực mã</button>
                </form>
            <?php endif; ?>

            <?php if ($step === 3): ?>
                <form method="POST" action="">
                    <input type="hidden" name="action" value="reset_password">
                    
                    <div class="mb-3 password-wrapper">
                        <input type="password" class="form-control p-2" name="matKhauMoi" id="newPass" required placeholder="Mật khẩu mới">
                        <i class="bi bi-eye-slash" id="toggleNewPass"></i>
                    </div>

                    <div class="mb-3 password-wrapper">
                        <input type="password" class="form-control p-2" name="reMatKhauMoi" id="reNewPass" required placeholder="Nhập lại mật khẩu mới">
                        <i class="bi bi-eye-slash" id="toggleReNewPass"></i>
                    </div>

                    <button type="submit" class="btn btn-submit w-100">Cập nhật mật khẩu</button>
                </form>

                <script>
                    // Code ẩn/hiện mật khẩu cho Bước 3
                    document.getElementById('toggleNewPass').addEventListener('click', function () {
                        const input = document.getElementById('newPass');
                        input.type = input.type === 'password' ? 'text' : 'password';
                        this.classList.toggle('bi-eye'); this.classList.toggle('bi-eye-slash');
                    });
                    document.getElementById('toggleReNewPass').addEventListener('click', function () {
                        const input = document.getElementById('reNewPass');
                        input.type = input.type === 'password' ? 'text' : 'password';
                        this.classList.toggle('bi-eye'); this.classList.toggle('bi-eye-slash');
                    });
                </script>
            <?php endif; ?>
            
            <?php if ($step !== 4): ?>
                <a href="login.php" class="back-to-login"><i class="bi bi-arrow-left"></i> Quay lại đăng nhập</a>
            <?php endif; ?>

        </div>
    </div>
</body>
</html>