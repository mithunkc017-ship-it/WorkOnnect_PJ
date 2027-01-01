<?php // Applies the Settings page's display choices on every page (stored in this browser) ?>
<style>
body.bigtext main { zoom:1.12; }
body.compact .pd-card, body.compact .card { padding:12px !important; }
body.compact main td, body.compact main th { padding-top:7px !important; padding-bottom:7px !important; }
body.calm *, body.calm *::before, body.calm *::after { animation-duration:.01ms !important; animation-iteration-count:1 !important;
  animation-delay:0s !important; transition-duration:.01ms !important; }
</style>
<script>
(function () {
  var map = { cp: "compact", bt: "bigtext", rm: "calm" };
  function apply() {
    Object.keys(map).forEach(function (k) {
      try { document.body.classList.toggle(map[k], !!localStorage.getItem(k)); } catch (e) {}
    });
  }
  apply();
  addEventListener("storage", apply);
})();
</script>