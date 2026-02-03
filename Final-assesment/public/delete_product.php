<?php
require_once __DIR__ . '/../config/config.php';
requireLogin();

if (!isset($_POST['id'])) {
    header("Location: index.php");
    exit();
}

$stmt = $conn->prepare("DELETE FROM products WHERE id=?");
$stmt->bind_param("i", $_POST['id']);
$stmt->execute();

header("Location: index.php");
exit();