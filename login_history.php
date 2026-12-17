<?php // Admin: login history (successful and failed logins with IP address and browser)
require "config.php";
need("admin");
$bad = isset($_GET["failed"]);
$s = $pdo->query(
    "SELECT h.*,u.name,u.role FROM login_history h LEFT JOIN users u ON u.id=h.user_id" .
        ($bad ? " WHERE h.ok=0" : "") .
        " ORDER BY h.id DESC LIMIT 200",
);
$rows = $s->fetchAll();

// Read browser and OS from the user-agent string
if (!function_exists("ua_info")) {
    function ua_info($ua)
    {
        $ua = (string) $ua;
        $b = "Unknown";
        if (stripos($ua, "Edg") !== false) $b = "Edge";
        elseif (stripos($ua, "OPR") !== false || stripos($ua, "Opera") !== false) $b = "Opera";
        elseif (stripos($ua, "Firefox") !== false) $b = "Firefox";
        elseif (stripos($ua, "Chrome") !== false) $b = "Chrome";
        elseif (stripos($ua, "Safari") !== false) $b = "Safari";
        elseif (stripos($ua, "curl") !== false) $b = "curl";
        $o = "Unknown";
        if (stripos($ua, "Windows") !== false) $o = "Windows";
        elseif (stripos($ua, "Android") !== false) $o = "Android";
        elseif (stripos($ua, "iPhone") !== false || stripos($ua, "iPad") !== false) $o = "iOS";
        elseif (stripos($ua, "Mac") !== false) $o = "macOS";
        elseif (stripos($ua, "Linux") !== false) $o = "Linux";
        return [$b, $o];
    }
}

// Stats
$total = count($rows);
$okCount = 0;
$failCount = 0;
$ips = [];
$failByIp = [];
$hours = array_fill(0, 24, ["ok" => 0, "bad" => 0]);
foreach ($rows as $r) {
    $ips[$r["ip"]] = true;
    $h = (int) date("G", strtotime($r["created"]));
    if ($r["ok"]) {
        $okCount++;
        $hours[$h]["ok"]++;
    } else {
        $failCount++;
        $hours[$h]["bad"]++;
        $failByIp[$r["ip"]] = ($failByIp[$r["ip"]] ?? 0) + 1;
    }
}
$uniqueIps = count($ips);
$rate = $total ? round(($okCount / $total) * 100) : 0;
$maxHour = 1;
foreach ($hours as $hh) $maxHour = max($maxHour, $hh["ok"] + $hh["bad"]);
arsort($failByIp);
$suspicious = array_filter($failByIp, function ($n) {
    return $n >= 3;
});
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login history</title>
<link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&family=Space+Grotesk:wght@500;700&display=swap" rel="stylesheet">
<style>
:root{
  --bg:#f4f7fe; --card:#ffffff; --text:#0f172a; --muted:#64748b; --line:#e2e8f0;
  --blue:#2563eb; --blue-d:#1d4ed8; --ok:#16a34a; --bad:#dc2626; --warn:#f59e0b;
}
@media (prefers-color-scheme: dark){
  :root{ --bg:#0a1020; --card:#111a30; --text:#e2e8f0; --muted:#94a3b8; --line:#1e293b; }
}
*{box-sizing:border-box;margin:0}
body{font-family:Poppins,system-ui,sans-serif;color:var(--text);min-height:100vh;background:var(--bg);
  position:relative;overflow-x:hidden}
.mi{font-family:'Material Icons';font-size:20px;vertical-align:middle;font-style:normal}
.mi-xs{font-family:'Material Icons';font-size:18px;vertical-align:middle;font-style:normal}

.blob{position:fixed;border-radius:50%;filter:blur(80px);opacity:.33;z-index:0;pointer-events:none;
  animation:float 12s ease-in-out infinite}
.b1{width:340px;height:340px;background:#3b82f6;top:-80px;left:-80px}
.b2{width:300px;height:300px;background:#6366f1;bottom:-80px;right:-60px;animation-delay:-5s}
@keyframes float{0%,100%{transform:translate(0,0)}50%{transform:translate(40px,30px)}}

.wrap{position:relative;z-index:1;max-width:1150px;margin:0 auto;padding:28px 20px 60px}
.back{margin-bottom:18px;animation:slideDown .5s both}
h2{font-family:'Space Grotesk',sans-serif;font-size:32px;display:flex;gap:12px;align-items:center;animation:slideDown .6s both}
h2 .mi{font-size:34px;color:var(--blue);animation:pulse 2.5s ease-in-out infinite}
@keyframes pulse{0%,100%{transform:scale(1)}50%{transform:scale(1.15)}}
.sub{color:var(--muted);margin:6px 0 24px;animation:slideDown .7s both}

/* Buttons: always blue */
button,.btn{background:var(--blue);color:#fff;border:0;border-radius:12px;padding:11px 18px;font:inherit;
  font-weight:500;cursor:pointer;display:inline-flex;gap:6px;align-items:center;text-decoration:none;transition:all .2s}
button:hover,.btn:hover{background:var(--blue-d);transform:translateY(-2px);box-shadow:0 8px 18px rgba(37,99,235,.4)}
button:active,.btn:active{transform:scale(.96)}
.sm{padding:6px 10px;font-size:12px;border-radius:9px}
.back .btn:hover .mi{animation:nudge .6s}
@keyframes nudge{50%{transform:translateX(-5px)}}
.btn.cur{box-shadow:0 0 0 3px rgba(37,99,235,.35)}

/* Stats */
.stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:16px;margin-bottom:22px}
.stat{background:var(--card);border:1px solid var(--line);border-radius:18px;padding:18px;display:flex;gap:14px;
  align-items:center;animation:rise .6s both;transition:transform .25s,box-shadow .25s}
.stat:nth-child(2){animation-delay:.08s}.stat:nth-child(3){animation-delay:.16s}.stat:nth-child(4){animation-delay:.24s}
.stat:hover{transform:translateY(-5px);box-shadow:0 14px 30px rgba(37,99,235,.18)}
.stat .ic{width:48px;height:48px;border-radius:14px;background:linear-gradient(135deg,#2563eb,#6366f1);color:#fff;
  display:grid;place-items:center;flex:none}
.stat b{font-family:'Space Grotesk',sans-serif;font-size:28px;display:block;line-height:1.1}
.stat .l{color:var(--muted);font-size:13px}
.ring{position:relative;width:76px;height:76px;flex:none}
.ring svg{transform:rotate(-90deg)}
.ring circle{fill:none;stroke-width:8}
.ring .bg{stroke:var(--line)}
.ring .fg{stroke:url(#g);stroke-linecap:round;stroke-dasharray:213.6;stroke-dashoffset:213.6;transition:stroke-dashoffset 1.4s ease}
.ring span{position:absolute;inset:0;display:grid;place-items:center;font-family:'Space Grotesk',sans-serif;font-weight:700}

/* Cards */
.card{background:var(--card);border:1px solid var(--line);border-radius:18px;padding:22px;margin-bottom:22px;animation:rise .7s both}
.card h3{font-family:'Space Grotesk',sans-serif;font-size:17px;margin-bottom:14px;display:flex;gap:8px;align-items:center}

/* Alert */
.alert{border:1px solid rgba(245,158,11,.5);background:rgba(245,158,11,.12);border-radius:16px;padding:14px 18px;
  margin-bottom:22px;display:flex;gap:12px;align-items:flex-start;animation:rise .6s both,glow 2.5s ease-in-out infinite}
.alert .mi{color:var(--warn);font-size:26px}
.chips{display:flex;gap:8px;flex-wrap:wrap;margin-top:8px}
.chip{background:var(--blue);color:#fff;border-radius:999px;padding:4px 12px;font-size:12px;font-weight:500;cursor:pointer;transition:transform .2s}
.chip:hover{transform:scale(1.08)}
@keyframes glow{50%{box-shadow:0 0 0 6px rgba(245,158,11,.12)}}

/* Hour chart */
.chart{display:flex;align-items:flex-end;gap:5px;height:120px}
.col{flex:1;display:flex;flex-direction:column;justify-content:flex-end;height:100%;position:relative}
.col .seg{width:100%;height:0;transition:height 1s ease}
.col .o{background:linear-gradient(180deg,#2563eb,#6366f1);border-radius:5px 5px 0 0}
.col .f{background:var(--bad)}
.col:hover::after{content:attr(data-tip);position:absolute;bottom:100%;left:50%;transform:translateX(-50%);
  background:var(--text);color:var(--bg);font-size:11px;padding:3px 8px;border-radius:6px;white-space:nowrap;margin-bottom:4px}
.axis{display:flex;justify-content:space-between;color:var(--muted);font-size:11px;margin-top:6px}
.legend{display:flex;gap:16px;font-size:12px;color:var(--muted);margin-top:10px}
.legend i{display:inline-block;width:10px;height:10px;border-radius:3px;margin-right:6px}

/* Toolbar + table */
.toolbar{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:14px;align-items:center}
input,select{padding:12px 14px;border:1px solid var(--line);border-radius:12px;background:var(--bg);color:var(--text);
  font:inherit;outline:none;transition:border .2s,box-shadow .2s}
input:focus,select:focus{border-color:var(--blue);box-shadow:0 0 0 4px rgba(37,99,235,.18)}
.toolbar input{flex:1;min-width:200px}
.tbl{overflow-x:auto}
table{width:100%;border-collapse:collapse}
th{text-align:left;font-size:12px;text-transform:uppercase;letter-spacing:.06em;color:var(--muted);padding:10px 12px;
  border-bottom:1px solid var(--line);user-select:none;white-space:nowrap}
th.sort{cursor:pointer}th.sort:hover{color:var(--blue)}
td{padding:13px 12px;border-bottom:1px solid var(--line);font-size:14px;vertical-align:middle}
tr.r{animation:fadeRow .5s both;transition:background .2s;cursor:pointer}
tr.r:hover{background:rgba(37,99,235,.07)}
tr.r.fail{box-shadow:inset 3px 0 0 var(--bad)}
tr.d td{background:rgba(37,99,235,.05);font-size:13px;color:var(--muted);display:none}
tr.d.open td{display:table-cell;animation:rise .3s both}
.pill{padding:4px 12px;border-radius:999px;font-size:12px;font-weight:600;display:inline-flex;gap:4px;align-items:center}
.pill.on{background:rgba(22,163,74,.15);color:var(--ok)}
.pill.off{background:rgba(220,38,38,.15);color:var(--bad)}
.err{color:var(--bad)}
.role{font-size:11px;background:rgba(37,99,235,.12);color:var(--blue);padding:2px 8px;border-radius:8px;margin-left:4px}
.ip{font-family:ui-monospace,Menlo,monospace;font-size:13px}
.rel{display:block;color:var(--muted);font-size:11px}
.dev{display:flex;gap:6px;align-items:center;font-size:13px}
.empty{text-align:center;color:var(--muted);padding:30px;display:none}

.toast{position:fixed;bottom:24px;right:24px;background:var(--blue);color:#fff;padding:12px 18px;border-radius:12px;
  opacity:0;transform:translateY(20px);transition:all .3s;pointer-events:none;z-index:50}
.toast.show{opacity:1;transform:none}

@keyframes rise{from{opacity:0;transform:translateY(26px)}to{opacity:1;transform:none}}
@keyframes slideDown{from{opacity:0;transform:translateY(-14px)}to{opacity:1;transform:none}}
@keyframes fadeRow{from{opacity:0;transform:translateX(-16px)}to{opacity:1;transform:none}}
@media(max-width:600px){h2{font-size:26px}}
</style>
</head>
<body>
<div class="blob b1"></div><div class="blob b2"></div>

<div class="wrap">
  <div class="back">
    <a class="btn" href="admin.php" onclick="if(history.length>1){history.back();return false;}">
      <span class="mi">arrow_back</span> Back
    </a>
  </div>

  <h2><span class="mi">lock</span> Login History</h2>
  <p class="sub">Successful and failed sign-ins with IP address and browser (latest 200).</p>

  <p style="margin-bottom:20px;display:flex;gap:10px;flex-wrap:wrap">
    <a class="btn<?= $bad ? "" : " cur" ?>" href="login_history.php"><span class="mi">list</span> All</a>
    <a class="btn<?= $bad ? " cur" : "" ?>" href="?failed=1"><span class="mi">report</span> Failed only</a>
  </p>

  <div class="stats">
    <div class="stat"><div class="ic"><span class="mi">login</span></div>
      <div><b class="count" data-n="<?= $total ?>">0</b><span class="l">Total attempts</span></div></div>
    <div class="stat"><div class="ic"><span class="mi">check_circle</span></div>
      <div><b class="count" data-n="<?= $okCount ?>">0</b><span class="l">Successful</span></div></div>
    <div class="stat"><div class="ic"><span class="mi">gpp_bad</span></div>
      <div><b class="count" data-n="<?= $failCount ?>">0</b><span class="l">Failed</span></div></div>
    <div class="stat"><div class="ic"><span class="mi">public</span></div>
      <div><b class="count" data-n="<?= $uniqueIps ?>">0</b><span class="l">Unique IPs</span></div></div>
    <div class="stat">
      <div class="ring">
        <svg width="76" height="76" viewBox="0 0 76 76">
          <defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#2563eb"/><stop offset="1" stop-color="#6366f1"/></linearGradient></defs>
          <circle class="bg" cx="38" cy="38" r="34"/>
          <circle class="fg" id="ringFg" cx="38" cy="38" r="34" data-rate="<?= $rate ?>"/>
        </svg>
        <span><?= $rate ?>%</span>
      </div>
      <div><span class="l">Success rate</span></div>
    </div>
  </div>

<?php if ($suspicious): ?>
  <div class="alert">
    <span class="mi">warning</span>
    <div>
      <b>Possible brute-force activity</b>
      <div style="font-size:13px;color:var(--muted)">These IPs have 3 or more failed logins in this list. Click one to filter.</div>
      <div class="chips">
<?php foreach ($suspicious as $ip => $n) {
    echo '<span class="chip" onclick="pickIp(\'' . e($ip) . '\')">' . e($ip) . " &middot; " . $n . " failed</span>";
} ?>
      </div>
    </div>
  </div>
<?php endif; ?>

  <div class="card">
    <h3><span class="mi">insights</span> Activity by hour of day</h3>
    <div class="chart">
<?php foreach ($hours as $h => $v) {
    $hOk = round(($v["ok"] / $maxHour) * 100);
    $hBad = round(($v["bad"] / $maxHour) * 100);
    echo '<div class="col" data-tip="' . $h . ':00 &mdash; ' . $v["ok"] . " ok, " . $v["bad"] . ' failed">' .
        '<div class="seg f" data-h="' . $hBad . '"></div><div class="seg o" data-h="' . $hOk . '"></div></div>';
} ?>
    </div>
    <div class="axis"><span>12 AM</span><span>6 AM</span><span>12 PM</span><span>6 PM</span><span>11 PM</span></div>
    <div class="legend"><span><i style="background:#2563eb"></i>Successful</span><span><i style="background:#dc2626"></i>Failed</span></div>
  </div>

  <div class="card">
    <div class="toolbar">
      <input id="search" placeholder="Search user, IP, note or browser..." oninput="filterRows()">
      <select id="result" onchange="filterRows()">
        <option value="all">All results</option>
        <option value="ok">Successful</option>
        <option value="fail">Failed</option>
      </select>
      <button type="button" onclick="exportCSV()"><span class="mi">download</span> Export CSV</button>
      <button type="button" id="autoBtn" onclick="toggleAuto()"><span class="mi">autorenew</span> <span id="autoTxt">Auto-refresh: off</span></button>
    </div>
    <div class="tbl">
      <table>
        <thead><tr>
          <th class="sort" data-k="ts">Time ↕</th>
          <th class="sort" data-k="user">User ↕</th>
          <th class="sort" data-k="res">Result ↕</th>
          <th>Note</th>
          <th class="sort" data-k="ip">IP ↕</th>
          <th>Browser</th>
        </tr></thead>
        <tbody id="rows">
<?php foreach ($rows as $i => $x) {
    [$br, $os] = ua_info($x["ua"]);
    $who = $x["name"] ?: $x["email"];
    $ts = strtotime($x["created"]);
    echo '<tr class="r' . ($x["ok"] ? "" : " fail") . '" style="animation-delay:' . min($i, 30) * 0.03 . 's"' .
        ' data-ts="' . (int) $ts . '" data-user="' . e(strtolower($who)) . '" data-res="' . ($x["ok"] ? "ok" : "fail") .
        '" data-ip="' . e($x["ip"]) . '" data-search="' . e(strtolower($who . " " . $x["ip"] . " " . $x["note"] . " " . $br . " " . $os)) .
        '" data-time="' . e($x["created"]) . '" data-note="' . e($x["note"]) . '" data-browser="' . e($br . " / " . $os) . '">' .
        "<td>" . e($x["created"]) . '<span class="rel"></span></td>' .
        "<td>" . e($who) . ($x["role"] ? ' <span class="role">' . e($x["role"]) . "</span>" : "") . "</td>" .
        "<td>" .
        ($x["ok"]
            ? '<span class="pill on"><span class="material-icons mi-xs">check_circle</span> success</span>'
            : '<span class="pill off"><span class="material-icons mi-xs">cancel</span> failed</span>') .
        "</td>" .
        "<td>" . e($x["note"]) . "</td>" .
        '<td><span class="ip">' . e($x["ip"]) . '</span> <button type="button" class="sm" onclick="event.stopPropagation();copyText(\'' . e($x["ip"]) . '\')"><span class="mi-xs">content_copy</span></button></td>' .
        '<td><div class="dev"><span class="mi-xs">' . ($os == "Android" || $os == "iOS" ? "smartphone" : "computer") . "</span>" . e($br) . " &middot; " . e($os) . "</div></td>" .
        "</tr>" .
        '<tr class="d"><td colspan="6"><b>Full browser string:</b> ' . e($x["ua"]) . "</td></tr>";
} ?>
        </tbody>
      </table>
      <div class="empty" id="empty">No login records match your search.</div>
    </div>
  </div>
</div>

<div class="toast" id="toast"></div>

<script>
var SERVER_NOW = <?= time() ?>;
var CLIENT_START = Math.floor(Date.now() / 1000);

// Animated counters
document.querySelectorAll('.count').forEach(function(el){
  var end = +el.dataset.n, cur = 0, step = Math.max(1, Math.ceil(end / 30));
  var t = setInterval(function(){
    cur += step;
    if (cur >= end) { cur = end; clearInterval(t); }
    el.textContent = cur;
  }, 25);
});

// Ring and chart animate in
setTimeout(function(){
  var fg = document.getElementById('ringFg');
  fg.style.strokeDashoffset = 213.6 * (1 - (+fg.dataset.rate / 100));
  document.querySelectorAll('.seg').forEach(function(s){ s.style.height = s.dataset.h + '%'; });
}, 300);

// Relative time ("5 min ago")
function ago(sec){
  if (sec < 60) return 'just now';
  if (sec < 3600) return Math.floor(sec / 60) + ' min ago';
  if (sec < 86400) return Math.floor(sec / 3600) + ' h ago';
  return Math.floor(sec / 86400) + ' d ago';
}
document.querySelectorAll('tr.r').forEach(function(r){
  r.querySelector('.rel').textContent = ago(SERVER_NOW - +r.dataset.ts);
  // Click row to show the full browser string
  r.addEventListener('click', function(){ r.nextElementSibling.classList.toggle('open'); });
});

// Search + result filter
function filterRows(){
  var q = document.getElementById('search').value.trim().toLowerCase();
  var s = document.getElementById('result').value;
  var shown = 0;
  document.querySelectorAll('tr.r').forEach(function(r){
    var ok = r.dataset.search.indexOf(q) !== -1 && (s === 'all' || r.dataset.res === s);
    r.style.display = ok ? '' : 'none';
    r.nextElementSibling.style.display = ok ? '' : 'none';
    if (ok) shown++;
  });
  document.getElementById('empty').style.display = shown ? 'none' : 'block';
}
function pickIp(ip){
  document.getElementById('search').value = ip;
  filterRows();
  document.getElementById('search').scrollIntoView({behavior:'smooth', block:'center'});
}

// Click-to-sort
var dir = {};
document.querySelectorAll('th.sort').forEach(function(th){
  th.addEventListener('click', function(){
    var k = th.dataset.k, body = document.getElementById('rows');
    dir[k] = !dir[k];
    var pairs = [];
    body.querySelectorAll('tr.r').forEach(function(r){ pairs.push([r, r.nextElementSibling]); });
    pairs.sort(function(a, b){
      var x = a[0].dataset[k], y = b[0].dataset[k];
      if (k === 'ts') { x = +x; y = +y; }
      return (x > y ? 1 : x < y ? -1 : 0) * (dir[k] ? 1 : -1);
    });
    pairs.forEach(function(p){ body.appendChild(p[0]); body.appendChild(p[1]); });
  });
});

// Export visible rows to CSV
function exportCSV(){
  var out = ['Time,User,Result,Note,IP,Browser'];
  document.querySelectorAll('tr.r').forEach(function(r){
    if (r.style.display === 'none') return;
    var cells = [r.dataset.time, r.dataset.user, r.dataset.res, r.dataset.note, r.dataset.ip, r.dataset.browser];
    out.push(cells.map(function(c){ return '"' + String(c).replace(/"/g, '""') + '"'; }).join(','));
  });
  var a = document.createElement('a');
  a.href = URL.createObjectURL(new Blob([out.join('\n')], {type:'text/csv'}));
  a.download = 'login_history.csv';
  a.click();
  toast('CSV downloaded');
}

// Auto-refresh every 30 seconds (keeps the current ?failed filter)
var autoTimer = null, left = 30;
function toggleAuto(){
  var txt = document.getElementById('autoTxt');
  if (autoTimer) { clearInterval(autoTimer); autoTimer = null; txt.textContent = 'Auto-refresh: off'; return; }
  left = 30; txt.textContent = 'Refreshing in ' + left + 's';
  autoTimer = setInterval(function(){
    left--;
    txt.textContent = 'Refreshing in ' + left + 's';
    if (left <= 0) location.reload();
  }, 1000);
}

function copyText(c){
  if (navigator.clipboard) { navigator.clipboard.writeText(c).then(function(){ toast('Copied ' + c); }); }
  else { toast(c); }
}
function toast(msg){
  var t = document.getElementById('toast');
  t.textContent = msg; t.classList.add('show');
  setTimeout(function(){ t.classList.remove('show'); }, 2000);
}
</script>
</body>
</html>