<?php // List of notifications for the user
require "config.php";
need();
$u = me();
$s = $pdo->prepare(
    "SELECT * FROM notifications WHERE user_id=? ORDER BY id DESC LIMIT 50",
);
$s->execute([$u["id"]]);
$rows = $s->fetchAll();
$pdo->prepare("UPDATE notifications SET seen=1 WHERE user_id=?")->execute([
    $u["id"],
]);

$total = count($rows);
$newCount = 0;
foreach ($rows as $r) {
    if (!$r["seen"]) $newCount++;
}
$today = date("Y-m-d");
$yest = date("Y-m-d", strtotime("-1 day"));
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Notifications</title>
<link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&family=Space+Grotesk:wght@500;700&display=swap" rel="stylesheet">
<style>
:root{
  --bg:#f4f7fe; --card:#ffffff; --text:#0f172a; --muted:#64748b; --line:#e2e8f0;
  --blue:#2563eb; --blue-d:#1d4ed8; --newbg:#eef3ff;
}
@media (prefers-color-scheme: dark){
  :root{ --bg:#0a1020; --card:#111a30; --text:#e2e8f0; --muted:#94a3b8; --line:#1e293b; --newbg:#162243; }
}
*{box-sizing:border-box;margin:0}
body{font-family:Poppins,system-ui,sans-serif;color:var(--text);min-height:100vh;background:var(--bg);position:relative;overflow-x:hidden}
.mi{font-family:'Material Icons';font-size:22px;vertical-align:middle;font-style:normal}
.mi-xs{font-family:'Material Icons';font-size:16px;vertical-align:middle;font-style:normal}

.blob{position:fixed;border-radius:50%;filter:blur(80px);opacity:.33;z-index:0;pointer-events:none;animation:float 12s ease-in-out infinite}
.b1{width:340px;height:340px;background:#3b82f6;top:-80px;left:-80px}
.b2{width:300px;height:300px;background:#6366f1;bottom:-80px;right:-60px;animation-delay:-5s}
@keyframes float{0%,100%{transform:translate(0,0)}50%{transform:translate(40px,30px)}}

.wrap{position:relative;z-index:1;max-width:760px;margin:0 auto;padding:28px 20px 60px}

/* Back button */
.back{margin-bottom:20px;animation:slideDown .5s both}
.backbtn{display:inline-flex;align-items:center;gap:10px;padding:8px 20px 8px 8px;border-radius:999px;cursor:pointer;
  background:var(--card);color:var(--blue);font:inherit;font-weight:600;text-decoration:none;
  box-shadow:0 4px 14px rgba(37,99,235,.18);border:1px solid var(--line);transition:all .25s}
.backbtn .circle{width:34px;height:34px;border-radius:50%;background:linear-gradient(135deg,#2563eb,#6366f1);color:#fff;
  display:grid;place-items:center;transition:transform .3s}
.backbtn:hover{background:var(--blue);color:#fff;transform:translateX(-3px);box-shadow:0 10px 22px rgba(37,99,235,.4)}
.backbtn:hover .circle{background:#fff;color:var(--blue);transform:rotate(-360deg)}
.backbtn:active{transform:scale(.96)}

h2{font-family:'Space Grotesk',sans-serif;font-size:32px;display:flex;gap:12px;align-items:center;animation:slideDown .6s both}
h2 .mi{font-size:36px;color:var(--blue);transform-origin:top center;animation:ring 3.5s ease-in-out infinite}
@keyframes ring{0%,80%,100%{transform:rotate(0)}84%{transform:rotate(16deg)}88%{transform:rotate(-14deg)}92%{transform:rotate(9deg)}96%{transform:rotate(-5deg)}}
.sub{color:var(--muted);margin:6px 0 22px;animation:slideDown .7s both}

/* Buttons: always blue */
button{background:var(--blue);color:#fff;border:0;border-radius:12px;padding:10px 16px;font:inherit;font-weight:500;cursor:pointer;
  display:inline-flex;gap:6px;align-items:center;transition:all .2s}
button:hover{background:var(--blue-d);transform:translateY(-2px);box-shadow:0 8px 18px rgba(37,99,235,.4)}
button:active{transform:scale(.96)}

/* Stats */
.stats{display:grid;grid-template-columns:repeat(2,1fr);gap:14px;margin-bottom:20px}
.stat{background:var(--card);border:1px solid var(--line);border-radius:18px;padding:16px;display:flex;gap:14px;align-items:center;
  animation:rise .6s both;transition:transform .25s,box-shadow .25s}
.stat:nth-child(2){animation-delay:.08s}
.stat:hover{transform:translateY(-4px);box-shadow:0 14px 30px rgba(37,99,235,.18)}
.stat .ic{width:46px;height:46px;border-radius:14px;background:linear-gradient(135deg,#2563eb,#6366f1);color:#fff;display:grid;place-items:center;flex:none}
.stat b{font-family:'Space Grotesk',sans-serif;font-size:26px;display:block;line-height:1.1}
.stat .l{color:var(--muted);font-size:13px}

/* Search */
.searchbox{position:relative;flex:1;min-width:210px;display:flex;align-items:center;border-radius:999px;
  background:var(--card);border:1px solid var(--line);padding:3px;transition:all .3s}
.searchbox:focus-within{border-color:var(--blue);box-shadow:0 8px 26px rgba(37,99,235,.25);transform:translateY(-2px)}
.searchbox .sico{width:38px;height:38px;border-radius:50%;display:grid;place-items:center;flex:none;
  background:linear-gradient(135deg,#2563eb,#6366f1);color:#fff;transition:transform .35s}
.searchbox:focus-within .sico{transform:rotate(90deg) scale(1.08)}
.searchbox input{flex:1;min-width:0;border:0;background:transparent;padding:10px 12px;font:inherit;color:var(--text);outline:none}
.searchbox input::placeholder{color:var(--muted)}
.searchbox .clr{width:30px;height:30px;padding:0;border-radius:50%;margin-right:6px;justify-content:center;transform:scale(0);opacity:0;transition:all .25s}
.searchbox.has .clr{transform:scale(1);opacity:1}

.toolbar{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:12px;align-items:center;animation:rise .6s both .15s}
.tabs{display:flex;gap:8px}
.tab{background:var(--card);color:var(--text);border:1px solid var(--line);padding:8px 14px;border-radius:999px;font-size:13px;box-shadow:none}
.tab span{background:rgba(37,99,235,.15);color:var(--blue);border-radius:999px;padding:1px 8px;margin-left:4px;font-size:12px}
.tab:hover{background:var(--blue);color:#fff}
.tab.on{background:var(--blue);color:#fff;border-color:var(--blue)}
.tab.on span,.tab:hover span{background:rgba(255,255,255,.25);color:#fff}
.sinfo{font-size:12px;color:var(--muted);margin:0 0 6px 8px;min-height:16px}

/* Group headings */
.grp{font-family:'Space Grotesk',sans-serif;font-size:13px;text-transform:uppercase;letter-spacing:.1em;color:var(--muted);
  margin:22px 4px 8px;display:flex;align-items:center;gap:10px}
.grp::after{content:"";flex:1;height:1px;background:var(--line)}

/* Notification items */
.nt-item{position:relative;display:flex;gap:14px;align-items:flex-start;padding:14px 16px;margin:10px 0;border-radius:16px;
  background:var(--card);border:1px solid var(--line);text-decoration:none;color:inherit;
  animation:slideIn .5s both;transition:transform .2s,box-shadow .2s,border-color .2s}
.nt-item:hover{transform:translateX(6px) translateY(-2px);box-shadow:0 10px 26px rgba(37,99,235,.18);border-color:var(--blue)}
.nt-item.new{background:var(--newbg);border-left:4px solid var(--blue)}
.nt-ic{flex:none;width:46px;height:46px;border-radius:14px;background:linear-gradient(135deg,#2563eb,#6366f1);color:#fff;
  display:flex;align-items:center;justify-content:center;transition:transform .3s}
.nt-ic .material-icons{color:#fff}
.nt-item:hover .nt-ic{transform:rotate(-8deg) scale(1.1)}
.nt-body{flex:1;min-width:0}
.nt-tx{display:block;font-size:15px;line-height:1.45}
.nt-tm{display:block;margin-top:4px;color:var(--muted);font-size:12px}
.nt-go{align-self:center;color:var(--muted);transition:transform .2s,color .2s}
.nt-item:hover .nt-go{transform:translateX(4px);color:var(--blue)}
.badge{position:absolute;top:10px;right:12px;display:flex;align-items:center;gap:6px;font-size:10px;font-weight:600;
  color:var(--blue);text-transform:uppercase;letter-spacing:.08em}
.badge i{width:8px;height:8px;border-radius:50%;background:var(--blue);animation:pulse 1.6s ease-out infinite}
@keyframes pulse{0%{box-shadow:0 0 0 0 rgba(37,99,235,.6)}100%{box-shadow:0 0 0 10px rgba(37,99,235,0)}}

.nt-empty{text-align:center;padding:50px 10px;color:var(--muted);animation:rise .6s both}
.nt-empty .mi{font-size:64px;color:var(--blue);opacity:.6;display:block;animation:bob 2.6s ease-in-out infinite}
.nt-empty p{margin-top:8px}
.nt-empty.js{display:none}.nt-empty.js.show{display:block}
@keyframes bob{0%,100%{transform:translateY(0)}50%{transform:translateY(-6px)}}

@keyframes rise{from{opacity:0;transform:translateY(26px)}to{opacity:1;transform:none}}
@keyframes slideDown{from{opacity:0;transform:translateY(-14px)}to{opacity:1;transform:none}}
@keyframes slideIn{from{opacity:0;transform:translateX(-24px)}to{opacity:1;transform:none}}
@media(max-width:600px){h2{font-size:26px}.badge{display:none}}
</style>
</head>
<body>
<div class="blob b1"></div><div class="blob b2"></div>

<div class="wrap">
  <div class="back">
    <a class="backbtn" href="dashboard.php" onclick="if(history.length>1){history.back();return false;}">
      <span class="circle"><span class="mi">arrow_back</span></span> Back
    </a>
  </div>

  <h2><span class="material-icons mi">notifications</span> Notifications</h2>
  <p class="sub">Your latest 50 updates, newest first.</p>

<?php if ($rows): ?>
  <div class="stats">
    <div class="stat"><div class="ic"><span class="mi">inbox</span></div>
      <div><b class="num" data-n="<?= $total ?>">0</b><span class="l">Total</span></div></div>
    <div class="stat"><div class="ic"><span class="mi">mark_email_unread</span></div>
      <div><b class="num" data-n="<?= $newCount ?>">0</b><span class="l">New this visit</span></div></div>
  </div>

  <div class="toolbar">
    <div class="searchbox" id="sbox">
      <span class="sico"><span class="mi">search</span></span>
      <input id="search" type="text" autocomplete="off" placeholder="Search notifications..." oninput="filt()">
      <button type="button" class="clr" onclick="clearSearch()" aria-label="Clear search"><span class="mi">close</span></button>
    </div>
    <div class="tabs">
      <button type="button" class="tab on" data-s="all">All <span><?= $total ?></span></button>
      <button type="button" class="tab" data-s="new">New <span><?= $newCount ?></span></button>
    </div>
  </div>
  <div class="sinfo" id="sinfo"></div>
<?php endif; ?>

  <div id="list">
<?php
$lastGroup = "";
foreach ($rows as $i => $n) {
    $p = notif_parts($n["msg"]);
    $when = strtotime((string) $n["created"]);
    $day = $when ? date("Y-m-d", $when) : "";
    $group = !$when ? "Earlier" : ($day == $today ? "Today" : ($day == $yest ? "Yesterday" : "Earlier"));
    if ($group != $lastGroup) {
        echo '<div class="grp" data-grp="' . $group . '">' . $group . "</div>";
        $lastGroup = $group;
    }
    echo '<a class="nt-item' .
        ($n["seen"] ? "" : " new") .
        '" style="animation-delay:' . min($i, 20) * 0.05 . 's" data-g="' . $group .
        '" data-s="' . ($n["seen"] ? "old" : "new") .
        '" data-q="' . e(strtolower($p["text"])) .
        '" href="' .
        e($n["link"] ?: "dashboard.php") .
        '"><span class="nt-ic"><span class="material-icons mi">' .
        e($p["icon"]) .
        '</span></span><span class="nt-body"><span class="nt-tx">' .
        e($p["text"]) .
        '</span><small class="nt-tm">' .
        e(time_ago($n["created"])) .
        ($when ? " · " . e(date("d M Y, h:i A", $when)) : "") .
        "</small></span>" .
        ($n["seen"] ? "" : '<span class="badge"><i></i>New</span>') .
        '<span class="material-icons nt-go">chevron_right</span></a>';
}
if (!$rows) {
    echo '<div class="nt-empty"><span class="material-icons mi">notifications_off</span><p>No notifications yet.</p></div>';
}
?>
  </div>
<?php if ($rows): ?>
  <div class="nt-empty js" id="empty"><span class="material-icons mi">search_off</span><p>No notifications match your search.</p></div>
<?php endif; ?>
</div>

<script>
// Animated counters
document.querySelectorAll('.num').forEach(function(el){
  var end = +el.dataset.n, cur = 0, step = Math.max(1, Math.ceil(end / 30));
  if (!end) { el.textContent = 0; return; }
  var t = setInterval(function(){
    cur += step;
    if (cur >= end) { cur = end; clearInterval(t); }
    el.textContent = cur;
  }, 25);
});

// Search + All/New tabs
var curS = 'all';
var sbox = document.getElementById('sbox'), sIn = document.getElementById('search');
function filt(){
  if (!sIn) return;
  var q = sIn.value.trim().toLowerCase(), shown = 0, seenG = {};
  document.querySelectorAll('.nt-item').forEach(function(it){
    var ok = it.dataset.q.indexOf(q) !== -1 && (curS === 'all' || it.dataset.s === curS);
    it.style.display = ok ? '' : 'none';
    if (ok) { shown++; seenG[it.dataset.g] = true; }
  });
  document.querySelectorAll('.grp').forEach(function(g){ g.style.display = seenG[g.dataset.grp] ? '' : 'none'; });
  document.getElementById('empty').classList.toggle('show', !shown);
  sbox.classList.toggle('has', sIn.value.length > 0);
  document.getElementById('sinfo').textContent =
    (q || curS !== 'all') ? shown + ' notification' + (shown === 1 ? '' : 's') + ' found' : '';
}
function clearSearch(){ sIn.value = ''; filt(); sIn.focus(); }
document.querySelectorAll('.tab').forEach(function(t){
  t.addEventListener('click', function(){
    document.querySelectorAll('.tab').forEach(function(x){ x.classList.remove('on'); });
    t.classList.add('on'); curS = t.dataset.s; filt();
  });
});
document.addEventListener('keydown', function(e){
  if (!sIn) return;
  if (e.key === '/' && document.activeElement !== sIn &&
      ['INPUT', 'TEXTAREA', 'SELECT'].indexOf(document.activeElement.tagName) === -1) {
    e.preventDefault(); sIn.focus();
  }
  if (e.key === 'Escape' && document.activeElement === sIn) { clearSearch(); sIn.blur(); }
});
</script>
</body>
</html>