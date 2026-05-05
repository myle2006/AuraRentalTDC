<?php
include_once 'database.php';
$db = new Database();

if (isset($_POST['add'])) {
    try {
        // 1. Tạo mã tự động
        $lastItem = $db->select("SELECT maQuanAo FROM quanao ORDER BY maQuanAo DESC LIMIT 1");
        $newNumber = 1;
        if (!empty($lastItem)) {
            $lastIdString = $lastItem[0]['maQuanAo'];
            $lastNumber = (int)filter_var($lastIdString, FILTER_SANITIZE_NUMBER_INT);
            $newNumber = $lastNumber + 1;
        }
        $newMaQA = "QA" . str_pad($newNumber, 2, '0', STR_PAD_LEFT);

        // 2. Nhận dữ liệu
        $maLoai = $_POST['maLoaiQuanAo'];
        $ten = $_POST['tenQuanAo'];
        $gia = $_POST['giaQuanAo'];
        $mauSac = $_POST['mauSac'];
        $thuongHieu = $_POST['thuongHieu'];
        $namSX = $_POST['namSanXuat'];
        $tinhTrang = $_POST['tinhTrang'];
        $moTa = !empty($_POST['moTa']) ? $_POST['moTa'] : null;

        // 3. Kiểm tra lỗi Upload File
        if ($_FILES['hinhQuanAo']['error'] !== UPLOAD_ERR_OK) {
            $error_codes = [
                1 => 'File quá lớn (vượt quá upload_max_filesize trong php.ini)',
                2 => 'File quá lớn (vượt quá MAX_FILE_SIZE trong form)',
                3 => 'File chỉ được upload một phần',
                4 => 'Không có file nào được chọn',
                6 => 'Thiếu thư mục tạm (tmp)',
                7 => 'Không thể ghi file lên đĩa',
                8 => 'Một extension của PHP đã chặn việc upload'
            ];
            $err_msg = $error_codes[$_FILES['hinhQuanAo']['error']] ?? 'Lỗi không xác định';
            throw new Exception("Lỗi tải ảnh: " . $err_msg);
        }

        // 4. Xử lý di chuyển ảnh
        $image = $_FILES['hinhQuanAo']['name'];
        $target_dir = "hinh/";
        
        // Kiểm tra và tạo thư mục nếu chưa có
        if (!is_dir($target_dir)) {
            if (!mkdir($target_dir, 0777, true)) {
                throw new Exception("Không thể tạo thư mục lưu trữ ảnh.");
            }
        }
        
        $target_file = $target_dir . basename($image);

        // CHỈ INSERT VÀO DB KHI DI CHUYỂN FILE THÀNH CÔNG
        if (move_uploaded_file($_FILES['hinhQuanAo']['tmp_name'], $target_file)) {
            
            $sql = "INSERT INTO quanao (maQuanAo, tenQuanAo, hinhQuanAo, mauSac, thuongHieu, giaQuanAo, namSanXuat, tinhTrang, moTa, maLoaiQuanAo) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $types = "sssssiisss"; 
            $params = [$newMaQA, $ten, $image, $mauSac, $thuongHieu, $gia, $namSX, $tinhTrang, $moTa, $maLoai];

            if ($db->execute($sql, $types, $params)) {
                // Xử lý biến thể
                if (!empty($_POST['variants'])) {
                    foreach ($_POST['variants'] as $v) {
                        if (!empty($v['size']) && isset($v['stock'])) {
                            $sqlVar = "INSERT INTO quanao_variants (maQuanAo, kichThuoc, soLuong_CoSan) VALUES (?, ?, ?)";
                            $db->execute($sqlVar, "ssi", [$newMaQA, $v['size'], $v['stock']]);
                        }
                    }
                }
                header("Location: crud_aura.php");
                exit(); 
            } else {
                // Nếu DB lỗi, xóa file vừa upload để tránh rác
                unlink($target_file);
                throw new Exception("Lỗi khi lưu dữ liệu sản phẩm.");
            }
        } else {
            throw new Exception("Không thể di chuyển file vào thư mục $target_dir. Hãy kiểm tra quyền (Permissions) của thư mục.");
        }

    } catch (Exception $e) {
        die("Lỗi hệ thống: " . $e->getMessage());
    }
}
?>