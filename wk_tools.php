<?php // "More Tools" popup for admins
if (me() && me()["role"] == "admin") {
    $tools = [
        ["dashboard.php", "tune", "Manage"],
        ["analytics.php", "analytics", "Analytics"],
        ["qr_payments.php", "payments", "Payments"],
        ["settlements.php", "account_balance", "Settlements"],
        ["disputes.php", "balance", "Disputes"],
        ["verifications.php", "fact_check", "Verifications"],
        ["complaints.php", "report", "Complaints"],
        ["admin_ai_feedback.php", "rate_review", "AI Feedback"],
        ["announcements.php", "campaign", "Announcements"],
        ["categories.php", "category", "Categories"],
        ["coupons.php", "local_offer", "Coupons"],
        ["log.php", "history", "Activity"],
        ["workers.php", "groups", "Find Workers"],
        ["account_settings.php", "settings", "Settings"],
    ];
?>
<style>
#wkTools { position:fixed; inset:0; z-index:3000; display:flex; align-items:center; justify-content:center; padding:16px; background:rgba(15,23,42,.6); }
#wkTools[hidden] { display:none; }
#wkTools .box { width:560px; max-width:100%; max-height:85vh; overflow-y:auto; box-sizing:border-box; padding:20px; border-radius:18px;
  background:#fff; color:#1e293b; box-shadow:0 24px 60px rgba(0,0,0,.35); animation:wkPop .25s ease both; }
#wkTools .top { display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; font-size:1.2rem; font-weight:700; }
#wkTools button { width:38px; height:38px; margin:0; padding:0; display:grid; place-items:center; border:0; border-radius:10px; background:#2563eb; color:#fff; box-shadow:none; cursor:pointer; }
#wkTools .grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(150px,1fr)); gap:10px; margin:0; }
html body #wkTools .grid a { display:flex; flex-direction:column; align-items:center; gap:8px; padding:16px 8px; border:1px solid #e5e9f2; border-radius:14px;
  background:#fff; color:#1e293b; font-weight:600; text-decoration:none; text-align:center; transition:transform .2s, border-color .2s; }
html body #wkTools .grid a:hover { transform:translateY(-3px); border-color:#2563eb; }
html body #wkTools .grid a .material-icons { color:#2563eb; font-size:28px; margin:0; }
body.dark #wkTools .box, html body.dark #wkTools .grid a { background:#1f2233; color:#e2e8f0; border-color:#2e3350; }
@keyframes wkPop { from{opacity:0; transform:scale(.95)} to{opacity:1; transform:none} }
</style>
<div id="wkTools" role="dialog" aria-modal="true" aria-label="Admin tools" hidden>
  <div class="box">
    <div class="top">Admin tools <button type="button" id="wkClose" aria-label="Close"><span class="material-icons">close</span></button></div>
    <div class="grid">
      <?php foreach ($tools as $t) {
          if (!is_file(__DIR__ . "/" . $t[0])) {
              continue; // list only pages that exist
          } ?>
      <a href="<?= $t[0] ?>"><span class="material-icons"><?= $t[1] ?></span><?= $t[2] ?></a>
      <?php } ?>
    </div>
  </div>
</div>
<script>
(function () {
  var box = document.getElementById("wkTools");
  document.body.appendChild(box);
  // capture the click first, so the old link and handler do not run
  document.addEventListener("click", function (e) {
    if (e.target.closest("#admBtn, #dpTools")) {
      e.preventDefault();
      e.stopPropagation();
      box.hidden = false;
      document.getElementById("wkClose").focus();
    } else if (e.target === box || e.target.closest("#wkClose")) {
      box.hidden = true;
    }
  }, true);
  document.addEventListener("keydown", function (e) { if (e.key === "Escape") box.hidden = true; });
})();
</script>
<?php } ?>