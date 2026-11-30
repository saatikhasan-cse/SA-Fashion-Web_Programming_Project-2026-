<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$error = '';
$allowed_sizes = ['S', 'M', 'L', 'XL', 'XXL', 'XXXL'];

$cart_map = [];
if (!empty($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $key => $val) {
        if (is_array($val)) {
            $pid = intval($val['id'] ?? $val['product_id'] ?? $key);
            $qty = intval($val['qty'] ?? $val['quantity'] ?? 1);
        } else {
            $pid = intval($key);
            $qty = intval($val);
        }
        if ($pid > 0 && $qty > 0) {
            $cart_map[$pid] = ($cart_map[$pid] ?? 0) + $qty;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    $user_id    = intval($_SESSION['user_id']);
    $cust_name  = trim($_POST['customer_name'] ?? '');
    $cust_email = trim($_POST['customer_email'] ?? '');
    $cust_phone = trim($_POST['customer_phone'] ?? '');
    $address    = trim($_POST['shipping_address'] ?? '');
    $posted_items = $_POST['items'] ?? [];

    if (empty($posted_items) || !is_array($posted_items)) {
        $error = "Your cart is empty.";
    } else {
        $conn->beginTransaction();
        try {
            $verified_items = [];
            $grand_total = 0;

            $stmt_check = $conn->prepare("
                SELECT p.id, p.name, p.buying_price, p.selling_price, ps.quantity AS available_qty
                FROM products p
                INNER JOIN product_sizes ps ON p.id = ps.product_id
                WHERE p.id = ? AND ps.size = ?
                FOR UPDATE
            ");

            foreach ($posted_items as $row) {
                $pid  = intval($row['product_id'] ?? 0);
                $size = $row['size'] ?? '';
                $qty  = max(1, intval($row['quantity'] ?? 1));

                if ($pid <= 0 || !in_array($size, $allowed_sizes, true)) {
                    throw new Exception("Please select a valid size for all items.");
                }

                $stmt_check->execute([$pid, $size]);
                $item = $stmt_check->fetch();

                if (!$item || intval($item['available_qty']) < $qty) {
                    $pname = $item['name'] ?? "Product #$pid";
                    throw new Exception("Not enough stock for {$pname} (Size: {$size}).");
                }

                $line_total = (float)$item['selling_price'] * $qty;
                $grand_total += $line_total;

                $verified_items[] = [
                    'product_id'   => $pid,
                    'name'         => $item['name'],
                    'size'         => $size,
                    'quantity'     => $qty,
                    'buying_price' => (float)$item['buying_price'],
                    'unit_price'   => (float)$item['selling_price']
                ];
            }

            $stmt_ord = $conn->prepare("
                INSERT INTO orders (user_id, customer_name, customer_email, customer_phone, shipping_address, total_amount)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt_ord->execute([
                $user_id,
                $cust_name,
                $cust_email,
                $cust_phone,
                $address,
                $grand_total
            ]);
            $order_id = (int)$conn->lastInsertId();

            $stmt_item = $conn->prepare("
                INSERT INTO order_items (order_id, product_id, product_name, size, quantity, buying_price, unit_price)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");

            $stmt_stk = $conn->prepare("
                UPDATE product_sizes
                SET quantity = quantity - ?
                WHERE product_id = ? AND size = ? AND quantity >= ?
            ");

            foreach ($verified_items as $vi) {
                $stmt_item->execute([
                    $order_id,
                    $vi['product_id'],
                    $vi['name'],
                    $vi['size'],
                    $vi['quantity'],
                    $vi['buying_price'],
                    $vi['unit_price']
                ]);

                $stmt_stk->execute([
                    $vi['quantity'],
                    $vi['product_id'],
                    $vi['size'],
                    $vi['quantity']
                ]);

                if ($stmt_stk->rowCount() !== 1) {
                    throw new Exception("Stock update failed for {$vi['name']} (Size: {$vi['size']}).");
                }
            }

            $conn->commit();
            unset($_SESSION['cart']);
            header("Location: invoice.php?order_id=" . $order_id);
            exit();
        } catch (Exception $e) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            $error = $e->getMessage();
        }
    }
}

$cart_products = [];
if (!empty($cart_map)) {
    $ids = array_keys($cart_map);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $conn->prepare("
        SELECT p.id, p.name, p.selling_price, ps.size, ps.quantity
        FROM products p
        LEFT JOIN product_sizes ps ON p.id = ps.product_id
        WHERE p.id IN ($placeholders)
    ");
    $stmt->execute($ids);

    foreach ($stmt->fetchAll() as $row) {
        $pid = intval($row['id']);
        if (!isset($cart_products[$pid])) {
            $cart_products[$pid] = [
                'id'    => $pid,
                'name'  => $row['name'],
                'price' => (float)$row['selling_price'],
                'qty'   => $cart_map[$pid],
                'sizes' => []
            ];
        }
        if (!empty($row['size'])) {
            $cart_products[$pid]['sizes'][$row['size']] = intval($row['quantity']);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - SA Fashion</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: #f1f5f9;
            margin: 0;
            padding: 30px 15px;
            color: #1e293b;
        }

        .card {
            max-width: 720px;
            margin: 0 auto;
            background: #fff;
            padding: 28px;
            border-radius: 10px;
            box-shadow: 0 3px 12px rgba(0, 0, 0, 0.08);
        }

        h2 {
            margin-top: 0;
            color: #0f172a;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 14px;
            color: #2563eb;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
        }

        .cart-item {
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 14px;
            margin-bottom: 12px;
            background: #f8fafc;
        }

        .cart-item-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
            font-weight: 700;
            font-size: 15px;
        }

        .cart-item-controls {
            display: grid;
            grid-template-columns: 1fr 120px;
            gap: 12px;
        }

        label {
            display: block;
            margin-top: 14px;
            font-weight: 700;
            font-size: 13px;
            color: #334155;
        }

        .cart-item label {
            margin-top: 0;
        }

        input,
        select,
        textarea {
            width: 100%;
            padding: 10px;
            margin-top: 5px;
            border: 1px solid #cbd5e1;
            border-radius: 5px;
            font-size: 14px;
        }

        .btn {
            width: 100%;
            margin-top: 20px;
            padding: 12px;
            background: #2563eb;
            color: #fff;
            border: none;
            border-radius: 6px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
        }

        .btn:hover {
            background: #1d4ed8;
        }

        .error {
            background: #fee2e2;
            color: #991b1b;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 14px;
            font-weight: 600;
        }

        .summary {
            margin-top: 16px;
            padding: 14px;
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            border-radius: 6px;
            font-size: 16px;
            display: flex;
            justify-content: space-between;
        }

        .empty-cart {
            text-align: center;
            padding: 30px 10px;
            color: #64748b;
        }
    </style>
</head>

<body>

    <div class="card">
        <a href="home.php" class="back-link">&larr; Back to Shop</a>
        <h2>Checkout &amp; Order Confirmation</h2>

        <?php if ($error): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if (empty($cart_products)): ?>
            <div class="empty-cart">
                <p>Your cart is currently empty.</p>
                <a href="home.php" class="back-link">Browse Products &rarr;</a>
            </div>
        <?php else: ?>
            <form method="POST">
                <?php
                $index = 0;
                foreach ($cart_products as $p):
                ?>
                    <div class="cart-item" data-price="<?= htmlspecialchars($p['price']) ?>">
                        <div class="cart-item-header">
                            <span><?= htmlspecialchars($p['name']) ?></span>
                            <span>BDT <?= number_format($p['price'], 2) ?></span>
                        </div>
                        <input type="hidden" name="items[<?= $index ?>][product_id]" value="<?= intval($p['id']) ?>">
                        <div class="cart-item-controls">
                            <div>
                                <label>Select Size</label>
                                <select name="items[<?= $index ?>][size]" required>
                                    <option value="">-- Choose Size --</option>
                                    <?php foreach ($allowed_sizes as $sz):
                                        if (isset($p['sizes'][$sz])):
                                            $avail = $p['sizes'][$sz];
                                    ?>
                                            <option value="<?= $sz ?>" <?= $avail <= 0 ? 'disabled' : '' ?>>
                                                <?= $sz ?> <?= $avail <= 0 ? '— Stock Out' : "(Available: {$avail})" ?>
                                            </option>
                                    <?php
                                        endif;
                                    endforeach;
                                    ?>
                                </select>
                            </div>
                            <div>
                                <label>Quantity</label>
                                <input type="number" name="items[<?= $index ?>][quantity]" class="item-qty" value="<?= intval($p['qty']) ?>" min="1" required oninput="updateTotal()">
                            </div>
                        </div>
                    </div>
                <?php
                    $index++;
                endforeach;
                ?>

                <div class="summary">
                    <span>Grand Total:</span>
                    <strong id="grandTotal">BDT 0.00</strong>
                </div>

                <label>Full Name</label>
                <input type="text" name="customer_name" value="<?= htmlspecialchars($_SESSION['user_name'] ?? '') ?>" required>

                <label>Email Address</label>
                <input type="email" name="customer_email" value="<?= htmlspecialchars($_SESSION['user_email'] ?? '') ?>" required>

                <label>Phone Number</label>
                <input type="text" name="customer_phone" required placeholder="e.g. 01XXXXXXXXX">

                <label>Shipping Address</label>
                <textarea name="shipping_address" rows="3" required placeholder="House, Road, Area, City"></textarea>

                <button type="submit" name="place_order" class="btn">Confirm Order &amp; Generate Invoice</button>
            </form>
        <?php endif; ?>
    </div>

    <script>
        function updateTotal() {
            let total = 0;
            document.querySelectorAll('.cart-item').forEach(item => {
                const price = parseFloat(item.dataset.price || '0');
                const qty = Math.max(1, parseInt(item.querySelector('.item-qty').value || '1', 10));
                total += price * qty;
            });
            const el = document.getElementById('grandTotal');
            if (el) {
                el.textContent = 'BDT ' + total.toLocaleString('en-US', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                });
            }
        }
        updateTotal();
    </script>
</body>

</html>