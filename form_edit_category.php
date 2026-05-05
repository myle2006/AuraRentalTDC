<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['quyen'] !== 'admin') { header("Location: index.php"); exit(); }
require_once "database.php";
$db = new Database();
$id = $_GET['id'] ?? '';
$cat = $db->select("SELECT * FROM loaiqa WHERE maLoaiQuanAo = ?", [$id]);
if (!$cat) { header("Location: crud_category.php"); exit(); }
$cat = $cat[0];
include "header.php";
?>
<div class="container" style="margin-top: 150px; max-width: 500px;">
    <h3>SỬA DANH MỤC</h3>
    <form action="edit_category.php" method="POST">
        <input type="hidden" name="maLoaiCu" value="<?= $cat['maLoaiQuanAo'] ?>">
        <label>Mã loại:</label>
        <input type="text" name="maLoaiMoi" value="<?= $cat['maLoaiQuanAo'] ?>" class="form-control mb-2" required>
        <label>Tên danh mục:</label>
        <input type="text" name="tenLoai" value="<?= $cat['tenLoaiQuanAo'] ?>" class="form-control mb-2" required>
        <label>Hình ảnh:</label>
        <input type="text" name="hinhLoai" value="<?= $cat['hinhLoaiQuanAo'] ?>" class="form-control mb-2" required>
        <button type="submit" class="btn btn-primary">Cập nhật</button>
    </form>
</div>