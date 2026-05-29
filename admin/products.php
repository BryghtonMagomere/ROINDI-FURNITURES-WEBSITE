<?php
// admin/products.php
require_once 'config.php';
if (!isset($_SESSION['admin_logged']) || $_SESSION['admin_logged'] !== true) {
    header('Location: index.php');
    exit;
}

// Handle deletion
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    // First delete associated images from filesystem (optional)
    $stmt = $pdo->prepare("SELECT image_path FROM product_images WHERE product_id = ?");
    $stmt->execute([$id]);
    $images = $stmt->fetchAll();
    foreach ($images as $img) {
        $file = $_SERVER['DOCUMENT_ROOT'] . '/' . $img['image_path'];
        if (file_exists($file)) unlink($file);
    }
    // Delete product (cascade will delete variants, images, features)
    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
    $stmt->execute([$id]);
    header('Location: products.php?deleted=1');
    exit;
}

$products = $pdo->query("SELECT p.*, c.name as category_name FROM products p JOIN categories c ON p.category_id = c.id ORDER BY p.id DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Products - Roindi Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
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
    <h1>Products</h1>
    <?php if (isset($_GET['deleted'])): ?>
        <div class="alert alert-success">Product deleted successfully.</div>
    <?php endif; ?>
    <a href="product-edit.php" class="btn btn-primary mb-3"><i class="fas fa-plus"></i> Add New Product</a>
    <table class="table table-bordered table-striped">
        <thead>
            <tr><th>ID</th><th>Name</th><th>Category</th><th>Subcategory</th><th>Price (KSh)</th><th>Sale Price</th><th>Actions</th></tr>
        </thead>
        <tbody>
            <?php foreach ($products as $p): ?>
            <tr>
                <td><?= $p['id'] ?></td>
                <td><?= htmlspecialchars($p['name']) ?></td>
                <td><?= htmlspecialchars($p['category_name']) ?></td>
                <td><?= htmlspecialchars($p['subcategory']) ?></td>
                <td><?= number_format($p['price']) ?></td>
                <td><?= $p['sale_price'] ? number_format($p['sale_price']) : '-' ?></td>
                <td>
                    <a href="product-edit.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-warning">Edit</a>
                    <a href="?delete=<?= $p['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this product?')">Delete</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
</body>
</html>