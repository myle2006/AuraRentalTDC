<?php
session_start();
require_once "database.php";
$db = new Database();
$conn = $db->getConn();

// Mảng chứa lỗi cho giao diện
$errors = [
    'email' => '',
    'matKhau' => ''
];
$email_input = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email_input = trim($_POST['email']);
    $makhau = trim($_POST['matKhau']);

    if (empty($email_input)) {
        $errors['email'] = "Không được để trống thông tin này";
    }
    if (empty($makhau)) {
        $errors['matKhau'] = "Không được để trống thông tin này";
    }

    if (empty(array_filter($errors))) {
        // Tìm user theo Cột EMAIL thay vì Tên Đăng Nhập
        $stmt = $conn->prepare("SELECT * FROM nguoidung WHERE email = ? LIMIT 1");
        $stmt->bind_param('s', $email_input);
        $stmt->execute();
        $u = $stmt->get_result()->fetch_assoc();

        // Bắt đầu từ dòng 31
if ($u && $makhau === $u['matKhau']) {
    $_SESSION['user'] = $u;

    if ($u['quyen'] === 'admin') {
        header('Location: crud_aura.php'); 
        exit; 
    } else {
        // Kiểm tra redirect cho user
        if (isset($_SESSION['redirect_to'])) {
            $redirect_url = $_SESSION['redirect_to'];
            unset($_SESSION['redirect_to']); 
            header("Location: " . $redirect_url);
        } else {
            header('Location: index.php'); 
        }
        exit;
    }
} else {
    $errors['email'] = "Email hoặc mật khẩu không chính xác!";
    $errors['matKhau'] = "Email hoặc mật khẩu không chính xác!";
}
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Đăng nhập hệ thống</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.5.0/font/bootstrap-icons.css" rel="stylesheet" />

    <style>
        body { height: 100vh; background-color: #f4f5f7; display: flex; align-items: center; justify-content: center; }
        .auth-box { max-width: 420px; width: 100%; }
        .card { border: none; border-radius: 8px; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1); }
        .nav-tabs { border-bottom: 1px solid #dee2e6; margin-bottom: 20px; }
        .nav-tabs .nav-link { border: none; color: #6c757d; font-size: 16px; padding: 12px 20px; background-color: #f8f9fa; }
        .nav-tabs .nav-link.active { color: #333; background-color: #fff; border-top: 3px solid #ccc; border-left: 1px solid #ddd; border-right: 1px solid #ddd; border-bottom: 1px solid #fff; margin-bottom: -1px; }
        .btn-social { display: flex; align-items: center; color: white; border: none; border-radius: 4px; padding: 0; font-size: 16px; font-weight: 500; margin-bottom: 12px; height: 48px; text-decoration: none; }
        .btn-social .icon-wrapper { width: 50px; height: 100%; display: flex; align-items: center; justify-content: center; font-size: 20px; border-right: 1px solid rgba(255, 255, 255, 0.3); }
        .btn-social .text-wrapper { flex: 1; text-align: center; padding-right: 20px; }
        .btn-google { background-color: #c94130; }
        .btn-google:hover { background-color: #b53a2b; color: white; }
        .btn-facebook { background-color: #4c66a4; }
        .btn-facebook:hover { background-color: #3b5082; color: white; }
        .divider { display: flex; align-items: center; text-align: center; color: #888; margin: 20px 0; font-size: 14px; }
        .divider::before, .divider::after { content: ''; flex: 1; border-bottom: 1px solid #ddd; }
        .divider span { padding: 0 15px; }
        .btn-submit { background-color: #d94b4b; color: white; font-weight: bold; font-size: 18px; height: 50px; border-radius: 4px; }
        .btn-submit:hover { background-color: #c43c3c; color: white; }
        .forgot-pass { font-size: 14px; color: #428bca; text-decoration: none; }
        
        /* Con mắt mật khẩu */
        .password-wrapper { position: relative; }
        .password-wrapper input { padding-right: 40px; }
        .password-wrapper i.toggle-eye { position: absolute; top: 20px; right: 15px; transform: translateY(-50%); cursor: pointer; color: #6c757d; font-size: 1.2rem; }
        
        /* CSS Báo lỗi Inline */
        .err-input {
            border: none !important;
            border-bottom: 2px solid #e74c3c !important; 
            border-radius: 0 !important;
            background-color: transparent !important;
            box-shadow: none !important;
            color: #e74c3c !important;
            padding-right: 35px;
        }
        .err-input::placeholder { color: #e74c3c !important; opacity: 0.8; }
        .err-msg { color: #e74c3c; font-size: 13.5px; margin-top: 5px; }
        .err-asterisk { position: absolute; right: 10px; top: 15px; color: #e74c3c; font-size: 14px; }
        .password-wrapper .err-asterisk { right: 45px; }
    </style>
</head>
<body>
    <div class="auth-box">
        <div class="card p-2 bg-white">
            <ul class="nav nav-tabs w-100 d-flex">
                <li class="nav-item flex-fill text-center">
                    <a class="nav-link text-primary" style="border-bottom: 1px solid #ddd; background-color: #f1f2f4;" href="register.php">Create Account</a>
                </li>
                <li class="nav-item flex-fill text-center">
                    <a class="nav-link active" href="#">Sign In</a>
                </li>
            </ul>

            <div class="card-body pt-0 px-4">
                <h5 class="text-center text-secondary fw-normal mb-4" style="font-size: 17px;">Sign in to unlock everything on your site</h5>

                <a href="auth_google.php" class="btn-social btn-google w-100">
                    <div class="icon-wrapper"><i class="bi bi-google"></i></div>
                    <div class="text-wrapper">Sign in with Google</div>
                </a>
                <a href="auth_facebook.php" class="btn-social btn-facebook w-100">
                    <div class="icon-wrapper"><i class="bi bi-facebook"></i></div>
                    <div class="text-wrapper">Sign in with Facebook</div>
                </a>

                <div class="divider"><span>or</span></div>

                <form method="POST" action="">
                    <div class="mb-3 position-relative">
                        <input type="text" 
                               class="form-control p-2 <?= !empty($errors['email']) ? 'err-input' : '' ?>" 
                               name="email" 
                               placeholder="Email đăng nhập (@gmail.com)" 
                               value="<?= htmlspecialchars($email_input) ?>">
                        <?php if(!empty($errors['email'])): ?><i class="bi bi-asterisk err-asterisk"></i><?php endif; ?>
                        <div class="err-msg"><?= $errors['email'] ?></div>
                    </div>
                    
                    <div class="mb-2 password-wrapper position-relative">
                        <input type="password" 
                               class="form-control p-2 <?= !empty($errors['matKhau']) ? 'err-input' : '' ?>" 
                               name="matKhau" id="loginPassword" 
                               placeholder="Password">
                        <i class="bi bi-eye-slash toggle-eye" id="toggleLoginPassword"></i>
                        <?php if(!empty($errors['matKhau'])): ?><i class="bi bi-asterisk err-asterisk"></i><?php endif; ?>
                        <div class="err-msg"><?= $errors['matKhau'] ?></div>
                    </div>

                    <div class="text-end mb-4">
                       <a href="forgot_password.php" class="forgot-pass">Forgot password?</a>
                    </div>
                    <button type="submit" class="btn btn-submit w-100">Sign in</button>
                </form>
                <p class="mt-3 text-center text-muted" style="font-size: 13px;">admin@gmail.com - Aura@Admin99 <br> user@gmail.com - Aura@Admin91 </p>
            </div>
        </div>
    </div>

    <script>
        document.getElementById('toggleLoginPassword').addEventListener('click', function (e) {
            const passwordInput = document.getElementById('loginPassword');
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            this.classList.toggle('bi-eye');
            this.classList.toggle('bi-eye-slash');
        });
    </script>
</body>
</html>