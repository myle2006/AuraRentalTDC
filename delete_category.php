<?php
require_once "database.php";
$db = new Database();
$db->execute("DELETE FROM loaiqa WHERE maLoaiQuanAo = ?", [$_GET['id']]);
header("Location: crud_category.php");
