$(function () {
  let slide = 0;
  const slides = $(".hero-slide");
  function showSlide(n) {
    if (!slides.length) return;
    slide = (n + slides.length) % slides.length;
    slides.removeClass("active").eq(slide).addClass("active");
  }
  $("#nextSlide").on("click", () => showSlide(slide + 1));
  $("#prevSlide").on("click", () => showSlide(slide - 1));
  if (slides.length > 1) setInterval(() => showSlide(slide + 1), 5000);

  function loadCart() {
    $.getJSON("api.php?action=cart", function (data) {
      $("#cartCount").text(data.count);
      $("#cartTotal").text("Total: ৳" + data.total.toLocaleString("en-US"));
      if (!data.items.length) { $("#cartItems").html("<p>Your cart is empty.</p>"); return; }
      let html = "";
      data.items.forEach(item => {
        html += `<div class="cart-item"><span>${escapeHtml(item.name)} × ${item.qty}</span><b>৳${item.subtotal.toLocaleString("en-US")}</b><button class="remove-cart" data-id="${item.id}">Remove</button></div>`;
      });
      $("#cartItems").html(html);
    });
  }
  function escapeHtml(value) {
    return $("<div>").text(value).html();
  }
  $(document).on("click", ".add-cart", function () {
    if (!isLoggedIn) {
      window.location.href = "index.html";
      return;
    }
    $.post("api.php", { action: "add", id: $(this).data("id") }, loadCart, "json");
  });
  $(document).on("click", ".remove-cart", function () {
    $.post("api.php", { action: "remove", id: $(this).data("id") }, loadCart, "json");
  });
  $("#cartOpen").on("click", () => {
    if (!isLoggedIn) {
      window.location.href = "index.html";
      return;
    }
    $("#cartDrawer, #cartOverlay").addClass("open");
    loadCart();
  });
  $("#cartClose, #cartOverlay").on("click", () => $("#cartDrawer, #cartOverlay").removeClass("open"));
  if (isLoggedIn) {
    loadCart();
  }

  $("#searchInput").on("input", function () {
    const q = $(this).val();
    $.getJSON("api.php", { action: "search", q }, function (data) {
      let html = "";
      data.products.forEach(p => {
        const categories = ["Men's", "Women's", "Child's", "New Arrivals"];
        if (q) {
          if (categories.includes(q)) {
            if (p.category !== q) return;
          } else if (!p.name.toLowerCase().includes(q.toLowerCase()) && !p.category.toLowerCase().includes(q.toLowerCase())) {
            return;
          }
        }
        html += `<article class="product-card"><img src="${p.image}" alt=""><div class="product-info"><small>${escapeHtml(p.category)}</small><h3>${escapeHtml(p.name)}</h3><b>৳${p.price.toLocaleString("en-US")}</b><button class="btn add-cart" data-id="${p.id}">Add to cart</button></div></article>`;
      });
      $("#productGrid").html(html || "<p>No products found.</p>");
    });
  });
  $("[data-search]").on("click", function () {
    $("#searchInput").val($(this).data("search")).trigger("input");
  });
});