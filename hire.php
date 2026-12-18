<?php // Customer sends a job request directly to one chosen worker (worker accepts or declines on the job page)
require "config.php";
need("customer");
$u = me();
$w = (int) ($_GET["w"] ?? 0);
$q = $pdo->prepare("SELECT * FROM users WHERE id=? AND role='worker'");
$q->execute([$w]);
$wk = $q->fetch();
if (!$wk) {
    die("Worker not found");
}
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (
        !preg_match('/^[0-9]{10}$/', $_POST["phone"]) ||
        (int) $_POST["price"] <= 0
    ) {
        die(
            "Enter a valid 10-digit phone number and a price. Go back and try again."
        );
    }
    if (!works($wk, $_POST["slot"])) {
        die(
            "This worker is not available at that day/time. Check their working hours on their profile and go back."
        );
    }
    if ($_POST["slot"] && clash($pdo, $w, $_POST["slot"])) {
        die("That time was just taken. Go back and pick another slot.");
    }
    $pdo->prepare(
        "INSERT INTO jobs(customer_id,title,category,details,amount,location,phone,price,slot,status,worker_id)VALUES(?,?,?,?,?,?,?,?,?,'requested',?)",
    )->execute([
        $u["id"],
        $_POST["title"],
        $wk["skill"],
        $_POST["details"],
        $_POST["amount"],
        $_POST["location"],
        $_POST["phone"],
        (int) $_POST["price"],
        $_POST["slot"] ?: null,
        $w,
    ]);
    $id = $pdo->lastInsertId();
    notify(
        $w,
        $u["name"] . ' sent you a job request: "' . $_POST["title"] . '"',
        "job.php?id=$id",
    );
    header("Location: job.php?id=$id");
    exit();
}
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Hire Worker</title>
<link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
:root{--blue:#1e6fff;--blue2:#0a4fd6;--bg1:#eaf1ff;--bg2:#f7f0ff;--text:#1b2437}
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Poppins',sans-serif;color:var(--text);min-height:100vh;padding:0 16px 70px;overflow-x:hidden;
  background:linear-gradient(135deg,var(--bg1),var(--bg2),var(--bg1));background-size:300% 300%;animation:bg 12s ease infinite}
@keyframes bg{0%,100%{background-position:0 50%}50%{background-position:100% 50%}}
.blob{position:fixed;border-radius:50%;filter:blur(60px);opacity:.35;z-index:0;animation:float 9s ease-in-out infinite}
.b1{width:260px;height:260px;background:#6aa5ff;top:-60px;left:-60px}
.b2{width:300px;height:300px;background:#c6a6ff;bottom:-80px;right:-80px;animation-delay:-4s}
@keyframes float{50%{transform:translate(30px,40px) scale(1.1)}}
.wrap{position:relative;z-index:1;max-width:640px;margin:0 auto}
@keyframes fadeUp{from{opacity:0;transform:translateY(24px)}}
@keyframes pop{from{opacity:0;transform:scale(.9)}}
@keyframes bounce{50%{transform:translateY(-6px)}}

/* top bar: space is reserved on the left so the fixed Back button never covers content */
.topbar{display:flex;align-items:center;min-height:68px;padding:14px 0 14px 120px}
.topbar .ttl{font-weight:600;color:var(--blue2);font-size:17px;animation:fadeUp .6s .2s ease both}

/* Back button: fixed in the top-left corner of the screen */
.back{position:fixed;top:12px;left:12px;z-index:50;display:inline-flex;flex-direction:row;align-items:center;gap:8px;
  padding:5px 16px 5px 5px;border:0;border-radius:50px;cursor:pointer;overflow:hidden;
  background:linear-gradient(135deg,var(--blue),var(--blue2));color:#fff;font:600 14px 'Poppins',sans-serif;
  box-shadow:0 6px 18px rgba(30,111,255,.4);transition:.3s;animation:slideInL .6s ease both}
.back .ic{width:30px;height:30px;border-radius:50%;background:#fff;color:var(--blue);display:grid;place-items:center;transition:.35s}
.back .ic .material-icons{font-size:20px;animation:nudge 1.6s ease-in-out infinite}
@keyframes nudge{50%{transform:translateX(-3px)}}
.back:hover{transform:scale(1.05);box-shadow:0 10px 26px rgba(30,111,255,.55)}
.back:hover .ic{transform:rotate(-360deg)}
.back:active{transform:scale(.94)}
.back::after{content:"";position:absolute;top:0;left:-120%;width:60%;height:100%;
  background:linear-gradient(120deg,transparent,rgba(255,255,255,.45),transparent);transform:skewX(-20deg);animation:shine 3s infinite}
@keyframes shine{to{left:160%}}
@keyframes slideInL{from{opacity:0;transform:translateX(-30px)}}

/* worker header card */
.worker{margin:0 0 16px;display:flex;align-items:center;gap:14px;padding:16px 18px;border-radius:20px;color:#fff;
  background:linear-gradient(135deg,var(--blue),#6a5cff);box-shadow:0 12px 28px rgba(30,111,255,.35);animation:fadeUp .6s .1s ease both}
.avatar{width:58px;height:58px;border-radius:50%;background:rgba(255,255,255,.22);display:grid;place-items:center;
  font-size:26px;font-weight:700;animation:pulse 2.4s infinite}
@keyframes pulse{0%{box-shadow:0 0 0 0 rgba(255,255,255,.6)}70%{box-shadow:0 0 0 14px rgba(255,255,255,0)}100%{box-shadow:0 0 0 0 rgba(255,255,255,0)}}
.worker h2{font-size:21px;display:flex;align-items:center;gap:6px}
.worker h2 .material-icons{animation:bounce 2s infinite}
.skill{display:inline-block;margin-top:4px;padding:3px 12px;border-radius:30px;background:rgba(255,255,255,.22);font-size:13px;font-weight:500}

/* form */
.hw{background:rgba(255,255,255,.8);backdrop-filter:blur(12px);border-radius:20px;padding:22px;
  box-shadow:0 10px 30px rgba(30,60,130,.12);animation:fadeUp .6s .2s ease both}
.progress{height:6px;border-radius:6px;background:#dbe6fb;margin-bottom:18px;overflow:hidden}
.progress i{display:block;height:100%;width:0;border-radius:6px;background:linear-gradient(90deg,var(--blue),#8e6bff);transition:width .4s}
.field{position:relative;margin-bottom:12px}
.field>.material-icons{position:absolute;left:12px;top:13px;color:var(--blue);font-size:20px;pointer-events:none}
.hw input:not([type=hidden]),.hw textarea{width:100%;display:block;padding:12px 14px 12px 42px;border:2px solid #d5e0f5;border-radius:12px;
  background:#fff;font:15px 'Poppins',sans-serif;transition:.25s;outline:0}
.hw textarea{resize:vertical}
.hw input:not([type=hidden]):focus,.hw textarea:focus{border-color:var(--blue);box-shadow:0 0 0 4px rgba(30,111,255,.15)}
.hw label{display:flex;align-items:center;gap:6px;margin:14px 0 8px;font-weight:600;color:var(--blue2)}
.cnt{text-align:right;font-size:12px;color:#5b6b8c;margin:-6px 4px 10px}
.chips{display:flex;gap:8px;flex-wrap:wrap;margin:-4px 0 12px}
.chip{padding:6px 14px;border:1.5px solid var(--blue);border-radius:30px;background:#fff;color:var(--blue);
  font:500 13px 'Poppins',sans-serif;cursor:pointer;transition:.25s}
.chip:hover{background:var(--blue);color:#fff;transform:translateY(-2px)}
.chip.on{background:var(--blue);color:#fff}

/* small modern calendar */
.cal{width:100%;max-width:300px;margin:0 auto 12px;background:#fff;border-radius:18px;padding:12px;
  box-shadow:0 8px 22px rgba(30,60,130,.14)}
.quick{display:flex;gap:6px;justify-content:center;margin-bottom:10px}
.quick .chip{padding:4px 12px;font-size:12px}
.cal-h{display:flex;align-items:center;justify-content:space-between;margin-bottom:8px}
.cal-h .mon{font-weight:600;font-size:14px;color:var(--blue2)}
.nav{width:28px;height:28px;border:0;border-radius:50%;background:linear-gradient(135deg,var(--blue),var(--blue2));color:#fff;cursor:pointer;
  display:grid;place-items:center;transition:.25s;box-shadow:0 3px 8px rgba(30,111,255,.4)}
.nav .material-icons{font-size:18px}
.nav:hover:not(:disabled){transform:scale(1.12)}
.nav:active:not(:disabled){transform:scale(.9)}
.nav:disabled{background:#d8deea;box-shadow:none;cursor:not-allowed}
.wd,.days{display:grid;grid-template-columns:repeat(7,1fr);gap:2px;text-align:center}
.wd span{font-size:10px;font-weight:600;color:#7a88a8;padding:2px 0}
.days.anim{animation:calIn .3s ease both}
@keyframes calIn{from{opacity:0;transform:translateX(var(--dx,16px))}}
.d{height:32px;border:0;border-radius:50%;background:transparent;font:500 12.5px 'Poppins',sans-serif;color:var(--text);cursor:pointer;transition:.2s}
.d:hover:not(:disabled):not(.sel){background:#e3ecff;color:var(--blue2);transform:scale(1.1)}
.d.today{box-shadow:inset 0 0 0 2px var(--blue);color:var(--blue2);font-weight:700}
.d.sel{background:linear-gradient(135deg,var(--blue),var(--blue2));color:#fff;font-weight:700;box-shadow:0 4px 12px rgba(30,111,255,.5);animation:pop .25s ease both}
.d:disabled{color:#c3cbdb;cursor:not-allowed}
.d.empty{visibility:hidden}
.picked{margin-top:8px;padding:6px 10px;border-radius:30px;background:#eef3ff;color:var(--blue2);font-size:12px;font-weight:500;
  display:flex;align-items:center;justify-content:center;gap:6px}

.hw .slots{padding:14px;border-radius:14px;background:#eef3ff;margin-bottom:14px}
.hw .slot{margin:6px 6px 0 0;padding:8px 16px;border:1.5px solid var(--blue);border-radius:999px;background:#fff;color:var(--blue);
  font:500 14px 'Poppins',sans-serif;cursor:pointer;transition:.25s;animation:pop .35s ease both}
.hw .slot:hover:not(:disabled){background:var(--blue);color:#fff;transform:translateY(-2px)}
.hw .slot.sel{background:linear-gradient(135deg,var(--blue),var(--blue2));color:#fff;box-shadow:0 5px 14px rgba(30,111,255,.45)}
.hw .slot:disabled{background:#eceef3;color:#a3a7b8;border-color:#eceef3;cursor:not-allowed}

.sum{display:none;margin:4px 0 14px;padding:14px 16px;border-radius:14px;background:#fff;border-left:5px solid var(--blue);
  box-shadow:0 6px 18px rgba(30,60,130,.1);font-size:14px;animation:pop .4s ease both}
.sum b{color:var(--blue2)}
.hw .send{width:100%;padding:14px;border:0;border-radius:14px;color:#fff;font:600 16px 'Poppins',sans-serif;cursor:pointer;
  background:linear-gradient(135deg,var(--blue),var(--blue2));box-shadow:0 8px 20px rgba(30,111,255,.4);transition:.25s;
  display:flex;align-items:center;justify-content:center;gap:8px}
.hw .send:hover{transform:translateY(-3px);box-shadow:0 12px 26px rgba(30,111,255,.55)}
.hw .send:active{transform:scale(.97)}
.hw .send .material-icons{transition:transform .3s}
.hw .send:hover .material-icons{transform:translateX(6px) rotate(-20deg)}
@media (prefers-reduced-motion:reduce){*{animation:none!important;transition:none!important}}
</style>
</head>
<body>
<div class="blob b1"></div><div class="blob b2"></div>

<button type="button" class="back" onclick="goBack()" aria-label="Go back">
  <span class="ic"><span class="material-icons">arrow_back</span></span>Back
</button>

<div class="wrap">

<div class="topbar"><span class="ttl">Hire Worker</span></div>

<div class="worker">
  <div class="avatar"><?= e(mb_strtoupper(mb_substr($wk["name"], 0, 1))) ?></div>
  <div>
    <h2><span class="material-icons">handshake</span> Hire <?= e($wk["name"]) ?></h2>
    <span class="skill"><?= e($wk["skill"]) ?></span>
  </div>
</div>

<form class="hw" method="post">
<div class="progress"><i id="bar"></i></div>

<div class="field"><span class="material-icons">title</span><input name="title" placeholder="Job title" required></div>
<div class="field"><span class="material-icons">construction</span><input name="amount" placeholder="Amount of work (e.g. 3 fans)" required></div>
<div class="field"><span class="material-icons">notes</span><textarea name="details" id="details" rows="3" maxlength="500" placeholder="How should the work be done?" required></textarea></div>
<div class="cnt"><span id="dc">0</span>/500</div>
<div class="field"><span class="material-icons">place</span><input name="location" placeholder="Location" required></div>
<div class="field"><span class="material-icons">call</span><input name="phone" pattern="[0-9]{10}" inputmode="numeric" maxlength="10" placeholder="Phone (10 digits)" value="<?= e($u["phone"]) ?>" required></div>
<div class="field"><span class="material-icons">currency_rupee</span><input type="number" name="price" id="price" min="1" placeholder="Price you offer (₹)" required></div>
<div class="chips">
  <button type="button" class="chip" data-p="200">₹200</button>
  <button type="button" class="chip" data-p="500">₹500</button>
  <button type="button" class="chip" data-p="1000">₹1000</button>
  <button type="button" class="chip" data-add="100">+₹100</button>
</div>

<label><span class="material-icons">event</span>Book a time slot (optional)</label>

<!-- small calendar (drives the hidden #sd input used by the original slot logic) -->
<input type="hidden" id="sd">
<div class="cal">
  <div class="quick">
    <button type="button" class="chip" data-o="0">Today</button>
    <button type="button" class="chip" data-o="1">Tomorrow</button>
    <button type="button" class="chip" data-o="2">In 2 days</button>
  </div>
  <div class="cal-h">
    <button type="button" class="nav" id="prev" aria-label="Previous month"><span class="material-icons">chevron_left</span></button>
    <div class="mon" id="mon"></div>
    <button type="button" class="nav" id="next" aria-label="Next month"><span class="material-icons">chevron_right</span></button>
  </div>
  <div class="wd"><span>S</span><span>M</span><span>T</span><span>W</span><span>T</span><span>F</span><span>S</span></div>
  <div class="days" id="days"></div>
  <div class="picked" id="picked"><span class="material-icons" style="font-size:16px">touch_app</span>Tap a date</div>
</div>

<div id="sl" class="slots"><small>Pick a date to see the free times.</small></div><input type="hidden" name="slot" id="slot">

<div class="sum" id="sum"></div>

<button class="send"><span>Send Request</span><span class="material-icons">send</span></button>
</form>
</div>

<script>
function goBack(){
  if (document.referrer && history.length > 1) history.back();
  else location.href = "dashboard.php"; // change to your customer dashboard / workers list file if different
}

/* ---- original slot loading logic (unchanged) ---- */
sd.onchange=async function(){let box=document.getElementById("sl");box.textContent="Loading…";slot.value="";let d=await (await fetch("slots.php?w=<?= $w ?>&d="+sd.value)).json();box.innerHTML="";
if(!d.slots.length){let m=document.createElement("small");m.textContent=d.note;box.appendChild(m);updSummary();return}
let m=document.createElement("small");m.textContent=d.note+" · grey = already booked";box.appendChild(m);box.appendChild(document.createElement("br"));
d.slots.forEach(function(s){let b=document.createElement("button");b.type="button";b.className="slot";b.textContent=s.t;b.disabled=!s.free;b.onclick=function(){document.querySelectorAll(".slot").forEach(function(x){x.classList.remove("sel")});b.classList.add("sel");slot.value=sd.value+" "+s.t;updSummary()};box.appendChild(b)})}

/* ---- small calendar ---- */
const MONTHS=["January","February","March","April","May","June","July","August","September","October","November","December"];
const parseD=s=>{const [y,m,d]=s.split("-").map(Number);return new Date(y,m-1,d)};
const fmtD=d=>d.getFullYear()+"-"+String(d.getMonth()+1).padStart(2,"0")+"-"+String(d.getDate()).padStart(2,"0");
const MIN=parseD("<?= date("Y-m-d") ?>"), MAX=parseD("<?= date("Y-m-d", strtotime("+30 days")) ?>");
let view=new Date(MIN.getFullYear(),MIN.getMonth(),1), chosen="";
const daysEl=document.getElementById("days"), monEl=document.getElementById("mon"),
      prevB=document.getElementById("prev"), nextB=document.getElementById("next"), pickedEl=document.getElementById("picked");

function renderCal(dir){
  monEl.textContent=MONTHS[view.getMonth()]+" "+view.getFullYear();
  daysEl.innerHTML="";
  daysEl.style.setProperty("--dx",(dir||1)*16+"px");
  daysEl.classList.remove("anim"); void daysEl.offsetWidth; daysEl.classList.add("anim");
  for(let i=0;i<view.getDay();i++){const e=document.createElement("span");e.className="d empty";daysEl.appendChild(e)}
  const last=new Date(view.getFullYear(),view.getMonth()+1,0).getDate();
  for(let n=1;n<=last;n++){
    const dt=new Date(view.getFullYear(),view.getMonth(),n), s=fmtD(dt);
    const b=document.createElement("button");
    b.type="button"; b.textContent=n; b.className="d";
    if(s===fmtD(MIN)) b.classList.add("today");
    if(s===chosen) b.classList.add("sel");
    if(dt<MIN||dt>MAX) b.disabled=true;
    b.onclick=()=>pick(s,dt);
    daysEl.appendChild(b);
  }
  const vi=view.getFullYear()*12+view.getMonth();
  prevB.disabled = vi <= MIN.getFullYear()*12+MIN.getMonth();
  nextB.disabled = vi >= MAX.getFullYear()*12+MAX.getMonth();
}
function pick(s,dt){
  chosen=s; sd.value=s;
  view=new Date(dt.getFullYear(),dt.getMonth(),1);
  pickedEl.innerHTML='<span class="material-icons" style="font-size:16px">event_available</span>'+
    dt.toLocaleDateString(undefined,{weekday:"short",day:"numeric",month:"short",year:"numeric"});
  renderCal(0);
  sd.dispatchEvent(new Event("change"));   // triggers the original slot loader
}
prevB.onclick=()=>{view=new Date(view.getFullYear(),view.getMonth()-1,1);renderCal(-1)};
nextB.onclick=()=>{view=new Date(view.getFullYear(),view.getMonth()+1,1);renderCal(1)};
document.querySelectorAll(".quick .chip").forEach(c=>c.onclick=()=>{
  const dt=new Date(MIN.getFullYear(),MIN.getMonth(),MIN.getDate()+parseInt(c.dataset.o));
  if(dt<=MAX) pick(fmtD(dt),dt);
});
renderCal(1);

/* ---- other visual features (client-side only) ---- */
const form=document.querySelector("form.hw"), req=[...form.querySelectorAll("[required]")];
const bar=document.getElementById("bar"), priceEl=document.getElementById("price");
function progress(){
  const done=req.filter(i=>i.value.trim()!=="").length;
  bar.style.width=Math.round(done/req.length*100)+"%";
}
function esc(s){const d=document.createElement("div");d.textContent=s;return d.innerHTML}
function updSummary(){
  const box=document.getElementById("sum"), t=form.elements["title"].value.trim(), p=priceEl.value;
  if(!t && !p && !slot.value){box.style.display="none";return}
  box.style.display="block";
  box.innerHTML="<b>Summary:</b> "+(t?esc(t):"Untitled job")+(p?" · <b>₹"+esc(p)+"</b>":"")+(slot.value?" · "+esc(slot.value):" · no slot booked");
}
form.addEventListener("input",()=>{progress();updSummary()});
document.getElementById("details").addEventListener("input",e=>document.getElementById("dc").textContent=e.target.value.length);
form.elements["phone"].addEventListener("input",e=>e.target.value=e.target.value.replace(/\D/g,"").slice(0,10));
document.querySelectorAll(".chips .chip").forEach(c=>c.onclick=()=>{
  priceEl.value=c.dataset.p?c.dataset.p:(parseInt(priceEl.value||0)+parseInt(c.dataset.add));
  progress();updSummary();
});
progress();
</script>
</body>
</html>