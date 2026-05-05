<?php
ini_set('display_errors', 0);
error_reporting(E_ALL);
header('Content-Type: application/json; charset=utf-8');

try {
    require_once "database.php";
    $db = new Database();

    $variant_id = $_GET['variant_id'] ?? '';
    $start_date = $_GET['start_date'] ?? '';
    $end_date   = $_GET['end_date'] ?? '';

    if (!$variant_id || !$start_date || !$end_date) {
        echo json_encode(['status' => 'error', 'message' => 'Vui lòng chọn đầy đủ Size, Ngày nhận và Ngày trả!']);
        exit();
    }

    if (strtotime($start_date) > strtotime($end_date)) {
        echo json_encode(['status' => 'error', 'message' => 'Lỗi: Ngày trả đồ không thể trước ngày nhận đồ!']);
        exit();
    }

    $sqlTotal = "SELECT (soLuong_CoSan + soLuong_DangThue + soLuong_BaoTri) as totalStock 
                 FROM quanao_variants WHERE id_variant = ?";
    $stockResult = $db->select($sqlTotal, [$variant_id]);
    $totalStock = $stockResult[0]['totalStock'] ?? 0;

    if ($totalStock == 0) {
        echo json_encode(['status' => 'error', 'message' => 'Size này hiện không kinh doanh.']);
        exit();
    } 

    // ĐÃ SỬA: Ưu tiên lấy ngày ở chi_tiet_don_hang, nếu trống (đơn cũ) thì lấy ở don_hang
    $sqlBooked = "SELECT COUNT(ct.id_chi_tiet) as booked 
                  FROM chi_tiet_don_hang ct 
                  JOIN don_hang d ON ct.id_don_hang = d.id_don_hang 
                  WHERE ct.id_variant = ? 
                  AND d.trangThai IN ('ChoXacNhan', 'DaDatCoc', 'DangThue', 'QuaHan')
                  AND (IFNULL(ct.ngayThue, d.ngayThue) <= ? AND IFNULL(ct.ngayTraDuKien, d.ngayTraDuKien) >= ?)";

    $bookedResult = $db->select($sqlBooked, [$variant_id, $end_date, $start_date]);
    $alreadyBooked = $bookedResult[0]['booked'] ?? 0;

    $availableToRent = $totalStock - $alreadyBooked;

    if ($availableToRent > 0) {
        $date1 = new DateTime($start_date);
        $date2 = new DateTime($end_date);
        $soNgayThue = $date1->diff($date2)->days + 1; 

        echo json_encode([
            'status' => 'available',
            'message' => "Tuyệt vời! Còn $availableToRent bộ trống lịch.",
            'days' => $soNgayThue
        ]);
    } else {
        echo json_encode([
            'status' => 'unavailable',
            'message' => 'Rất tiếc, size này đã kẹt lịch khách khác trong khoảng thời gian bạn chọn.'
        ]);
    }

} catch (Throwable $e) {
    echo json_encode([
        'status' => 'error',
        'message' => 'LỖI PHP/MYSQL: ' . $e->getMessage()
    ]);
    exit();
}
?>