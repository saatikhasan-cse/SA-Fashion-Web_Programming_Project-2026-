<?php
require "config.php";
// condition to check if the user is logged in, if not redirect to login page

// if (empty($_SESSION["user_id"])) {
//   header("Location: index.html");
//   exit;
// }
require "products_data.php";
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>SA Fashion | Home</title>
  <link rel="stylesheet" href="style.css">
</head>
<script>
    const isLoggedIn = <?php echo isset($_SESSION['user_id']) ? 'true' : 'false'; ?>;
</script>

<body>
  <header class="navbar"><a class="brand" href="home.php">SA <span>FASHION</span></a>
    <nav>
      <a href="home.php">Home</a><a href="#categories">Categories</a><a href="new_in.php">New Arrivals</a>
      <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
        <a href="admin_panel.php">Admin Panel</a>
      <?php elseif (isset($_SESSION['user_id'])): ?>
        <a href="user_panel.php">User Panel</a>
        <a href="checkout.php">Checkout</a>
      <?php endif; ?>
    </nav>
    <div class="nav-right">
      <!-- Easily anyone can see my website without logging in... -->
      <?php
      if (isset($_SESSION['user_name'])) { ?>
        <span>Hello, <?= htmlspecialchars($_SESSION["user_name"]) ?></span>
      <?php } ?>

      <!-- <button id="cartOpen" class="cart-button">Cart (<b id="cartCount">0</b>)</button> -->

      <?php if (isset($_SESSION['user_id'])) { ?>
        <button id="cartOpen" class="cart-button">Cart (<span id="cartCount">0</span>)</button>
      <?php } else { ?>
        <a href="index.html" class="cart-button">Cart (0)</a>
      <?php } ?>

      <?php
      if (isset($_SESSION['user_name'])) { ?>
        <a href="logout.php">Logout</a>
    </div>
  <?php } ?>
  </header>
  <section class="hero atik-hero">

    <div class="hero-slide hero-photo-one active">
      <div class="hero-copy">
        <p>SA FASHION</p>
        <h1>Everyday style.<br>Easy prices.</h1><a class="btn" href="#products">Shop now</a>
      </div>
    </div>

    <div class="hero-slide hero-photo-two">
      <div class="hero-copy">
        <p>SA FASHION</p>
        <h1>Style that<br>speaks for you.</h1><a class="btn" href="new_in.php">Explore collection</a>
      </div>
    </div>

    <div class="hero-slide hero-photo-three">
      <div class="hero-copy">
        <p>SA FASHION</p>
        <h1>Discover<br>New Style.</h1>
        <a class="btn" href="new_in.php">Explore collection</a>
      </div>
    </div>

    <div class="slide-controls"><button id="prevSlide" aria-label="Previous slide">‹</button><button id="nextSlide" aria-label="Next slide">›</button></div>
  </section>
  <section id="categories" class="section">
    <div class="section-heading">
      <div>
        <p class="eyebrow">FIND YOUR STYLE</p>
        <h2>Shop by category</h2>
      </div>
    </div>
    <div class="category-grid"><a href="#products" data-search="Women's">Women's</a><a href="#products" data-search="Men's">Men's</a><a href="#products" data-search="Child's">Child's</a><a href="new_in.php">New Arrivals</a></div>
  </section>
  <section id="products" class="section">
    <div class="section-heading">
      <div>
        <p class="eyebrow">MADE FOR EVERY DAY</p>
        <h2>Featured products</h2>
      </div><input id="searchInput" class="search" placeholder="Search products...">
    </div>
    <div id="productGrid" class="product-grid"><?php foreach ($products as $p): ?><article class="product-card"><img src="<?= htmlspecialchars($p["image"]) ?>" alt="<?= htmlspecialchars($p["name"]) ?>">
          <div class="product-info"><small><?= htmlspecialchars($p["category"]) ?></small>
            <h3><?= htmlspecialchars($p["name"]) ?></h3><b>৳<?= number_format($p["price"]) ?></b><button class="btn add-cart" data-id="<?= $p["id"] ?>">Add to cart</button>
          </div>
        </article><?php endforeach; ?></div>
  </section>
  <aside id="cartDrawer" class="cart-drawer">
    <div class="cart-head">
      <h2>Your cart</h2><button id="cartClose">×</button>
    </div>
    <div id="cartItems"></div>
    <h3 id="cartTotal">Total: ৳0</h3>
  </aside>
  <div id="cartOverlay"></div>
  <footer>© <?= date("Y") ?> SA Fashion · Premium yet affordable</footer>
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script src="shop.js"></script>
</body>

</html>