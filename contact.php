<?php 
// --- GIAI ĐOẠN KHỞI TẠO (INITIALIZATION) ---

// 1. Kiểm tra và khởi tạo Session nếu chưa có (dùng để lưu thông tin đăng nhập/giỏ hàng)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 2. Kết nối cơ sở dữ liệu và lấy danh sách loại sản phẩm để hiển thị trên menu/sidebar
require_once "database.php";
$db = new Database();
$dsloai = $db->select("SELECT * FROM loaiqa");

// 3. Xác định tên trang hiện tại để xử lý trạng thái "Active" trên thanh điều hướng
$current_page = basename($_SERVER['SCRIPT_NAME']);
?>

<?php 
// Nhúng phần đầu trang (Header) bao gồm Meta tags, CSS và Top Navbar
include_once "header.php" 
?>

<div class="content p-4">
    <div class="contact-page bg-white p-4 shadow-sm" style="border-radius: 8px;">
        <div class="container-fluid">
            <div class="row">
                
                <div class="col-md-12">
                    <div class="section-heading mb-4">
                        <div class="line-dec" style="width: 30px; height: 5px; background-color: #3498db; margin-bottom: 10px;"></div>
                        <h1 class="font-weight-bold">Contact Us</h1>
                    </div>
                </div>
                
                <div class="col-md-6 mb-4">
                    <div id="map">
                        <iframe
                            src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3919.460232429403!2d106.66479031474895!3d10.77601939232185!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x31752f3a4362704b%3A0xe4d83d11b2298713!2zSOG7kyBDaMOtIE1pbmgsIFZp4buHdCBOYW0!5e0!3m2!1svi!2s!4v1648000000000"
                            width="100%" 
                            height="450px" 
                            frameborder="0" 
                            style="border:0; border-radius: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.1);" 
                            allowfullscreen="" 
                            loading="lazy" 
                            referrerpolicy="no-referrer-when-downgrade">
                        </iframe>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="right-content">
                        <form id="contact" action="" method="post">
                            <div class="row">
                                <div class="col-md-6">
                                    <fieldset class="form-group">
                                        <input name="name" type="text" class="form-control" id="name" placeholder="Your name..." required="">
                                    </fieldset>
                                </div>
                                <div class="col-md-6">
                                    <fieldset class="form-group">
                                        <input name="email" type="email" class="form-control" id="email" placeholder="Your email..." required="">
                                    </fieldset>
                                </div>
                                <div class="col-md-12">
                                    <fieldset class="form-group">
                                        <input name="subject" type="text" class="form-control" id="subject" placeholder="Subject..." required="">
                                    </fieldset>
                                </div>
                                <div class="col-md-12">
                                    <fieldset class="form-group">
                                        <textarea name="message" rows="6" class="form-control" id="message" placeholder="Your message..." required=""></textarea>
                                    </fieldset>
                                </div>
                                <div class="col-md-12">
                                    <fieldset>
                                        <button type="submit" id="form-submit" class="btn btn-primary px-4 py-2" style="background-color: #3498db; border: none; border-radius: 4px;">Send Message</button>
                                    </fieldset>
                                </div>
                                
                                <div class="col-md-12">
                                    <div class="share mt-4">
                                        <h6 class="small font-weight-bold text-uppercase text-muted">You can also keep in touch on:</h6>
                                        <div class="mt-2">
                                            <a href="#" class="mr-3 text-dark"><i class="fa fa-facebook fa-lg"></i></a>
                                            <a href="#" class="mr-3 text-dark"><i class="fa fa-linkedin fa-lg"></i></a>
                                            <a href="#" class="mr-3 text-dark"><i class="fa fa-twitter fa-lg"></i></a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php 
// Nhúng phần chân trang (Footer) bao gồm Copyright và đóng các thẻ HTML
include_once "footer.php" 
?>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="vendor/bootstrap/js/bootstrap.bundle.min.js"></script>

<script>
$(document).ready(function() {
    // --- PHẦN 1: ĐIỀU KHIỂN SIDEBAR & MENU DANH MỤC ---
    
    // 1.1. Sự kiện Click nút Toggle Sidebar (Thu gọn/Mở rộng)
    $('#sidebarToggle').on('click', function() {
        $('#sidebar').toggleClass('collapsed');
    });

    // 1.2. Hiệu ứng Accordion cho menu Categories
    $('.category-toggle').on('click', function() {
        let submenu = $('#categorySubmenu');
        let icon = $(this).find('.fa-chevron-right');
        
        submenu.slideToggle(300, function() {
            // Xoay icon mũi tên 90 độ khi mở và ngược lại
            if (submenu.is(':visible')) {
                icon.css({'transform': 'rotate(90deg)', 'transition': '0.3s'});
            } else {
                icon.css({'transform': 'rotate(0deg)', 'transition': '0.3s'});
            }
        });
    });

    // --- PHẦN 2: XỬ LÝ FORM LIÊN HỆ ---
    $('#contact').on('submit', function(e) {
        // Ghi log để kiểm tra trạng thái gửi form
        console.log("Form is being submitted...");
        
        /* Gợi ý: Nếu muốn gửi tin nhắn qua AJAX (không load lại trang):
           e.preventDefault(); 
           $.post('process_contact.php', $(this).serialize(), function(response) {
               alert('Message sent successfully!');
           });
        */
    });
});
</script>

</body>
</html>