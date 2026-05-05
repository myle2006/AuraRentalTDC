<?php
session_start();
require_once "database.php";
$db = new Database();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $ma = $_POST['maLoai']; // Lấy mã tự động từ input readonly
    $ten = $_POST['tenLoai'];
    $hinh = "";

    // Xử lý Upload Ảnh
    if (isset($_FILES['hinhLoai']) && $_FILES['hinhLoai']['error'] == 0) {
        $hinh = $_FILES['hinhLoai']['name'];
        move_uploaded_file($_FILES['hinhLoai']['tmp_name'], "./hinh/" . $hinh);
    }

    $sql = "INSERT INTO loaiqa (maLoaiQuanAo, tenLoaiQuanAo, hinhLoaiQuanAo) VALUES (?, ?, ?)";
    $db->execute($sql, [$ma, $ten, $hinh]);

    header("Location: crud_category.php");
    exit();
}