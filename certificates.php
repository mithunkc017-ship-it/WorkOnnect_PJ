<?php // Skill certificates: workers upload, admin approves -> "Certified" badge on the public profile
require "config.php";
need();
$u = me();
$a = $_POST["a"] ?? "";
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (
        $u["role"] == "worker" &&
        $a == "add" &&
        trim($_POST["title"]) !== "" &&
        !empty($_FILES["photo"]["name"]) &&
        ($i = @getimagesize($_FILES["photo"]["tmp_name"])) &&
        $_FILES["photo"]["size"] < 3000000 &&
        in_array($i[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG])
    ) {
        $f =
            "uploads/cert_" .
            $u["id"] .
            "_" .
            bin2hex(random_bytes(6)) .
            ($i[2] == IMAGETYPE_PNG ? ".png" : ".jpg");
        move_uploaded_file($_FILES["photo"]["tmp_name"], $f);
        $pdo->prepare(
            "INSERT INTO certificates(worker_id,title,photo)VALUES(?,?,?)",
        )->execute([$u["id"], substr($_POST["title"], 0, 100), $f]);
        foreach (
            $pdo->query("SELECT id FROM users WHERE role='admin'")
            as $ad
        ) {
            notify(
                $ad["id"],
                $u["name"] . " uploaded a certificate",
                "certificates.php",
            );
        }
    }
    if ($u["role"] == "worker" && $a == "del") {
        $pdo->prepare(
            "DELETE FROM certificates WHERE id=? AND worker_id=?",
        )->execute([(int) $_POST["id"], $u["id"]]);
    }
    if ($u["role"] == "admin" && $a == "review") {
        $ok = $_POST["r"] == "approve";
        $s = $pdo->prepare("SELECT * FROM certificates WHERE id=?");
        $s->execute([(int) $_POST["id"]]);
        $c = $s->fetch();
        if ($c) {
            $pdo->prepare(
                "UPDATE certificates SET status=? WHERE id=?",
            )->execute([$ok ? "approved" : "rejected", $c["id"]]);
            notify(
                $c["worker_id"],
                ($ok
                    ? '<span class="material-icons mi">school</span> Your certificate was approved: '
                    : "Your certificate was rejected: ") . $c["title"],
                "certificates.php",
            );
            logit(
                ($ok ? "Approved" : "Rejected") . " certificate #" . $c["id"],
            );
        }
    }
    header("Location: certificates.php");
    exit();
}

$s =
    $u["role"] == "admin"
        ? $pdo->query(
            "SELECT c.*,u.name FROM certificates c JOIN users u ON u.id=c.worker_id ORDER BY c.status='pending' DESC,c.id DESC LIMIT 100",
        )
        : $pdo->prepare(
            "SELECT c.*,'' name FROM certificates c WHERE worker_id=? ORDER BY id DESC",
        );
if ($u["role"] != "admin") {
    $s->execute([$u["id"]]);
}
$rows = $s->fetchAll();
$cnt = ["pending" => 0, "approved" => 0, "rejected" => 0];
foreach ($rows as $r) {
    if (isset($cnt[$r["status"]])) $cnt[$r["status"]]++;
}
$total = count($rows);
$isAdmin = $u["role"] == "admin";
$isWorker = $u["role"] == "worker";
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Certificates</title>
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
body{font-family:Poppins,system-ui,sans-serif;color:var(--text);min-height:100vh;background:var(--bg);position:relative;overflow-x:hidden}
.mi{font-family:'Material Icons';font-size:20px;vertical-align:middle;font-style:normal}
.mi-xs{font-family:'Material Icons';font-size:16px;vertical-align:middle;font-style:normal}

.blob{position:fixed;border-radius:50%;filter:blur(80px);opacity:.33;z-index:0;pointer-events:none;animation:float 12s ease-in-out infinite}
.b1{width:340px;height:340px;background:#3b82f6;top:-80px;left:-80px}
.b2{width:300px;height:300px;background:#6366f1;bottom:-80px;right:-60px;animation-delay:-5s}
@keyframes float{0%,100%{transform:translate(0,0)}50%{transform:translate(40px,30px)}}

.wrap{position:relative;z-index:1;max-width:1100px;margin:0 auto;padding:28px 20px 60px}

/* Back button */
.back{margin-bottom:20px;animation:slideDown .5s both}
.backbtn{display:inline-flex;align-items:center;gap:10px;padding:8px 20px 8px 8px;border-radius:999px;border:0;cursor:pointer;
  background:var(--card);color:var(--blue);font:inherit;font-weight:600;text-decoration:none;
  box-shadow:0 4px 14px rgba(37,99,235,.18);border:1px solid var(--line);transition:all .25s}
.backbtn .circle{width:34px;height:34px;border-radius:50%;background:linear-gradient(135deg,#2563eb,#6366f1);color:#fff;
  display:grid;place-items:center;transition:transform .3s}
.backbtn:hover{background:var(--blue);color:#fff;transform:translateX(-3px);box-shadow:0 10px 22px rgba(37,99,235,.4)}
.backbtn:hover .circle{background:#fff;color:var(--blue);transform:rotate(-360deg)}
.backbtn:active{transform:scale(.96)}

h2{font-family:'Space Grotesk',sans-serif;font-size:32px;display:flex;gap:12px;align-items:center;animation:slideDown .6s both}
h2 .mi{font-size:36px;color:var(--blue);animation:bob 2.6s ease-in-out infinite}
@keyframes bob{0%,100%{transform:translateY(0)}50%{transform:translateY(-5px)}}
.sub{color:var(--muted);margin:6px 0 24px;animation:slideDown .7s both}

/* Buttons: always blue */
button,.btn{background:var(--blue);color:#fff;border:0;border-radius:12px;padding:10px 16px;font:inherit;font-weight:500;cursor:pointer;
  display:inline-flex;gap:6px;align-items:center;text-decoration:none;transition:all .2s}
button:hover,.btn:hover{background:var(--blue-d);transform:translateY(-2px);box-shadow:0 8px 18px rgba(37,99,235,.4)}
button:active,.btn:active{transform:scale(.96)}
.sm{padding:7px 12px;font-size:13px;border-radius:10px}

/* Stats */
.stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:16px;margin-bottom:22px}
.stat{background:var(--card);border:1px solid var(--line);border-radius:18px;padding:18px;display:flex;gap:14px;align-items:center;
  animation:rise .6s both;transition:transform .25s,box-shadow .25s}
.stat:nth-child(2){animation-delay:.08s}.stat:nth-child(3){animation-delay:.16s}.stat:nth-child(4){animation-delay:.24s}
.stat:hover{transform:translateY(-5px);box-shadow:0 14px 30px rgba(37,99,235,.18)}
.stat .ic{width:48px;height:48px;border-radius:14px;background:linear-gradient(135deg,#2563eb,#6366f1);color:#fff;display:grid;place-items:center;flex:none}
.stat b{font-family:'Space Grotesk',sans-serif;font-size:28px;display:block;line-height:1.1}
.stat .l{color:var(--muted);font-size:13px}

/* Certified banner */
.certified{display:flex;gap:14px;align-items:center;padding:16px 20px;border-radius:18px;margin-bottom:22px;color:#fff;
  background:linear-gradient(120deg,#2563eb,#6366f1,#2563eb);background-size:200% 100%;animation:rise .6s both,shine 5s linear infinite}
.certified .mi{font-size:34px}
.certified b{font-family:'Space Grotesk',sans-serif;font-size:18px;display:block}
.certified small{opacity:.9}
@keyframes shine{to{background-position:-200% 0}}

/* Cards */
.card{background:var(--card);border:1px solid var(--line);border-radius:18px;padding:22px;margin-bottom:22px;animation:rise .7s both}
.card h3{font-family:'Space Grotesk',sans-serif;font-size:17px;margin-bottom:14px;display:flex;gap:8px;align-items:center}

/* Upload */
.up{display:grid;grid-template-columns:1fr 1fr;gap:16px}
input[type=text],input[name=title],select{padding:12px 14px;border:1px solid var(--line);border-radius:12px;background:var(--bg);color:var(--text);
  font:inherit;outline:none;transition:border .2s,box-shadow .2s;width:100%}
input:focus,select:focus{border-color:var(--blue);box-shadow:0 0 0 4px rgba(37,99,235,.18)}
.count{font-size:12px;color:var(--muted);text-align:right;margin-top:4px}
.drop{position:relative;border:2px dashed var(--blue);border-radius:16px;min-height:130px;display:grid;place-items:center;text-align:center;
  padding:14px;color:var(--muted);background:rgba(37,99,235,.05);transition:all .25s;overflow:hidden}
.drop.over{background:rgba(37,99,235,.15);transform:scale(1.02)}
.drop input{position:absolute;inset:0;opacity:0;cursor:pointer;width:100%;height:100%}
.drop .mi{font-size:38px;color:var(--blue);animation:bob 2.4s ease-in-out infinite}
.drop img{max-height:110px;max-width:100%;border-radius:10px;display:none}
.drop.has img{display:block}.drop.has .hint{display:none}
.up .full{grid-column:1/-1;display:flex;justify-content:flex-end}
@media(max-width:700px){.up{grid-template-columns:1fr}}

/* Toolbar */
.toolbar{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:16px;align-items:center}
.toolbar input{flex:1;min-width:180px}
.tabs{display:flex;gap:8px;flex-wrap:wrap}
.tab{background:var(--bg);color:var(--text);border:1px solid var(--line);padding:8px 14px;border-radius:999px;font-size:13px;box-shadow:none}
.tab span{background:rgba(37,99,235,.15);color:var(--blue);border-radius:999px;padding:1px 8px;margin-left:4px;font-size:12px}
.tab:hover{background:var(--blue);color:#fff}
.tab.on{background:var(--blue);color:#fff;border-color:var(--blue)}
.tab.on span,.tab:hover span{background:rgba(255,255,255,.25);color:#fff}


/* Modern search bar */
.searchbox{position:relative;flex:1;min-width:230px;display:flex;align-items:center;border-radius:999px;
  background:var(--bg);border:1px solid var(--line);padding:3px;transition:all .3s}
.searchbox::before{content:"";position:absolute;inset:-2px;border-radius:999px;z-index:-1;opacity:0;
  background:linear-gradient(120deg,#2563eb,#6366f1,#60a5fa,#2563eb);background-size:300% 100%;
  filter:blur(6px);transition:opacity .3s;animation:shine 4s linear infinite}
.searchbox:focus-within{border-color:var(--blue);background:var(--card);
  box-shadow:0 8px 26px rgba(37,99,235,.25);transform:translateY(-2px)}
.searchbox:focus-within::before{opacity:.45}
.searchbox .sico{width:38px;height:38px;border-radius:50%;display:grid;place-items:center;flex:none;
  background:linear-gradient(135deg,#2563eb,#6366f1);color:#fff;transition:transform .35s}
.searchbox:focus-within .sico{transform:rotate(90deg) scale(1.08)}
.searchbox input{flex:1;min-width:0;border:0;background:transparent;box-shadow:none;padding:10px 12px;
  font:inherit;color:var(--text);outline:none;border-radius:0}
.searchbox input:focus{box-shadow:none}
.searchbox input::placeholder{color:var(--muted)}
.searchbox .clr{width:30px;height:30px;padding:0;border-radius:50%;margin-right:6px;justify-content:center;
  transform:scale(0);opacity:0;transition:all .25s}
.searchbox.has .clr{transform:scale(1);opacity:1}
.searchbox .key{font-size:11px;font-weight:600;color:var(--muted);border:1px solid var(--line);
  border-radius:6px;padding:2px 8px;margin-right:12px;background:var(--card);transition:opacity .2s}
.searchbox:focus-within .key,.searchbox.has .key{display:none}
.searchinfo{font-size:12px;color:var(--muted);margin:-4px 0 14px 8px;min-height:16px}
@media(max-width:600px){.searchbox .key{display:none}}

/* Certificate grid */
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:18px}
.cert{background:var(--card);border:1px solid var(--line);border-radius:18px;overflow:hidden;animation:rise .6s both;
  transition:transform .25s,box-shadow .25s;display:flex;flex-direction:column}
.cert:hover{transform:translateY(-6px);box-shadow:0 16px 34px rgba(37,99,235,.2)}
.thumb{position:relative;height:150px;background:var(--bg);cursor:zoom-in;overflow:hidden}
.thumb img{width:100%;height:100%;object-fit:cover;transition:transform .4s}
.cert:hover .thumb img{transform:scale(1.08)}
.thumb .zoom{position:absolute;inset:0;display:grid;place-items:center;background:rgba(37,99,235,.55);color:#fff;opacity:0;transition:opacity .25s}
.cert:hover .zoom{opacity:1}
.cb{padding:14px 16px;display:flex;flex-direction:column;gap:8px;flex:1}
.cb h4{font-family:'Space Grotesk',sans-serif;font-size:16px}
.who{font-size:13px;color:var(--muted);display:flex;gap:6px;align-items:center}
.pill{padding:4px 12px;border-radius:999px;font-size:12px;font-weight:600;display:inline-flex;gap:4px;align-items:center;align-self:flex-start}
.pill.approved{background:rgba(22,163,74,.15);color:var(--ok)}
.pill.pending{background:rgba(245,158,11,.18);color:var(--warn)}
.pill.pending .mi-xs{animation:spin 2.5s linear infinite}
.pill.rejected{background:rgba(220,38,38,.15);color:var(--bad)}
@keyframes spin{to{transform:rotate(360deg)}}
.acts{display:flex;gap:8px;flex-wrap:wrap;margin-top:auto}
.acts form{display:flex;gap:8px;flex-wrap:wrap}
.empty{text-align:center;color:var(--muted);padding:34px;display:none}
.empty.show{display:block}
.empty .mi{font-size:48px;color:var(--blue);display:block;margin-bottom:6px}

/* Lightbox */
.lb{position:fixed;inset:0;background:rgba(2,6,23,.85);display:none;place-items:center;z-index:100;padding:20px;animation:fade .25s}
.lb.open{display:grid}
.lb img{max-width:92vw;max-height:80vh;border-radius:14px;box-shadow:0 20px 60px rgba(0,0,0,.6);animation:pop .3s}
.lb .cap{color:#fff;text-align:center;margin-top:14px;font-weight:500}
.lb .x{position:absolute;top:18px;right:18px}
@keyframes fade{from{opacity:0}}
@keyframes pop{from{transform:scale(.85);opacity:0}}

.toast{position:fixed;bottom:24px;right:24px;background:var(--blue);color:#fff;padding:12px 18px;border-radius:12px;
  opacity:0;transform:translateY(20px);transition:all .3s;pointer-events:none;z-index:150}
.toast.show{opacity:1;transform:none}

@keyframes rise{from{opacity:0;transform:translateY(26px)}to{opacity:1;transform:none}}
@keyframes slideDown{from{opacity:0;transform:translateY(-14px)}to{opacity:1;transform:none}}
@media(max-width:600px){h2{font-size:26px}}
</style>
</head>
<body>
<div class="blob b1"></div><div class="blob b2"></div>

<div class="wrap">
  <div class="back">
    <a class="backbtn" href="index.php" onclick="if(history.length>1){history.back();return false;}">
      <span class="circle"><span class="mi">arrow_back</span></span> Back
    </a>
  </div>

  <h2><span class="mi">school</span> Skill Certificates</h2>
  <p class="sub"><?= $isAdmin
      ? "Review certificates uploaded by workers. Approved ones show a Certified badge on the public profile."
      : "Upload your skill certificates. Once an admin approves one, you get a Certified badge on your profile." ?></p>

  <div class="stats">
    <div class="stat"><div class="ic"><span class="mi">workspace_premium</span></div>
      <div><b class="num" data-n="<?= $total ?>">0</b><span class="l">Total certificates</span></div></div>
    <div class="stat"><div class="ic"><span class="mi">hourglass_top</span></div>
      <div><b class="num" data-n="<?= $cnt["pending"] ?>">0</b><span class="l">Pending review</span></div></div>
    <div class="stat"><div class="ic"><span class="mi">verified</span></div>
      <div><b class="num" data-n="<?= $cnt["approved"] ?>">0</b><span class="l">Approved</span></div></div>
    <div class="stat"><div class="ic"><span class="mi">cancel</span></div>
      <div><b class="num" data-n="<?= $cnt["rejected"] ?>">0</b><span class="l">Rejected</span></div></div>
  </div>

<?php if ($isWorker && $cnt["approved"] > 0): ?>
  <div class="certified">
    <span class="mi">verified</span>
    <div><b>You are Certified</b><small>You have <?= $cnt["approved"] ?> approved certificate<?= $cnt["approved"] == 1 ? "" : "s" ?> showing on your public profile.</small></div>
  </div>
<?php endif; ?>

<?php if ($isWorker): ?>
  <div class="card">
    <h3><span class="mi">cloud_upload</span> Upload a new certificate</h3>
    <form class="up" method="post" enctype="multipart/form-data" id="upForm">
      <input type="hidden" name="a" value="add">
      <div>
        <input name="title" id="titleIn" maxlength="100" placeholder="Certificate name (e.g. ITI Electrician)" required>
        <div class="count"><span id="tc">0</span>/100</div>
        <p style="font-size:12px;color:var(--muted);margin-top:10px">JPG or PNG, under 3 MB. Drag and drop works too.</p>
      </div>
      <div class="drop" id="drop">
        <input type="file" name="photo" id="photo" accept="image/png,image/jpeg" required>
        <div class="hint"><span class="mi">add_photo_alternate</span><div>Drop your certificate photo here<br>or click to choose</div></div>
        <img id="prev" alt="Preview">
      </div>
      <div class="full"><button><span class="mi">upload</span> Upload for review</button></div>
    </form>
  </div>
<?php endif; ?>

  <div class="card">
    <div class="toolbar">
      <input id="search" placeholder="<?= $isAdmin ? "Search worker or certificate..." : "Search certificate..." ?>" oninput="filt()">
      <div class="tabs">
        <button type="button" class="tab on" data-s="all">All <span><?= $total ?></span></button>
        <button type="button" class="tab" data-s="pending">Pending <span><?= $cnt["pending"] ?></span></button>
        <button type="button" class="tab" data-s="approved">Approved <span><?= $cnt["approved"] ?></span></button>
        <button type="button" class="tab" data-s="rejected">Rejected <span><?= $cnt["rejected"] ?></span></button>
      </div>
    </div>
    <div class="searchinfo" id="sinfo"></div>

    <div class="grid" id="grid">
<?php foreach ($rows as $i => $x) {
    $st = $x["status"];
    $icon = $st == "approved" ? "verified" : ($st == "rejected" ? "cancel" : "autorenew");
    echo '<div class="cert" style="animation-delay:' . min($i, 20) * 0.05 . 's" data-s="' . e($st) .
        '" data-q="' . e(strtolower($x["name"] . " " . $x["title"])) . '">' .
        '<div class="thumb" data-img="' . e($x["photo"]) . '" data-cap="' . e($x["title"]) . '">' .
        '<img src="' . e($x["photo"]) . '" alt="" loading="lazy"><div class="zoom"><span class="mi">zoom_in</span></div></div>' .
        '<div class="cb"><h4>' . e($x["title"]) . "</h4>" .
        ($x["name"] !== "" ? '<div class="who"><span class="mi-xs">person</span>' . e($x["name"]) . "</div>" : "") .
        '<span class="pill ' . e($st) . '"><span class="material-icons mi-xs">' . $icon . "</span> " . e($st) . "</span>" .
        '<div class="acts"><a class="btn sm" href="' . e($x["photo"]) . '" target="_blank"><span class="mi-xs">open_in_new</span> view</a>';
    if ($u["role"] == "admin" && $st == "pending") {
        echo '<form method="post"><input type="hidden" name="a" value="review"><input type="hidden" name="id" value="' .
            $x["id"] .
            '"><button class="sm" name="r" value="approve"><span class="mi-xs">check</span> Approve</button> <button class="sm" name="r" value="reject" onclick="return confirm(\'Reject this certificate?\')"><span class="mi-xs">close</span> Reject</button></form>';
    }
    if ($u["role"] == "worker") {
        echo '<form method="post"><input type="hidden" name="a" value="del"><input type="hidden" name="id" value="' .
            $x["id"] .
            '"><button class="sm" onclick="return confirm(\'Delete this certificate?\')"><span class="mi-xs">delete</span> Delete</button></form>';
    }
    echo "</div></div></div>";
} ?>
    </div>
    <div class="empty<?= $total ? "" : " show" ?>" id="empty">
      <span class="mi">folder_open</span>
      <?= $total ? "No certificates match your search." : "No certificates yet." ?>
    </div>
  </div>
</div>

<div class="lb" id="lb" onclick="closeLb()">
  <button class="x" type="button" onclick="closeLb()"><span class="mi">close</span></button>
  <div><img id="lbImg" alt=""><div class="cap" id="lbCap"></div></div>
</div>
<div class="toast" id="toast"></div>

<script>
// Animated counters
document.querySelectorAll('.num').forEach(function(el){
  var end = +el.dataset.n, cur = 0, step = Math.max(1, Math.ceil(end / 30));
  var t = setInterval(function(){
    cur += step;
    if (cur >= end) { cur = end; clearInterval(t); }
    el.textContent = cur;
  }, 25);
});

// Search + status tabs
var curStatus = 'all';
function filt(){
  var q = document.getElementById('search').value.trim().toLowerCase(), shown = 0;
  document.querySelectorAll('.cert').forEach(function(c){
    var ok = c.dataset.q.indexOf(q) !== -1 && (curStatus === 'all' || c.dataset.s === curStatus);
    c.style.display = ok ? '' : 'none';
    if (ok) shown++;
  });
  var em = document.getElementById('empty');
  if (!document.querySelector('.cert')) return;
  em.classList.toggle('show', !shown);
  em.lastChild.textContent = ' No certificates match your search.';
}
document.querySelectorAll('.tab').forEach(function(t){
  t.addEventListener('click', function(){
    document.querySelectorAll('.tab').forEach(function(x){ x.classList.remove('on'); });
    t.classList.add('on'); curStatus = t.dataset.s; filt();
  });
});

// Lightbox (the "view" link still opens in a new tab)
document.querySelectorAll('.thumb').forEach(function(th){
  th.addEventListener('click', function(){
    document.getElementById('lbImg').src = th.dataset.img;
    document.getElementById('lbCap').textContent = th.dataset.cap;
    document.getElementById('lb').classList.add('open');
  });
});
function closeLb(){ document.getElementById('lb').classList.remove('open'); }
document.addEventListener('keydown', function(e){ if (e.key === 'Escape') closeLb(); });

// Upload helpers (worker only)
var photo = document.getElementById('photo');
if (photo) {
  var drop = document.getElementById('drop'), prev = document.getElementById('prev');
  var titleIn = document.getElementById('titleIn');
  titleIn.addEventListener('input', function(){ document.getElementById('tc').textContent = titleIn.value.length; });

  function showPreview(){
    var f = photo.files[0];
    if (!f) { drop.classList.remove('has'); return; }
    if (['image/jpeg', 'image/png'].indexOf(f.type) === -1) { toast('Only JPG or PNG allowed'); photo.value = ''; drop.classList.remove('has'); return; }
    if (f.size >= 3000000) { toast('File must be under 3 MB'); photo.value = ''; drop.classList.remove('has'); return; }
    prev.src = URL.createObjectURL(f);
    drop.classList.add('has');
  }
  photo.addEventListener('change', showPreview);
  ['dragenter', 'dragover'].forEach(function(ev){
    drop.addEventListener(ev, function(e){ e.preventDefault(); drop.classList.add('over'); });
  });
  ['dragleave', 'drop'].forEach(function(ev){
    drop.addEventListener(ev, function(e){ e.preventDefault(); drop.classList.remove('over'); });
  });
  drop.addEventListener('drop', function(e){
    if (e.dataTransfer.files.length) { photo.files = e.dataTransfer.files; showPreview(); }
  });
}

function toast(msg){
  var t = document.getElementById('toast');
  t.textContent = msg; t.classList.add('show');
  setTimeout(function(){ t.classList.remove('show'); }, 2200);
}

// Modern search extras: clear button, "/" shortcut, result count
var sbox = document.getElementById('sbox'), sIn = document.getElementById('search');
var baseFilt = filt;
filt = function(){
  baseFilt();
  sbox.classList.toggle('has', sIn.value.length > 0);
  var n = 0;
  document.querySelectorAll('.cert').forEach(function(c){ if (c.style.display !== 'none') n++; });
  document.getElementById('sinfo').textContent =
    (sIn.value || curStatus !== 'all') ? n + ' certificate' + (n === 1 ? '' : 's') + ' found' : '';
};
function clearSearch(){ sIn.value = ''; filt(); sIn.focus(); }
document.addEventListener('keydown', function(e){
  if (e.key === '/' && document.activeElement !== sIn &&
      ['INPUT', 'TEXTAREA', 'SELECT'].indexOf(document.activeElement.tagName) === -1) {
    e.preventDefault(); sIn.focus();
  }
  if (e.key === 'Escape' && document.activeElement === sIn) { clearSearch(); sIn.blur(); }
});
</script>
</body>
</html>