<?php
// Đảm bảo session đã được khởi tạo
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Lấy tên file hiện tại đang chạy (VD: index.php, products.php)
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Aura Rental - Thuê Trang Phục Cao Cấp</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js" defer></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/aura-theme.css">
</head>
<body>

<nav class="navbar navbar-expand-lg sticky-top">
    <div class="container">
        <a class="navbar-brand" href="index.php">
            <img src="hinh/logo-Photoroom.png" alt="Aura Logo">
        </a>
        
        <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#navbarAura">
            <i class="fa fa-bars fs-4 text-dark"></i>
        </button>

        <div class="collapse navbar-collapse" id="navbarAura">
            <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link <?= ($current_page == 'index.php' || $current_page == '') ? 'active' : '' ?>" href="index.php">Trang Chủ</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ($current_page == 'products.php' || $current_page == 'single-product.php') ? 'active' : '' ?>" href="products.php">Sản Phẩm</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ($current_page == 'about.php') ? 'active' : '' ?>" href="about.php">Giới Thiệu</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ($current_page == 'contact.php') ? 'active' : '' ?>" href="contact.php">Liên Hệ</a>
                </li>
                
                <?php 
                // CẬP NHẬT: Kiểm tra cột 'quyen' thay vì 'vaiTro'
                if(isset($_SESSION['user']['quyen']) && $_SESSION['user']['quyen'] == 'admin'): 
                ?>
                    <li class="nav-item">
                        <a class="nav-link fw-bold text-danger" href="admin_schedule.php">
                            <i class="fa  me-1"></i> QUẢN TRỊ
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
            
            <div class="d-flex align-items-center gap-3 mt-3 mt-lg-0">
                <a href="cart.php" class="text-dark position-relative text-decoration-none" style="font-size: 1.1rem;">
                    <i class="fa fa-shopping-bag"></i>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.65rem;" id="cart-count">0</span>
                </a>
                
                <?php if(isset($_SESSION['user'])): ?>
                    <div class="dropdown">
                        <button class="btn btn-outline-dark btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fa fa-user me-1"></i> TÀI KHOẢN
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow border-0" style="border-radius: 10px; font-size: 0.9rem;">
                            
                            <?php 
                            // CẬP NHẬT: Kiểm tra cột 'quyen' để hiển thị menu admin trong dropdown
                            if(isset($_SESSION['user']['quyen']) && $_SESSION['user']['quyen'] == 'admin'): 
                            ?>
                                <li>
                                    <a class="dropdown-item fw-bold py-2 text-danger" href="admin_dashboard.php">
                                        <i class="fa fa-shield-alt me-2"></i> Quản trị hệ thống
                                    </a>
                                </li>
                                <li><hr class="dropdown-divider"></li>
                            <?php endif; ?>
                            
                            <li><a class="dropdown-item fw-bold py-2" href="profile.php"><i class="fa fa-id-card me-2 text-muted"></i> Hồ sơ của tôi</a></li>
                            <li><a class="dropdown-item fw-bold py-2" href="my-orders.php"><i class="fa fa-shopping-cart me-2 text-muted"></i> Đơn hàng</a></li>
                            <li>
                                <a class="dropdown-item fw-bold py-2" href="chat.php">
                                    <i class="fa fa-comments me-2 text-muted"></i> Hỗ trợ trực tuyến
                                    <span class="badge bg-danger rounded-pill ms-1" id="chat-unread-badge" style="display:none;font-size:0.65rem"></span>
                                </a>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger fw-bold py-2" href="logout.php"><i class="fa fa-sign-out-alt me-2"></i> Đăng xuất</a></li>
                        </ul>
                    </div>
                <?php else: ?>
                    <a href="login.php" class="btn btn-danger btn-sm px-3">ĐĂNG NHẬP</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>