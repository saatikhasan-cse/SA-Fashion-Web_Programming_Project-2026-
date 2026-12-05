<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: /sa_fashion/login.php");
    exit();
}

$sql = "
    SELECT 
        p.id,
        p.name,
        p.category,
        p.buying_price,
        p.selling_price,
        COALESCE(ps.remaining_qty, 0) AS remaining_qty,
        COALESCE(oi.sold_qty, 0) AS sold_qty,
        COALESCE(oi.total_sales, 0) AS total_sales,
        COALESCE(oi.total_cost, 0) AS total_cost
    FROM products p
    LEFT JOIN (
        SELECT product_id, SUM(quantity) AS remaining_qty
        FROM product_sizes
        GROUP BY product_id
    ) ps ON p.id = ps.product_id
    LEFT JOIN (
        SELECT oi.product_id,
               SUM(oi.quantity) AS sold_qty,
               SUM(oi.quantity * oi.unit_price) AS total_sales,
               SUM(oi.quantity * oi.buying_price) AS total_cost
        FROM order_items oi
        INNER JOIN orders o ON oi.order_id = o.id
        WHERE o.order_status != 'Cancelled'
        GROUP BY oi.product_id
    ) oi ON p.id = oi.product_id
    ORDER BY p.id DESC
";

$result = $conn->query($sql);

$rows = [];
$grand_buying  = 0.0;
$grand_selling = 0.0;
$grand_stock   = 0;
$grand_sold    = 0;
$grand_cost    = 0.0;
$grand_sales   = 0.0;
$grand_profit  = 0.0;
$grand_loss    = 0.0;

if ($result) {
    foreach ($result->fetchAll() as $r) {
        $diff = (float)$r['total_sales'] - (float)$r['total_cost'];
        $r['profit'] = $diff > 0 ? $diff : 0.0;
        $r['loss']   = $diff < 0 ? abs($diff) : 0.0;

        $total_qty = intval($r['remaining_qty']) + intval($r['sold_qty']);

        $grand_buying  += (float)$r['buying_price'] * $total_qty;
        $grand_selling += (float)$r['selling_price'] * $total_qty;
        $grand_stock   += intval($r['remaining_qty']);
        $grand_sold    += intval($r['sold_qty']);
        $grand_cost    += (float)$r['total_cost'];
        $grand_sales   += (float)$r['total_sales'];
        $grand_profit  += $r['profit'];
        $grand_loss    += $r['loss'];

        $rows[] = $r;
    }
}

$net_result = $grand_profit - $grand_loss;
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Report - SA Fashion</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            margin: 0;
            background: #f1f5f9;
            color: #1e293b;
        }

        .navbar {
            background: #0f172a;
            color: #fff;
            padding: 15px 28px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }

        .navbar .brand {
            font-size: 18px;
            font-weight: 700;
        }

        .navbar a {
            color: #cbd5e1;
            text-decoration: none;
            margin-left: 18px;
            font-weight: 600;
            font-size: 14px;
        }

        .navbar a:hover,
        .navbar a.active {
            color: #38bdf8;
        }

        .container {
            max-width: 1240px;
            margin: 28px auto;
            padding: 0 20px;
        }

        .cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }

        .card {
            background: #fff;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
        }

        .card h4 {
            margin: 0 0 8px;
            font-size: 12px;
            text-transform: uppercase;
            color: #64748b;
            letter-spacing: 0.4px;
        }

        .card p {
            margin: 0;
            font-size: 24px;
            font-weight: 700;
        }

        .profit {
            color: #16a34a;
        }

        .loss {
            color: #dc2626;
        }

        .box {
            background: #fff;
            padding: 24px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
            overflow-x: auto;
        }

        .header-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 14px;
        }

        .header-row h2 {
            margin: 0;
            font-size: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 860px;
        }

        th,
        td {
            padding: 12px;
            border-bottom: 1px solid #e2e8f0;
            text-align: left;
            font-size: 14px;
        }

        th {
            background: #f8fafc;
            color: #475569;
            font-weight: 700;
        }

        tfoot tr {
            background: #0f172a;
            color: #ffffff;
            font-weight: 700;
        }

        tfoot td {
            border-top: 3px solid #2563eb;
            border-bottom: none;
            padding: 14px 12px;
        }

        tfoot .profit {
            color: #4ade80;
        }

        tfoot .loss {
            color: #f87171;
        }

        .total-summary-box {
            margin-top: 24px;
            background: #0f172a;
            color: #ffffff;
            padding: 24px;
            border-radius: 10px;
            border-left: 6px solid #38bdf8;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.15);
        }

        .total-summary-box h3 {
            margin: 0 0 16px;
            font-size: 18px;
            color: #38bdf8;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 14px;
        }

        .summary-item {
            background: #1e293b;
            padding: 14px 16px;
            border-radius: 8px;
            border: 1px solid #334155;
        }

        .summary-item span {
            display: block;
            font-size: 12px;
            color: #94a3b8;
            text-transform: uppercase;
            margin-bottom: 6px;
        }

        .summary-item strong {
            font-size: 18px;
            color: #f8fafc;
        }

        .summary-item strong.profit {
            color: #4ade80;
        }

        .summary-item strong.loss {
            color: #f87171;
        }

        .btn-print {
            background: #2563eb;
            color: #fff;
            border: none;
            padding: 9px 18px;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
            font-size: 13px;
        }

        .btn-print:hover {
            background: #1d4ed8;
        }

        @media print {

            .navbar,
            .no-print {
                display: none !important;
            }

            body {
                background: #fff;
            }

            .box,
            .card,
            .total-summary-box {
                box-shadow: none;
                border: 1px solid #cbd5e1;
            }

            tfoot tr,
            .total-summary-box,
            .summary-item {
                background: #f1f5f9 !important;
                color: #0f172a !important;
            }

            .summary-item strong,
            tfoot td {
                color: #0f172a !important;
            }
        }
    </style>
</head>

<body>

    <div class="navbar">
        <div class="brand">SA FASHION &mdash; Product Report</div>
        <div>
            <a href="admin_panel.php">Dashboard</a>
            <a href="status.php">Product Status &amp; Stock</a>
            <a href="product_report.php" class="active">Product Report</a>
            <a href="home.php">Shop View</a>
            <a href="logout.php" style="color:#f87171;">Logout</a>
        </div>
    </div>

    <div class="container">
        <div class="cards">
            <div class="card">
                <h4>Remaining Stock Qty</h4>
                <p><?= intval($grand_stock) ?> pcs</p>
            </div>
            <div class="card">
                <h4>Total Sold Qty</h4>
                <p><?= intval($grand_sold) ?> pcs</p>
            </div>
            <div class="card">
                <h4>Total Profit</h4>
                <p class="profit">BDT <?= number_format($grand_profit, 2) ?></p>
            </div>
            <div class="card">
                <h4>Total Loss</h4>
                <p class="loss">BDT <?= number_format($grand_loss, 2) ?></p>
            </div>
            <div class="card">
                <h4>Net Profit / Loss</h4>
                <p class="<?= $net_result >= 0 ? 'profit' : 'loss' ?>">
                    <?= $net_result >= 0 ? '+' : '-' ?>BDT <?= number_format(abs($net_result), 2) ?>
                </p>
            </div>
        </div>

        <div class="box">
            <div class="header-row">
                <h2>Product Quantity, Profit &amp; Loss Report</h2>
                <button onclick="window.print()" class="btn-print no-print">Print Report</button>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Buying Price</th>
                        <th>Selling Price</th>
                        <th>Remaining Qty</th>
                        <th>Sold Qty</th>
                        <th>Total Cost</th>
                        <th>Total Sales</th>
                        <th>Profit</th>
                        <th>Loss</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($rows)): ?>
                        <?php foreach ($rows as $r): ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($r['name']) ?></strong><br>
                                    <small style="color:#64748b;"><?= htmlspecialchars($r['category']) ?></small>
                                </td>
                                <td>BDT <?= number_format((float)$r['buying_price'], 2) ?></td>
                                <td>BDT <?= number_format((float)$r['selling_price'], 2) ?></td>
                                <td>
                                    <?php if (intval($r['remaining_qty']) <= 0): ?>
                                        <span class="loss"><strong>0 (Stock Out)</strong></span>
                                    <?php else: ?>
                                        <?= intval($r['remaining_qty']) ?>
                                    <?php endif; ?>
                                </td>
                                <td><?= intval($r['sold_qty']) ?></td>
                                <td>BDT <?= number_format((float)$r['total_cost'], 2) ?></td>
                                <td>BDT <?= number_format((float)$r['total_sales'], 2) ?></td>
                                <td class="profit"><strong>BDT <?= number_format((float)$r['profit'], 2) ?></strong></td>
                                <td class="loss"><strong>BDT <?= number_format((float)$r['loss'], 2) ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" style="text-align:center; padding: 24px; color:#64748b;">No products available to generate report.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
                <?php if (!empty($rows)): ?>
                    <tfoot>
                        <tr>
                            <td>GRAND TOTAL</td>
                            <td>BDT <?= number_format($grand_buying, 2) ?></td>
                            <td>BDT <?= number_format($grand_selling, 2) ?></td>
                            <td><?= intval($grand_stock) ?> pcs</td>
                            <td><?= intval($grand_sold) ?> pcs</td>
                            <td>BDT <?= number_format($grand_cost, 2) ?></td>
                            <td>BDT <?= number_format($grand_sales, 2) ?></td>
                            <td class="profit">BDT <?= number_format($grand_profit, 2) ?></td>
                            <td class="loss">BDT <?= number_format($grand_loss, 2) ?></td>
                        </tr>
                    </tfoot>
                <?php endif; ?>
            </table>
        </div>

        <?php if (!empty($rows)): ?>
            <div class="total-summary-box">
                <h3>Grand Total Summary</h3>
                <div class="summary-grid">
                    <div class="summary-item">
                        <span>Total Buying Value</span>
                        <strong>BDT <?= number_format($grand_buying, 2) ?></strong>
                    </div>
                    <div class="summary-item">
                        <span>Total Selling Value</span>
                        <strong>BDT <?= number_format($grand_selling, 2) ?></strong>
                    </div>
                    <div class="summary-item">
                        <span>Total Remaining Qty</span>
                        <strong><?= intval($grand_stock) ?> pcs</strong>
                    </div>
                    <div class="summary-item">
                        <span>Total Sold Qty</span>
                        <strong><?= intval($grand_sold) ?> pcs</strong>
                    </div>
                    <div class="summary-item">
                        <span>Total Cost (Sold)</span>
                        <strong>BDT <?= number_format($grand_cost, 2) ?></strong>
                    </div>
                    <div class="summary-item">
                        <span>Total Sales (Sold)</span>
                        <strong>BDT <?= number_format($grand_sales, 2) ?></strong>
                    </div>
                    <div class="summary-item">
                        <span>Total Profit</span>
                        <strong class="profit">BDT <?= number_format($grand_profit, 2) ?></strong>
                    </div>
                    <div class="summary-item">
                        <span>Total Loss</span>
                        <strong class="loss">BDT <?= number_format($grand_loss, 2) ?></strong>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

</body>

</html>