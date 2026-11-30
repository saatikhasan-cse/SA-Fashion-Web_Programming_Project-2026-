<?php
session_start();
require_once 'config.php';

// User authentication check
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id   = intval($_SESSION['user_id']);
$user_name = $_SESSION['user_name'] ?? 'Customer';

$stmt = $conn->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC");
$stmt->execute([$user_id]);
$orders = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Panel - SA Fashion</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Segoe UI', Arial, sans-serif; margin: 0; background: #f8fafc; color: #1e293b; }
        .navbar { background: #0f172a; color: #fff; padding: 15px 28px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; }
        .navbar .brand { font-size: 18px; font-weight: 700; }
        .navbar a { color: #cbd5e1; text-decoration: none; margin-left: 18px; font-weight: 600; font-size: 14px; }
        .navbar a:hover, .navbar a.active { color: #38bdf8; }
        .container { max-width: 1100px; margin: 28px auto; padding: 0 20px; }
        .box { background: #fff; padding: 24px; border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); overflow-x: auto; }
        .top-row { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 14px; }
        .top-row h2 { margin: 0; font-size: 20px; }
        table { width: 100%; border-collapse: collapse; min-width: 700px; }
        th, td { padding: 12px 14px; border-bottom: 1px solid #e2e8f0; text-align: left; font-size: 14px; }
        th { background: #f1f5f9; color: #475569; font-weight: 700; }
        .badge { padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: 700; display: inline-block; }
        .Pending   { background: #fef3c7; color: #92400e; }
        .Confirmed { background: #dbeafe; color: #1e40af; }
        .Delivered { background: #dcfce7; color: #166534; }
        .Cancelled { background: #fee2e2; color: #991b1b; }
        .btn { padding: 8px 14px; background: #2563eb; color: #fff; text-decoration: none; border-radius: 5px; font-size: 13px; font-weight: 600; display: inline-block; }
        .btn:hover { background: #1d4ed8; }
        .btn-new { background: #16a34a; }
        .btn-new:hover { background: #15803d; }
    </style>
</head>
<body>

<div class="navbar">
    <div class="brand">SA FASHION &mdash; User Panel (Welcome, <?= htmlspecialchars($user_name) ?>)</div>
    <div>
        <a href="home.php">Shop Home</a>
        <a href="checkout.php">New Checkout</a>
        <a href="user_panel.php" class="active">My Orders</a>
        <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
            <a href="admin_panel.php">Admin Panel</a>
        <?php endif; ?>
        <a href="logout.php" style="color:#f87171;">Logout</a>
    </div>
</div>

<div class="container">
    <div class="box">
        <div class="top-row">
            <h2>My Orders &amp; Printable Invoices</h2>
            <a href="checkout.php" class="btn btn-new">+ Place New Order</a>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Invoice #</th>
                    <th>Order Date</th>
                    <th>Shipping Address</th>
                    <th>Total Amount</th>
                    <th>Status</th>
                    <th>Invoice</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!empty($orders)): ?>
                <?php foreach ($orders as $row): ?>
                <tr>
                    <td><strong>#INV-<?= str_pad($row['id'], 4, '0', STR_PAD_LEFT) ?></strong></td>
                    <td><?= date('d M Y, h:i A', strtotime($row['created_at'])) ?></td>
                    <td><?= htmlspecialchars($row['shipping_address']) ?></td>
                    <td><strong>BDT <?= number_format((float)$row['total_amount'], 2) ?></strong></td>
                    <td><span class="badge <?= htmlspecialchars($row['order_status']) ?>"><?= htmlspecialchars($row['order_status']) ?></span></td>
                    <td>
                        <a href="invoice.php?order_id=<?= intval($row['id']) ?>" target="_blank" class="btn">Print Invoice</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6" style="text-align:center; padding: 24px; color:#64748b;">
                        You have not placed any orders yet.
                    </td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

</body>
</html>
