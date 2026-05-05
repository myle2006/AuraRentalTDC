<?php
session_start();
echo json_encode(['count' => isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0]);
?>