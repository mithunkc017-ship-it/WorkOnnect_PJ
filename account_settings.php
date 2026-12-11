<?php // Settings page (all roles): edit profile (name; UPI ID for workers) + display / notification preferences.
// Profile changes use the same users table the rest of the site uses; the preferences are stored only in this browser.
require "config.php";
need();
$u = me();
$role = $u["role"];
$err = "";
$msg = $_SESSION["st_msg"] ?? "";
unset($_SESSION["st_msg"]);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // (the CSRF token is checked for every POST in config.php)
    $name = trim(preg_replace("/\s+/", " ", (string) ($_POST["name"] ?? "")));
    $upi = trim((string) ($_POST["upi_id"] ?? ""));
    if (mb_strlen($name) < 2 || mb_strlen($name) > 60) {
        $err = "Name must be 2 to 60 characters.";
    } elseif ($role == "worker" && $upi !== "" && !validUpi($upi)) {
        $err = "That UPI ID does not look right. Example: yourname@upi";
    } else {
        $pdo->prepare("UPDATE users SET name=? WHERE id=?")->execute([$name, $u["id"]]);
        if ($role == "worker") {
            $pdo->prepare("UPDATE users SET upi_id=? WHERE id=?")->execute([$upi, $u["id"]]);
        }
        logit("Updated profile (settings)", $u["id"]);
        $_SESSION["st_msg"] = "Profile saved.";
        header("Location: account_settings.php");
        exit();
    }
}

head("Settings");
echo d_top("account_settings.php");
$shownName = $err ? (string) ($_POST["name"] ?? $u["name"]) : (string) $u["name"];
$shownUpi = $err ? (string) ($_POST["upi_id"] ?? "") : (string) ($u["upi_id"] ?? "");
?>
<style>
.st-page { --blue:#2563eb; --ink:#1e293b; --mut:#64748b; --line:#e5e9f2; --card:#fff; --soft:#f1f5f9; max-width:900px; margin:0 auto; color:var(--ink); }
body.dark .st-page { --ink:#e2e8f0; --mut:#94a3b8; --line:#2e3350; --card:#1f2233; --soft:#2a2e47; }
.st-page h1.st-h { margin:6px 0 4px; font-size:1.8rem; color:var(--ink); -webkit-text-fill-color:currentColor; background:none; }
.st-page p.st-sub { margin:0 0 18px; color:var(--mut); }
.st-tabs { display:flex; gap:6px; padding:6px; margin-bottom:16px; overflow-x:auto; background:var(--card); border:1px solid var(--line); border-radius:14px; }
.st-page .st-tab { flex:1; display:flex; align-items:center; justify-content:center; gap:8px; width:auto; margin:0; padding:11px 14px; white-space:nowrap;
  border:0; border-radius:10px; background:transparent; box-shadow:none; color:var(--mut); font:inherit; font-weight:700; cursor:pointer; }
.st-page .st-tab:hover { background:var(--soft); color:var(--ink); }
.st-page .st-tab.active { background:var(--blue); color:#fff; }
.st-page .st-tab .material-icons { font-size:20px; color:inherit; }
.st-page .st-panel { padding:22px 24px; margin:0; background:var(--card); border:1px solid var(--line); border-radius:16px; animation:stUp .3s ease both; }
.st-page .pd-ct { margin:0 0 12px; font-size:1.1rem; font-weight:700; }
.st-page .st-form { display:flex; flex-direction:column; gap:8px; margin:16px 0 0; padding:0; background:none; border:0; box-shadow:none; }
.st-page .st-form label { margin-top:8px; font-weight:600; }
.st-page .st-form label small { font-weight:400; color:var(--mut); }
.st-page .st-form input { width:100%; box-sizing:border-box; margin:0; padding:12px 14px; border:1px solid var(--line); border-radius:10px; background:var(--card); color:var(--ink); }
.st-page .st-form input:disabled { background:var(--soft); color:var(--mut); }
.st-page .st-form input:focus { outline:0; border-color:var(--blue); box-shadow:0 0 0 3px rgba(37,99,235,.2); }
.st-actions { display:flex; flex-wrap:wrap; gap:10px; margin-top:12px; }
.st-page .st-btn, .st-page .st-save { display:inline-flex; align-items:center; justify-content:center; gap:7px; width:auto; min-height:42px; margin:0; padding:0 18px;
  border:1px solid var(--line); border-radius:10px; background:var(--card); box-shadow:none; color:var(--ink); font:inherit; font-weight:700; font-size:.92rem; text-decoration:none; cursor:pointer; transition:background .18s, transform .18s; }
.st-page .st-btn:hover:not(:disabled) { background:var(--soft); transform:translateY(-1px); }
.st-page .st-save { background:var(--blue); border-color:var(--blue); color:#fff; }
.st-page .st-save:hover:not(:disabled) { background:#1d4ed8; transform:translateY(-1px); }
.st-page .st-btn.red { background:#dc2626; border-color:#dc2626; color:#fff !important; }
.st-page .st-btn.red:hover { background:#b91c1c; }
.st-page .st-btn .material-icons, .st-page .st-save .material-icons { font-size:19px; color:inherit; }
.st-page button:disabled { opacity:.5; cursor:not-allowed; }
.st-page button:focus-visible, .st-page a:focus-visible { outline:3px solid rgba(37,99,235,.45); outline-offset:2px; }
.st-page .st-row { display:flex; align-items:center; justify-content:space-between; gap:16px; padding:15px 0; border:0; border-top:1px solid var(--line); font-weight:600; }
.st-page .st-row small { display:block; font-weight:400; color:var(--mut); }
.st-page .st-sw { flex:none; position:relative; width:48px; min-width:48px; height:28px; min-height:0; margin:0; padding:0; border:0; border-radius:999px; background:#94a3b8; box-shadow:none; cursor:pointer; transition:background .2s; }
.st-page .st-sw::before { content:none; }
.st-page .st-sw::after { content:""; position:absolute; top:3px; left:3px; right:auto; width:22px; height:22px; border-radius:50%; background:#fff; transform:none; transition:transform .2s; }
.st-page .st-sw.on { background:var(--blue); }
.st-page .st-sw.on::after { left:3px; transform:translateX(20px); }
.st-help { display:flex; gap:10px; font-size:.82rem; color:var(--mut); min-height:1.2em; }
.st-help.bad { color:#dc2626; }
.st-help.good { color:#16a34a; }
#st-dirty { color:#d97706; font-weight:600; font-size:.88rem; align-self:center; }
#st-toast { position:fixed; left:50%; bottom:24px; transform:translate(-50%,20px); padding:11px 18px; border-radius:999px;
  background:#1e293b; color:#fff; font-weight:600; font-size:.9rem; opacity:0; pointer-events:none; transition:.25s; z-index:2000; }
#st-toast.show { opacity:1; transform:translate(-50%,0); }
.st-page [hidden] { display:none !important; }
@keyframes stUp { from{opacity:0; transform:translateY(10px)} to{opacity:1; transform:none} }
body.calm .st-page *, body.calm #st-toast { animation:none !important; transition:none !important; }
@media (prefers-reduced-motion:reduce) { .st-page *, #st-toast { animation:none !important; transition:none !important; } }
</style>

<div class="st-page">
  <h1 class="st-h">Settings</h1>
  <p class="st-sub">Edit your profile and choose how Workonnect looks and behaves for you.</p>
  <div class="st-tabs">
    <?php foreach ([["profile", "person", "Profile"], ["display", "palette", "Display"], ["alerts", "notifications", "Notifications"], ["account", "shield", "Account"]] as $t) { ?>
    <button type="button" class="st-tab" data-tab="<?= $t[0] ?>"><span class="material-icons"><?= $t[1] ?></span><?= $t[2] ?></button>
    <?php } ?>
  </div>

  <?= $err ? '<div class="pd-card st-alert bad" role="alert"><span class="material-icons mi-xs">error</span> ' . e($err) . "</div>" : "" ?>
  <?= $msg ? '<div class="pd-card st-alert ok" role="status"><span class="material-icons mi-xs">check_circle</span> ' . e($msg) . "</div>" : "" ?>

    <div class="st-panel" data-panel="profile">
      <div class="pd-ct">Edit profile</div>
      <div class="st-me">
        <?= d_av($u["name"], 56) ?>
        <div>
          <b><?= e($u["name"]) ?></b>
          <span><?= e($u["email"] ?? "") ?></span><br>
          <span class="st-tag"><?= e(ucfirst($role)) ?></span>
          <?= $role == "worker" ? badge($u["verified"] ?? 0) : "" ?>
        </div>
      </div>
      <form method="post" class="st-form" id="st-form" autocomplete="off">
        <label for="st-name">Full name</label>
        <input id="st-name" name="name" value="<?= e($shownName) ?>" data-saved="<?= e($u["name"]) ?>" minlength="2" maxlength="60" required>
        <div class="st-help" id="st-count"></div>

        <label for="st-mail">E-mail <small>(used for your login code – cannot be changed here)</small></label>
        <input id="st-mail" value="<?= e($u["email"] ?? "") ?>" disabled>
        <div><button type="button" class="st-btn" id="st-copy"><span class="material-icons mi">content_copy</span> Copy e-mail</button></div>

        <?php if ($role == "worker") { ?>
        <label for="st-upi">UPI ID <small>(customers and the admin pay you here)</small></label>
        <input id="st-upi" name="upi_id" value="<?= e($shownUpi) ?>" data-saved="<?= e($u["upi_id"] ?? "") ?>" placeholder="yourname@upi" maxlength="80">
        <div class="st-help" id="st-upimsg" aria-live="polite"></div>
        <?php } ?>

        <div class="st-actions">
          <button class="st-save" type="submit" id="st-save"><span class="material-icons mi">save</span> Save changes</button>
          <button class="st-btn" type="button" id="st-undo" hidden><span class="material-icons mi">undo</span> Undo</button>
          <span id="st-dirty" hidden>Unsaved changes</span>
          <?= $role == "worker" ? '<a class="st-btn" href="profile.php"><span class="material-icons mi">person</span> Skills &amp; work details</a>' : "" ?>
        </div>
      </form>
    </div>

    <div class="st-panel" data-panel="display">
      <div class="pd-ct">Display</div>
      <?php foreach ([
          ["dark", "Dark mode", "Easier on the eyes at night"],
          ["compact", "Compact layout", "Tighter cards, more on screen"],
          ["big", "Larger text", "Bigger, easier-to-read letters"],
          ["calm", "Reduce animations", "Turn off moving effects"],
      ] as $p) { ?>
      <div class="st-row">
        <div><?= $p[1] ?><small><?= $p[2] ?></small></div>
        <button type="button" class="st-sw" data-pref="<?= $p[0] ?>" role="switch" aria-checked="false" aria-label="<?= $p[1] ?>"></button>
      </div>
      <?php } ?>
    </div>

    <div class="st-panel" data-panel="alerts">
      <div class="pd-ct">Notifications</div>
      <div class="st-row">
        <div>Browser alerts<small id="st-nstate">Checking…</small></div>
        <button type="button" class="st-btn" id="st-nbtn"><span class="material-icons mi">notifications_active</span> Enable</button>
      </div>
      <div class="st-row">
        <div>Alert sound<small>Short beep when a new alert arrives (this browser)</small></div>
        <button type="button" class="st-sw" data-pref="sound" role="switch" aria-checked="false" aria-label="Alert sound"></button>
      </div>
      <div class="st-row">
        <div>Test alert<small>See what a notification looks like</small></div>
        <button type="button" class="st-btn" id="st-test"><span class="material-icons mi">send</span> Send test</button>
      </div>
    </div>

    <div class="st-panel" data-panel="account">
      <div class="pd-ct">Account &amp; data</div>
      <div class="st-row">
        <div>Log out<small>Sign out of this device</small></div>
        <a class="st-btn red" href="logout.php"><span class="material-icons mi">logout</span> Logout</a>
      </div>
      <div class="st-row">
        <div>Reset display settings<small>Clears your display and sound choices on this browser only</small></div>
        <button type="button" class="st-btn" id="st-reset"><span class="material-icons mi">restart_alt</span> Reset</button>
      </div>
    </div>
</div>
<div id="st-toast" role="status"></div>

<script>
(function () {
  function $(id) { return document.getElementById(id); }
  var timer;
  function toast(text) {
    var t = $("st-toast");
    t.textContent = text; t.classList.add("show");
    clearTimeout(timer);
    timer = setTimeout(function () { t.classList.remove("show"); }, 2200);
  }

  // section tabs (the open tab is kept in the address, so a refresh stays on it)
  var tabs = document.querySelectorAll(".st-tab"), panels = document.querySelectorAll(".st-panel");
  function open(name) {
    if (!document.querySelector('[data-panel="' + name + '"]')) name = "profile";
    tabs.forEach(function (t) { var on = t.dataset.tab === name; t.classList.toggle("active", on); t.setAttribute("aria-pressed", on); });
    panels.forEach(function (p) { p.hidden = p.dataset.panel !== name; });
  }
  tabs.forEach(function (t) {
    t.addEventListener("click", function () { history.replaceState(null, "", "#" + t.dataset.tab); open(t.dataset.tab); });
  });
  open(location.hash.slice(1));

  // Preference → localStorage key and the class it puts on <body>.
  var P = { dark: ["d", "dark"], compact: ["cp", "compact"], big: ["bt", "bigtext"], calm: ["rm", "calm"], sound: ["snd", ""] };
  function get(k) { try { return !!localStorage.getItem(k); } catch (e) { return false; } }
  function set(k, on) { try { if (on) localStorage.setItem(k, "1"); else localStorage.removeItem(k); } catch (e) {} }
  var sws = document.querySelectorAll(".st-sw");
  function apply() {
    Object.keys(P).forEach(function (n) { if (P[n][1]) document.body.classList.toggle(P[n][1], get(P[n][0])); });
  }
  function paint() {
    sws.forEach(function (b) {
      var d = P[b.dataset.pref], on = d[1] ? document.body.classList.contains(d[1]) : get(d[0]);
      b.classList.toggle("on", on);
      b.setAttribute("aria-checked", on ? "true" : "false");
    });
  }
  sws.forEach(function (b) {
    b.addEventListener("click", function () {
      var d = P[b.dataset.pref], on = !(d[1] ? document.body.classList.contains(d[1]) : get(d[0]));
      set(d[0], on);
      if (d[1]) document.body.classList.toggle(d[1], on);
      paint();
      toast(b.getAttribute("aria-label") + (on ? " on" : " off"));
      if (b.dataset.pref === "sound" && on) beep();
    });
  });
  apply(); paint(); // apply saved choices first, so the switches show the real state
  // stay correct when the side bar's dark mode button or another tab changes a choice
  new MutationObserver(paint).observe(document.body, { attributes: true, attributeFilter: ["class"] });
  addEventListener("storage", function () { apply(); paint(); });
  $("st-reset").addEventListener("click", function () {
    Object.keys(P).forEach(function (n) { set(P[n][0], false); });
    apply(); paint(); toast("Display settings reset");
  });

  // profile form helpers
  var form = $("st-form"), name = $("st-name"), upi = $("st-upi");
  var fields = [name, upi].filter(Boolean);
  function check() {
    var dirty = fields.some(function (f) { return f.value !== f.dataset.saved; });
    $("st-dirty").hidden = $("st-undo").hidden = !dirty;
    $("st-count").textContent = name.value.length + " / 60 characters";
    if (upi) {
      var v = upi.value.trim(), ok = /^[a-zA-Z0-9._-]{2,64}@[a-zA-Z0-9]{2,32}$/.test(v), m = $("st-upimsg");
      m.textContent = !v ? "" : ok ? "Format looks right" : "Use this format: yourname@upi";
      m.className = "st-help" + (!v ? "" : ok ? " good" : " bad");
    }
  }
  fields.forEach(function (f) { f.addEventListener("input", check); });
  $("st-undo").addEventListener("click", function () {
    fields.forEach(function (f) { f.value = f.dataset.saved; });
    check();
  });
  form.addEventListener("submit", function () { setTimeout(function () { $("st-save").disabled = true; }, 0); });
  addEventListener("pageshow", function () { $("st-save").disabled = false; });
  check();
  $("st-copy").addEventListener("click", function () {
    if (!navigator.clipboard) { toast("Copy is not available in this browser"); return; }
    navigator.clipboard.writeText($("st-mail").value).then(
      function () { toast("E-mail copied"); },
      function () { toast("Could not copy the e-mail"); });
  });

  // notifications
  var st = $("st-nstate"), nb = $("st-nbtn"), tb = $("st-test");
  function note() {
    if (!window.Notification) { st.textContent = "Not supported in this browser"; nb.style.display = "none"; tb.disabled = true; return; }
    var p = Notification.permission;
    st.textContent = p === "granted" ? "On – you will get alerts for new activity"
                  : p === "denied" ? "Blocked – allow it in your browser's site settings"
                  : "Off – turn on to get alerts";
    nb.style.display = p === "default" ? "" : "none";
    tb.disabled = p !== "granted";
  }
  nb.addEventListener("click", function () { Notification.requestPermission().then(note); });
  tb.addEventListener("click", function () {
    var o = { body: "This is how your alerts will look.", icon: "icons/icon-192.png" };
    try { new Notification("Workonnect", o); }
    catch (e) { // phones only allow alerts through the service worker
      if (navigator.serviceWorker) navigator.serviceWorker.ready.then(function (r) { r.showNotification("Workonnect", o); });
    }
    toast("Test alert sent");
    if (get("snd")) beep();
  });
  addEventListener("focus", note);
  note();

  function beep() {
    try {
      var C = window.AudioContext || window.webkitAudioContext, c = new C(), o = c.createOscillator(), g = c.createGain();
      o.type = "sine"; o.frequency.value = 880; g.gain.value = .08;
      o.connect(g); g.connect(c.destination); o.onended = function () { c.close(); };
      o.start(); o.stop(c.currentTime + .18);
    } catch (e) {}
  }
})();
</script>
<?php foot();