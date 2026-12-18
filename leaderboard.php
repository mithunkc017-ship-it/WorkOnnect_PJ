<?php // Leaderboard: top workers of this month (completed jobs, then rating). #1 is "Worker of the Month"
require "config.php";
$s = $pdo->query(
    "SELECT u.id,u.name,u.skill,u.verified,(SELECT COUNT(*) FROM jobs j WHERE j.worker_id=u.id AND j.status='completed' AND MONTH(COALESCE(j.done_at,j.created))=MONTH(NOW()) AND YEAR(COALESCE(j.done_at,j.created))=YEAR(NOW())) m,(SELECT ROUND(AVG(stars),1) FROM reviews WHERE worker_id=u.id) r FROM users u WHERE u.role='worker' HAVING m>0 ORDER BY m DESC,r DESC LIMIT 10",
);
$rows = $s->fetchAll();
$total = count($rows);
$maxJobs = 1;
$sumJobs = 0;
$rated = 0;
$sumRate = 0;
foreach ($rows as $w) {
    $maxJobs = max($maxJobs, (int) $w["m"]);
    $sumJobs += (int) $w["m"];
    if ($w["r"]) {
        $rated++;
        $sumRate += (float) $w["r"];
    }
}
$avgRate = $rated ? round($sumRate / $rated, 1) : 0;
$daysLeft = (int) date("t") - (int) date("j");
$icons = ["workspace_premium", "military_tech", "sports"];

// Star row (filled portion based on rating)
function lb_stars($r)
{
    if (!$r) {
        return '<span class="norate">no rating</span>';
    }
    $pct = max(0, min(100, ((float) $r / 5) * 100));
    $five = str_repeat('<span class="material-icons">star</span>', 5);
    return '<span class="stars"><span class="base">' . $five .
        '</span><span class="fill" data-w="' . $pct . '">' . $five .
        '</span></span> <b>' . e($r) . "</b>";
}
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Leaderboard</title>
<link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&family=Space+Grotesk:wght@500;700&display=swap" rel="stylesheet">
<style>
:root{
  --bg:#f4f7fe; --card:#ffffff; --text:#0f172a; --muted:#64748b; --line:#e2e8f0;
  --blue:#2563eb; --blue-d:#1d4ed8; --gold:#f59e0b; --silver:#94a3b8; --bronze:#c2763a; --ok:#16a34a;
}
@media (prefers-color-scheme: dark){
  :root{ --bg:#0a1020; --card:#111a30; --text:#e2e8f0; --muted:#94a3b8; --line:#1e293b; }
}
*{box-sizing:border-box;margin:0}
body{font-family:Poppins,system-ui,sans-serif;color:var(--text);min-height:100vh;background:var(--bg);position:relative;overflow-x:hidden}
.mi{font-family:'Material Icons';font-size:22px;vertical-align:middle;font-style:normal}
.mi-xs{font-family:'Material Icons';font-size:16px;vertical-align:middle;font-style:normal}

.blob{position:fixed;border-radius:50%;filter:blur(80px);opacity:.33;z-index:0;pointer-events:none;animation:float 12s ease-in-out infinite}
.b1{width:340px;height:340px;background:#3b82f6;top:-80px;left:-80px}
.b2{width:300px;height:300px;background:#6366f1;bottom:-80px;right:-60px;animation-delay:-5s}
.b3{width:220px;height:220px;background:#f59e0b;top:40%;right:-80px;opacity:.15;animation-delay:-8s}
@keyframes float{0%,100%{transform:translate(0,0)}50%{transform:translate(40px,30px)}}
#fx{position:fixed;inset:0;pointer-events:none;z-index:200}

.wrap{position:relative;z-index:1;max-width:1000px;margin:0 auto;padding:28px 20px 70px}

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

/* Hero */
.hero{text-align:center;margin:10px 0 26px;animation:slideDown .6s both}
.hero .trophy{font-size:64px;color:var(--gold);display:inline-block;animation:bob 2.6s ease-in-out infinite;
  filter:drop-shadow(0 8px 14px rgba(245,158,11,.45))}
.hero h2{font-family:'Space Grotesk',sans-serif;font-size:36px;line-height:1.15;margin-top:4px}
.hero h2 span{background:linear-gradient(120deg,#2563eb,#6366f1,#2563eb);background-size:200% 100%;
  -webkit-background-clip:text;background-clip:text;color:transparent;animation:shine 5s linear infinite}
.hero p{color:var(--muted);margin-top:6px}
.chipmonth{display:inline-flex;gap:6px;align-items:center;margin-top:12px;padding:6px 14px;border-radius:999px;
  background:rgba(37,99,235,.12);color:var(--blue);font-weight:600;font-size:13px}
@keyframes bob{0%,100%{transform:translateY(0) rotate(-3deg)}50%{transform:translateY(-8px) rotate(3deg)}}
@keyframes shine{to{background-position:-200% 0}}

/* Buttons: always blue */
button,.btn{background:var(--blue);color:#fff;border:0;border-radius:12px;padding:10px 16px;font:inherit;font-weight:500;cursor:pointer;
  display:inline-flex;gap:6px;align-items:center;text-decoration:none;transition:all .2s}
button:hover,.btn:hover{background:var(--blue-d);transform:translateY(-2px);box-shadow:0 8px 18px rgba(37,99,235,.4)}
button:active,.btn:active{transform:scale(.96)}

/* Stats */
.stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:16px;margin-bottom:24px}
.stat{background:var(--card);border:1px solid var(--line);border-radius:18px;padding:16px;display:flex;gap:14px;align-items:center;
  animation:rise .6s both;transition:transform .25s,box-shadow .25s}
.stat:nth-child(2){animation-delay:.08s}.stat:nth-child(3){animation-delay:.16s}.stat:nth-child(4){animation-delay:.24s}
.stat:hover{transform:translateY(-4px);box-shadow:0 14px 30px rgba(37,99,235,.18)}
.stat .ic{width:46px;height:46px;border-radius:14px;background:linear-gradient(135deg,#2563eb,#6366f1);color:#fff;display:grid;place-items:center;flex:none}
.stat b{font-family:'Space Grotesk',sans-serif;font-size:26px;display:block;line-height:1.1}
.stat .l{color:var(--muted);font-size:13px}

/* Podium */
.podium{display:grid;grid-template-columns:1fr 1.15fr 1fr;gap:16px;align-items:end;margin-bottom:28px}
.pc{background:var(--card);border:1px solid var(--line);border-radius:22px;padding:22px 16px 18px;text-align:center;position:relative;
  animation:rise .7s both;transition:transform .3s,box-shadow .3s}
.pc:hover{transform:translateY(-8px);box-shadow:0 18px 40px rgba(37,99,235,.22)}
.pc.p1{order:2;padding-top:34px;border-color:var(--gold);box-shadow:0 12px 36px rgba(245,158,11,.25);animation-delay:.2s}
.pc.p2{order:1;animation-delay:.1s}
.pc.p3{order:3;animation-delay:.3s}
.medal{width:62px;height:62px;border-radius:50%;margin:0 auto 10px;display:grid;place-items:center;color:#fff;
  box-shadow:0 8px 18px rgba(0,0,0,.2)}
.medal .material-icons{font-size:32px}
.p1 .medal{background:linear-gradient(135deg,#fbbf24,#f59e0b);width:76px;height:76px;animation:pulseG 2.2s ease-out infinite}
.p1 .medal .material-icons{font-size:42px}
.p2 .medal{background:linear-gradient(135deg,#cbd5e1,#94a3b8)}
.p3 .medal{background:linear-gradient(135deg,#e0a46b,#c2763a)}
@keyframes pulseG{0%{box-shadow:0 0 0 0 rgba(245,158,11,.6)}100%{box-shadow:0 0 0 18px rgba(245,158,11,0)}}
.crown{position:absolute;top:-22px;left:50%;transform:translateX(-50%);font-size:40px;color:var(--gold);
  filter:drop-shadow(0 4px 8px rgba(245,158,11,.5));animation:bob 2.4s ease-in-out infinite}
.rank{font-family:'Space Grotesk',sans-serif;font-size:13px;letter-spacing:.1em;text-transform:uppercase;color:var(--muted)}
.pc h3,.row h3{font-family:'Space Grotesk',sans-serif;font-size:19px;margin:4px 0}
.pc h3 a,.row h3 a{color:var(--text);text-decoration:none;transition:color .2s}
.pc h3 a:hover,.row h3 a:hover{color:var(--blue)}
.ok{display:inline-flex;gap:4px;align-items:center;background:rgba(22,163,74,.15);color:var(--ok);padding:4px 12px;border-radius:999px;
  font-size:12px;font-weight:600;margin:6px 0}
.skill{color:var(--muted);font-size:14px}
.jobs{font-family:'Space Grotesk',sans-serif;font-size:30px;font-weight:700;color:var(--blue);margin-top:8px;line-height:1}
.jobs small{display:block;font-family:Poppins,sans-serif;font-size:12px;color:var(--muted);font-weight:400;margin-top:2px}
.pc .prog{margin-top:12px}

/* Stars */
.stars{position:relative;display:inline-block;vertical-align:middle;line-height:0}
.stars .material-icons{font-size:17px}
.stars .base{color:var(--line)}
.stars .fill{position:absolute;left:0;top:0;white-space:nowrap;overflow:hidden;width:0;color:var(--gold);transition:width 1.2s ease}
.stars .base,.stars .fill{display:inline-block;white-space:nowrap}
.norate{color:var(--muted);font-size:13px}
.rate{margin-top:8px;font-size:14px}

/* Progress bar */
.prog{height:7px;background:var(--line);border-radius:7px;overflow:hidden}
.prog i{display:block;height:100%;width:0;background:linear-gradient(90deg,#2563eb,#6366f1);border-radius:7px;transition:width 1.2s ease}

/* Toolbar */
.toolbar{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:16px;align-items:center;animation:rise .6s both .15s}
.searchbox{position:relative;flex:1;min-width:220px;display:flex;align-items:center;border-radius:999px;
  background:var(--card);border:1px solid var(--line);padding:3px;transition:all .3s}
.searchbox:focus-within{border-color:var(--blue);box-shadow:0 8px 26px rgba(37,99,235,.25);transform:translateY(-2px)}
.searchbox .sico{width:38px;height:38px;border-radius:50%;display:grid;place-items:center;flex:none;
  background:linear-gradient(135deg,#2563eb,#6366f1);color:#fff;transition:transform .35s}
.searchbox:focus-within .sico{transform:rotate(90deg) scale(1.08)}
.searchbox input{flex:1;min-width:0;border:0;background:transparent;padding:10px 12px;font:inherit;color:var(--text);outline:none}
.searchbox input::placeholder{color:var(--muted)}
.searchbox .clr{width:30px;height:30px;padding:0;border-radius:50%;margin-right:6px;justify-content:center;transform:scale(0);opacity:0;transition:all .25s}
.searchbox.has .clr{transform:scale(1);opacity:1}
.sinfo{font-size:12px;color:var(--muted);margin:0 0 8px 8px;min-height:16px}

/* Ranked list */
.row{display:flex;gap:16px;align-items:center;background:var(--card);border:1px solid var(--line);border-radius:18px;
  padding:14px 18px;margin-bottom:12px;animation:slideIn .5s both;transition:transform .25s,box-shadow .25s,border-color .25s}
.row:hover{transform:translateX(6px);box-shadow:0 10px 26px rgba(37,99,235,.18);border-color:var(--blue)}
.row .no{flex:none;width:46px;height:46px;border-radius:14px;background:linear-gradient(135deg,#2563eb,#6366f1);color:#fff;
  display:grid;place-items:center;font-family:'Space Grotesk',sans-serif;font-weight:700;font-size:17px;transition:transform .3s}
.row:hover .no{transform:rotate(-8deg) scale(1.1)}
.row .mid{flex:1;min-width:0}
.row .mid .prog{margin-top:8px;max-width:340px}
.row .right{text-align:right;flex:none}
.row .jobs{font-size:24px;margin-top:0}
.empty{text-align:center;color:var(--muted);padding:44px 10px;animation:rise .6s both}
.empty .mi{font-size:64px;color:var(--blue);opacity:.6;display:block;animation:bob 2.6s ease-in-out infinite}
.nomatch{display:none;text-align:center;color:var(--muted);padding:28px}
.nomatch.show{display:block}

.toast{position:fixed;bottom:24px;right:24px;background:var(--blue);color:#fff;padding:12px 18px;border-radius:12px;
  opacity:0;transform:translateY(20px);transition:all .3s;pointer-events:none;z-index:300}
.toast.show{opacity:1;transform:none}

@keyframes rise{from{opacity:0;transform:translateY(26px)}to{opacity:1;transform:none}}
@keyframes slideDown{from{opacity:0;transform:translateY(-14px)}to{opacity:1;transform:none}}
@keyframes slideIn{from{opacity:0;transform:translateX(-24px)}to{opacity:1;transform:none}}
@media(max-width:700px){
  .podium{grid-template-columns:1fr}
  .pc.p1{order:1}.pc.p2{order:2}.pc.p3{order:3}
  .hero h2{font-size:28px}
  .row{flex-wrap:wrap}.row .right{text-align:left}
}
@media (prefers-reduced-motion: reduce){*{animation-duration:.01ms!important;transition-duration:.01ms!important}}
</style>
</head>
<body>
<div class="blob b1"></div><div class="blob b2"></div><div class="blob b3"></div>
<canvas id="fx"></canvas>

<div class="wrap">
  <div class="back">
    <a class="backbtn" href="index.php" onclick="if(history.length>1){history.back();return false;}">
      <span class="circle"><span class="mi">arrow_back</span></span> Back
    </a>
  </div>

  <div class="hero">
    <span class="material-icons trophy">emoji_events</span>
    <h2><span>Top Workers This Month</span></h2>
    <p>Ranked by completed jobs, then by rating.</p>
    <div class="chipmonth"><span class="mi-xs">event</span> <?= date("F Y") ?>
      &middot; <?= $daysLeft ?> day<?= $daysLeft == 1 ? "" : "s" ?> left</div>
  </div>

<?php if ($rows): ?>
  <div class="stats">
    <div class="stat"><div class="ic"><span class="mi">groups</span></div>
      <div><b class="num" data-n="<?= $total ?>">0</b><span class="l">Ranked workers</span></div></div>
    <div class="stat"><div class="ic"><span class="mi">task_alt</span></div>
      <div><b class="num" data-n="<?= $sumJobs ?>">0</b><span class="l">Jobs completed</span></div></div>
    <div class="stat"><div class="ic"><span class="mi">star</span></div>
      <div><b class="num" data-n="<?= $avgRate ?>" data-d="1">0</b><span class="l">Average rating</span></div></div>
    <div class="stat"><div class="ic"><span class="mi">bolt</span></div>
      <div><b class="num" data-n="<?= $maxJobs ?>">0</b><span class="l">Top worker's jobs</span></div></div>
  </div>

  <div class="podium">
<?php foreach (array_slice($rows, 0, 3) as $i => $w) {
    $pct = round(((int) $w["m"] / $maxJobs) * 100);
    echo '<div class="pc p' . ($i + 1) . ' item" data-q="' . e(strtolower($w["name"] . " " . $w["skill"])) . '">' .
        ($i == 0 ? '<span class="material-icons crown">emoji_events</span>' : "") .
        '<div class="medal"><span class="material-icons mi-xs">' . $icons[$i] . "</span></div>" .
        '<div class="rank">#' . ($i + 1) . "</div>" .
        '<h3><a href="worker.php?id=' . $w["id"] . '">' . e($w["name"]) . "</a></h3>" .
        ($i == 0
            ? '<span class="ok"><span class="material-icons mi-xs">emoji_events</span> Worker of the Month</span><br>'
            : "") .
        '<div class="skill">' . e($w["skill"]) . " " . badge($w["verified"]) . "</div>" .
        '<div class="jobs">' . $w["m"] . "<small>jobs completed</small></div>" .
        '<div class="rate">' . lb_stars($w["r"]) . "</div>" .
        '<div class="prog"><i data-w="' . $pct . '"></i></div></div>';
} ?>
  </div>

  <div class="toolbar">
    <div class="searchbox" id="sbox">
      <span class="sico"><span class="mi">search</span></span>
      <input id="search" type="text" autocomplete="off" placeholder="Search worker or skill..." oninput="filt()">
      <button type="button" class="clr" onclick="clearSearch()" aria-label="Clear search"><span class="mi">close</span></button>
    </div>
    <button type="button" onclick="share()"><span class="mi">share</span> Share</button>
    <button type="button" onclick="party()"><span class="mi">celebration</span> Celebrate</button>
  </div>
  <div class="sinfo" id="sinfo"></div>

  <div id="list">
<?php foreach (array_slice($rows, 3, null, true) as $i => $w) {
    $pct = round(((int) $w["m"] / $maxJobs) * 100);
    echo '<div class="row item" style="animation-delay:' . ($i - 3) * 0.06 . 's" data-q="' .
        e(strtolower($w["name"] . " " . $w["skill"])) . '">' .
        '<div class="no">#' . ($i + 1) . "</div>" .
        '<div class="mid"><h3><a href="worker.php?id=' . $w["id"] . '">' . e($w["name"]) . "</a></h3>" .
        '<div class="skill">' . e($w["skill"]) . " " . badge($w["verified"]) . "</div>" .
        '<div class="prog"><i data-w="' . $pct . '"></i></div></div>' .
        '<div class="right"><div class="jobs">' . $w["m"] . "<small>jobs completed</small></div>" .
        '<div class="rate">' . lb_stars($w["r"]) . "</div></div></div>";
} ?>
  </div>
  <div class="nomatch" id="nomatch"><span class="mi">search_off</span><br>No workers match your search.</div>
<?php else: ?>
  <div class="empty"><span class="material-icons mi">emoji_events</span><p>No completed jobs this month yet.</p></div>
<?php endif; ?>
</div>

<div class="toast" id="toast"></div>

<script>
// Counters
document.querySelectorAll('.num').forEach(function(el){
  var end = parseFloat(el.dataset.n) || 0, d = +el.dataset.d || 0, cur = 0, step = end / 30;
  if (!end) { el.textContent = (0).toFixed(d); return; }
  var t = setInterval(function(){
    cur += step;
    if (cur >= end) { cur = end; clearInterval(t); }
    el.textContent = cur.toFixed(d);
  }, 25);
});

// Bars and stars fill in
setTimeout(function(){
  document.querySelectorAll('.prog i').forEach(function(b){ b.style.width = b.dataset.w + '%'; });
  document.querySelectorAll('.stars .fill').forEach(function(s){ s.style.width = s.dataset.w + '%'; });
}, 400);

// Search
var sbox = document.getElementById('sbox'), sIn = document.getElementById('search');
function filt(){
  if (!sIn) return;
  var q = sIn.value.trim().toLowerCase(), shown = 0;
  document.querySelectorAll('.item').forEach(function(it){
    var ok = it.dataset.q.indexOf(q) !== -1;
    it.style.display = ok ? '' : 'none';
    if (ok) shown++;
  });
  sbox.classList.toggle('has', sIn.value.length > 0);
  document.getElementById('nomatch').classList.toggle('show', !shown);
  document.getElementById('sinfo').textContent = q ? shown + ' worker' + (shown === 1 ? '' : 's') + ' found' : '';
}
function clearSearch(){ sIn.value = ''; filt(); sIn.focus(); }
document.addEventListener('keydown', function(e){
  if (!sIn) return;
  if (e.key === '/' && document.activeElement !== sIn &&
      ['INPUT', 'TEXTAREA', 'SELECT'].indexOf(document.activeElement.tagName) === -1) { e.preventDefault(); sIn.focus(); }
  if (e.key === 'Escape' && document.activeElement === sIn) { clearSearch(); sIn.blur(); }
});

// Share
function share(){
  var url = location.href.split('#')[0];
  if (navigator.share) { navigator.share({title: document.title, url: url}).catch(function(){}); return; }
  if (navigator.clipboard) navigator.clipboard.writeText(url).then(function(){ toast('Link copied'); });
  else toast(url);
}

// Confetti
var cv = document.getElementById('fx'), cx = cv.getContext('2d'), bits = [], anim = null;
function size(){ cv.width = innerWidth; cv.height = innerHeight; }
size(); addEventListener('resize', size);
function party(){
  var cols = ['#2563eb', '#6366f1', '#60a5fa', '#f59e0b', '#fbbf24', '#ffffff'];
  for (var i = 0; i < 140; i++) {
    bits.push({x: Math.random() * cv.width, y: -20 - Math.random() * cv.height * .5, w: 6 + Math.random() * 6, h: 8 + Math.random() * 8,
      vy: 2 + Math.random() * 4, vx: -1.5 + Math.random() * 3, r: Math.random() * 6, vr: -.2 + Math.random() * .4,
      c: cols[Math.floor(Math.random() * cols.length)]});
  }
  if (!anim) loop();
}
function loop(){
  cx.clearRect(0, 0, cv.width, cv.height);
  bits.forEach(function(b){
    b.x += b.vx; b.y += b.vy; b.r += b.vr;
    cx.save(); cx.translate(b.x, b.y); cx.rotate(b.r); cx.fillStyle = b.c; cx.fillRect(-b.w / 2, -b.h / 2, b.w, b.h); cx.restore();
  });
  bits = bits.filter(function(b){ return b.y < cv.height + 30; });
  if (bits.length) anim = requestAnimationFrame(loop);
  else { anim = null; cx.clearRect(0, 0, cv.width, cv.height); }
}
<?php if ($rows): ?>
setTimeout(party, 700); // celebrate the Worker of the Month on load
<?php endif; ?>

function toast(msg){
  var t = document.getElementById('toast');
  t.textContent = msg; t.classList.add('show');
  setTimeout(function(){ t.classList.remove('show'); }, 2000);
}
</script>
</body>
</html>