<?php
include_once 'database.php';
$db = new Database();

if (isset($_POST['edit'])) {
    try {
        $maQuanAo = $_POST['maQuanAo']; 
        $ten = $_POST['tenQuanAo'];
        $maLoai = $_POST['maLoaiQuanAo'];
        $gia = $_POST['giaQuanAo'];
        $mauSac = $_POST['mauSac'];
        $thuongHieu = $_POST['thuongHieu'];
        $namSX = $_POST['namSanXuat'];
        $tinhTrang = $_POST['tinhTrang'];
        $moTa = !empty($_POST['moTa']) ? $_POST['moTa'] : null;

        // Xử lý ảnh
        $hinhAnh = $_POST['old_image']; 
        if (!empty($_FILES['hinhQuanAo']['name'])) {
            $file_name = $_FILES['hinhQuanAo']['name'];
            if (move_uploaded_file($_FILES['hinhQuanAo']['tmp_name'], "hinh/" . $file_name)) {
                $hinhAnh = $file_name;
            }
        }
        
        // Cập nhật thông tin chính (Cập nhật types string thành 'ssisssisss' cho chuẩn)
        $sql = "UPDATE quanao 
                SET maLoaiQuanAo=?, tenQuanAo=?, giaQuanAo=?, hinhQuanAo=?, mauSac=?, thuongHieu=?, namSanXuat=?, tinhTrang=?, moTa=? 
                WHERE maQuanAo=?";
        $db->execute($sql, "ssisssisss", [$maLoai, $ten, $gia, $hinhAnh, $mauSac, $thuongHieu, $namSX, $tinhTrang, $moTa, $maQuanAo]);

        // Đoạn cập nhật biến thể trong edit_aura.php
if (!empty($_POST['old_variants'])) {
    foreach ($_POST['old_variants'] as $id_variant => $v) {
        $sqlVar = "UPDATE quanao_variants 
                   SET soLuong_CoSan = ?, soLuong_DangThue = ?, soLuong_BaoTri = ? 
                   WHERE id_variant = ?";
        $db->execute($sqlVar, "iiii", [$v['co_san'], $v['dang_thue'], $v['bao_tri'], $id_variant]);
    }
}

        header("Location: crud_aura.php");
        exit();
    } catch (Exception $e) {
        die("Lỗi cập nhật: " . $e->getMessage());
    }
}
?>