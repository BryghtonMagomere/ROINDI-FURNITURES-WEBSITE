<?php
require_once 'config.php';
if (!isset($_SESSION['admin_logged']) || $_SESSION['admin_logged'] !== true) {
    exit;
}
$category_id = (int)$_GET['category_id'];
$stmt = $pdo->prepare("SELECT DISTINCT subcategory FROM products WHERE category_id = ? AND subcategory IS NOT NULL AND subcategory != '' ORDER BY subcategory");
$stmt->execute([$category_id]);
$subs = $stmt->fetchAll(PDO::FETCH_COLUMN);
header('Content-Type: application/json');
echo json_encode($subs);