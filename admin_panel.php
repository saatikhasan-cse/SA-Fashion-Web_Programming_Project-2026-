<?php
session_start();
require_once 'config.php';

// Admin access control
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: login.php");
    exit();
}

$flash_msg = '';

// Handle Order Status Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_order_status'])) {
    $order_id = intval($_POST['order_id']);
    $new_status = $_POST['order_status'] ?? 'Pending';
    $allowed_statuses = ['Pending', 'Confirmed', 'Delivered', 'Cancelled'];

    if (in_array($new_status, $allowed_statuses, true)) {
        $stmt = $conn->prepare("UPDATE orders SET order_status = ? WHERE id = ?");
        $stmt->execute([$new_status, $order_id]);
        header("Location: admin_panel.php?updated=1");
        exit();
    }
}

if (isset($_GET['updated'])) {
    $flash_msg = "Order status updated successfully.";
}

// Dashboard Summary Metrics
$total_products = (int)$conn->query("SELECT COUNT(*) AS c FROM products")->fetchColumn();
$total_orders = (int)$conn->query("SELECT COUNT(*) AS c FROM orders")->fetchColumn();
$total_revenue = (float)$conn->query("SELECT COALESCE(SUM(total_amount), 0) AS s FROM orders WHERE order_status != 'Cancelled'")->fetchColumn();
$stock_out_count = $conn->query("
    SELECT COUNT(*) AS c FROM (
        SELECT p.id, COALESCE(SUM(ps.quantity), 0) AS total_qty
        FROM products p
        LEFT JOIN product_sizes ps ON p.id = ps.product_id
        GROUP BY p.id
        HAVING total_qty = 0
    ) AS out_of_stock_products
")->fetchColumn();
$stock_out_count = (int)$stock_out_count;

// Fetch all orders
$orders = $conn->query("SELECT * FROM orders ORDER BY id DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - SA Fashion</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Segoe UI', Arial, sans-serif; margin: 0; background: #f1f5f9; color: #1e293b; }
        .navbar { background: #0f172a; color: #fff; padding: 15px 28px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; }
        .navbar .brand { font-size: 18px; font-weight: 700; letter-spacing: 0.5px; }
        .navbar a { color: #cbd5e1; text-decoration: none; margin-left: 18px; font-weight: 600; font-size: 14px; }
        .navbar a:hover, .navbar a.active { color: #38bdf8; }
        .container { max-width: 1220px; margin: 28px auto; padding: 0 20px; }
        .alert { background: #dcfce7; color: #166534; padding: 12px 16px; border-radius: 6px; margin-bottom: 20px; font-weight: 600; }
        .cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 18px; margin-bottom: 26px; }
        .card { background: #fff; padding: 22px; border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); }
        .card h3 { margin: 0 0 8px; font-size: 13px; text-transform: uppercase; color: #64748b; letter-spacing: 0.4px; }
        .card p { margin: 0; font-size: 28px; font-weight: 700; color: #0f172a; }
        .card.danger p { color: #dc2626; }
        .card.success p { color: #16a34a; }
        .box { background: #fff; padding: 24px; border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); overflow-x: auto; }
        .box h2 { margin-top: 0; font-size: 20px; color: #0f172a; }
        table { width: 100%; border-collapse: collapse; margin-top: 14px; min-width: 750px; }
        th, td { padding: 12px 14px; border-bottom: 1px solid #e2e8f0; text-align: left; font-size: 14px; vertical-align: middle; }
        th { background: #f8fafc; font-weight: 700; color: #475569; }
        .btn { padding: 7px 14px; border: none; border-radius: 5px; cursor: pointer; text-decoration: none; font-size: 13px; font-weight: 600; display: inline-block; }
        .btn-print { background: #2563eb; color: #fff; }
        .btn-print:hover { background: #1d4ed8; }
        .btn-save { background: #16a34a; color: #fff; }
        .btn-save:hover { background: #15803d; }
        select { padding: 6px 8px; border-radius: 5px; border: 1px solid #cbd5e1; font-size: 13px; }
        .status-form { display: flex; gap: 6px; align-items: center; }
        .subtext { color: #64748b; font-size: 12px; }
    </style>
</head>
<body>

<div class="navbar">
    <div class="brand">SA FASHION &mdash; Admin Panel</div>
    <div>
        <a href="admin_panel.php" class="active">Dashboard</a>
        <a href="status.php">Product Status &amp; Stock</a>
        <a href="product_report.php">Product Report</a>
        <a href="home.php">Shop View</a>
        <a href="logout.php" style="color:#f87171;">Logout</a>
    </div>
</div>

<div class="container">
    <?php if ($flash_msg): ?>
        <div class="alert"><?= htmlspecialchars($flash_msg) ?></div>
    <?php endif; ?>

    <div class="cards">
        <div class="card">
            <h3>Total Products</h3>
            <p><?= intval($total_products) ?></p>
        </div>
        <div class="card">
            <h3>Total Orders</h3>
            <p><?= intval($total_orders) ?></p>
        </div>
        <div class="card success">
            <h3>Total Revenue</h3>
            <p>BDT <?= number_format((float)$total_revenue, 2) ?></p>
        </div>
        <div class="card danger">
            <h3>Stock Out Products</h3>
            <p><?= intval($stock_out_count) ?></p>
        </div>
    </div>

    <div class="box">
        <h2>All Customer Orders &amp; Invoices</h2>
        <table>
            <thead>
                <tr>
                    <th>Invoice #</th>
                    <th>Customer</th>
                    <th>Phone</th>
                    <th>Total Amount</th>
                    <th>Order Date</th>
                    <th>Order Status</th>
                    <th>Invoice</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!empty($orders)): ?>
                <?php foreach ($orders as $row): ?>
                <tr>
                    <td><strong>#INV-<?= str_pad($row['id'], 4, '0', STR_PAD_LEFT) ?></strong></td>
                    <td>
                        <?= htmlspecialchars($row['customer_name']) ?><br>
                        <span class="subtext"><?= htmlspecialchars($row['customer_email']) ?></span>
                    </td>
                    <td><?= htmlspecialchars($row['customer_phone']) ?></td>
                    <td><strong>BDT <?= number_format((float)$row['total_amount'], 2) ?></strong></td>
                    <td><?= date('d M Y, h:i A', strtotime($row['created_at'])) ?></td>
                    <td>
                        <form method="POST" class="status-form">
                            <input type="hidden" name="order_id" value="<?= intval($row['id']) ?>">
                            <select name="order_status">
                                <?php foreach (['Pending', 'Confirmed', 'Delivered', 'Cancelled'] as $st): ?>
                                    <option value="<?= $st ?>" <?= $row['order_status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" name="update_order_status" class="btn btn-save">Save</button>
                        </form>
                    </td>
                    <td>
                        <a href="invoice.php?order_id=<?= intval($row['id']) ?>" target="_blank" class="btn btn-print">Print Invoice</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="7" style="text-align:center; padding: 24px; color:#64748b;">No orders found yet.</td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

</body>
</html>
