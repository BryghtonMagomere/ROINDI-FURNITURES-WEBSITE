<?php
require_once 'config.php';
if (!isset($_SESSION['admin_logged']) || $_SESSION['admin_logged'] !== true) {
    header('Location: index.php');
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$is_edit = ($id > 0);

$product = null;
$variants = [];
$features = [];
$images = [];
if ($is_edit) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$product) die("Product not found.");
    $stmt = $pdo->prepare("SELECT * FROM product_variants WHERE product_id = ?");
    $stmt->execute([$id]);
    $variants = $stmt->fetchAll();
    $stmt = $pdo->prepare("SELECT * FROM product_features WHERE product_id = ? ORDER BY sort_order");
    $stmt->execute([$id]);
    $features = $stmt->fetchAll();
    $stmt = $pdo->prepare("SELECT * FROM product_images WHERE product_id = ? ORDER BY sort_order");
    $stmt->execute([$id]);
    $images = $stmt->fetchAll();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $category_id = (int)$_POST['category_id'];
    $subcategory = trim($_POST['subcategory_select']);
    if ($subcategory === 'new' && !empty($_POST['subcategory_new'])) {
        $subcategory = trim($_POST['subcategory_new']);
    }
    $description = trim($_POST['description']);
    $price = (float)$_POST['price'];
    $sale_price = !empty($_POST['sale_price']) ? (float)$_POST['sale_price'] : null;
    $is_new = isset($_POST['is_new']) ? 1 : 0;
    $is_sale = isset($_POST['is_sale']) ? 1 : 0;
    $slug = strtolower(trim(preg_replace('/[^a-zA-Z0-9-]+/', '-', $name), '-'));

    if ($is_edit) {
        $stmt = $pdo->prepare("UPDATE products SET name=?, slug=?, category_id=?, subcategory=?, description=?, price=?, sale_price=?, is_new=?, is_sale=? WHERE id=?");
        $stmt->execute([$name, $slug, $category_id, $subcategory, $description, $price, $sale_price, $is_new, $is_sale, $id]);
        $pdo->prepare("DELETE FROM product_variants WHERE product_id = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM product_features WHERE product_id = ?")->execute([$id]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO products (name, slug, category_id, subcategory, description, price, sale_price, is_new, is_sale) VALUES (?,?,?,?,?,?,?,?,?)");
        $stmt->execute([$name, $slug, $category_id, $subcategory, $description, $price, $sale_price, $is_new, $is_sale]);
        $id = $pdo->lastInsertId();
    }

    // Insert variants
    $variant_names = $_POST['variant_name'] ?? [];
    $variant_prices = $_POST['variant_price'] ?? [];
    for ($i = 0; $i < count($variant_names); $i++) {
        if (!empty($variant_names[$i]) && isset($variant_prices[$i])) {
            $stmt = $pdo->prepare("INSERT INTO product_variants (product_id, variant_name, price) VALUES (?,?,?)");
            $stmt->execute([$id, $variant_names[$i], (float)$variant_prices[$i]]);
        }
    }

    // Insert features
    $feature_texts = $_POST['feature_text'] ?? [];
    foreach ($feature_texts as $idx => $text) {
        if (!empty($text)) {
            $stmt = $pdo->prepare("INSERT INTO product_features (product_id, feature_text, sort_order) VALUES (?,?,?)");
            $stmt->execute([$id, $text, $idx]);
        }
    }

    // NEW IMAGE UPLOADS (multiple)
    if (isset($_FILES['new_images']) && !empty($_FILES['new_images']['name'][0])) {
        $upload_dir = __DIR__ . '/../uploads/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        $stmt = $pdo->prepare("SELECT COALESCE(MAX(sort_order), -1) + 1 as next_sort FROM product_images WHERE product_id = ?");
        $stmt->execute([$id]);
        $next_sort = $stmt->fetchColumn();
        foreach ($_FILES['new_images']['tmp_name'] as $key => $tmp_name) {
            if ($_FILES['new_images']['error'][$key] == 0) {
                $ext = strtolower(pathinfo($_FILES['new_images']['name'][$key], PATHINFO_EXTENSION));
                $filename = 'prod_' . $id . '_' . time() . '_' . $key . '.' . $ext;
                $dest = $upload_dir . $filename;
                if (move_uploaded_file($tmp_name, $dest)) {
                    $image_path = 'uploads/' . $filename;
                    $is_main = (empty($images) && $key == 0) ? 1 : 0;
                    $stmt = $pdo->prepare("INSERT INTO product_images (product_id, image_path, is_main, sort_order) VALUES (?,?,?,?)");
                    $stmt->execute([$id, $image_path, $is_main, $next_sort + $key]);
                }
            }
        }
    }

    header("Location: products.php?success=1");
    exit;
}

$categories = $pdo->query("SELECT * FROM categories ORDER BY `order`")->fetchAll();
$selected_category_id = $product ? $product['category_id'] : ($categories[0]['id'] ?? 0);
$stmt = $pdo->prepare("SELECT DISTINCT subcategory FROM products WHERE category_id = ? AND subcategory IS NOT NULL AND subcategory != '' ORDER BY subcategory");
$stmt->execute([$selected_category_id]);
$existing_subcategories = $stmt->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= $is_edit ? 'Edit' : 'Add' ?> Product - Roindi Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script>
        function addVariant() {
            let container = document.getElementById('variants-container');
            let newRow = document.createElement('div');
            newRow.className = 'row mb-2';
            newRow.innerHTML = `<div class="col"><input type="text" name="variant_name[]" class="form-control" placeholder="e.g., 5ft"></div><div class="col"><input type="number" step="0.01" name="variant_price[]" class="form-control" placeholder="Price"></div><div class="col-auto"><button type="button" class="btn btn-danger" onclick="this.parentElement.parentElement.remove()">Remove</button></div>`;
            container.appendChild(newRow);
        }
        function addFeature() {
            let container = document.getElementById('features-container');
            let newRow = document.createElement('div');
            newRow.className = 'row mb-2';
            newRow.innerHTML = `<div class="col"><input type="text" name="feature_text[]" class="form-control" placeholder="Feature"></div><div class="col-auto"><button type="button" class="btn btn-danger" onclick="this.parentElement.parentElement.remove()">Remove</button></div>`;
            container.appendChild(newRow);
        }
        function toggleSubcategoryNew() {
            let select = document.getElementById('subcategory_select');
            let newInput = document.getElementById('subcategory_new_group');
            newInput.style.display = select.value === 'new' ? 'block' : 'none';
        }
        function loadSubcategories() {
            let catId = document.getElementById('category_id').value;
            fetch(`get_subcategories.php?category_id=${catId}`)
                .then(res => res.json())
                .then(data => {
                    let select = document.getElementById('subcategory_select');
                    let currentVal = select.value;
                    select.innerHTML = '<option value="">-- Select existing --</option><option value="new">+ Add new subcategory</option>';
                    data.forEach(sub => {
                        let opt = document.createElement('option');
                        opt.value = sub;
                        opt.textContent = sub;
                        if (sub === currentVal) opt.selected = true;
                        select.appendChild(opt);
                    });
                    toggleSubcategoryNew();
                });
        }
        function confirmDeleteImage(imgId, productId) {
            if (confirm('Delete this image? It will be removed from the server.')) {
                window.location.href = `delete-image.php?id=${imgId}&product_id=${productId}`;
            }
        }
    </script>
</head>
<body>
<nav class="navbar navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="products.php"><i class="fas fa-chair"></i> Roindi Admin</a>
        <ul class="nav">
            <li class="nav-item"><a class="nav-link text-white" href="products.php">Products</a></li>
            <li class="nav-item"><a class="nav-link text-white" href="product-edit.php">Add Product</a></li>
            <li class="nav-item"><a class="nav-link text-white" href="logout.php">Logout</a></li>
        </ul>
    </div>
</nav>
<div class="container mt-4">
    <h1><?= $is_edit ? 'Edit' : 'Add New' ?> Product</h1>
    <form method="post" enctype="multipart/form-data">
        <div class="row">
            <div class="col-md-6">
                <div class="mb-3"><label>Product Name</label><input type="text" name="name" class="form-control" value="<?= htmlspecialchars($product['name'] ?? '') ?>" required></div>
                <div class="mb-3"><label>Category</label><select name="category_id" id="category_id" class="form-select" required onchange="loadSubcategories()"><?php foreach ($categories as $cat): ?><option value="<?= $cat['id'] ?>" <?= (isset($product['category_id']) && $product['category_id'] == $cat['id']) ? 'selected' : '' ?>><?= htmlspecialchars($cat['name']) ?></option><?php endforeach; ?></select></div>
                <div class="mb-3"><label>Subcategory</label><select name="subcategory_select" id="subcategory_select" class="form-select" onchange="toggleSubcategoryNew()"><option value="">-- Select existing --</option><?php foreach ($existing_subcategories as $sub): ?><option value="<?= htmlspecialchars($sub) ?>" <?= (isset($product['subcategory']) && $product['subcategory'] == $sub) ? 'selected' : '' ?>><?= htmlspecialchars($sub) ?></option><?php endforeach; ?><option value="new">+ Add new subcategory</option></select><div id="subcategory_new_group" style="display:none; margin-top:10px;"><input type="text" name="subcategory_new" class="form-control" placeholder="Enter new subcategory name"></div></div>
                <div class="mb-3"><label>Description</label><textarea name="description" rows="4" class="form-control"><?= htmlspecialchars($product['description'] ?? '') ?></textarea></div>
                <div class="row"><div class="col-md-6"><label>Price (KSh)</label><input type="number" step="0.01" name="price" class="form-control" value="<?= $product['price'] ?? '' ?>" required></div><div class="col-md-6"><label>Sale Price (KSh) (optional)</label><input type="number" step="0.01" name="sale_price" class="form-control" value="<?= $product['sale_price'] ?? '' ?>"></div></div>
                <div class="form-check mt-2"><input class="form-check-input" type="checkbox" name="is_new" id="is_new" <?= (isset($product['is_new']) && $product['is_new']) ? 'checked' : '' ?>><label class="form-check-label">Mark as NEW</label></div>
                <div class="form-check"><input class="form-check-input" type="checkbox" name="is_sale" id="is_sale" <?= (isset($product['is_sale']) && $product['is_sale']) ? 'checked' : '' ?>><label class="form-check-label">Mark as SALE</label></div>
            </div>
            <div class="col-md-6">
                <label>Product Variants</label><div id="variants-container"><?php foreach ($variants as $v): ?><div class="row mb-2"><div class="col"><input type="text" name="variant_name[]" class="form-control" value="<?= htmlspecialchars($v['variant_name']) ?>"></div><div class="col"><input type="number" step="0.01" name="variant_price[]" class="form-control" value="<?= $v['price'] ?>"></div><div class="col-auto"><button type="button" class="btn btn-danger" onclick="this.parentElement.parentElement.remove()">Remove</button></div></div><?php endforeach; ?></div><button type="button" class="btn btn-sm btn-secondary mb-3" onclick="addVariant()">+ Add Variant</button>
                <label>Features</label><div id="features-container"><?php foreach ($features as $f): ?><div class="row mb-2"><div class="col"><input type="text" name="feature_text[]" class="form-control" value="<?= htmlspecialchars($f['feature_text']) ?>"></div><div class="col-auto"><button type="button" class="btn btn-danger" onclick="this.parentElement.parentElement.remove()">Remove</button></div></div><?php endforeach; ?></div><button type="button" class="btn btn-sm btn-secondary mb-3" onclick="addFeature()">+ Add Feature</button>

                <!-- IMAGE MANAGER -->
                <label>Product Images</label>
                <?php if ($is_edit && count($images) > 0): ?>
                    <div class="mb-3">
                        <strong>Existing Images (click Delete to remove):</strong>
                        <div class="row mt-2">
                            <?php foreach ($images as $img): ?>
                                <div class="col-3 text-center mb-2">
                                    <img src="<?= $img['image_path'] ?>" class="img-thumbnail" style="height:80px; object-fit:cover; width:100%;" onerror="this.src='../placeholder.jpg'">
                                    <button type="button" class="btn btn-sm btn-danger mt-1" onclick="confirmDeleteImage(<?= $img['id'] ?>, <?= $id ?>)">Delete</button>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
                <div class="mb-3">
                    <label for="new_images">Add New Images (select multiple):</label>
                    <input type="file" name="new_images[]" id="new_images" class="form-control" multiple accept="image/*">
                    <small class="text-muted">Hold Ctrl to select several images. The first image will be the main display image.</small>
                </div>
            </div>
        </div>
        <button type="submit" class="btn btn-success mt-3">Save Product</button>
        <a href="products.php" class="btn btn-secondary mt-3">Cancel</a>
    </form>
</div>
<script>toggleSubcategoryNew(); loadSubcategories();</script>
</body>
</html>