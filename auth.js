$(function () {
  $("#registerForm").on("submit", function (e) {
    e.preventDefault();
    const name = $("#regName").val().trim();
    const email = $("#regEmail").val().trim();
    const password = $("#regPassword").val();
    if (!name || !email || !password) return showMessage("Please fill in every field.");
    if (password.length < 6) return showMessage("Password must contain at least 6 characters.");

    $.post("register_start.php", {name, email, password}, function (res) {
      showMessage(res.message);
      if (res.success) window.location.href = "verify.html";
    }, "json").fail(() => showMessage("Server error. Please try again."));
  });

  $("#loginForm").on("submit", function (e) {
    e.preventDefault();
    const email = $("#loginEmail").val().trim();
    const password = $("#loginPassword").val();
    if (!email || !password) return showMessage("Please enter email and password.");
    console.log("Logging in with:", email, password);
    $.post("login.php", {email, password}, function (res) {
      showMessage(res.message);
      if (res.success) window.location.href = res.redirect || (res.role === "admin" ? "admin_panel.php" : "user_panel.php");
    }, "json").fail(() => showMessage("Server error. Please try again."));
  });

  function showMessage(text) { $("#authMessage").text(text); }
});
