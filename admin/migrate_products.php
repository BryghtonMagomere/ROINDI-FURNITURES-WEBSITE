<?php
// admin/migrate_products.php (fixed version)
require_once 'config.php';
require_once 'hardcoded_products.php';

set_time_limit(0);

function getCategoryId($pdo, $slug) {
    $stmt = $pdo->prepare("SELECT id FROM categories WHERE slug = ?");
    $stmt->execute([$slug]);
    return $stmt->fetchColumn();
}

// Truncate existing product-related tables to start fresh
try {
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    $pdo->exec("TRUNCATE TABLE product_features");
    $pdo->exec("TRUNCATE TABLE product_images");
    $pdo->exec("TRUNCATE TABLE product_variants");
    $pdo->exec("TRUNCATE TABLE products");
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    echo "Existing product tables cleared.<br><br>";
} catch (Exception $e) {
    die("Error truncating tables: " . $e->getMessage());
}

$pdo->beginTransaction();

try {
    $count = 0;
    foreach ($hardcoded_products as $prod) {
        $category_id = getCategoryId($pdo, $prod['category']);
        if (!$category_id) {
            echo "Skipping product '{$prod['name']}' – category '{$prod['category']}' not found.<br>";
            continue;
        }
        
        // --- Generate unique slug ---
        $base_slug = strtolower(trim(preg_replace('/[^a-zA-Z0-9-]+/', '-', $prod['name']), '-'));
        $slug = $base_slug;
        $counter = 1;
        while (true) {
            $stmt = $pdo->prepare("SELECT id FROM products WHERE slug = ?");
            $stmt->execute([$slug]);
            if (!$stmt->fetch()) break;
            $slug = $base_slug . '-' . ($counter++);
        }
        
        // --- Determine prices ---
        $first_variant = $prod['variants'][0];
        $price = $prod['prices'][$first_variant];
        $sale_price = null;
        $is_sale = 0;
        if (isset($prod['sale']) && $prod['sale'] === true) {
            $is_sale = 1;
            if (isset($prod['oldPrice']) && is_array($prod['oldPrice']) && isset($prod['oldPrice'][$first_variant])) {
                $sale_price = $prod['oldPrice'][$first_variant];
            } elseif (isset($prod['oldPrice']) && is_numeric($prod['oldPrice'])) {
                $sale_price = $prod['oldPrice'];
            }
        }
        $is_new = isset($prod['isNew']) && $prod['isNew'] ? 1 : 0;
        
        // --- Insert product ---
        $stmt = $pdo->prepare("INSERT INTO products (name, slug, category_id, subcategory, description, price, sale_price, is_new, is_sale) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $prod['name'],
            $slug,
            $category_id,
            $prod['subcategory'],
            $prod['description'],
            $price,
            $sale_price,
            $is_new,
            $is_sale
        ]);
        $product_id = $pdo->lastInsertId();
        
        // --- Insert variants ---
        foreach ($prod['variants'] as $variant) {
            $variant_price = $prod['prices'][$variant];
            $stmtVar = $pdo->prepare("INSERT INTO product_variants (product_id, variant_name, price) VALUES (?, ?, ?)");
            $stmtVar->execute([$product_id, $variant, $variant_price]);
        }
        
        // --- Insert images ---
        foreach ($prod['galleryImages'] as $idx => $imgPath) {
            $is_main = ($idx == 0) ? 1 : 0;
            $stmtImg = $pdo->prepare("INSERT INTO product_images (product_id, image_path, is_main, sort_order) VALUES (?, ?, ?, ?)");
            $stmtImg->execute([$product_id, $imgPath, $is_main, $idx]);
        }
        
        // --- Insert features ---
        foreach ($prod['features'] as $idx => $feature) {
            $stmtFeat = $pdo->prepare("INSERT INTO product_features (product_id, feature_text, sort_order) VALUES (?, ?, ?)");
            $stmtFeat->execute([$product_id, $feature, $idx]);
        }
        
        $count++;
        echo "Inserted: {$prod['name']} (ID: $product_id, slug: $slug)<br>";
    }
    
    $pdo->commit();
    echo "<br><h3>✅ Migration completed successfully! $count products imported.</h3>";
} catch (Exception $e) {
    $pdo->rollBack();
    echo "Migration failed: " . $e->getMessage() . "<br>";
    echo "Stack trace: " . $e->getTraceAsString();
}
?>