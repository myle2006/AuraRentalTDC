<style>
  /* Hiệu ứng chuyển động mượt mà cho các liên kết */
  .footer-link { 
    transition: 0.3s ease; 
    text-decoration: none; 
    color: dimgray; 
  }
  /* Khi di chuột vào liên kết: đổi màu và đẩy sang phải 5px */
  .footer-link:hover { 
    color: indianred; 
    padding-left: 5px; 
  }
  /* Tạo hình tròn cho các icon mạng xã hội */
  .social-circle { 
    width: 38px; 
    height: 38px; 
    line-height: 38px; 
    display: inline-block; 
    text-align: center; 
    background: white; 
    border-radius: 50%; 
    color: indianred; 
    transition: 0.3s; 
    box-shadow: 0 2px 5px lightgray; 
  }
  /* Hiệu ứng khi di chuột vào icon mạng xã hội: đổi màu nền và bay lên nhẹ */
  .social-circle:hover { 
    background: indianred; 
    color: white; 
    transform: translateY(-3px); 
  }
</style>

<footer class="footer pt-5 pb-3" style="background-color: mistyrose; border-top: 3px solid pink;">
  <div class="container">
    <div class="row">
      
      <div class="col-lg-4 col-md-6 mb-4">
        <h3 class="fw-bold" style="
            font-family: 'Times New Roman', Times, serif;
            font-size: 50px;
            text-shadow: 3px 3px 3px silver;
            color: darkred;
        ">
            Aura Rental
        </h3>
        <p class="small text-secondary pr-md-4" style="line-height: 1.8;">
           Dịch vụ cho thuê trang phục thiết kế, áo dài truyền thống và đồ dự tiệc cao cấp. 
           Giúp bạn tự tin tỏa sáng trong mọi khoảnh khắc mà không cần lo lắng về chi phí mua sắm.
        </p>
        <div class="social-icons mt-4">
          <a href="#" class="social-circle mr-2"><i class="fa fa-facebook"></i></a>
          <a href="#" class="social-circle mr-2"><i class="fa fa-instagram"></i></a>
          <a href="#" class="social-circle"><i class="fa fa-tiktok"></i></a>
        </div>
      </div>

      <div class="col-lg-4 col-md-6 mb-4">
        <h6 class="font-weight-bold text-dark mb-4 text-uppercase" style="letter-spacing: 0.5px;">Chính sách & Hỗ trợ</h6>
        <ul class="list-unstyled text-small">
          <li class="mb-3"><a href="#" class="footer-link"><i class="fa fa-angle-right mr-2 text-danger"></i> Hướng dẫn thuê trang phục</a></li>
          <li class="mb-3"><a href="#" class="footer-link"><i class="fa fa-angle-right mr-2 text-danger"></i> Quy định đặt cọc & hoàn trả</a></li>
          <li class="mb-3"><a href="#" class="footer-link"><i class="fa fa-angle-right mr-2 text-danger"></i> Chính sách đền bù hư hỏng</a></li>
          <li class="mb-3"><a href="#" class="footer-link"><i class="fa fa-angle-right mr-2 text-danger"></i> Bảo mật thông tin khách hàng</a></li>
        </ul>
      </div>

      <div class="col-lg-4 col-md-12 mb-4">
        <h6 class="font-weight-bold text-dark mb-4 text-uppercase" style="letter-spacing: 0.5px;">Thông tin liên hệ</h6>
        <ul class="list-unstyled text-small text-secondary">
          <li class="mb-3 d-flex align-items-start">
            <i class="fa fa-map-marker mt-1 mr-3 text-danger" style="font-size: 1.2rem;"></i> 
            <span>1267 Phạm Văn Đồng, Linh Chiểu, Thủ Đức, TP. Hồ Chí Minh</span>
          </li>
          <li class="mb-3 d-flex align-items-center">
            <i class="fa fa-phone mr-3 text-danger" style="font-size: 1.2rem;"></i> 
            <span>Hotline: <strong class="text-dark">0901 234 567</strong></span>
          </li>
          <li class="mb-3 d-flex align-items-center">
            <i class="fa fa-envelope mr-3 text-danger"></i> 
            <span>Email: contact@aurarental.vn</span>
          </li>
          <li class="mb-3 d-flex align-items-center">
            <i class="fa fa-clock-o mr-3 text-danger" style="font-size: 1.2rem;"></i> 
            <span>Giờ hoạt động: 08:30 - 21:30 (Mỗi ngày)</span>
          </li>
        </ul>
      </div>
    </div>
    
    <hr style="border-color: white; opacity: 0.6;">
    
    <div class="row mt-3">
      <div class="col-md-12 text-center">
        <p class="text-secondary small mb-0">&copy; 2026 Aura Rental. All Rights Reserved.</p>
      </div>
    </div>
  </div>
</footer>

<script src="vendor/jquery/jquery.min.js"></script>
<script src="vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/custom.js"></script>

<script>
/**
 * Hàm này gọi đến file PHP để lấy số lượng sản phẩm hiện có trong giỏ hàng
 * và hiển thị lên Badge (số nhỏ màu đỏ) ở biểu tượng giỏ hàng.
 */
function updateCartCount() {
    $.getJSON('ajax_cart_count.php', function(res) {
        let badge = $('#cart-badge');
        if (res.count > 0) {
            badge.text(res.count).show();
        } else {
            badge.hide();
        }
    });
}

$(document).ready(function() {
    // Nếu trên giao diện có thẻ chứa badge giỏ hàng thì mới chạy hàm cập nhật
    if($('#cart-badge').length) {
        updateCartCount();
    }

    // Cập nhật badge tin nhắn chưa đọc
    function updateChatUnread() {
        $.getJSON('ajax_chat.php?action=unread_count', function(res) {
            var badge = $('#chat-unread-badge');
            if (res && res.count > 0) {
                badge.text(res.count).show();
            } else {
                badge.hide();
            }
        }).fail(function() {}); // Không báo lỗi khi chưa đăng nhập
    }

    if ($('#chat-unread-badge').length) {
        updateChatUnread();
        setInterval(updateChatUnread, 15000);
    }
});
</script>