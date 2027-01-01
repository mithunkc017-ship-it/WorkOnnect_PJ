<?php // Sidebar header: logo, "Workonnect", user role and notification bell
if (me()) { ?>
<style>
.wk-head { display:flex; align-items:center; gap:10px; width:100%; box-sizing:border-box; padding:4px 4px 14px; margin-bottom:10px;
  border-bottom:1px solid rgba(128,128,128,.25); }
html body .wk-head a.logo { display:flex; align-items:center; gap:10px; margin:0; padding:0; background:none; text-decoration:none; }
html body .wk-head .wk-ic { flex:none; width:44px; height:44px; border-radius:12px; background:#1d4ed8;
  display:flex; align-items:center; justify-content:center; }
html body .wk-head .wk-ic .material-icons { color:#fff !important; font-size:26px; margin:0; }
html body .wk-head .wk-name { font:700 1.1rem/1.2 Inter,sans-serif; text-align:left; color:inherit; }
html body .wk-head .wk-name small { display:block; font-size:.82rem; font-weight:600; opacity:.7; }
.wk-head #bell { margin-left:auto; }
.wk-head #bell .nl { display:none !important; }
.wk-head #np:not([hidden]) { position:fixed !important; top:76px !important; left:12px !important; right:auto !important;
  width:300px; max-width:calc(100vw - 24px); max-height:70vh; overflow-y:auto; z-index:900; }
</style>
<script>
(function () {
  var nav = document.querySelector("body>nav");
  if (!nav) return;
  var done = false;
  function build() {
    var box = nav.getBoundingClientRect();
    // only when the menu is a side bar (narrow and tall), not a top bar
    if (done || !(box.width > 150 && box.width < 450 && box.height > 400)) return;
    var logo = nav.querySelector("a.logo");
    if (!logo) return;
    done = true;
    var head = document.createElement("div");
    head.className = "wk-head";
    logo.parentNode.insertBefore(head, logo);
    logo.innerHTML = '<span class="wk-ic"><span class="material-icons">handyman</span></span>' +
      '<span class="wk-name">Workonnect<small></small></span>';
    logo.querySelector("small").textContent = <?= json_encode(ucfirst(me()["role"])) ?>;
    head.appendChild(logo);
    var bell = document.getElementById("bell");
    if (bell) head.appendChild(bell);
  }
  build();
  addEventListener("load", build);
  addEventListener("resize", build);
})();
</script>
<?php } ?>