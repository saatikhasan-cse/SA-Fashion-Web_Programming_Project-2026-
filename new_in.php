<?php
require "config.php";
if (empty($_SESSION["user_id"])) {
    header("Location: index.html");
    exit;
}
require "products_data.php";
$newProducts = array_filter($products, fn($p) => $p["category"] === "New Arrivals");
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>New Arrivals | SA Fashion</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <header class="navbar"><a class="brand" href="home.php">SA <span>FASHION</span></a>
        <nav><a href="home.php">Home</a><a href="new_in.php">New Arrivals</a></nav><a href="logout.php">Logout</a>
    </header>
    <section class="page-banner">
        <p class="eyebrow">JUST LANDED</p>
        <h1>New Arrival Collection</h1>
        <p>Fresh looks for your everyday style.</p>
    </section>
    <section class="section">
        <div id="productGrid" class="product-grid"><?php foreach ($newProducts as $p): ?><article class="product-card"><img src="<?= htmlspecialchars($p["image"]) ?>" alt="<?= htmlspecialchars($p["name"]) ?>">
                    <div class="product-info"><small>New Arrivals</small>
                        <h3><?= htmlspecialchars($p["name"]) ?></h3><b>৳<?= number_format($p["price"]) ?></b><button class="btn add-cart" data-id="<?= $p["id"] ?>">Add to cart</button>
                    </div>
                </article><?php endforeach; ?></div>
        <p><a href="home.php">← Back to home</a></p>
    </section>
    <aside id="cartDrawer" class="cart-drawer">
        <div class="cart-head">
            <h2>Your cart</h2><button id="cartClose">×</button>
        </div>
        <div id="cartItems"></div>
        <h3 id="cartTotal">Total: ৳0</h3>
    </aside>
    <div id="cartOverlay"></div>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="shop.js"></script>
</body>

</html>