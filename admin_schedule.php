<?php
session_start();
require_once "database.php"; //
$db = new Database();

// --- 1. THIẾT LẬP BỘ LỌC TÙY CHỌN ---
$view_type = isset($_GET['view_type']) ? $_GET['view_type'] : 'nhan'; 
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-d'); 
$days_to_show = 7; 
$end_date = date('Y-m-d', strtotime($start_date . " + " . ($days_to_show - 1) . " days"));

$date_column = ($view_type === 'nhan') ? 'd.ngayThue' : 'd.ngayTraDuKien';

// --- 2. TRUY VẤN DỮ LIỆU (Lọc đơn hàng đang hoạt động) ---
$sql = "SELECT d.id_don_hang, d.ngayThue, d.ngayTraDuKien, d.trangThai, n.hoTen, 
               q.tenQuanAo, COUNT(ct.id_chi_tiet) as soLuong
        FROM don_hang d
        JOIN nguoidung n ON d.tenDangNhap = n.tenDangNhap
        JOIN chi_tiet_don_hang ct ON d.id_don_hang = ct.id_don_hang
        JOIN quanao_variants v ON ct.id_variant = v.id_variant
        JOIN quanao q ON v.maQuanAo = q.maQuanAo
        WHERE d.trangThai NOT IN ('DaTra', 'DaHuy')
          AND $date_column >= ? AND $date_column <= ?
        GROUP BY d.id_don_hang, q.tenQuanAo
        ORDER BY d.id_don_hang ASC";

$order_items = $db->select($sql, [$start_date, $end_date]);

// --- 3. PHÂN BỔ DỮ LIỆU VÀO CÁC CỘT NGÀY ---
$schedule_data = [];
for ($i = 0; $i < $days_to_show; $i++) {
    $d = date('Y-m-d', strtotime($start_date . " + $i days"));
    $schedule_data[$d] = [];
}

foreach ($order_items as $item) {
    $item_date = ($view_type === 'nhan') ? $item['ngayThue'] : $item['ngayTraDuKien'];
    if (isset($schedule_data[$item_date])) {
        $oid = $item['id_don_hang'];
        if (!isset($schedule_data[$item_date][$oid])) {
            $schedule_data[$item_date][$oid] = [
                'id' => $oid,
                'status' => $item['trangThai'],
                'customer' => $item['hoTen'],
                'items' => []
            ];
        }
        $schedule_data[$item_date][$oid]['items'][] = $item['soLuong'] . ' x ' . $item['tenQuanAo'];
    }
}

$days_vn = ['Sun' => 'CN', 'Mon' => 'T2', 'Tue' => 'T3', 'Wed' => 'T4', 'Thu' => 'T5', 'Fri' => 'T6', 'Sat' => 'T7'];
include_once "admin_header.php"; //
?>

<style>
    body { background-color: #f4f6f9; }
    .filter-board { background: #fff; padding: 15px 25px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.03); margin-bottom: 25px; }
    .custom-select-view { border: 2px solid #e62117; color: #e62117; font-weight: bold; border-radius: 8px; padding: 6px 15px; }
    
    .week-grid { display: grid; grid-template-columns: repeat(7, 1fr); gap: 15px; overflow-x: auto; padding-bottom: 15px; }
    .day-column { background: #fdfdfd; border-radius: 10px; border: 1px solid #eee; display: flex; flex-direction: column; min-width: 220px; }
    
    .day-header { text-align: center; padding: 12px 10px; background: #fff; border-bottom: 2px solid #e9ecef; border-radius: 10px 10px 0 0; }
    .day-header.today { border-bottom-color: #e62117; background-color: #fffaf9; }
    .day-header.today .day-title, .day-header.today .day-date { color: #e62117; }
    .day-title { font-weight: 800; font-size: 16px; }
    
    .day-body { padding: 10px; flex-grow: 1; min-height: 450px; }
    
    /* MAPPING TRỰC TIẾP QUA THẺ A */
    .order-card {
        display: block; background: #fff; border-left: 4px solid #ccc;
        box-shadow: 0 2px 5px rgba(0,0,0,0.06); padding: 12px 10px;
        margin-bottom: 12px; border-radius: 6px; text-decoration: none !important;
        transition: all 0.2s ease;
        cursor: pointer;
    }
    .order-card:hover { transform: translateY(-3px); box-shadow: 0 6px 15px rgba(0,0,0,0.1); border-left-width: 6px; }
    
    .o-header { display: flex; justify-content: space-between; margin-bottom: 5px; }
    .o-id { font-weight: bold; color: #e62117; font-size: 14px; }
    .o-customer { font-size: 13px; color: #333; font-weight: 700; margin-bottom: 5px; }
    .o-items { font-size: 12px; color: #666; border-top: 1px dashed #eee; padding-top: 5px; }
    
    /* Màu sắc theo trạng thái đơn hàng */
    .st-ChoXacNhanCoc { border-left-color: #ffc107; }
    .st-DaDuyet { border-left-color: #17a2b8; }
    .st-DangThue { border-left-color: #007bff; }
    .st-QuaHan { border-left-color: #dc3545; }
</style>

<div class="container-fluid mt-5 pt-4 pb-5">
    <div class="filter-board d-flex justify-content-between align-items-center">
        <div>
            <h4 class="font-weight-bold mb-0 text-dark">Quản lý Lịch thuê</h4>
            <small class="text-muted">Nhấp vào một đơn hàng để xem chi tiết và thực hiện Giao/Trả đồ.</small>
        </div>
        
        <form method="GET" class="form-inline">
            <select name="view_type" class="custom-select-view mr-3" onchange="this.form.submit()">
                <option value="nhan" <?= $view_type == 'nhan' ? 'selected' : '' ?>>📅 Theo Ngày nhận đồ</option>
                <option value="tra" <?= $view_type == 'tra' ? 'selected' : '' ?>>📦 Theo Ngày trả đồ</option>
            </select>
            <input type="date" name="start_date" class="form-control mr-2" value="<?= $start_date ?>" onchange="this.form.submit()">
            <a href="admin_schedule.php" class="btn btn-outline-dark"><i class="fa fa-sync-alt"></i></a>
        </form>
    </div>

    <div class="week-grid">
        <?php 
        $today_str = date('Y-m-d');
        foreach ($schedule_data as $date => $orders): 
            $day_name = date('D', strtotime($date));
            $is_today = ($date === $today_str) ? 'today' : '';
        ?>
            <div class="day-column">
                <div class="day-header <?= $is_today ?>">
                    <div class="day-title"><?= $is_today ? 'HÔM NAY' : $days_vn[$day_name] ?></div>
                    <div class="day-date"><?= date('d/m/Y', strtotime($date)) ?></div>
                </div>
                
                <div class="day-body">
                    <?php if (empty($orders)): ?>
                        <div class="text-center text-muted small mt-4" style="opacity: 0.4;">Trống</div>
                    <?php else: ?>
                        <?php foreach ($orders as $o): ?>
                            <a href="admin_order.php?id_don_hang=<?= $o['id'] ?>" class="order-card st-<?= $o['status'] ?>">
                                <div class="o-header">
                                    <span class="o-id">#<?= $o['id'] ?></span>
                                    <i class="fa fa-chevron-right text-muted small"></i>
                                </div>
                                <div class="o-customer"><?= htmlspecialchars($o['customer']) ?></div>
                                <div class="o-items">
                                    <?php foreach ($o['items'] as $txt): ?>
                                        <div class="text-truncate">• <?= htmlspecialchars($txt) ?></div>
                                    <?php endforeach; ?>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php include_once "footer.php"; // ?>