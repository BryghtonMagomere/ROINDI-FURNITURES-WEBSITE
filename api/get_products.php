<?php
header('Content-Type: application/json');
require_once '../admin/config.php';

$stmt = $pdo->query("SELECT p.*, c.slug as category_slug FROM products p JOIN categories c ON p.category_id = c.id ORDER BY p.id DESC");
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

$output = [];
foreach ($products as $p) {
    $stmtVar = $pdo->prepare("SELECT variant_name, price FROM product_variants WHERE product_id = ?");
    $stmtVar->execute([$p['id']]);
    $variants = $stmtVar->fetchAll(PDO::FETCH_ASSOC);
    $stmtImg = $pdo->prepare("SELECT image_path FROM product_images WHERE product_id = ? ORDER BY is_main DESC, sort_order");
    $stmtImg->execute([$p['id']]);
    $images = $stmtImg->fetchAll(PDO::FETCH_COLUMN);
    $stmtFeat = $pdo->prepare("SELECT feature_text FROM product_features WHERE product_id = ? ORDER BY sort_order");
    $stmtFeat->execute([$p['id']]);
    $features = $stmtFeat->fetchAll(PDO::FETCH_COLUMN);

    $output[] = [
        'id' => $p['id'],
        'name' => $p['name'],
        'category' => $p['category_slug'],
        'subcategory' => $p['subcategory'],
        'description' => $p['description'],
        'price' => (float)$p['price'],
        'sale_price' => $p['sale_price'] ? (float)$p['sale_price'] : null,
        'is_new' => (bool)$p['is_new'],
        'is_sale' => (bool)$p['is_sale'],
        'variants' => $variants,
        'images' => $images,
        'features' => $features,
        'main_image' => !empty($images) ? $images[0] : 'placeholder.jpg',
    ];
}
echo json_encode($output, JSON_PRETTY_PRINT);