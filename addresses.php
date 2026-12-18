<?php // Customer address book (Home, Office...) used as quick options when posting a job
require "config.php";
need("customer");
$u = me();
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST["address"]) && trim($_POST["address"]) !== "") {
        $pdo->prepare(
            "INSERT INTO addresses(user_id,label,address)VALUES(?,?,?)",
        )->execute([
            $u["id"],
            substr($_POST["label"], 0, 30),
            substr($_POST["address"], 0, 150),
        ]);
    }
    if (isset($_POST["del"])) {
        $pdo->prepare(
            "DELETE FROM addresses WHERE id=? AND user_id=?",
        )->execute([(int) $_POST["del"], $u["id"]]);
    }
    header("Location: addresses.php");
    exit();
}
$s = $pdo->prepare("SELECT * FROM addresses WHERE user_id=?");
$s->execute([$u["id"]]);
$rows = $s->fetchAll();
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Addresses</title>
<link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
:root{--blue:#1e6fff;--blue2:#0a4fd6;--bg1:#eaf1ff;--bg2:#f7f0ff;--text:#1b2437}
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Poppins',sans-serif;color:var(--text);min-height:100vh;
  background:linear-gradient(135deg,var(--bg1),var(--bg2),var(--bg1));background-size:300% 300%;
  animation:bg 12s ease infinite;padding:24px 16px 60px;overflow-x:hidden}
@keyframes bg{0%,100%{background-position:0 50%}50%{background-position:100% 50%}}
.blob{position:fixed;border-radius:50%;filter:blur(60px);opacity:.35;z-index:0;animation:float 9s ease-in-out infinite}
.b1{width:260px;height:260px;background:#6aa5ff;top:-60px;left:-60px}
.b2{width:300px;height:300px;background:#c6a6ff;bottom:-80px;right:-80px;animation-delay:-4s}
@keyframes float{50%{transform:translate(30px,40px) scale(1.1)}}
.wrap{position:relative;z-index:1;max-width:900px;margin:0 auto}

/* animated back button */
.back{display:inline-flex;align-items:center;gap:8px;padding:10px 20px 10px 14px;border:0;border-radius:50px;cursor:pointer;
  background:linear-gradient(135deg,var(--blue),var(--blue2));color:#fff;font:600 15px 'Poppins',sans-serif;
  box-shadow:0 6px 18px rgba(30,111,255,.4);position:relative;overflow:hidden;transition:.3s;
  animation:slideIn .6s ease both}
.back .material-icons{transition:transform .3s}
.back:hover{transform:translateX(-4px);box-shadow:0 10px 24px rgba(30,111,255,.55)}
.back:hover .material-icons{transform:translateX(-6px)}
.back:active{transform:scale(.95)}
.back::after{content:"";position:absolute;top:0;left:-120%;width:60%;height:100%;
  background:linear-gradient(120deg,transparent,rgba(255,255,255,.45),transparent);transform:skewX(-20deg);animation:shine 3s infinite}
@keyframes shine{to{left:160%}}
@keyframes slideIn{from{opacity:0;transform:translateX(-30px)}}

h2{margin:26px 0 18px;display:flex;align-items:center;gap:10px;font-size:28px;animation:fadeUp .6s .1s ease both}
h2 .material-icons{color:var(--blue);font-size:34px;animation:bounce 2s infinite}
@keyframes bounce{50%{transform:translateY(-6px)}}
@keyframes fadeUp{from{opacity:0;transform:translateY(24px)}}

.panel{background:rgba(255,255,255,.75);backdrop-filter:blur(12px);border-radius:20px;padding:18px;
  box-shadow:0 10px 30px rgba(30,60,130,.12);animation:fadeUp .6s .2s ease both}
.chips{display:flex;gap:8px;margin-bottom:12px;flex-wrap:wrap}
.chip{padding:6px 14px;border-radius:30px;border:1.5px solid var(--blue);background:#fff;color:var(--blue);
  font:500 13px 'Poppins',sans-serif;cursor:pointer;transition:.25s}
.chip:hover{background:var(--blue);color:#fff;transform:translateY(-2px)}
form.add{display:flex;gap:10px;flex-wrap:wrap}
input{flex:1;min-width:160px;padding:12px 14px;border:2px solid #d5e0f5;border-radius:12px;font:15px 'Poppins',sans-serif;
  outline:0;transition:.25s;background:#fff}
input:focus{border-color:var(--blue);box-shadow:0 0 0 4px rgba(30,111,255,.15)}
button{font-family:'Poppins',sans-serif}
.btn{padding:12px 24px;border:0;border-radius:12px;background:linear-gradient(135deg,var(--blue),var(--blue2));
  color:#fff;font-weight:600;font-size:15px;cursor:pointer;transition:.25s;box-shadow:0 5px 14px rgba(30,111,255,.35)}
.btn:hover{transform:translateY(-2px);box-shadow:0 9px 20px rgba(30,111,255,.5)}
.btn:active{transform:scale(.96)}

.search{position:relative;margin:22px 0 6px;animation:fadeUp .6s .3s ease both}
.search .material-icons{position:absolute;left:14px;top:50%;transform:translateY(-50%);color:var(--blue)}
.search input{width:100%;padding-left:46px}
.count{font-size:13px;color:#5b6b8c;margin:6px 4px 14px}

.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:16px}
.card{background:#fff;border-radius:18px;padding:18px;position:relative;overflow:hidden;
  box-shadow:0 6px 20px rgba(30,60,130,.1);transition:.3s;animation:pop .5s ease both}
.card::before{content:"";position:absolute;left:0;top:0;width:5px;height:100%;background:linear-gradient(var(--blue),#8e6bff)}
.card:hover{transform:translateY(-6px) rotate(-.4deg);box-shadow:0 14px 30px rgba(30,111,255,.22)}
@keyframes pop{from{opacity:0;transform:scale(.85) translateY(20px)}}
.card b{display:flex;align-items:center;gap:6px;font-size:17px;color:var(--blue2);margin-bottom:6px}
.card p{font-size:14px;color:#46536f;margin-bottom:14px;word-break:break-word}
.actions{display:flex;gap:8px}
.actions form{margin:0}
.sm{padding:8px 14px;border:0;border-radius:10px;background:var(--blue);color:#fff;font-size:13px;font-weight:500;
  cursor:pointer;display:inline-flex;align-items:center;gap:4px;transition:.25s}
.sm:hover{background:var(--blue2);transform:translateY(-2px)}
.sm .material-icons{font-size:16px}
.empty{text-align:center;padding:40px;color:#5b6b8c;grid-column:1/-1}
.empty .material-icons{font-size:56px;color:var(--blue);animation:bounce 2s infinite}
.toast{position:fixed;bottom:24px;left:50%;transform:translate(-50%,100px);background:var(--blue2);color:#fff;
  padding:10px 22px;border-radius:30px;transition:.4s;z-index:5}
.toast.show{transform:translate(-50%,0)}
</style>
</head>
<body>
<div class="blob b1"></div><div class="blob b2"></div>
<div class="wrap">

<button type="button" class="back" onclick="goBack()"><span class="material-icons">arrow_back</span>Back</button>

<h2><span class="material-icons">place</span> My Addresses</h2>

<div class="panel">
  <div class="chips">
    <button type="button" class="chip" data-l="Home">🏠 Home</button>
    <button type="button" class="chip" data-l="Office">🏢 Office</button>
    <button type="button" class="chip" data-l="Other">📍 Other</button>
  </div>
  <form method="post" class="add">
    <input name="label" id="label" placeholder="Label (Home / Office)" maxlength="30" required>
    <input name="address" placeholder="Full address" maxlength="150" required>
    <button class="btn">Save</button>
  </form>
</div>

<div class="search"><span class="material-icons">search</span>
  <input type="text" id="q" placeholder="Search saved addresses..."></div>
<div class="count" id="count"></div>

<div class="grid" id="grid">
<?php if (!$rows): ?>
  <div class="empty"><span class="material-icons">location_off</span><p>No addresses saved yet. Add your first one above!</p></div>
<?php endif; ?>
<?php foreach ($rows as $i => $x): ?>
  <div class="card" style="animation-delay:<?= $i * 0.07 ?>s">
    <b><span class="material-icons">place</span><?= e($x["label"]) ?></b>
    <p class="addr"><?= e($x["address"]) ?></p>
    <div class="actions">
      <button type="button" class="sm copy"><span class="material-icons">content_copy</span>Copy</button>
      <form method="post"><button class="sm" name="del" value="<?= $x["id"] ?>"><span class="material-icons">delete</span>Delete</button></form>
    </div>
  </div>
<?php endforeach; ?>
</div>
</div>
<div class="toast" id="toast">Address copied!</div>

<script>
function goBack(){
  if (document.referrer && history.length > 1) history.back();
  else location.href = "dashboard.php"; // change to your customer dashboard file if different
}
document.querySelectorAll(".chip").forEach(c=>c.onclick=()=>{
  const l=document.getElementById("label"); l.value=c.dataset.l; l.nextElementSibling.focus();
});
const cards=[...document.querySelectorAll("#grid .card")], count=document.getElementById("count");
function upd(){
  const q=document.getElementById("q").value.toLowerCase().trim(); let n=0;
  cards.forEach(c=>{const m=c.textContent.toLowerCase().includes(q); c.style.display=m?"":"none"; if(m)n++;});
  count.textContent = cards.length ? n+" of "+cards.length+" addresses" : "";
}
document.getElementById("q").addEventListener("input",upd); upd();
document.querySelectorAll(".copy").forEach(b=>b.onclick=()=>{
  const t=b.closest(".card").querySelector(".addr").textContent;
  (navigator.clipboard?navigator.clipboard.writeText(t):Promise.reject()).catch(()=>{
    const a=document.createElement("textarea");a.value=t;document.body.appendChild(a);a.select();document.execCommand("copy");a.remove();
  });
  const T=document.getElementById("toast");T.classList.add("show");setTimeout(()=>T.classList.remove("show"),1500);
});
</script>
</body>
</html>