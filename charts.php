<?php // Admin analytics: standalone modern page (no top bar / nav buttons)
require "config.php";
need("admin");

$range = (int) ($_GET["range"] ?? 6);
if (!in_array($range, [3, 6, 12], true)) {
    $range = 6;
}

$m = array_reverse(
    $pdo
        ->query(
            "SELECT DATE_FORMAT(MIN(created),'%b %y') l, COUNT(*) n,
                    SUM(CASE WHEN paid=1 THEN price ELSE 0 END) inc,
                    SUM(CASE WHEN paid=1 THEN 0 ELSE price END) pend
             FROM jobs
             GROUP BY YEAR(created),MONTH(created)
             ORDER BY YEAR(created) DESC,MONTH(created) DESC
             LIMIT $range",
        )
        ->fetchAll(),
);
$st = $pdo->query("SELECT status l,COUNT(*) n FROM jobs GROUP BY status")->fetchAll();

$totJobs = (int) array_sum(array_column($m, "n"));
$totInc = (float) array_sum(array_column($m, "inc"));
$totPend = (float) array_sum(array_column($m, "pend"));
$avg = $totJobs ? $totInc / $totJobs : 0;
$collect = $totInc + $totPend > 0 ? round(($totInc / ($totInc + $totPend)) * 100) : 0;
$cnt = count($m);
$growth = null;
if ($cnt >= 2 && $m[$cnt - 2]["n"] > 0) {
    $growth = round((($m[$cnt - 1]["n"] - $m[$cnt - 2]["n"]) / $m[$cnt - 2]["n"]) * 100);
}
$bestInc = $bestJobs = null;
foreach ($m as $r) {
    if (!$bestInc || $r["inc"] > $bestInc["inc"]) $bestInc = $r;
    if (!$bestJobs || $r["n"] > $bestJobs["n"]) $bestJobs = $r;
}

$palette = ["#22d3ee", "#fbbf24", "#a78bfa", "#34d399", "#f87171", "#60a5fa", "#f472b6", "#facc15"];

function trend($rows, $k, $col, $pre = "", $id = "")
{
    $n = count($rows);
    $mx = max(1, max(array_column($rows, $k) ?: [1]));
    echo '<div class="card" data-chart data-name="' . $id . '">';
    echo '<div class="toggle"><button type="button" class="on" data-mode="bars"><span class="material-icons">bar_chart</span>Bars</button><button type="button" data-mode="line"><span class="material-icons">show_chart</span>Line</button></div>';
    echo '<div class="bars">';
    foreach ($rows as $i => $r) {
        $h = max(5, round(($r[$k] / $mx) * 150));
        echo '<div class="col" style="--d:' . $i * 80 . 'ms"><span class="tip">' . $pre . number_format((float) $r[$k]) . '</span><div class="bar" style="--h:' . $h . "px;--c:" . $col . '"></div><small>' . e($r["l"]) . "</small></div>";
    }
    echo "</div>";
    $W = 600; $H = 190; $pts = [];
    foreach ($rows as $i => $r) {
        $x = $n > 1 ? 20 + ($i * ($W - 40)) / ($n - 1) : $W / 2;
        $y = $H - 30 - ($r[$k] / $mx) * ($H - 70);
        $pts[] = [round($x, 1), round($y, 1), $r];
    }
    $poly = implode(" ", array_map(fn($p) => $p[0] . "," . $p[1], $pts));
    $area = "20," . ($H - 30) . " " . $poly . " " . end($pts)[0] . "," . ($H - 30);
    echo '<div class="line" style="display:none"><svg viewBox="0 0 ' . $W . " " . $H . '" preserveAspectRatio="none">';
    echo '<defs><linearGradient id="g' . $id . '" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="' . $col . '" stop-opacity=".4"/><stop offset="1" stop-color="' . $col . '" stop-opacity="0"/></linearGradient></defs>';
    echo '<polygon points="' . $area . '" fill="url(#g' . $id . ')"/>';
    echo '<polyline class="path" points="' . $poly . '" fill="none" stroke="' . $col . '" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>';
    foreach ($pts as $p) {
        echo '<circle class="dot" cx="' . $p[0] . '" cy="' . $p[1] . '" r="5" fill="#0b1220" stroke="' . $col . '" stroke-width="3"><title>' . e($p[2]["l"]) . ": " . $pre . number_format((float) $p[2][$k]) . "</title></circle>";
        echo '<text x="' . $p[0] . '" y="' . ($H - 8) . '" text-anchor="middle" font-size="11" fill="currentColor" opacity=".6">' . e($p[2]["l"]) . "</text>";
    }
    echo "</svg></div></div>";
}
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Analytics</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/icon?family=Material+Icons">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap">
<style>
:root{--bg:#f1f5f9;--fg:#0f172a;--card:rgba(255,255,255,.75);--bd:rgba(15,23,42,.08);--mut:#64748b;--chip:#e2e8f0;--hole:#fff}
[data-theme=dark]{--bg:#070b16;--fg:#e5ecf6;--card:rgba(20,28,48,.65);--bd:rgba(255,255,255,.08);--mut:#8ea0bd;--chip:rgba(255,255,255,.07);--hole:#111a2e}
*{box-sizing:border-box}
body{margin:0;font-family:Inter,system-ui,sans-serif;background:var(--bg);color:var(--fg);min-height:100vh;overflow-x:hidden;transition:background .4s,color .4s}
.blob{position:fixed;border-radius:50%;filter:blur(90px);opacity:.35;z-index:0;animation:drift 18s ease-in-out infinite alternate;pointer-events:none}
.b1{width:420px;height:420px;background:#22d3ee;top:-120px;left:-100px}
.b2{width:380px;height:380px;background:#a78bfa;bottom:-120px;right:-80px;animation-delay:-6s}
.b3{width:300px;height:300px;background:#fbbf24;top:40%;left:55%;opacity:.18;animation-delay:-11s}
.wrap{position:relative;z-index:1;max-width:1100px;margin:0 auto;padding:34px 18px 60px}
header{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:14px;margin-bottom:26px;animation:up .6s both}
h1{margin:0;font-size:30px;font-weight:800;letter-spacing:-.5px;background:linear-gradient(90deg,#22d3ee,#a78bfa,#f472b6,#22d3ee);background-size:300% 100%;-webkit-background-clip:text;background-clip:text;color:transparent;animation:shine 6s linear infinite}
header p{margin:4px 0 0;color:var(--mut);font-size:14px}
.tools{display:flex;gap:10px;align-items:center;flex-wrap:wrap}
.range{display:inline-flex;background:var(--chip);border-radius:30px;padding:4px}
.range a{padding:7px 16px;border-radius:30px;text-decoration:none;color:var(--mut);font-size:14px;font-weight:600;transition:.25s}
.range a.on{background:linear-gradient(135deg,#06b6d4,#8b5cf6);color:#fff;box-shadow:0 4px 14px rgba(99,102,241,.45)}
.ico{width:40px;height:40px;border-radius:50%;border:0;background:var(--chip);color:var(--fg);cursor:pointer;display:grid;place-items:center;transition:.3s}
.ico:hover{transform:rotate(20deg) scale(1.1)}
.back{text-decoration:none;flex:none;background:linear-gradient(135deg,#06b6d4,#8b5cf6);color:#fff;box-shadow:0 6px 16px rgba(99,102,241,.45)}
.back:hover{transform:translateX(-5px) scale(1.08)}
h2{display:flex;align-items:center;gap:8px;font-size:18px;margin:30px 0 10px;animation:up .6s both}
h2 .material-icons{color:#22d3ee}
.kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:16px}
.kpi{position:relative;overflow:hidden;border-radius:22px;padding:20px;color:#fff;box-shadow:0 12px 30px rgba(0,0,0,.2);animation:up .6s both;transition:transform .3s}
.kpi:hover{transform:translateY(-6px) scale(1.02)}
.kpi:nth-child(1){background:linear-gradient(135deg,#0891b2,#22d3ee);animation-delay:.05s}
.kpi:nth-child(2){background:linear-gradient(135deg,#ea580c,#fbbf24);animation-delay:.15s}
.kpi:nth-child(3){background:linear-gradient(135deg,#7c3aed,#c4b5fd);animation-delay:.25s}
.kpi:nth-child(4){background:linear-gradient(135deg,#059669,#6ee7b7);animation-delay:.35s}
.kpi small{display:block;font-size:13px;opacity:.92}
.kpi b{display:block;font-size:32px;font-weight:800;margin-top:4px}
.kpi i{font-style:normal;font-size:12px;background:rgba(255,255,255,.25);padding:3px 9px;border-radius:20px;display:inline-block;margin-top:8px}
.kpi .material-icons{position:absolute;right:-8px;bottom:-14px;font-size:90px;opacity:.18;animation:float 4s ease-in-out infinite}
.card{position:relative;background:var(--card);backdrop-filter:blur(14px);-webkit-backdrop-filter:blur(14px);border:1px solid var(--bd);border-radius:24px;padding:22px;box-shadow:0 10px 34px rgba(0,0,0,.12);animation:up .7s both}
.grid2{display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:18px}
.toggle{display:flex;justify-content:flex-end;gap:6px;margin-bottom:8px}
.toggle button{display:flex;align-items:center;gap:4px;border:0;background:var(--chip);color:var(--mut);border-radius:20px;padding:5px 12px;cursor:pointer;font:600 13px Inter;transition:.25s}
.toggle button .material-icons{font-size:17px}
.toggle button.on{background:linear-gradient(135deg,#06b6d4,#8b5cf6);color:#fff}
.bars{display:flex;align-items:flex-end;gap:14px;height:210px;border-bottom:2px solid var(--bd);margin-bottom:30px}
.col{flex:1;position:relative;display:flex;flex-direction:column;justify-content:flex-end;align-items:center;height:100%}
.col small{position:absolute;bottom:-24px;color:var(--mut);font-size:12px;white-space:nowrap}
.bar{width:100%;max-width:64px;height:0;border-radius:12px 12px 0 0;background:linear-gradient(180deg,var(--c),color-mix(in srgb,var(--c) 40%,transparent));box-shadow:0 0 22px color-mix(in srgb,var(--c) 45%,transparent);animation:grow .9s cubic-bezier(.2,.9,.3,1.2) forwards;animation-delay:var(--d);transition:filter .2s,transform .2s}
.col:hover .bar{filter:brightness(1.2);transform:scaleX(1.1)}
.tip{font-size:12px;font-weight:700;background:var(--chip);padding:2px 9px;border-radius:12px;margin-bottom:6px;opacity:0;animation:fade .5s forwards;animation-delay:calc(var(--d) + .6s)}
.line{color:var(--fg)}.line svg{width:100%;height:210px;overflow:visible}
.path{stroke-dasharray:1500;stroke-dashoffset:1500;animation:draw 1.6s ease forwards}
.dot{opacity:0;animation:fade .4s forwards;animation-delay:1.1s;transition:r .2s}.dot:hover{r:8}
.split{display:flex;flex-wrap:wrap;align-items:center;gap:34px;justify-content:center}
.donut{width:210px;height:210px;border-radius:50%;position:relative;animation:spin 1.2s cubic-bezier(.2,.8,.2,1) both}
.donut:after{content:attr(data-total);position:absolute;inset:36px;background:var(--hole);border-radius:50%;display:grid;place-items:center;font-size:28px;font-weight:800}
.legend{display:grid;gap:10px;min-width:230px}
.legend div{display:flex;align-items:center;gap:10px;padding:9px 13px;border-radius:14px;background:var(--chip);animation:up .5s both;transition:transform .2s}
.legend div:hover{transform:translateX(7px)}
.legend span{width:13px;height:13px;border-radius:50%}
.legend em{margin-left:auto;font-style:normal;font-weight:700}
.goal{display:flex;align-items:center;gap:22px;flex-wrap:wrap;justify-content:center}
.ring{position:relative;width:150px;height:150px}
.ring svg{transform:rotate(-90deg)}
.ring circle{fill:none;stroke-width:13;stroke-linecap:round}
.ring .tr{stroke:var(--chip)}
.ring .fg{stroke:url(#rg);stroke-dasharray:408;stroke-dashoffset:408;transition:stroke-dashoffset 1.6s cubic-bezier(.2,.8,.2,1)}
.ring b{position:absolute;inset:0;display:grid;place-items:center;font-size:26px;font-weight:800}
.goal p{margin:2px 0;color:var(--mut);font-size:14px}.goal strong{color:var(--fg);font-size:20px}
.btn{display:inline-flex;align-items:center;gap:6px;margin-top:8px;border:0;border-radius:30px;padding:8px 16px;background:linear-gradient(135deg,#06b6d4,#8b5cf6);color:#fff;font:600 13px Inter;cursor:pointer;transition:.25s;box-shadow:0 6px 16px rgba(99,102,241,.4)}
.btn:hover{transform:translateY(-3px)}
.btn .material-icons{font-size:17px}
.ins{display:grid;gap:12px}
.ins div{display:flex;gap:12px;align-items:center;padding:12px 14px;border-radius:16px;background:var(--chip);animation:up .6s both;transition:transform .2s}
.ins div:hover{transform:translateX(6px)}
.ins .material-icons{width:40px;height:40px;border-radius:12px;display:grid;place-items:center;color:#fff;background:linear-gradient(135deg,#06b6d4,#8b5cf6)}
.ins small{display:block;color:var(--mut);font-size:12px}.ins b{font-size:15px}
.empty{text-align:center;color:var(--mut);padding:30px}
@keyframes up{from{opacity:0;transform:translateY(26px)}to{opacity:1;transform:none}}
@keyframes grow{to{height:var(--h)}}
@keyframes fade{to{opacity:1}}
@keyframes draw{to{stroke-dashoffset:0}}
@keyframes float{50%{transform:translateY(-8px) rotate(6deg)}}
@keyframes spin{from{transform:rotate(-180deg) scale(.6);opacity:0}to{transform:none;opacity:1}}
@keyframes drift{to{transform:translate(70px,50px) scale(1.15)}}
@keyframes shine{to{background-position:300% 0}}
@media(max-width:600px){.bars{gap:6px}.kpi b{font-size:26px}h1{font-size:24px}}
@media print{.blob,.tools{display:none}}
</style>
</head>
<body>
<div class="blob b1"></div><div class="blob b2"></div><div class="blob b3"></div>
<div class="wrap">

<header>
  <div style="display:flex;align-items:center;gap:14px">
    <a href="index.php" class="ico back" id="back" title="Back"><span class="material-icons">arrow_back</span></a>
    <div><h1>Analytics</h1><p>Jobs, income and status overview</p></div>
  </div>
  <div class="tools">
    <div class="range"><?php foreach ([3, 6, 12] as $r): ?><a href="?range=<?= $r ?>" class="<?= $r === $range ? "on" : "" ?>"><?= $r ?>M</a><?php endforeach; ?></div>
    <button class="ico" id="theme" title="Toggle theme"><span class="material-icons">dark_mode</span></button>
  </div>
</header>

<div class="kpis">
  <div class="kpi"><small>Total jobs</small><b data-count="<?= $totJobs ?>">0</b><?php if ($growth !== null): ?><i><?= $growth >= 0 ? "▲" : "▼" ?> <?= abs($growth) ?>% vs last month</i><?php endif; ?><span class="material-icons">work</span></div>
  <div class="kpi"><small>Income received</small><b data-count="<?= (int) $totInc ?>" data-pre="₹">₹0</b><span class="material-icons">payments</span></div>
  <div class="kpi"><small>Pending payment</small><b data-count="<?= (int) $totPend ?>" data-pre="₹">₹0</b><span class="material-icons">hourglass_top</span></div>
  <div class="kpi"><small>Avg. per job</small><b data-count="<?= (int) round($avg) ?>" data-pre="₹">₹0</b><span class="material-icons">trending_up</span></div>
</div>

<div class="grid2" style="margin-top:30px">
  <div>
    <h2 style="margin-top:0"><span class="material-icons">flag</span> Income goal</h2>
    <div class="card goal">
      <div class="ring">
        <svg width="150" height="150" viewBox="0 0 150 150"><defs><linearGradient id="rg"><stop offset="0" stop-color="#22d3ee"/><stop offset="1" stop-color="#a78bfa"/></linearGradient></defs>
          <circle class="tr" cx="75" cy="75" r="65"/><circle class="fg" id="ringfg" cx="75" cy="75" r="65"/></svg>
        <b id="ringtxt">0%</b>
      </div>
      <div>
        <p>Target (<?= $range ?> months)</p><strong id="goalval">₹0</strong>
        <p>Collected <strong style="font-size:15px">₹<?= number_format($totInc) ?></strong></p>
        <p>Collection rate <strong style="font-size:15px"><?= $collect ?>%</strong></p>
        <button class="btn" id="setgoal"><span class="material-icons">edit</span>Set target</button>
      </div>
    </div>
  </div>
  <div>
    <h2 style="margin-top:0"><span class="material-icons">lightbulb</span> Insights</h2>
    <div class="card ins">
      <?php if ($bestInc): ?>
      <div><span class="material-icons">emoji_events</span><span><small>Best income month</small><b><?= e($bestInc["l"]) ?> · ₹<?= number_format((float) $bestInc["inc"]) ?></b></span></div>
      <div><span class="material-icons">local_fire_department</span><span><small>Busiest month</small><b><?= e($bestJobs["l"]) ?> · <?= (int) $bestJobs["n"] ?> jobs</b></span></div>
      <div><span class="material-icons">verified</span><span><small>Payments collected</small><b><?= $collect ?>% of billed amount</b></span></div>
      <?php else: ?><div class="empty">No data yet</div><?php endif; ?>
    </div>
  </div>
</div>

<h2><span class="material-icons">work</span> Jobs per month</h2>
<?php $m ? trend($m, "n", "#22d3ee", "", "jobs") : print '<div class="card empty">No data yet</div>'; ?>

<h2><span class="material-icons">payments</span> Income per month</h2>
<?php $m ? trend($m, "inc", "#fbbf24", "₹", "inc") : print '<div class="card empty">No data yet</div>'; ?>

<h2><span class="material-icons">assignment</span> Jobs by status</h2>
<div class="card">
<?php if ($st):
    $sum = max(1, array_sum(array_column($st, "n")));
    $acc = 0; $stops = [];
    foreach ($st as $i => $r) {
        $from = $acc; $acc += ($r["n"] / $sum) * 100;
        $stops[] = $palette[$i % count($palette)] . " " . round($from, 2) . "% " . round($acc, 2) . "%";
    } ?>
  <div class="split">
    <div class="donut" data-total="<?= (int) $sum ?>" style="background:conic-gradient(<?= implode(",", $stops) ?>)"></div>
    <div class="legend"><?php foreach ($st as $i => $r): ?>
      <div style="animation-delay:<?= 0.3 + $i * 0.1 ?>s"><span style="background:<?= $palette[$i % count($palette)] ?>"></span><?= e(ucfirst($r["l"])) ?><em><?= (int) $r["n"] ?> · <?= round(($r["n"] / $sum) * 100) ?>%</em></div>
    <?php endforeach; ?></div>
  </div>
<?php else: ?><div class="empty">No jobs yet</div><?php endif; ?>
</div>

<div style="text-align:center;margin-top:30px"><button class="btn" id="csv"><span class="material-icons">download</span>Export CSV</button></div>

</div>

<script>
var DATA = <?= json_encode(array_map(fn($r) => ["month" => $r["l"], "jobs" => (int) $r["n"], "income" => (float) $r["inc"], "pending" => (float) $r["pend"]], $m)) ?>;
var INC = <?= json_encode($totInc) ?>, RANGE = <?= $range ?>;

function ls(k, v){ try { if (v === undefined) return localStorage.getItem(k); localStorage.setItem(k, v); } catch (e) {} return null; }

// Back button: return to the previous page if there is one, otherwise use the link's href
document.getElementById('back').onclick = function(e){
  if (document.referrer && history.length > 1) { e.preventDefault(); history.back(); }
};

// Theme
var root = document.documentElement, ti = document.querySelector('#theme .material-icons');
function setTheme(t){ root.setAttribute('data-theme', t); ti.textContent = t === 'dark' ? 'light_mode' : 'dark_mode'; ls('ch-theme', t); }
setTheme(ls('ch-theme') || 'dark');
document.getElementById('theme').onclick = function(){ setTheme(root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark'); };

// KPI count-up
document.querySelectorAll('[data-count]').forEach(function (el) {
  var end = +el.dataset.count, pre = el.dataset.pre || '', t0 = null;
  (function step(t){ t0 = t0 || t; var p = Math.min((t - t0) / 1300, 1), v = Math.round(end * (1 - Math.pow(1 - p, 3)));
    el.textContent = pre + v.toLocaleString('en-IN'); if (p < 1) requestAnimationFrame(step); })(performance.now());
});

// Bars <-> line toggle
document.querySelectorAll('[data-chart]').forEach(function (card) {
  var bars = card.querySelector('.bars'), line = card.querySelector('.line');
  card.querySelectorAll('[data-mode]').forEach(function (b) {
    b.onclick = function () {
      card.querySelectorAll('[data-mode]').forEach(function (x) { x.classList.toggle('on', x === b); });
      var show = b.dataset.mode === 'bars' ? bars : line, hide = show === bars ? line : bars;
      hide.style.display = 'none'; show.style.display = '';
      show.querySelectorAll('.bar,.path,.dot,.tip').forEach(function (n) { n.style.animation = 'none'; void n.offsetWidth; n.style.animation = ''; });
    };
  });
});

// Income goal ring (target saved in this browser)
function drawGoal(){
  var target = +(ls('ch-goal-' + RANGE) || 0);
  document.getElementById('goalval').textContent = target ? '₹' + target.toLocaleString('en-IN') : 'Not set';
  var pct = target ? Math.min(100, Math.round(INC / target * 100)) : 0;
  setTimeout(function(){ document.getElementById('ringfg').style.strokeDashoffset = 408 - 408 * pct / 100; }, 200);
  document.getElementById('ringtxt').textContent = pct + '%';
}
document.getElementById('setgoal').onclick = function(){
  var v = prompt('Income target for the last ' + RANGE + ' months (₹):', ls('ch-goal-' + RANGE) || '');
  if (v !== null && !isNaN(+v) && +v >= 0) { ls('ch-goal-' + RANGE, String(+v)); drawGoal(); }
};
drawGoal();

// CSV export
document.getElementById('csv').onclick = function(){
  var rows = [['Month','Jobs','Income','Pending']].concat(DATA.map(function(r){ return [r.month, r.jobs, r.income, r.pending]; }));
  var blob = new Blob([rows.map(function(r){ return r.join(','); }).join('\n')], {type:'text/csv'});
  var a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = 'analytics-' + RANGE + 'm.csv'; a.click();
};
</script>
</body>
</html>