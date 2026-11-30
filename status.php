<?php
session_start();
require_once 'config.php';

// Admin access control
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: login.php");
    exit();
}

$sizes = ['XS', 'S', 'M', 'L', 'XL', 'XXL', 'XXXL'];
$msg = '';
$error = '';

// 1. Add New Product
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
    $name          = trim($_POST['name'] ?? '');
    $category      = trim($_POST['category'] ?? '');
    $buying_price  = floatval($_POST['buying_price'] ?? 0);
    $selling_price = floatval($_POST['selling_price'] ?? 0);
    $image_path    = 'assets/no-image.png';

    // Handle optional image upload
    if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $allowed_ext = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed_ext, true)) {
            $upload_dir = 'assets/uploads/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            $filename = time() . '_' . uniqid() . '.' . $ext;
            $target = $upload_dir . $filename;
            if (move_uploaded_file($_FILES['image']['tmp_name'], $target)) {
                $image_path = $target;
            }
        } else {
            $error = "Invalid image format. Allowed: JPG, JPEG, PNG, WEBP, GIF.";
        }
    }

    if ($error === '' && $name !== '' && $category !== '') {
        $stmt = $pdo->prepare("INSERT INTO products (name, category, buying_price, selling_price, image) VALUES (?, ?, ?, ?, ?)");
        if ($stmt->execute([$name, $category, $buying_price, $selling_price, $image_path])) {
            $product_id = (int)$pdo->lastInsertId();
            $stmt_size = $pdo->prepare("INSERT INTO product_sizes (product_id, size, quantity) VALUES (?, ?, ?)");
            foreach ($sizes as $sz) {
                $qty = max(0, intval($_POST['size_qty'][$sz] ?? 0));
                $stmt_size->execute([$product_id, $sz, $qty]);
            }
            $msg = "Product added successfully with size stock.";
        } else {
            $error = "Failed to add product. Please try again.";
        }
    }
}

// 2. Update Size Stock Quantities
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_stock'])) {
    $product_id = intval($_POST['product_id']);
    $stmt_up = $pdo->prepare("
        INSERT INTO product_sizes (product_id, size, quantity)
        VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE quantity = VALUES(quantity)
    ");
    foreach ($sizes as $sz) {
        $qty = max(0, intval($_POST['edit_qty'][$sz] ?? 0));
        $stmt_up->execute([$product_id, $sz, $qty]);
    }
    $msg = "Product stock updated successfully.";
}

// 3. Delete Product
if (isset($_GET['delete_id'])) {
    $del_id = intval($_GET['delete_id']);
    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
    $stmt->execute([$del_id]);
    header("Location: status.php?deleted=1");
    exit();
}

// Load all products with size breakdown
$products = [];
$res = $pdo->query("SELECT * FROM products ORDER BY id DESC");
if ($res) {
    foreach ($res->fetchAll() as $p) {
        $p['sizes'] = array_fill_keys($sizes, 0);
        $p['total_stock'] = 0;
        $products[$p['id']] = $p;
    }
}

$res_sizes = $pdo->query("SELECT * FROM product_sizes");
if ($res_sizes) {
    foreach ($res_sizes->fetchAll() as $ps) {
        if (isset($products[$ps['product_id']])) {
            $qty = intval($ps['quantity']);
            $products[$ps['product_id']]['sizes'][$ps['size']] = $qty;
            $products[$ps['product_id']]['total_stock'] += $qty;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Status &amp; Stock - SA Fashion</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Segoe UI', Arial, sans-serif; margin: 0; background: #f1f5f9; color: #1e293b; }
        .navbar { background: #0f172a; color: #fff; padding: 15px 28px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; }
        .navbar .brand { font-size: 18px; font-weight: 700; }
        .navbar a { color: #cbd5e1; text-decoration: none; margin-left: 18px; font-weight: 600; font-size: 14px; }
        .navbar a:hover, .navbar a.active { color: #38bdf8; }
        .container { max-width: 1280px; margin: 28px auto; padding: 0 20px; }
        .box { background: #fff; padding: 24px; border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); margin-bottom: 26px; overflow-x: auto; }
        .box h2 { margin-top: 0; font-size: 20px; color: #0f172a; }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 14px; }
        .size-grid { display: grid; grid-template-columns: repeat(7, minmax(70px, 1fr)); gap: 10px; margin-top: 8px; }
        label { font-size: 13px; font-weight: 700; display: block; margin-bottom: 5px; color: #334155; }
        input[type="text"], input[type="number"], input[type="file"] {
            width: 100%; padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 5px; font-size: 14px;
        }
        .btn { padding: 8px 16px; border: none; border-radius: 5px; cursor: pointer; font-weight: 600; text-decoration: none; font-size: 13px; display: inline-block; }
        .btn-add { background: #2563eb; color: #fff; margin-top: 16px; }
        .btn-add:hover { background: #1d4ed8; }
        .btn-upd { background: #16a34a; color: #fff; }
        .btn-upd:hover { background: #15803d; }
        .btn-del { background: #dc2626; color: #fff; }
        .btn-del:hover { background: #b91c1c; }
        table { width: 100%; border-collapse: collapse; margin-top: 14px; min-width: 900px; }
        th, td { padding: 12px 10px; border-bottom: 1px solid #e2e8f0; text-align: left; font-size: 13px; vertical-align: middle; }
        th { background: #f8fafc; color: #475569; font-weight: 700; }
        .badge-in  { background: #dcfce7; color: #166534; padding: 5px 10px; border-radius: 5px; font-weight: 700; display: inline-block; }
        .badge-out { background: #fee2e2; color: #b91c1c; padding: 5px 10px; border-radius: 5px; font-weight: 700; display: inline-block; }
        .size-input { width: 54px !important; padding: 5px !important; text-align: center; }
        .out-border { border: 1.5px solid #ef4444 !important; background: #fef2f2; color: #b91c1c; font-weight: 700; }
        .alert-success { background: #dcfce7; color: #166534; padding: 12px 16px; border-radius: 6px; margin-bottom: 18px; font-weight: 600; }
        .alert-danger  { background: #fee2e2; color: #991b1b; padding: 12px 16px; border-radius: 6px; margin-bottom: 18px; font-weight: 600; }
        .thumb { width: 46px; height: 46px; object-fit: cover; border-radius: 6px; border: 1px solid #e2e8f0; }
        .prod-cell { display: flex; align-items: center; gap: 10px; }
        .size-out-tag { font-size: 10px; color: #dc2626; font-weight: 700; display: block; }
    </style>
</head>
<body>

<div class="navbar">
    <div class="brand">SA FASHION &mdash; Product Status &amp; Inventory</div>
    <div>
        <a href="admin_panel.php">Dashboard</a>
        <a href="status.php" class="active">Product Status &amp; Stock</a>
        <a href="product_report.php">Product Report</a>
        <a href="home.php">Shop View</a>
        <a href="logout.php" style="color:#f87171;">Logout</a>
    </div>
</div>

<div class="container">
    <?php if ($msg): ?><div class="alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if (isset($_GET['deleted'])): ?><div class="alert-danger">Product deleted successfully.</div><?php endif; ?>

    <!-- Add Product Form -->
    <div class="box">
        <h2>Add New Product</h2>
        <form method="POST" enctype="multipart/form-data">
            <div class="form-grid">
                <div>
                    <label>Product Name</label>
                    <input type="text" name="name" required placeholder="e.g. Premium Cotton Shirt">
                </div>
                <div>
                    <label>Category</label>
                    <input type="text" name="category" required placeholder="e.g. Men / Women / New In">
                </div>
                <div>
                    <label>Buying Price (BDT)</label>
                    <input type="number" step="0.01" min="0" name="buying_price" required placeholder="0.00">
                </div>
                <div>
                    <label>Selling Price (BDT)</label>
                    <input type="number" step="0.01" min="0" name="selling_price" required placeholder="0.00">
                </div>
                <div>
                    <label>Product Image</label>
                    <input type="file" name="image" accept="image/*">
                </div>
            </div>

            <div style="margin-top: 16px;">
                <label>Stock Quantity by Size (XS, S, M, L, XL, XXL, XXXL)</label>
                <div class="size-grid">
                    <?php foreach ($sizes as $sz): ?>
                    <div>
                        <label style="text-align:center;"><?= $sz ?></label>
                        <input type="number" min="0" name="size_qty[<?= $sz ?>]" value="0" style="text-align:center;">
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <button type="submit" name="add_product" class="btn btn-add">+ Save Product</button>
        </form>
    </div>

    <!-- Product Inventory List -->
    <div class="box">
        <h2>Product Inventory &amp; Stock Status</h2>
        <table>
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Pricing (BDT)</th>
                    <th>Size Stock (Red = Stock Out)</th>
                    <th>Overall Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!empty($products)): ?>
                <?php foreach ($products as $p): ?>
                <tr>
                    <td>
                        <div class="prod-cell">
                            <?php if (!empty($p['image']) && file_exists($p['image'])): ?>
                                <img src="<?= htmlspecialchars($p['image']) ?>" alt="" class="thumb">
                            <?php endif; ?>
                            <div>
                                <strong><?= htmlspecialchars($p['name']) ?></strong><br>
                                <small style="color:#64748b;"><?= htmlspecialchars($p['category']) ?></small>
                            </div>
                        </div>
                    </td>
                    <td>
                        Buy: <?= number_format((float)$p['buying_price'], 2) ?><br>
                        Sell: <strong><?= number_format((float)$p['selling_price'], 2) ?></strong>
                    </td>
                    <td>
                        <form method="POST" style="display:flex; flex-wrap:wrap; gap:6px; align-items:flex-end;">
                            <input type="hidden" name="product_id" value="<?= intval($p['id']) ?>">
                            <?php foreach ($sizes as $sz):
                                $q = intval($p['sizes'][$sz]);
                            ?>
                                <div style="text-align:center;">
                                    <div style="font-size:11px; font-weight:700;"><?= $sz ?></div>
                                    <input type="number" min="0" name="edit_qty[<?= $sz ?>]" value="<?= $q ?>" class="size-input <?= $q === 0 ? 'out-border' : '' ?>">
                                    <span class="size-out-tag"><?= $q === 0 ? 'OUT' : '&nbsp;' ?></span>
                                </div>
                            <?php endforeach; ?>
                            <button type="submit" name="update_stock" class="btn btn-upd" style="margin-bottom: 13px;">Update</button>
                        </form>
                    </td>
                    <td>
                        <?php if ($p['total_stock'] <= 0): ?>
                            <span class="badge-out">STOCK OUT</span>
                        <?php else: ?>
                            <span class="badge-in">In Stock (<?= intval($p['total_stock']) ?>)</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <a href="status.php?delete_id=<?= intval($p['id']) ?>" class="btn btn-del" onclick="return confirm('Are you sure you want to delete this product?');">Delete</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5" style="text-align:center; padding: 24px; color:#64748b;">No products added yet.</td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

</body>
</html>
