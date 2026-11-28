$(function () {
  const boxes = $(".otp-boxes input");
  boxes.on("input", function () {
    this.value = this.value.replace(/\D/g, "").slice(0, 1);
    if (this.value) boxes.eq(boxes.index(this) + 1).trigger("focus");
  });
  boxes.on("keydown", function (e) {
    if (e.key === "Backspace" && !this.value) boxes.eq(boxes.index(this) - 1).trigger("focus");
  });
  $("#verifyForm").on("submit", function (e) {
    e.preventDefault();
    const otp = boxes.map(function () { return this.value; }).get().join("");
    if (otp.length !== 6) return $("#verifyMessage").text("Enter all 6 digits.");
    $.post("verify_otp.php", { otp }, function (res) {
      $("#verifyMessage").text(res.message);
      if (res.success) window.location.href = res.redirect;
    }, "json").fail(() => $("#verifyMessage").text("Server error. Try again."));
  });
});
