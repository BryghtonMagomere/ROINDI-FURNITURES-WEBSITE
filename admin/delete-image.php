<?php
require_once 'config.php';
if (!isset($_SESSION['admin_logged']) || $_SESSION['admin_logged'] !== true) {
    header('Location: index.php');
    exit;
}
$id = (int)$_GET['id'];
$product_id = (int)$_GET['product_id'];
$stmt = $pdo->prepare("SELECT image_path FROM product_images WHERE id = ?");
$stmt->execute([$id]);
$img = $stmt->fetch();
if ($img) {
    $file = __DIR__ . '/../' . $img['image_path'];
    if (file_exists($file)) unlink($file);
    $pdo->prepare("DELETE FROM product_images WHERE id = ?")->execute([$id]);
}
header("Location: product-edit.php?id=$product_id");
exit;