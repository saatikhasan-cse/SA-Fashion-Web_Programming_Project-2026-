<?php
session_start();
require_once 'config.php';

// Authentication check
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$order_id = intval($_GET['order_id'] ?? 0);
$user_id  = intval($_SESSION['user_id']);
$role     = $_SESSION['role'] ?? 'user';

$stmt = $conn->prepare("SELECT * FROM orders WHERE id = ?");
$stmt->execute([$order_id]);
$order = $stmt->fetch();

if (!$order) {
    die("Invoice not found.");
}

// Security check: Admin can print any invoice; Users can only print their own
if ($role !== 'admin' && intval($order['user_id']) !== $user_id) {
    die("Access denied. You do not have permission to view this invoice.");
}

$stmt_items = $conn->prepare("SELECT * FROM order_items WHERE order_id = ?");
$stmt_items->execute([$order_id]);
$items = $stmt_items->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice #INV-<?= str_pad($order['id'], 4, '0', STR_PAD_LEFT) ?> - SA Fashion</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #f1f5f9; margin: 0; padding: 30px 15px; color: #1e293b; }
        .invoice-box { max-width: 820px; margin: 0 auto; background: #fff; padding: 38px; border-radius: 10px; box-shadow: 0 4px 16px rgba(0,0,0,0.08); }
        .header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #0f172a; padding-bottom: 18px; margin-bottom: 24px; gap: 20px; }
        .brand h1 { margin: 0; font-size: 28px; letter-spacing: 1.5px; color: #0f172a; }
        .brand p { margin: 4px 0 0; font-size: 13px; color: #475569; }
        .meta { text-align: right; font-size: 14px; line-height: 1.6; }
        .info-grid { display: flex; justify-content: space-between; margin-bottom: 26px; font-size: 14px; line-height: 1.6; gap: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { padding: 12px; border: 1px solid #cbd5e1; text-align: left; font-size: 14px; }
        th { background: #f8fafc; font-weight: 700; color: #334155; }
        .text-right { text-align: right; }
        .total-row td { font-weight: 700; font-size: 16px; background: #f8fafc; }
        .footer-note { text-align: center; margin-top: 32px; font-size: 12px; color: #64748b; border-top: 1px dashed #cbd5e1; padding-top: 14px; }
        .actions { text-align: center; margin-top: 26px; }
        .btn { padding: 10px 22px; border: none; border-radius: 6px; cursor: pointer; font-weight: 700; text-decoration: none; font-size: 14px; margin: 0 6px; display: inline-block; }
        .btn-print { background: #2563eb; color: #fff; }
        .btn-print:hover { background: #1d4ed8; }
        .btn-back  { background: #475569; color: #fff; }
        .btn-back:hover { background: #334155; }
        @media print {
            body { background: #fff; padding: 0; }
            .invoice-box { box-shadow: none; border: none; padding: 12px; max-width: 100%; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>

<div class="invoice-box">
    <div class="header">
        <div  class="brand">
            <img src="assets/logo.png" alt="Logo" style="height: 80px;">
            <h1 style="margin: 0;"><span style="color: #000000;">SA</span> <span style="color: #9b6b4b;">FASHION</span></h1>
            <p>Dhaka, Bangladesh | saatikhasan502@gmail.com</p>
        </div>
        <div class="meta">
            <strong>INVOICE #INV-<?= str_pad($order['id'], 4, '0', STR_PAD_LEFT) ?></strong><br>
            Date: <?= date('d M Y, h:i A', strtotime($order['created_at'])) ?><br>
            Status: <strong><?= htmlspecialchars($order['order_status']) ?></strong>
        </div>
    </div>

    <div class="info-grid">
        <div>
            <strong>Bill To:</strong><br>
            Name: <?= htmlspecialchars($order['customer_name']) ?><br>
            Email: <?= htmlspecialchars($order['customer_email']) ?><br>
            Phone: <?= htmlspecialchars($order['customer_phone']) ?><br>
            Address: <?= nl2br(htmlspecialchars($order['shipping_address'])) ?>
        </div>
        <div style="text-align:right;">
            <strong>Printed From:</strong><br>
            <?= $role === 'admin' ? 'Admin Panel' : 'User Panel' ?>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Product Name</th>
                <th>Size</th>
                <th class="text-right">Qty</th>
                <th class="text-right">Unit Price (BDT)</th>
                <th class="text-right">Subtotal (BDT)</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $sl = 1;
            foreach ($items as $it):
                $subtotal = (float)$it['unit_price'] * intval($it['quantity']);
            ?>
            <tr>
                <td><?= $sl++ ?></td>
                <td><?= htmlspecialchars($it['product_name']) ?></td>
                <td><strong><?= htmlspecialchars($it['size']) ?></strong></td>
                <td class="text-right"><?= intval($it['quantity']) ?></td>
                <td class="text-right"><?= number_format((float)$it['unit_price'], 2) ?></td>
                <td class="text-right"><?= number_format($subtotal, 2) ?></td>
            </tr>
            <?php endforeach; ?>
            <tr class="total-row">
                <td colspan="5" class="text-right">Grand Total</td>
                <td class="text-right">BDT <?= number_format((float)$order['total_amount'], 2) ?></td>
            </tr>
        </tbody>
    </table>

    <div class="footer-note">
        Thank you for shopping with SA Fashion! This is a computer-generated invoice.
    </div>

    <div class="actions no-print">
        <button onclick="window.print()" class="btn btn-print">Print Invoice</button>
        <a href="<?= $role === 'admin' ? 'admin_panel.php' : 'user_panel.php' ?>" class="btn btn-back">Back to Panel</a>
    </div>
</div>

</body>
</html>
