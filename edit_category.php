<?php
session_start();
require_once "database.php";
$db = new Database();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $ma = $_POST['maLoai'];
    $ten = $_POST['tenLoai'];

    // 1. Kiểm tra xem có upload ảnh mới không
    if (isset($_FILES['hinhLoai']) && $_FILES['hinhLoai']['error'] == 0) {
        $hinhMoi = $_FILES['hinhLoai']['name'];
        move_uploaded_file($_FILES['hinhLoai']['tmp_name'], "./hinh/" . $hinhMoi);
        
        // Cập nhật cả Tên và Ảnh
        $sql = "UPDATE loaiqa SET tenLoaiQuanAo = ?, hinhLoaiQuanAo = ? WHERE maLoaiQuanAo = ?";
        $db->execute($sql, [$ten, $hinhMoi, $ma]);
    } else {
        // Nếu không chọn ảnh mới, chỉ cập nhật Tên
        $sql = "UPDATE loaiqa SET tenLoaiQuanAo = ? WHERE maLoaiQuanAo = ?";
        $db->execute($sql, [$ten, $ma]);
    }

    header("Location: crud_category.php");
    exit();
}