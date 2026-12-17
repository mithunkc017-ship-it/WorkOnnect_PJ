<?php // Admin: create, enable/disable and delete discount coupons
require "config.php";
need("admin");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (
        isset($_POST["code"]) &&
        trim($_POST["code"]) !== "" &&
        (int) $_POST["percent"] > 0 &&
        (int) $_POST["percent"] <= 90
    ) {
        $pdo->prepare(
            "INSERT IGNORE INTO coupons(code,percent)VALUES(?,?)",
        )->execute([strtoupper(trim($_POST["code"])), (int) $_POST["percent"]]);
    }
    if (isset($_POST["toggle"])) {
        $pdo->prepare(
            "UPDATE coupons SET active=1-active WHERE code=?",
        )->execute([$_POST["toggle"]]);
    }
    if (isset($_POST["del"])) {
        $pdo->prepare("DELETE FROM coupons WHERE code=?")->execute([
            $_POST["del"],
        ]);
    }
    header("Location: coupons.php");
    exit();
}

$coupons = $pdo->query("SELECT * FROM coupons ORDER BY code")->fetchAll();
$total = count($coupons);
$activeCount = 0;
$usedCount = 0;
$maxUsed = 1;
foreach ($coupons as $c) {
    if ($c["active"]) $activeCount++;
    $usedCount += (int) $c["used"];
    $maxUsed = max($maxUsed, (int) $c["used"]);
}
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Coupons</title>
<link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&family=Space+Grotesk:wght@500;700&display=swap" rel="stylesheet">
<style>
:root{
  --bg:#f4f7fe; --card:#ffffff; --text:#0f172a; --muted:#64748b; --line:#e2e8f0;
  --blue:#2563eb; --blue-d:#1d4ed8; --ok:#16a34a; --off:#94a3b8;
}
@media (prefers-color-scheme: dark){
  :root{ --bg:#0a1020; --card:#111a30; --text:#e2e8f0; --muted:#94a3b8; --line:#1e293b; }
}
*{box-sizing:border-box;margin:0}
body{font-family:Poppins,system-ui,sans-serif;color:var(--text);min-height:100vh;
  background:var(--bg);position:relative;overflow-x:hidden}
.mi{font-family:'Material Icons';font-size:20px;vertical-align:middle;font-style:normal}

/* Animated background blobs */
.blob{position:fixed;border-radius:50%;filter:blur(80px);opacity:.35;z-index:0;pointer-events:none;
  animation:float 12s ease-in-out infinite}
.b1{width:340px;height:340px;background:#3b82f6;top:-80px;left:-80px}
.b2{width:300px;height:300px;background:#6366f1;bottom:-80px;right:-60px;animation-delay:-5s}
@keyframes float{0%,100%{transform:translate(0,0)}50%{transform:translate(40px,30px)}}

.wrap{position:relative;z-index:1;max-width:1050px;margin:0 auto;padding:28px 20px 60px}

/* Header */
.back{margin-bottom:18px;animation:slideDown .5s both}
h2{font-family:'Space Grotesk',sans-serif;font-size:32px;display:flex;gap:12px;align-items:center;
  animation:slideDown .6s both}
h2 .mi{font-size:34px;color:var(--blue);animation:wiggle 3s ease-in-out infinite}
@keyframes wiggle{0%,90%,100%{transform:rotate(0)}93%{transform:rotate(-14deg)}96%{transform:rotate(14deg)}}
.sub{color:var(--muted);margin:6px 0 26px;animation:slideDown .7s both}

/* Stats */
.stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:16px;margin-bottom:22px}
.stat{background:var(--card);border:1px solid var(--line);border-radius:18px;padding:18px;
  display:flex;gap:14px;align-items:center;animation:rise .6s both;transition:transform .25s,box-shadow .25s}
.stat:nth-child(2){animation-delay:.1s}.stat:nth-child(3){animation-delay:.2s}
.stat:hover{transform:translateY(-5px);box-shadow:0 14px 30px rgba(37,99,235,.18)}
.stat .ic{width:48px;height:48px;border-radius:14px;background:linear-gradient(135deg,#2563eb,#6366f1);
  color:#fff;display:grid;place-items:center}
.stat b{font-family:'Space Grotesk',sans-serif;font-size:28px;display:block;line-height:1.1}
.stat .l{color:var(--muted);font-size:13px}

/* Cards */
.card{background:var(--card);border:1px solid var(--line);border-radius:18px;padding:22px;
  margin-bottom:22px;animation:rise .7s both}
.create{display:flex;gap:10px;flex-wrap:wrap}
input,select{padding:12px 14px;border:1px solid var(--line);border-radius:12px;background:var(--bg);
  color:var(--text);font:inherit;outline:none;transition:border .2s,box-shadow .2s}
input:focus,select:focus{border-color:var(--blue);box-shadow:0 0 0 4px rgba(37,99,235,.18)}
.create input[name=code]{flex:2;min-width:180px;text-transform:uppercase}
.create input[name=percent]{flex:1;min-width:120px}

/* Live ticket preview */
.ticket{margin-top:18px;display:flex;align-items:center;gap:16px;padding:16px 20px;border-radius:16px;
  color:#fff;background:linear-gradient(120deg,#2563eb,#6366f1,#2563eb);background-size:200% 100%;
  animation:shine 5s linear infinite;position:relative}
.ticket::before,.ticket::after{content:"";position:absolute;top:50%;width:20px;height:20px;border-radius:50%;
  background:var(--card);transform:translateY(-50%)}
.ticket::before{left:-10px}.ticket::after{right:-10px}
.ticket .pc{font-family:'Space Grotesk',sans-serif;font-size:34px;font-weight:700}
.ticket .cd{font-family:ui-monospace,Menlo,monospace;letter-spacing:.15em;font-weight:700;font-size:18px}
.ticket small{opacity:.85;display:block}
@keyframes shine{to{background-position:-200% 0}}

/* Buttons - always blue */
button,.btn{background:var(--blue);color:#fff;border:0;border-radius:12px;padding:11px 18px;font:inherit;
  font-weight:500;cursor:pointer;display:inline-flex;gap:6px;align-items:center;text-decoration:none;
  transition:all .2s}
button:hover,.btn:hover{background:var(--blue-d);transform:translateY(-2px);box-shadow:0 8px 18px rgba(37,99,235,.4)}
button:active,.btn:active{transform:scale(.96)}
button.sm{padding:7px 12px;font-size:13px}


/* Toolbar + table */
.toolbar{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:14px}
.toolbar input{flex:1;min-width:180px}
.tbl{overflow-x:auto}
table{width:100%;border-collapse:collapse}
th{text-align:left;font-size:12px;text-transform:uppercase;letter-spacing:.06em;color:var(--muted);
  padding:10px 12px;border-bottom:1px solid var(--line);user-select:none}
th.sort{cursor:pointer}th.sort:hover{color:var(--blue)}
td{padding:14px 12px;border-bottom:1px solid var(--line);font-size:14px}
tbody tr{animation:fadeRow .5s both;transition:background .2s}
tbody tr:hover{background:rgba(37,99,235,.07)}
.code{font-family:ui-monospace,Menlo,monospace;font-weight:700;letter-spacing:.05em;
  background:rgba(37,99,235,.1);color:var(--blue);padding:4px 10px;border-radius:8px}
.pill{padding:4px 12px;border-radius:999px;font-size:12px;font-weight:600}
.pill.on{background:rgba(22,163,74,.15);color:var(--ok)}
.pill.off{background:rgba(148,163,184,.2);color:var(--off)}
.bar{height:6px;background:var(--line);border-radius:6px;margin-top:6px;overflow:hidden;min-width:70px}
.bar i{display:block;height:100%;background:linear-gradient(90deg,#2563eb,#6366f1);border-radius:6px;
  width:0;transition:width 1s ease}
.acts{display:flex;gap:6px;flex-wrap:wrap}
.empty{text-align:center;color:var(--muted);padding:30px;display:none}

.toast{position:fixed;bottom:24px;right:24px;background:var(--blue);color:#fff;padding:12px 18px;
  border-radius:12px;opacity:0;transform:translateY(20px);transition:all .3s;pointer-events:none;z-index:50}
.toast.show{opacity:1;transform:none}

@keyframes rise{from{opacity:0;transform:translateY(26px)}to{opacity:1;transform:none}}
@keyframes slideDown{from{opacity:0;transform:translateY(-14px)}to{opacity:1;transform:none}}
@keyframes fadeRow{from{opacity:0;transform:translateX(-16px)}to{opacity:1;transform:none}}
@media(max-width:600px){h2{font-size:26px}.ticket .pc{font-size:26px}}

.back-btn{position:relative;isolation:isolate;overflow:hidden;display:inline-flex;align-items:center;gap:12px;
  padding:6px 24px 6px 6px;border-radius:999px;background:var(--card);border:1px solid var(--line);
  color:var(--text);font-weight:600;text-decoration:none;box-shadow:0 8px 22px rgba(37,99,235,.18);
  transition:color .35s,transform .25s,box-shadow .25s}
.back-btn::before{content:"";position:absolute;z-index:-1;left:6px;top:6px;width:38px;height:38px;border-radius:50%;
  background:linear-gradient(135deg,#2563eb,#6366f1);transition:transform .5s cubic-bezier(.4,0,.2,1)}
.back-ic{width:38px;height:38px;display:grid;place-items:center;color:#fff}
.back-ic .mi{transition:transform .3s}
.back-btn:hover,.back-btn:focus-visible{color:#fff;transform:translateY(-2px);box-shadow:0 14px 30px rgba(37,99,235,.4)}
.back-btn:hover::before,.back-btn:focus-visible::before{transform:scale(9)}
.back-btn:hover .back-ic .mi,.back-btn:focus-visible .back-ic .mi{transform:translateX(-4px)}
.back-btn:focus-visible{outline:3px solid var(--blue);outline-offset:3px}
.back-btn:active{transform:scale(.96)}
@media(prefers-reduced-motion:reduce){.back-btn,.back-btn::before,.back-ic .mi{transition:none}}
</style>
</head>
<body>
<div class="blob b1"></div><div class="blob b2"></div>

<div class="wrap">
  <div class="back">
  <a class="back-btn" href="admin.php" onclick="if(history.length>1){history.back();return false;}">
    <span class="back-ic"><span class="mi" aria-hidden="true">arrow_back</span></span>
    <span>Back</span>
  </a>
</div>

  <h2><span class="mi">confirmation_number</span> Coupons</h2>
  <p class="sub">Create, enable, disable and delete discount codes.</p>

  <div class="stats">
    <div class="stat"><div class="ic"><span class="mi">local_offer</span></div>
      <div><b class="count" data-n="<?= $total ?>">0</b><span class="l">Total coupons</span></div></div>
    <div class="stat"><div class="ic"><span class="mi">check_circle</span></div>
      <div><b class="count" data-n="<?= $activeCount ?>">0</b><span class="l">Active</span></div></div>
    <div class="stat"><div class="ic"><span class="mi">shopping_cart</span></div>
      <div><b class="count" data-n="<?= $usedCount ?>">0</b><span class="l">Times used</span></div></div>
  </div>

  <div class="card">
    <form method="post" class="create">
      <input name="code" id="codeInput" placeholder="Code (e.g. FIRST50)" required oninput="preview()">
      <input type="number" name="percent" id="pctInput" min="1" max="90" placeholder="Discount %" required oninput="preview()">
      <button type="button" onclick="genCode()"><span class="mi">casino</span> Generate</button>
      <button><span class="mi">add</span> Create</button>
    </form>
    <div class="ticket">
      <div class="pc" id="pvPct">--%</div>
      <div><span class="cd" id="pvCode">YOURCODE</span><small>Live coupon preview</small></div>
    </div>
  </div>

  <div class="card">
    <div class="toolbar">
      <input id="search" placeholder="Search coupon code..." oninput="filterRows()">
      <select id="status" onchange="filterRows()">
        <option value="all">All statuses</option>
        <option value="active">Active</option>
        <option value="disabled">Disabled</option>
      </select>
      <button type="button" onclick="exportCSV()"><span class="mi">download</span> Export CSV</button>
    </div>
    <div class="tbl">
      <table id="tbl">
        <thead><tr>
          <th class="sort" data-k="0">Code ↕</th>
          <th class="sort" data-k="1">Discount ↕</th>
          <th class="sort" data-k="2">Used ↕</th>
          <th class="sort" data-k="3">Status ↕</th>
          <th></th>
        </tr></thead>
        <tbody id="rows">
<?php foreach ($coupons as $i => $x) {
    $w = round(((int) $x["used"] / $maxUsed) * 100);
    echo '<tr style="animation-delay:' . $i * 0.05 . 's" data-code="' . e($x["code"]) .
        '" data-pct="' . (int) $x["percent"] . '" data-used="' . (int) $x["used"] .
        '" data-status="' . ($x["active"] ? "active" : "disabled") . '">' .
        '<td><span class="code">' . e($x["code"]) . "</span></td>" .
        "<td>" . $x["percent"] . "%</td>" .
        '<td>' . $x["used"] . '<div class="bar"><i data-w="' . $w . '"></i></div></td>' .
        '<td><span class="pill ' . ($x["active"] ? "on" : "off") . '">' .
        ($x["active"] ? "Active" : "Disabled") . "</span></td>" .
        '<td><form method="post" class="acts">' .
        '<button type="button" class="sm" onclick="copyCode(\'' . e($x["code"]) . '\')"><span class="mi">content_copy</span> Copy</button>' .
        '<button class="sm" name="toggle" value="' . e($x["code"]) . '">' .
        ($x["active"] ? "Disable" : "Enable") . "</button>" .
        '<button class="sm" name="del" value="' . e($x["code"]) .
        '" onclick="return confirm(\'Delete this coupon?\')"><span class="mi">delete</span> Delete</button>' .
        "</form></td></tr>";
} ?>
        </tbody>
      </table>
      <div class="empty" id="empty">No coupons match your search.</div>
    </div>
  </div>
</div>

<div class="toast" id="toast"></div>

<script>
// Animated counters
document.querySelectorAll('.count').forEach(function(el){
  var end = +el.dataset.n, cur = 0, step = Math.max(1, Math.ceil(end / 30));
  var t = setInterval(function(){
    cur += step;
    if (cur >= end) { cur = end; clearInterval(t); }
    el.textContent = cur;
  }, 25);
});

// Usage bars animate in
setTimeout(function(){
  document.querySelectorAll('.bar i').forEach(function(b){ b.style.width = b.dataset.w + '%'; });
}, 300);

// Live ticket preview
function preview(){
  var c = document.getElementById('codeInput').value.trim().toUpperCase();
  var p = document.getElementById('pctInput').value;
  document.getElementById('pvCode').textContent = c || 'YOURCODE';
  document.getElementById('pvPct').textContent = (p ? p : '--') + '%';
}

// Search + filter
function filterRows(){
  var q = document.getElementById('search').value.trim().toUpperCase();
  var s = document.getElementById('status').value;
  var shown = 0;
  document.querySelectorAll('#rows tr').forEach(function(r){
    var ok = r.dataset.code.indexOf(q) !== -1 && (s === 'all' || r.dataset.status === s);
    r.style.display = ok ? '' : 'none';
    if (ok) shown++;
  });
  document.getElementById('empty').style.display = shown ? 'none' : 'block';
}

// Click-to-sort columns
var dir = {};
document.querySelectorAll('th.sort').forEach(function(th){
  th.addEventListener('click', function(){
    var k = +th.dataset.k, body = document.getElementById('rows');
    dir[k] = !dir[k];
    var rows = Array.prototype.slice.call(body.querySelectorAll('tr'));
    rows.sort(function(a, b){
      var x, y;
      if (k === 0) { x = a.dataset.code; y = b.dataset.code; }
      else if (k === 1) { x = +a.dataset.pct; y = +b.dataset.pct; }
      else if (k === 2) { x = +a.dataset.used; y = +b.dataset.used; }
      else { x = a.dataset.status; y = b.dataset.status; }
      return (x > y ? 1 : x < y ? -1 : 0) * (dir[k] ? 1 : -1);
    });
    rows.forEach(function(r){ body.appendChild(r); });
  });
});

// Export visible coupons to CSV
function exportCSV(){
  var out = ['Code,Discount %,Used,Status'];
  document.querySelectorAll('#rows tr').forEach(function(r){
    if (r.style.display !== 'none')
      out.push([r.dataset.code, r.dataset.pct, r.dataset.used, r.dataset.status].join(','));
  });
  var a = document.createElement('a');
  a.href = URL.createObjectURL(new Blob([out.join('\n')], {type:'text/csv'}));
  a.download = 'coupons.csv';
  a.click();
  toast('CSV downloaded');
}

// Random code generator
function genCode(){
  var chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789', out = '';
  for (var i = 0; i < 8; i++) out += chars[Math.floor(Math.random() * chars.length)];
  document.getElementById('codeInput').value = out;
  preview();
  toast('Code generated: ' + out);
}

function copyCode(c){
  if (navigator.clipboard) {
    navigator.clipboard.writeText(c).then(function(){ toast('Copied ' + c); });
  } else { toast(c); }
}

function toast(msg){
  var t = document.getElementById('toast');
  t.textContent = msg; t.classList.add('show');
  setTimeout(function(){ t.classList.remove('show'); }, 2000);
}
</script>
</body>
</html>