<?php 
// --- PHẦN KHỞI TẠO HỆ THỐNG ---

// Kiểm tra nếu session chưa được khởi tạo thì mới bắt đầu session mới
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Nhúng file cấu hình database
require_once "database.php";

// Khởi tạo đối tượng Database và truy vấn danh sách loại quần áo
$db = new Database();
$dsloai = $db->select("SELECT * FROM loaiqa");

// Lấy tên file hiện tại (ví dụ: about.php) để xử lý trạng thái active trên menu
$current_page = basename($_SERVER['SCRIPT_NAME']);
?>

<?php 
// Nhúng phần đầu trang (Navbar, CSS links, etc.)
include_once "header.php" 
?>

<div class="content p-4">
    <div class="about-page bg-white p-4 shadow-sm" style="border-radius: 8px;">
        <div class="container">
            <div class="row">
                <div class="col-md-12">
                    <div class="section-heading">
                        <h1>Về Aura Rental</h1>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="left-image">
                        <img src="hinh/logo.jpeg" alt="Giới thiệu Aura Rental" class="img-fluid rounded">
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="right-content" style="text-align: justify;">
                        <h4 style="text-align: left; margin-bottom: 20px;">Khơi Nguồn Vẻ Đẹp - Khẳng Định Phong Cách</h4>

                        <p>
                            Chào mừng bạn đến với <strong>Aura Rental</strong>, không gian thời trang dành riêng cho những ai muốn tỏa sáng.
                            Chúng tôi hiểu rằng mỗi sự kiện là một khoảnh khắc đáng nhớ, và việc chọn bộ trang phục hoàn hảo chính là chìa khóa tạo nên sự tự tin.
                        </p>
                        <br>
                        <p>
                            Tại Aura Rental, chúng tôi chuyên cung cấp dịch vụ cho thuê trang phục đa dạng: từ những bộ <strong>đồ tiệc sang trọng</strong>, <strong>trang phục lễ hội</strong> rực rỡ đến thế giới <strong>Cosplay</strong> đầy màu sắc.
                            Mỗi món đồ đều được chăm sóc kỹ lưỡng, đảm bảo luôn trong tình trạng mới nhất và sạch sẽ nhất khi đến tay khách hàng.
                        </p>
                        <br>
                        <p>
                            Chúng tôi tự hào mang đến giải pháp thời trang tiết kiệm nhưng vẫn đẳng cấp.
                            Với đội ngũ tư vấn tận tâm, Aura Rental cam kết hỗ trợ bạn tìm được "bản phối" hoàn hảo nhất cho vóc dáng và cá tính riêng của mình.
                        </p>
                        <br>
                        <p>
                            Ghé thăm Aura Rental ngay hôm nay để biến những ý tưởng phong cách của bạn thành hiện thực.
                            "Đừng chỉ mặc đẹp, hãy mặc có khí chất" - Đó là tiêu chuẩn mà chúng tôi dành cho bạn.
                        </p>

                        <div class="share" style="text-align: left; margin-top: 25px;">
                            <h6>Find us on: <span>
                                <a href="#"><i class="fa fa-facebook"></i></a>
                                <a href="#"><i class="fa fa-linkedin"></i></a>
                                <a href="#"><i class="fa fa-twitter"></i></a>
                            </span></h6>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php 
// Nhúng phần chân trang
include_once "footer.php" 
?>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="vendor/bootstrap/js/bootstrap.bundle.min.js"></script>

<script>
    $(document).ready(function() {
        // 1. Xử lý thu gọn/mở Sidebar (Nút 3 gạch)
        // Khi click vào nút #sidebarToggle, thêm hoặc xóa class 'collapsed' vào #sidebar
        $('#sidebarToggle').on('click', function() {
            $('#sidebar').toggleClass('collapsed');
        });

        // 2. Xử lý đóng/mở menu Categories ở thanh bên (Sidebar)
        $('.category-toggle').on('click', function() {
            let submenu = $('#categorySubmenu'); // Menu con chứa các loại hàng
            let icon = $(this).find('.fa-chevron-right'); // Icon mũi tên chỉ hướng
            
            // Hiệu ứng trượt đóng/mở trong 300ms
            submenu.slideToggle(300, function() {
                // Xoay icon mũi tên 90 độ khi mở và về 0 độ khi đóng
                if (submenu.is(':visible')) {
                    icon.css('transform', 'rotate(90deg)');
                } else {
                    icon.css('transform', 'rotate(0deg)');
                }
            });
        });
    });
</script>

</body>
</html>