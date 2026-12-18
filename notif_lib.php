<?php
// Notification helpers + bell script. Loaded from config.php with require_once (see bottom of config.php).
// No business logic here: it only formats and displays notifications.

// Split a stored message into icon name + clean text.
function notif_parts($m)
{
    $m = (string) $m;
    $icon = "notifications";
    if (preg_match('/<span class="material-icons[^"]*">([a-z0-9_]+)<\/span>/i', $m, $x)) {
        $icon = $x[1];
    }
    $text = preg_replace('/<span class="material-icons[^"]*">[^<]*<\/span>/i', "", $m);
    $text = trim(html_entity_decode(strip_tags($text), ENT_QUOTES, "UTF-8"));
    return ["icon" => $icon, "text" => $text];
}

// "5 min ago" style time.
function time_ago($t)
{
    $ts = strtotime((string) $t);
    if (!$ts) {
        return "";
    }
    $d = time() - $ts;
    if ($d < 60) {
        return "Just now";
    }
    if ($d < 3600) {
        return floor($d / 60) . " min ago";
    }
    if ($d < 86400) {
        return floor($d / 3600) . " h ago";
    }
    if ($d < 604800) {
        return floor($d / 86400) . " d ago";
    }
    return date("d M Y", $ts);
}

// Translation rules: [regex on the English text, [lang => template]]. {1}, {2} = captured parts.
// To translate a new kind of notification, add one line here.
function notif_rules()
{
    return [
        ["^(.+) uploaded a certificate$", [
            "kn" => "{1} ಒಂದು ಪ್ರಮಾಣಪತ್ರವನ್ನು ಅಪ್‌ಲೋಡ್ ಮಾಡಿದ್ದಾರೆ",
            "hi" => "{1} ने एक प्रमाणपत्र अपलोड किया",
        ]],
        ["^Your certificate was approved: (.+)$", [
            "kn" => "ನಿಮ್ಮ ಪ್ರಮಾಣಪತ್ರವನ್ನು ಅನುಮೋದಿಸಲಾಗಿದೆ: {1}",
            "hi" => "आपका प्रमाणपत्र स्वीकृत हो गया: {1}",
        ]],
        ["^Your certificate was rejected: (.+)$", [
            "kn" => "ನಿಮ್ಮ ಪ್ರಮಾಣಪತ್ರವನ್ನು ತಿರಸ್ಕರಿಸಲಾಗಿದೆ: {1}",
            "hi" => "आपका प्रमाणपत्र अस्वीकृत कर दिया गया: {1}",
        ]],
        // Time labels from time_ago()
        ["^Just now$", ["kn" => "ಈಗಷ್ಟೇ", "hi" => "अभी अभी"]],
        ["^(\\d+) min ago$", ["kn" => "{1} ನಿಮಿಷಗಳ ಹಿಂದೆ", "hi" => "{1} मिनट पहले"]],
        ["^(\\d+) h ago$", ["kn" => "{1} ಗಂಟೆ ಹಿಂದೆ", "hi" => "{1} घंटे पहले"]],
        ["^(\\d+) d ago$", ["kn" => "{1} ದಿನಗಳ ಹಿಂದೆ", "hi" => "{1} दिन पहले"]],
    ];
}

// Translate one notification text (PHP side, for notifications.php). Falls back to the original.
function notif_tr($s, $lang)
{
    if (!$lang || $lang == "en") {
        return $s;
    }
    foreach (notif_rules() as $r) {
        if (isset($r[1][$lang]) && preg_match("~" . str_replace("~", "\\~", $r[0]) . "~iu", $s, $m)) {
            return preg_replace_callback("/\{(\d)\}/", function ($x) use ($m) {
                return $m[(int) $x[1]] ?? "";
            }, $r[1][$lang]);
        }
    }
    return $s;
}

// Bell dropdown, unread badge, toast, 15 s polling. Printed by foot().
function notif_script()
{
    $T = json_encode(
        [
            "title" => t("Notifications"),
            "mark" => t("Mark all read"),
            "none" => t("No notifications yet"),
            "all" => t("View all notifications"),
            "tabAll" => t("All"),
            "tabNew" => t("Unread"),
            "caught" => t("You're all caught up"),
            "close" => t("Close"),
            "lang" => t("Language"),
        ],
        JSON_UNESCAPED_UNICODE,
    );
        echo "<script>var NT=" . $T . ";var NR=" . json_encode(notif_rules(), JSON_UNESCAPED_UNICODE) . ";var CS=" . json_encode($_SESSION["csrf"] ?? "") . ";</script>";
    echo <<<'JS'
<style>
#np{position:fixed;z-index:100000;right:auto;background:#fff;color:#1f2937;border-radius:20px;
  box-shadow:0 20px 60px rgba(37,99,235,.25),0 4px 14px rgba(0,0,0,.12);overflow:hidden;display:flex;flex-direction:column;
  border:1px solid #e5e9f5;text-align:left;font-family:inherit;transform-origin:top right;animation:npop .28s cubic-bezier(.2,.9,.3,1.2)}
#np[hidden]{display:none!important}
#bc[hidden]{display:none!important}
#bc:not([hidden]){animation:bpulse 1.8s ease-out infinite}
@keyframes bpulse{0%{box-shadow:0 0 0 0 rgba(37,99,235,.55)}100%{box-shadow:0 0 0 9px rgba(37,99,235,0)}}
@keyframes npop{from{opacity:0;transform:translateY(-8px) scale(.94)}to{opacity:1;transform:none}}
@keyframes nin{from{opacity:0;transform:translateX(-14px)}to{opacity:1;transform:none}}

/* Header */
#np .nh{display:flex;justify-content:space-between;align-items:center;gap:10px;padding:16px 18px 12px;
  background:linear-gradient(135deg,#2563eb,#6366f1);color:#fff;font-size:16px}
#np .nh b{display:flex;align-items:center;gap:8px;font-weight:700;letter-spacing:.01em}
#np .nh .cnt{background:rgba(255,255,255,.25);border-radius:999px;padding:1px 9px;font-size:12px;font-weight:600}
#np .nh a{font-size:12px;font-weight:600;color:#fff;text-decoration:none;background:rgba(255,255,255,.18);
  padding:6px 12px;border-radius:999px;transition:all .2s;white-space:nowrap}
#np .nh a:hover{background:#fff;color:#2563eb;transform:translateY(-1px)}

/* Tabs */
#np .nt{display:flex;gap:8px;padding:10px 14px;background:#f5f8ff;border-bottom:1px solid #e5e9f5}
#np .nt button{flex:1;border:1px solid #dbe4ff;background:#fff;color:#1f2937;border-radius:999px;padding:7px 10px;
  font:inherit;font-size:12.5px;font-weight:600;cursor:pointer;transition:all .2s}
#np .nt button span{background:rgba(37,99,235,.14);color:#2563eb;border-radius:999px;padding:0 7px;margin-left:4px;font-size:11px}
#np .nt button:hover{background:#2563eb;color:#fff;transform:translateY(-1px)}
#np .nt button.on{background:#2563eb;color:#fff;border-color:#2563eb;box-shadow:0 4px 12px rgba(37,99,235,.35)}
#np .nt button.on span,#np .nt button:hover span{background:rgba(255,255,255,.25);color:#fff}

/* List */
#np .nl2{overflow-y:auto;flex:1;scrollbar-width:thin;scrollbar-color:#2563eb #f5f8ff}
#np .ni{display:flex;gap:12px;align-items:flex-start;padding:13px 18px;text-decoration:none;color:inherit;
  border-bottom:1px solid #f0f3fb;position:relative;animation:nin .4s both;transition:background .2s,padding .2s}
#np .ni:hover{background:#f0f5ff;padding-left:22px}
#np .ni.new{background:#eef3ff;box-shadow:inset 3px 0 0 #2563eb}
#np .ni.new:after{content:"";position:absolute;right:16px;top:20px;width:9px;height:9px;border-radius:50%;
  background:#2563eb;animation:bpulse 1.8s ease-out infinite}
#np .nic{flex:none;width:40px;height:40px;border-radius:12px;background:linear-gradient(135deg,#2563eb,#6366f1);
  color:#fff;display:flex;align-items:center;justify-content:center;transition:transform .3s}
#np .ni:hover .nic{transform:rotate(-8deg) scale(1.1)}
#np .nic .material-icons{font-size:21px;color:#fff}
#np .nbd{display:flex;flex-direction:column;gap:3px;min-width:0;padding-right:18px}
#np .ntx{font-size:13.5px;line-height:1.4;word-break:break-word}
#np .ntm{color:#6b7280;font-size:11.5px}
#np .ne{padding:38px 16px;text-align:center;color:#6b7280;font-size:14px}
#np .ne .material-icons{display:block;font-size:46px;color:#2563eb;opacity:.7;margin-bottom:8px;animation:nbob 2.4s ease-in-out infinite}
@keyframes nbob{0%,100%{transform:translateY(0)}50%{transform:translateY(-6px)}}

/* Language switcher */
#np .nlg{display:flex;align-items:center;gap:6px;padding:8px 14px;border-bottom:1px solid #e5e9f5;background:#fff}
#np .nlg .material-icons{font-size:18px;color:#2563eb}
#np .nlg button{border:1px solid #dbe4ff;background:#fff;color:#1f2937;border-radius:999px;padding:4px 12px;
  font:inherit;font-size:12px;font-weight:600;cursor:pointer;transition:all .2s}
#np .nlg button:hover{background:#2563eb;color:#fff;transform:translateY(-1px)}
#np .nlg button.on{background:#2563eb;color:#fff;border-color:#2563eb;box-shadow:0 4px 12px rgba(37,99,235,.35)}
body.dark #np .nlg{background:#111a30;border-color:#22304f}
body.dark #np .nlg button{background:#111a30;color:#e5e7eb;border-color:#22304f}
body.dark #np .nlg button.on{background:#2563eb;color:#fff}

/* Footer: blue button */
#np .nv{display:flex;align-items:center;justify-content:center;gap:6px;margin:12px 14px;padding:11px;font-size:13px;
  color:#fff;background:#2563eb;text-decoration:none;font-weight:600;border-radius:12px;transition:all .2s}
#np .nv:hover{background:#1d4ed8;transform:translateY(-2px);box-shadow:0 8px 18px rgba(37,99,235,.4)}
#np .nv .material-icons{font-size:18px;transition:transform .2s}
#np .nv:hover .material-icons{transform:translateX(4px)}

/* Dark mode */
body.dark #np{background:#111a30;color:#e5e7eb;border-color:#22304f}
body.dark #np .nt{background:#0d1528;border-color:#22304f}
body.dark #np .nt button{background:#111a30;color:#e5e7eb;border-color:#22304f}
body.dark #np .nt button.on{background:#2563eb;color:#fff}
body.dark #np .ni{border-color:#1b2744}
body.dark #np .ni.new{background:#162243}
body.dark #np .ni:hover{background:#1a2a50}
body.dark #np .ntm,body.dark #np .ne{color:#94a3b8}

/* Toast */
.toast{position:fixed;right:18px;bottom:80px;z-index:100001;background:#0f172a;color:#fff;padding:14px 38px 16px 14px;
  border-radius:16px;box-shadow:0 14px 36px rgba(37,99,235,.35);text-decoration:none;max-width:340px;font-size:14px;
  overflow:hidden;display:flex;gap:10px;align-items:flex-start;border:1px solid rgba(96,165,250,.35);animation:tin .35s cubic-bezier(.2,.9,.3,1.2)}
.toast .tic{flex:none;width:32px;height:32px;border-radius:10px;background:linear-gradient(135deg,#2563eb,#6366f1);
  display:flex;align-items:center;justify-content:center}
.toast .material-icons{font-size:18px;vertical-align:middle;color:#fff}
.toast .tx{line-height:1.4;padding-top:5px}
.toast .tx2{position:absolute;top:8px;right:8px;width:24px;height:24px;border:0;border-radius:50%;background:#2563eb;color:#fff;
  cursor:pointer;display:flex;align-items:center;justify-content:center;padding:0;transition:all .2s}
.toast .tx2:hover{background:#1d4ed8;transform:rotate(90deg)}
.toast .tx2 .material-icons{font-size:15px}
.toast .tp{position:absolute;left:0;bottom:0;height:3px;background:linear-gradient(90deg,#2563eb,#60a5fa);width:100%;
  transform-origin:left;animation:tprog 6s linear forwards}
.toast.out{animation:tout .3s forwards}
@keyframes tprog{to{transform:scaleX(0)}}
@keyframes tin{from{opacity:0;transform:translateX(40px)}to{opacity:1;transform:none}}
@keyframes tout{to{opacity:0;transform:translateX(40px)}}
#bell.ring .material-icons,#bell.ring svg{animation:rg 1s ease 1}
@keyframes rg{0%,100%{transform:rotate(0)}20%{transform:rotate(14deg)}40%{transform:rotate(-12deg)}60%{transform:rotate(8deg)}80%{transform:rotate(-6deg)}}
</style>
<script>
(function(){
try{
var bell=document.getElementById("bell");
if(!bell)return;
function mk(t,c,x){var e=document.createElement(t);if(c)e.className=c;if(x!=null)e.textContent=x;return e}
function ic(n){return mk("span","material-icons mi",n||"notifications")}

/* Make sure the badge and the panel exist (some pages rebuild the header) */
var badge=document.getElementById("bc");
if(!badge){badge=mk("b","","0");badge.id="bc";badge.hidden=true;var la=bell.querySelector("a");(la||bell).appendChild(badge)}
var panel=document.getElementById("np");
if(!panel){panel=mk("div");panel.id="np";panel.hidden=true}
/* Move the panel to <body>: sidebars / sticky headers / transforms can no longer clip it */
if(panel.parentNode!==document.body)document.body.appendChild(panel);
var last=parseInt(badge.textContent,10)||0;
var tab="all",data=null;

/* Translation: language is remembered in this browser, English = original text */
var lang="en";
try{lang=localStorage.getItem("ntlang")||"en"}catch(e){}
function tr(s){
  s=String(s||"");if(lang=="en")return s;
  for(var k=0;k<NR.length;k++){
    var m=new RegExp(NR[k][0],"i").exec(s);
    if(m&&NR[k][1][lang])return NR[k][1][lang].replace(/\{(\d)\}/g,function(_,n){return m[n]||""})}
  return s}

function row(i,n){
  var a=mk("a","ni"+(i.seen==1?"":" new"));a.href=i.link||"notifications.php";
  a.style.animationDelay=(Math.min(n,8)*0.05)+"s";
  var b=mk("span","nic");b.appendChild(ic(i.icon));a.appendChild(b);
    var w=mk("span","nbd");w.appendChild(mk("span","ntx",tr(i.text||i.msg||"")));w.appendChild(mk("small","ntm",tr(i.ago||"")));
  a.appendChild(w);return a}
function toast(i){
  try{if(window.Notification&&Notification.permission=="granted"&&document.hidden)new Notification("Workonnect",{body:i.text||i.msg,icon:"icons/icon-192.png"})}catch(e){}
  var t=mk("a","toast");t.href=i.link||"notifications.php";
  var tic=mk("span","tic");tic.appendChild(ic(i.icon));t.appendChild(tic);
  t.appendChild(mk("span","tx",tr(i.text||i.msg||"")));
  var x=mk("button","tx2");x.type="button";x.setAttribute("aria-label",NT.close);x.appendChild(ic("close"));
  function kill(){t.classList.add("out");setTimeout(function(){t.remove()},300)}
  x.onclick=function(e){e.preventDefault();e.stopPropagation();kill()};
  t.appendChild(x);t.appendChild(mk("span","tp"));
  document.body.appendChild(t);
  setTimeout(function(){if(t.parentNode)kill()},6000)}
function place(){
  var trg=bell.querySelector("a")||bell,r=trg.getBoundingClientRect();
  var w=Math.min(380,innerWidth-16),side=r.left<innerWidth/2&&innerWidth>800;
  var left=side?r.right+8:r.right-w;left=Math.max(8,Math.min(left,innerWidth-w-8));
  var top=side?Math.max(8,r.top-8):r.bottom+8;
  panel.style.width=w+"px";panel.style.left=left+"px";panel.style.right="auto";panel.style.top=top+"px";
  panel.style.maxHeight=Math.max(200,innerHeight-top-12)+"px"}

/* Build the panel from the last data (also used when switching tabs) */
function render(){
  var d=data;if(!d)return;
  var keep=panel.querySelector(".nl2"),top=keep?keep.scrollTop:0;
  panel.innerHTML="";
  var h=mk("div","nh");
  var tt=mk("b","");tt.appendChild(ic("notifications"));tt.appendChild(document.createTextNode(NT.title));
  if(d.unread)tt.appendChild(mk("span","cnt",d.unread>99?"99+":d.unread));
  h.appendChild(tt);
  var m=mk("a","",NT.mark);m.href="#";
  m.onclick=function(){fetch("notif.php",{method:"POST",credentials:"same-origin",body:new URLSearchParams({csrf:CS})}).then(window.loadN);return false};
  h.appendChild(m);panel.appendChild(h);

  var nt=mk("div","nt");
  [["all",NT.tabAll,d.items.length],["new",NT.tabNew,d.items.filter(function(i){return i.seen!=1}).length]].forEach(function(x){
    var b=mk("button",tab==x[0]?"on":"",x[1]);b.type="button";b.appendChild(mk("span","",x[2]));
    b.onclick=function(e){e.stopPropagation();tab=x[0];render()};
    nt.appendChild(b)});
  panel.appendChild(nt);

    var lg=mk("div","nlg");lg.appendChild(ic("translate"));
  [["en","English"],["kn","ಕನ್ನಡ"],["hi","हिन्दी"]].forEach(function(x){
    var b=mk("button",lang==x[0]?"on":"",x[1]);b.type="button";b.title=NT.lang;
    b.onclick=function(e){e.stopPropagation();lang=x[0];try{localStorage.setItem("ntlang",lang)}catch(er){}render()};
    lg.appendChild(b)});
  panel.appendChild(lg);

  var l=mk("div","nl2");
  var items=tab=="new"?d.items.filter(function(i){return i.seen!=1}):d.items;
  if(!items.length){
    var e=mk("div","ne");e.appendChild(ic(tab=="new"&&d.items.length?"done_all":"notifications_off"));
    e.appendChild(document.createTextNode(tab=="new"&&d.items.length?NT.caught:NT.none));l.appendChild(e)}
  items.forEach(function(i,n){l.appendChild(row(i,n))});
  panel.appendChild(l);l.scrollTop=top;
  var v=mk("a","nv","");v.appendChild(document.createTextNode(NT.all));v.appendChild(ic("arrow_forward"));
  v.href="notifications.php";panel.appendChild(v)}

window.loadN=function(){
  fetch("notif.php",{credentials:"same-origin"}).then(function(r){return r.json()}).then(function(d){
    badge.textContent=d.unread>99?"99+":d.unread;badge.hidden=!d.unread;bell.classList.toggle("ring",d.unread>0);
    data=d;render();
    if(d.unread>last&&d.items[0])toast(d.items[0]);
    last=d.unread;
    if(!panel.hidden)place();
  }).catch(function(){})};

window.tb=function(){
  try{if(window.Notification&&Notification.permission=="default")Notification.requestPermission()}catch(e){}
  panel.hidden=!panel.hidden;
  if(!panel.hidden){place();window.loadN()}
  return false};

/* The bell link: works even if its inline onclick is missing */
var bl=bell.querySelector("a");
if(bl&&!bl.getAttribute("onclick"))bl.addEventListener("click",function(e){e.preventDefault();window.tb()});

document.addEventListener("click",function(e){if(!bell.contains(e.target)&&!panel.contains(e.target))panel.hidden=true});
document.addEventListener("keydown",function(e){if(e.key=="Escape")panel.hidden=true});
addEventListener("resize",function(){if(!panel.hidden)place()});
addEventListener("scroll",function(){if(!panel.hidden)place()},true);
window.loadN();setInterval(window.loadN,15000);
}catch(err){console.error("Notifications:",err)}
})();
</script>
JS;
}