<?php
session_start();
require_once "database.php";
$db = new Database();
$conn = $db->getConn();

// Mảng lỗi cho 4 ô riêng biệt
$errors = [
    'tenDangNhap' => '',
    'email' => '',
    'matKhau' => '',
    're_matKhau' => ''
];
$success = "";
$ten_input = "";
$email_input = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ten_input = trim($_POST['tenDangNhap']);
    $email_input = trim($_POST['email']);
    $matkhau = trim($_POST['matKhau']);
    $re_matkhau = trim($_POST['re_matKhau']);

    $password_pattern = '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@#$%!^&*()_+\-=\[\]{};\':"\\|,.<>\/?]).{8,20}$/';

    // 1. Kiểm tra Tên khách hàng (Tên đăng nhập)
    if (empty($ten_input)) {
        $errors['tenDangNhap'] = "Không được để trống thông tin này";
    } else {
        $stmt_check = $conn->prepare("SELECT * FROM nguoidung WHERE tenDangNhap = ? LIMIT 1");
        $stmt_check->bind_param('s', $ten_input);
        $stmt_check->execute();
        if ($stmt_check->get_result()->num_rows > 0) {
            $errors['tenDangNhap'] = "Tên khách hàng này đã tồn tại, vui lòng chọn tên khác!";
        }
    }

    // 2. Kiểm tra Email (@gmail.com)
    if (empty($email_input)) {
        $errors['email'] = "Không được để trống thông tin này";
    } elseif (!preg_match('/^[a-zA-Z0-9._%+-]+@gmail\.com$/', $email_input)) {
        $errors['email'] = "Email phải có định dạng chứa @ và kết thúc bằng gmail.com";
    } else {
        $stmt_check = $conn->prepare("SELECT * FROM nguoidung WHERE email = ? LIMIT 1");
        $stmt_check->bind_param('s', $email_input);
        $stmt_check->execute();
        if ($stmt_check->get_result()->num_rows > 0) {
            $errors['email'] = "Email này đã được sử dụng!";
        }
    }

    // 3. Kiểm tra Mật khẩu
    if (empty($matkhau)) {
        $errors['matKhau'] = "Không được để trống thông tin này";
    } elseif (!preg_match($password_pattern, $matkhau)) {
        $errors['matKhau'] = "Mật khẩu 8-20 ký tự, gồm 1 chữ HOA, 1 thường, 1 số, 1 ký tự đặc biệt.";
    }

    // 4. Kiểm tra Nhập lại mật khẩu
    if (empty($re_matkhau)) {
        $errors['re_matKhau'] = "Không được để trống thông tin này";
    } elseif ($matkhau !== $re_matkhau) {
        $errors['re_matKhau'] = "Mật khẩu nhập lại không khớp!";
    }

    // Nếu KHÔNG có lỗi nào thì INSERT
    if (empty(array_filter($errors))) {
        $stmt_insert = $conn->prepare("INSERT INTO nguoidung (tenDangNhap, matKhau, email, quyen) VALUES (?, ?, ?, 'user')");
        $stmt_insert->bind_param('sss', $ten_input, $matkhau, $email_input);

        if ($stmt_insert->execute()) {
            $success = "Đăng ký thành công! Đang chuyển hướng...";
            header("refresh:2;url=login.php");
        } else {
            $errors['email'] = "Lỗi hệ thống database!";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Tạo tài khoản</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.5.0/font/bootstrap-icons.css" rel="stylesheet" />
    <style>
        body {
            height: 100vh;
            background-color: #f4f5f7;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .auth-box {
            max-width: 420px;
            width: 100%;
        }

        .card {
            border: none;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .nav-tabs {
            border-bottom: 1px solid #dee2e6;
            margin-bottom: 20px;
        }

        .nav-tabs .nav-link {
            border: none;
            color: #6c757d;
            font-size: 16px;
            padding: 12px 20px;
            background-color: #f8f9fa;
        }

        .nav-tabs .nav-link.active {
            color: #333;
            background-color: #fff;
            border-top: 2px solid #ddd;
            border-left: 1px solid #ddd;
            border-right: 1px solid #ddd;
            border-bottom: 1px solid #fff;
            margin-bottom: -1px;
            font-weight: 500;
        }

        .btn-social {
            position: relative;
            font-weight: 500;
            padding: 10px;
            font-size: 15px;
            display: block;
            text-align: center;
            text-decoration: none;
            border-radius: 4px;
        }

        .btn-social i {
            position: absolute;
            left: 15px;
            font-size: 18px;
            border-right: 1px solid rgba(255, 255, 255, 0.3);
            padding-right: 10px;
        }

        .btn-google {
            background-color: #dd4b39;
            color: white;
            border: none;
        }

        .btn-google:hover {
            background-color: #c23321;
            color: white;
        }

        .btn-facebook {
            background-color: #3b5998;
            color: white;
            border: none;
        }

        .btn-facebook:hover {
            background-color: #2d4373;
            color: white;
        }

        .divider {
            display: flex;
            align-items: center;
            text-align: center;
            color: #888;
            margin: 20px 0;
            font-size: 14px;
        }

        .divider::before,
        .divider::after {
            content: '';
            flex: 1;
            border-bottom: 1px solid #ddd;
        }

        .divider span {
            padding: 0 15px;
        }

        .btn-submit {
            background-color: #d9534f;
            color: white;
            font-weight: bold;
            font-size: 16px;
            padding: 12px;
        }

        .btn-submit:hover {
            background-color: #c9302c;
            color: white;
        }

        /* Giao diện mặc định của input password */
        .password-wrapper {
            position: relative;
        }

        .password-wrapper input {
            padding-right: 40px;
        }

        .password-wrapper i.toggle-eye {
            position: absolute;
            top: 20px;
            right: 15px;
            transform: translateY(-50%);
            cursor: pointer;
            color: #6c757d;
            font-size: 1.2rem;
        }

        .password-wrapper i.toggle-eye:hover {
            color: #333;
        }

        /* CSS KHUNG LỖI */
        .err-input {
            border: none !important;
            border-bottom: 2px solid #e74c3c !important;
            border-radius: 0 !important;
            background-color: transparent !important;
            box-shadow: none !important;
            color: #e74c3c !important;
            padding-right: 35px;
        }

        .err-input::placeholder {
            color: #e74c3c !important;
            opacity: 0.8;
        }

        .err-msg {
            color: #e74c3c;
            font-size: 13.5px;
            margin-top: 5px;
        }

        .err-asterisk {
            position: absolute;
            right: 10px;
            top: 15px;
            color: #e74c3c;
            font-size: 14px;
        }

        .password-wrapper .err-asterisk {
            right: 45px;
        }
    </style>
</head>

<body>
    <div class="auth-box">
        <div class="card p-2">
            <ul class="nav nav-tabs w-100 d-flex">
                <li class="nav-item flex-fill text-center">
                    <a class="nav-link active" href="#">Create Account</a>
                </li>
                <li class="nav-item flex-fill text-center">
                    <a class="nav-link text-muted" style="border-bottom: 1px solid #ddd;" href="login.php">Sign In</a>
                </li>
            </ul>

            <div class="card-body pt-0">
                <p class="text-center text-secondary mb-4">Sign up to unlock everything on your site</p>

                <?php if ($success !== ""): ?>
                    <div class="alert alert-success text-center p-2"><?= $success ?></div>
                <?php endif; ?>

                <a href="auth_google.php" class="btn-social btn-google w-100 mb-2">
                    <i class="bi bi-google"></i> Sign up with Google
                </a>
                <a href="auth_facebook.php" class="btn-social btn-facebook w-100 mb-2">
                    <i class="bi bi-facebook"></i> Sign up with Facebook
                </a>

                <div class="divider"><span>or</span></div>

                <form method="POST" action="">


                    <div class="mb-3 position-relative">
                        <input type="text" class="form-control p-2 <?= !empty($errors['email']) ? 'err-input' : '' ?>"
                            name="email" placeholder="Email đăng nhập (@gmail.com)"
                            value="<?= htmlspecialchars($email_input) ?>">
                        <?php if (!empty($errors['email'])): ?><i class="bi bi-asterisk err-asterisk"></i><?php endif; ?>
                        <div class="err-msg"><?= $errors['email'] ?></div>
                    </div>
                    <div class="mb-3 position-relative">
                        <input type="text"
                            class="form-control p-2 <?= !empty($errors['tenDangNhap']) ? 'err-input' : '' ?>"
                            name="tenDangNhap" placeholder="Tên khách hàng (Username)"
                            value="<?= htmlspecialchars($ten_input) ?>">
                        <?php if (!empty($errors['tenDangNhap'])): ?><i
                                class="bi bi-asterisk err-asterisk"></i><?php endif; ?>
                        <div class="err-msg"><?= $errors['tenDangNhap'] ?></div>
                    </div>
                    <div class="mb-3 password-wrapper position-relative">
                        <input type="password"
                            class="form-control p-2 <?= !empty($errors['matKhau']) ? 'err-input' : '' ?>" name="matKhau"
                            id="regPassword" placeholder="Password">
                        <i class="bi bi-eye-slash toggle-eye" id="toggleRegPassword"></i>
                        <?php if (!empty($errors['matKhau'])): ?><i
                                class="bi bi-asterisk err-asterisk"></i><?php endif; ?>
                        <div class="err-msg"><?= $errors['matKhau'] ?></div>
                    </div>

                    <div class="mb-3 password-wrapper position-relative">
                        <input type="password"
                            class="form-control p-2 <?= !empty($errors['re_matKhau']) ? 'err-input' : '' ?>"
                            name="re_matKhau" id="regRePassword" placeholder="Nhập lại Password">
                        <i class="bi bi-eye-slash toggle-eye" id="toggleRegRePassword"></i>
                        <?php if (!empty($errors['re_matKhau'])): ?><i
                                class="bi bi-asterisk err-asterisk"></i><?php endif; ?>
                        <div class="err-msg"><?= $errors['re_matKhau'] ?></div>
                    </div>

                    <button type="submit" class="btn btn-submit w-100 mt-2">Sign up</button>
                </form>
            </div>
        </div>
    </div>

    <script>
        document.getElementById('toggleRegPassword').addEventListener('click', function () {
            const input = document.getElementById('regPassword');
            input.type = input.type === 'password' ? 'text' : 'password';
            this.classList.toggle('bi-eye'); this.classList.toggle('bi-eye-slash');
        });

        document.getElementById('toggleRegRePassword').addEventListener('click', function () {
            const input = document.getElementById('regRePassword');
            input.type = input.type === 'password' ? 'text' : 'password';
            this.classList.toggle('bi-eye'); this.classList.toggle('bi-eye-slash');
        });
    </script>
</body>

</html>