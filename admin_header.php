<?php
if (session_status() === PHP_SESSION_NONE) session_start();

// Kiểm tra bảo mật: Chỉ cho phép Admin
if (!isset($_SESSION['user']) || $_SESSION['user']['quyen'] !== 'admin') {
    header("Location: index.php");
    exit();
}

$current_admin_page = basename($_SERVER['SCRIPT_NAME']);
include_once "header.php"; // Nhúng Navbar trên cùng
?>

<style>
    body { background-color: #f8f9fa; }
    
    .admin-layout { 
        display: flex; 
        min-height: calc(100vh - 80px);
        margin-top: 80px; 
    }
    
    /* Sidebar thiết kế chuẩn Dashboard chuyên nghiệp */
    .admin-sidebar {
        width: 280px; 
        background: #ffffff; 
        box-shadow: 2px 0 10px rgba(0,0,0,0.03);
        flex-shrink: 0; 
        padding: 20px 0;
        position: sticky;
        top: 80px;
        height: calc(100vh - 80px);
        overflow-y: auto;
        z-index: 100;
        transition: all 0.3s;
    }

    /* Thanh tìm kiếm trong Sidebar */
    .sidebar-search {
        padding: 0 20px 20px;
    }
    .sidebar-search .search-box {
        position: relative;
    }
    .sidebar-search input {
        width: 100%;
        padding: 10px 15px 10px 40px;
        border-radius: 10px;
        border: 1px solid #eee;
        background: #fdfdfd;
        font-size: 14px;
        transition: 0.3s;
    }
    .sidebar-search input:focus {
        border-color: #e62117;
        box-shadow: 0 0 0 3px rgba(230, 33, 23, 0.1);
        outline: none;
    }
    .sidebar-search i {
        position: absolute;
        left: 15px;
        top: 50%;
        transform: translateY(-50%);
        color: #adb5bd;
    }
    
    .sidebar-group-label { 
        padding: 20px 25px 10px; 
        font-size: 11px; 
        text-transform: uppercase; 
        color: #adb5bd; 
        font-weight: 800; 
        letter-spacing: 1px; 
    }

    .sidebar-link {
        display: flex; 
        align-items: center; 
        padding: 12px 25px;
        color: #495057; 
        font-weight: 600; 
        text-decoration: none !important;
        border-left: 4px solid transparent; 
        transition: 0.2s;
        font-size: 14.5px;
        margin-bottom: 2px;
    }
    
    .sidebar-link i { 
        width: 32px; 
        font-size: 18px; 
        color: #6c757d; 
        transition: 0.2s;
    }

    /* Nút POS nổi bật */
    .btn-pos-main {
        margin: 5px 20px 20px;
        background: #e62117;
        color: #fff !important;
        border-radius: 12px;
        padding: 14px;
        justify-content: center;
        box-shadow: 0 4px 15px rgba(230, 33, 23, 0.2);
    }
    .btn-pos-main:hover {
        background: #c81d15;
        transform: translateY(-2px);
    }
    .btn-pos-main i { color: #fff !important; margin-right: 8px; }

    /* Active & Hover */
    .sidebar-link:hover, .sidebar-link.active {
        background: #fff5f5; 
        color: #e62117; 
        border-left-color: #e62117;
    }
    .sidebar-link:hover i, .sidebar-link.active i { 
        color: #e62117; 
    }

    .badge-custom {
        font-size: 10px;
        padding: 4px 8px;
        border-radius: 20px;
        font-weight: 700;
    }

    /* Main Content */
    .admin-main { 
        flex: 1; 
        padding: 35px; 
        width: calc(100% - 280px);
    }

    /* Ẩn mục khi tìm kiếm không khớp */
    .hidden-item { display: none !important; }
</style>

<div class="admin-layout">
    <div class="admin-sidebar" id="sidebarMenu">
        <div class="sidebar-search">
            <div class="search-box">
                <i class="fa fa-search"></i>
                <input type="text" id="menuSearch" placeholder="Tìm kiếm tính năng..." onkeyup="searchMenu()">
            </div>
        </div>

        <a href="admin_create_order.php" class="sidebar-link btn-pos-main <?= $current_admin_page == 'admin_create_order.php' ? 'active' : '' ?>">
            <i class="fa fa-plus-circle"></i> TẠO ĐƠN TẠI QUẦY
        </a>

        <div class="sidebar-group-label" data-group="dashboard">Hệ thống</div>
        <a href="admin_dashboard.php" class="sidebar-link <?= $current_admin_page == 'admin_dashboard.php' ? 'active' : '' ?>" data-name="tong quan dashboard">
            <i class="fa fa-th-large"></i> Tổng quan
        </a>
        
        <div class="sidebar-group-label" data-group="ecommerce">Kinh doanh</div>
        <a href="admin_schedule.php" class="sidebar-link <?= $current_admin_page == 'admin_schedule.php' ? 'active' : '' ?>" data-name="lich thue do schedule">
            <i class="fa fa-calendar-check"></i> Lịch thuê đồ
        </a>
        <a href="admin_orders.php" class="sidebar-link <?= $current_admin_page == 'admin_orders.php' ? 'active' : '' ?>" data-name="quan ly don hang orders">
            <i class="fa fa-shopping-bag"></i> Quản lý đơn hàng
            <?php
                require_once 'database.php';
                $db_sidebar = new Database();
                $count_new = $db_sidebar->select("SELECT COUNT(*) as total FROM don_hang WHERE trangThai = 'ChoXacNhanCoc'")[0]['total'] ?? 0;
                if ($count_new > 0) echo '<span class="badge badge-danger badge-custom ml-auto">' . $count_new . '</span>';
            ?>
        </a>
        
        <div class="sidebar-group-label" data-group="products">Sản phẩm & Kho</div>
        <a href="crud_aura.php" class="sidebar-link <?= in_array($current_admin_page, ['crud_aura.php', 'form_add_aura.php', 'form_edit_aura.php']) ? 'active' : '' ?>" data-name="quan ly trang phuc san pham item">
            <i class="fa fa-tshirt"></i> Quản lý trang phục
        </a>
        <a href="crud_category.php" class="sidebar-link <?= in_array($current_admin_page, ['crud_category.php', 'form_add_category.php', 'form_edit_category.php']) ? 'active' : '' ?>" data-name="danh muc loai quan ao category">
            <i class="fa fa-list-ul"></i> Quản lý danh mục
        </a>
        
        <div class="sidebar-group-label" data-group="users">Người dùng</div>
        <a href="admin_users.php" class="sidebar-link <?= $current_admin_page == 'admin_users.php' ? 'active' : '' ?>" data-name="khach hang nguoi dung users">
            <i class="fa fa-user-circle"></i> Danh sách khách hàng
        </a>
        <a href="admin_chat.php" class="sidebar-link <?= $current_admin_page == 'admin_chat.php' ? 'active' : '' ?>" data-name="tin nhan chat ho tro khach hang">
            <i class="fa fa-comments"></i> Tin nhắn hỗ trợ
            <?php
                $db_chat = new Database();
                $unread_chat = $db_chat->select("SELECT COUNT(*) as total FROM tin_nhan WHERE daDoc = 0 AND nguoiGui != 'admin'");
                $unread_count = $unread_chat[0]['total'] ?? 0;
                if ($unread_count > 0) echo '<span class="badge badge-danger badge-custom ml-auto">' . $unread_count . '</span>';
            ?>
        </a>

        <div class="mt-4 border-top pt-3">
            <a href="index.php" class="sidebar-link text-muted" data-name="ve trang chu home">
                <i class="fa fa-external-link-alt"></i> Về trang mua sắm
            </a>
            <a href="logout.php" class="sidebar-link text-muted" data-name="dang xuat logout">
                <i class="fa fa-sign-out-alt"></i> Đăng xuất
            </a>
        </div>
    </div>

    <div class="admin-main">

<script>
    // Hàm tìm kiếm và lọc Menu
    function searchMenu() {
        let input = document.getElementById('menuSearch').value.toLowerCase();
        let links = document.querySelectorAll('.sidebar-link');
        let labels = document.querySelectorAll('.sidebar-group-label');

        links.forEach(link => {
            let name = link.getAttribute('data-name') || '';
            let text = link.innerText.toLowerCase();
            if (name.includes(input) || text.includes(input)) {
                link.classList.remove('hidden-item');
            } else {
                link.classList.add('hidden-item');
            }
        });

        // Ẩn nhãn nhóm nếu không có mục nào bên dưới khớp
        labels.forEach(label => {
            let nextItems = [];
            let next = label.nextElementSibling;
            while(next && !next.classList.contains('sidebar-group-label') && !next.classList.contains('border-top')) {
                if(next.classList.contains('sidebar-link')) nextItems.push(next);
                next = next.nextElementSibling;
            }
            
            let hasVisible = nextItems.some(item => !item.classList.contains('hidden-item'));
            if(hasVisible || input === "") {
                label.classList.remove('hidden-item');
            } else {
                label.classList.add('hidden-item');
            }
        });
    }
</script>