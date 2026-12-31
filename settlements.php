<?php // Admin: pay each worker their share (money collected by the platform minus the 10% fee) and record the payment reference
require "config.php";
need("admin");
$msg = "";
$cond =
    "j.paid=1 AND j.refunded=0 AND j.disputed=0 AND (j.escrow=0 OR j.confirmed=1) AND j.settled=0";
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $wid = (int) $_POST["w"];
    $ref = trim($_POST["ref"] ?? "");
    $ids = array_filter(array_map("intval", explode(",", $_POST["ids"] ?? "")));
    if ($ref === "" || !$ids) {
        $msg = "Enter the payment reference (UPI ref or note).";
    } else {
        $in = implode(",", $ids);
        $s = $pdo->prepare(
            "SELECT COUNT(*) n,COALESCE(SUM(j.price-j.commission+j.tip),0) a FROM jobs j WHERE j.worker_id=? AND j.id IN($in) AND $cond",
        );
        $s->execute([$wid]);
        $t = $s->fetch();
        if ($t["n"]) {
            $pdo->prepare(
                "UPDATE jobs j SET j.settled=1,j.settled_at=NOW(),j.settle_ref=? WHERE j.worker_id=? AND j.id IN($in) AND $cond",
            )->execute([substr($ref, 0, 40), $wid]);
            notify(
                $wid,
                '<span class="material-icons mi">attach_money</span> ₹' .
                    (int) $t["a"] .
                    " was paid to you for " .
                    $t["n"] .
                    " job(s). Reference: " .
                    $ref,
                "earnings.php",
            );
            logit(
                "Settled ₹" .
                    (int) $t["a"] .
                    " with worker #" .
                    $wid .
                    " (ref " .
                    $ref .
                    ")",
            );
        }
        header("Location: settlements.php");
        exit();
    }
}
$by = [];
foreach (
    $pdo
        ->query(
            "SELECT j.id,j.title,j.worker_id,u.name,u.phone,u.upi_id,(j.price-j.commission+j.tip) amt FROM jobs j JOIN users u ON u.id=j.worker_id WHERE $cond ORDER BY u.name,j.id",
        )
        ->fetchAll()
    as $r
) {
    $by[$r["worker_id"]][] = $r;
}
$pend = 0;
foreach ($by as $L) {
    foreach ($L as $r) {
        $pend += $r["amt"];
    }
}
$done = (int) $pdo
    ->query(
        "SELECT COALESCE(SUM(price-commission+tip),0) FROM jobs WHERE settled=1",
    )
    ->fetchColumn();
head("Settlements");
echo d_top("settlements.php");
?>
<style>
/* Simple settlements styling (scoped to .st) */
.st{--s:#4f46e5}
.st>h2:first-of-type{display:flex;align-items:center;gap:8px;margin:0 0 14px;padding-bottom:10px;border-bottom:3px solid var(--s);animation:sIn .4s ease both}
.st>h2:first-of-type .mi{color:var(--s)}
.st .grid>.card{border-radius:14px;border-left:5px solid var(--s);animation:sIn .45s ease both;transition:transform .25s,box-shadow .25s}
.st .grid>.card:nth-child(1){border-left-color:#f59e0b;animation-delay:.05s}
.st .grid>.card:nth-child(2){border-left-color:#12b76a;animation-delay:.12s}
.st .grid>.card:hover{transform:translateY(-4px);box-shadow:0 10px 24px rgba(0,0,0,.1)}
.st .grid>.card h2{margin:6px 0 0}
.st .wc{border-radius:14px;border-left:5px solid var(--s);animation:sIn .45s ease both;transition:transform .25s,box-shadow .25s}
.st .wc:hover{transform:translateY(-3px);box-shadow:0 10px 24px rgba(0,0,0,.1)}
.st .wc input:not([type=hidden]){flex:1;padding:10px 12px;border:1.5px solid #dcdfe8;border-radius:10px;transition:border-color .2s,box-shadow .2s}
.st .wc input:not([type=hidden]):focus{outline:none;border-color:var(--s);box-shadow:0 0 0 3px rgba(79,70,229,.15)}
.st .btn,.st button{transition:transform .15s,box-shadow .2s,filter .2s}
.st .btn:hover,.st button:hover{transform:translateY(-2px);box-shadow:0 6px 14px rgba(0,0,0,.18);filter:brightness(1.06)}
.st .btn:active,.st button:active{transform:scale(.97)}
.st .uq{margin-top:8px;padding:6px;display:inline-block;background:#fff;border:1px solid #e3e6f0;border-radius:10px}
.st h3{margin:24px 0 10px;padding-left:10px;border-left:4px solid var(--s)}
.st table{width:100%;border-collapse:separate;border-spacing:0;background:#fff;border-radius:12px;overflow:hidden}
.st th{background:var(--s);color:#fff;padding:11px 12px;text-align:left}
.st td{padding:10px 12px;border-bottom:1px solid #eef0f6;transition:background .2s}
.st tr:hover td{background:#f4f3ff}
.st p.err:empty{display:none}
@keyframes sIn{from{opacity:0;transform:translateY(12px)}to{opacity:1;transform:none}}
@media (prefers-reduced-motion:reduce){.st *{animation:none!important;transition:none!important}}

/* ===== Settlements: clean blue UI + modern animation (CSS only) ===== */
.st{--b:#2563eb;--b2:#1d4ed8;--b3:#3b82f6;--cy:#06b6d4;--ink:#1e293b;--muted:#64748b;--line:#e5e9f2}
body:not(.dark),body:not(.dark) main{background:#f5f7fb!important}

/* banner: flowing blue gradient + moving light */
.st>h2:first-of-type{display:flex;align-items:center;gap:10px;position:relative;overflow:hidden;margin:0 0 18px!important;padding:22px 24px!important;
  border:0!important;border-radius:18px!important;color:#fff!important;font-size:clamp(18px,2.6vw,25px);font-weight:700;
  background:linear-gradient(120deg,#1e40af,#2563eb,#0ea5e9,#2563eb)!important;background-size:300% 300%!important;
  box-shadow:0 14px 30px -14px rgba(37,99,235,.75)!important;animation:sDrop .6s cubic-bezier(.2,.8,.2,1) both,sFlow 9s ease infinite}
.st>h2:first-of-type::before{content:"";position:absolute;width:220px;height:220px;right:-60px;top:-110px;border-radius:50%;background:rgba(255,255,255,.14);animation:sFloat 7s ease-in-out infinite}
.st>h2:first-of-type::after{content:"";position:absolute;top:0;left:-40%;width:30%;height:100%;background:linear-gradient(100deg,transparent,rgba(255,255,255,.25),transparent);transform:skewX(-20deg);animation:sSweep 5s ease-in-out infinite}
.st>h2:first-of-type .mi{color:#fff;font-size:28px;animation:sBob 2.8s ease-in-out infinite}

/* message */
.st p.err:empty{display:none}
.st p.err:not(:empty){padding:12px 16px;margin:0 0 16px;border-radius:12px;background:#fef2f2;border:1px solid #fecaca;border-left:4px solid #dc2626;color:#b91c1c;font-weight:600;animation:sRise .4s both}

/* stat cards */
.st .grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:16px}
.st .card{position:relative;overflow:hidden;background:#fff;border:1px solid var(--line);border-radius:16px;box-shadow:0 1px 3px rgba(15,23,42,.05);
  transition:transform .3s cubic-bezier(.2,.8,.2,1),box-shadow .3s,border-color .3s}
.st .card::before{content:"";position:absolute;inset:0;pointer-events:none;opacity:0;transition:opacity .3s;
  background:radial-gradient(280px circle at var(--mx,50%) var(--my,50%),rgba(37,99,235,.13),transparent 65%)}
.st .card:hover::before{opacity:1}
.st .card:hover{border-color:#bfdbfe}

.st .grid>.card{--ac:#2563eb;padding:20px 20px 18px;color:var(--muted);font-size:14px;font-weight:500;border-top:4px solid var(--ac);animation:sRise .6s both}
.st .grid>.card:nth-child(1){--ac:#f59e0b;animation-delay:.05s}
.st .grid>.card:nth-child(2){--ac:#2563eb;animation-delay:.12s}
.st .grid>.card::after{position:absolute;right:14px;top:14px;width:42px;height:42px;display:grid;place-items:center;border-radius:12px;
  background:color-mix(in srgb,var(--ac) 12%,#fff);color:var(--ac);font-family:"Material Icons";font-size:23px;line-height:1;
  -webkit-font-feature-settings:"liga";font-feature-settings:"liga";transition:transform .35s}
.st .grid>.card:nth-child(1)::after{content:"hourglass_top"}
.st .grid>.card:nth-child(2)::after{content:"task_alt"}
.st .grid>.card:hover{transform:translateY(-5px);box-shadow:0 16px 30px -16px var(--ac)}
.st .grid>.card:hover::after{transform:scale(1.12) rotate(-8deg)}
.st .grid>.card h2{display:block!important;position:static!important;width:auto!important;min-height:0!important;margin:12px 0 0!important;padding:0!important;
  background:none!important;border:0!important;border-radius:0!important;box-shadow:none!important;transform:none!important;
  font-size:clamp(26px,3.4vw,34px);font-weight:800;line-height:1.1;color:var(--ink)!important;-webkit-text-fill-color:currentColor}

/* info note */
.st>p>small{display:block;margin:16px 0 6px;padding:14px 16px;border-radius:12px;background:#eff6ff;border-left:4px solid var(--b);color:#475569;line-height:1.55;animation:sRise .6s .2s both}
.st>p:not(.err){color:var(--muted)}

/* worker cards */
.st .wc{padding:18px 20px!important;color:var(--ink);line-height:1.9;border-left:4px solid var(--b);animation:sPop .6s cubic-bezier(.2,.8,.2,1) both}
.st .wc:hover{transform:translateY(-3px);box-shadow:0 14px 28px -16px rgba(37,99,235,.45)}
.st .wc>b:first-child{font-size:16px}
.st .wc .mi{color:var(--b);font-size:18px;vertical-align:-4px}
.st .wc span.err{display:inline-block;padding:3px 12px;border-radius:999px;background:#fef3c7;color:#b45309;font-size:12.5px;font-weight:700}
.st .wc small a{display:inline-block;margin:2px 2px;padding:2px 10px;border-radius:999px;background:#eff6ff;color:var(--b2);font-size:12px;font-weight:600;text-decoration:none;transition:background .2s,color .2s,transform .2s}
.st .wc small a:hover{background:var(--b);color:#fff;transform:translateY(-1px)}
.st .uq{margin-top:8px;padding:8px;display:inline-block;background:#fff;border:1px solid var(--line);border-radius:14px;box-shadow:0 6px 16px -10px rgba(37,99,235,.5);transition:transform .3s,box-shadow .3s}
.st .uq:hover{transform:scale(1.06) rotate(-1.5deg);box-shadow:0 14px 26px -12px rgba(37,99,235,.6)}

/* inputs */
.st .wc input:not([type=hidden]){flex:1;min-width:0;padding:11px 14px;border:1.5px solid #d5dbe8;border-radius:10px;background:#fff;color:var(--ink);transition:border-color .2s,box-shadow .2s}
.st .wc input:not([type=hidden]):focus{outline:none;border-color:var(--b);box-shadow:0 0 0 4px rgba(37,99,235,.16)}

/* buttons: blue, with a light shine sweep */
.st .btn,.st button{position:relative;overflow:hidden;display:inline-flex;align-items:center;justify-content:center;gap:6px;
  border:0;border-radius:10px;padding:9px 16px;font-size:13px;font-weight:700;line-height:1.2;color:#fff;text-decoration:none;cursor:pointer;
  background:linear-gradient(135deg,var(--b3),var(--b));box-shadow:0 6px 14px -8px rgba(37,99,235,.8);filter:none;
  transition:transform .2s,box-shadow .25s,background .2s}
.st .btn::after,.st button::after{content:"";position:absolute;top:0;left:-80%;width:50%;height:100%;background:linear-gradient(110deg,transparent,rgba(255,255,255,.5),transparent);transform:skewX(-20deg);transition:left .6s}
.st .btn:hover::after,.st button:hover::after{left:140%}
.st .btn:hover,.st button:hover{background:linear-gradient(135deg,var(--b),var(--b2));transform:translateY(-2px);box-shadow:0 12px 22px -10px rgba(37,99,235,.9);filter:none}
.st .btn:active,.st button:active{transform:scale(.96)}
.st .btn:focus-visible,.st button:focus-visible{outline:3px solid rgba(37,99,235,.35);outline-offset:2px}
.st .btn .mi,.st button .mi-xs,.st button .mi{color:#fff;font-size:17px;vertical-align:middle}
.st .wc .btn{margin-left:8px;animation:sGlow 2.6s ease-in-out infinite}

/* recent settlements */
.st h3{display:flex;align-items:center;gap:8px;margin:30px 0 12px;padding:0 0 8px;border:0;position:relative;color:var(--ink);font-weight:700;animation:sRise .6s both}
.st h3::after{content:"";position:absolute;left:0;bottom:0;height:3px;width:56px;border-radius:3px;background:linear-gradient(90deg,var(--b),var(--cy));animation:sGrow .9s .2s both}
.st div[style*="overflow-x"]{border:1px solid var(--line);border-radius:16px;background:#fff;box-shadow:0 1px 3px rgba(15,23,42,.05);animation:sRise .7s .2s both}
.st table{width:100%;min-width:560px;border-collapse:separate;border-spacing:0;background:transparent;border-radius:16px}
.st th{background:#f1f5f9;color:#475569;padding:13px 14px;text-align:left;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.05em;white-space:nowrap;border:0}
.st th:first-child{border-top-left-radius:16px}.st th:last-child{border-top-right-radius:16px}
.st td{padding:13px 14px;border-bottom:1px solid #eef1f6;color:var(--ink);font-size:14px;transition:background .25s}
.st tr:last-child td{border-bottom:0}
.st tr:hover td{background:#f5f9ff}
.st tr{animation:sRow .5s calc(var(--i,0)*.05s + .25s) both}
.st td:nth-child(4){font-weight:800;color:var(--b2);white-space:nowrap}
.st td:last-child{font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:13px;color:#475569}

@keyframes sRise{from{opacity:0;transform:translateY(22px)}to{opacity:1;transform:none}}
@keyframes sDrop{from{opacity:0;transform:translateY(-20px)}to{opacity:1;transform:none}}
@keyframes sPop{from{opacity:0;transform:translateY(24px) scale(.97)}to{opacity:1;transform:none}}
@keyframes sRow{from{opacity:0;transform:translateX(-14px)}to{opacity:1;transform:none}}
@keyframes sGrow{from{width:0}to{width:56px}}
@keyframes sFlow{0%,100%{background-position:0% 50%}50%{background-position:100% 50%}}
@keyframes sFloat{0%,100%{transform:translate(0,0) scale(1)}50%{transform:translate(-20px,18px) scale(1.15)}}
@keyframes sSweep{0%,60%{left:-40%}100%{left:130%}}
@keyframes sBob{0%,100%{transform:translateY(0)}50%{transform:translateY(-4px)}}
@keyframes sGlow{0%,100%{box-shadow:0 6px 14px -8px rgba(37,99,235,.8),0 0 0 0 rgba(37,99,235,.4)}50%{box-shadow:0 6px 14px -8px rgba(37,99,235,.8),0 0 0 8px rgba(37,99,235,0)}}

/* dark mode */
body.dark .st .card,body.dark .st div[style*="overflow-x"]{background:#1f2233;border-color:#2e3350}
body.dark .st .grid>.card,body.dark .st .wc{color:#cbd5e1}
body.dark .st .grid>.card h2{color:#e2e8f0!important}
body.dark .st .grid>.card::after{background:color-mix(in srgb,var(--ac) 22%,#1f2233)}
body.dark .st .wc input:not([type=hidden]){background:#2a2e47;border-color:#3a4066;color:#e2e8f0}
body.dark .st .wc small a{background:#1e2a4a;color:#93b4ff}
body.dark .st .uq{background:#fff;border-color:#3a4066}
body.dark .st th{background:#2a2e47;color:#cbd5e1}
body.dark .st td{color:#dfe2f5;border-color:#2e3350}
body.dark .st td:nth-child(4){color:#93b4ff}
body.dark .st td:last-child{color:#94a3b8}
body.dark .st tr:hover td{background:#2a2e47}
body.dark .st>p>small{background:#1e2a4a;color:#cbd5e1}
body.dark .st h3{color:#e2e8f0}

/* ===== Worker card layout fix: Pay by UPI, QR, Mark as paid ===== */
.st .wc{display:grid;grid-template-columns:minmax(0,1fr) auto;
  grid-template-areas:"head qr" "upi qr" "jobs qr" "form form";
  row-gap:12px;align-items:center;margin:12px 0;padding:18px 20px!important;line-height:1.4}

.st .wc-head{grid-area:head;display:flex;flex-wrap:wrap;align-items:center;gap:8px 14px}
.st .wc-name{font-size:17px;color:var(--ink)}
.st .wc-ph{display:inline-flex;align-items:center;gap:4px;color:var(--muted);font-size:13.5px}
.st .wc-sum{padding:4px 12px;border-radius:999px;background:#eff6ff;color:var(--b2);font-size:12.5px;font-weight:600}
.st .wc-sum b{font-size:14px;font-weight:800}

/* UPI row: ID + Pay by UPI together */
.st .wc-upi{grid-area:upi;display:flex;flex-wrap:wrap;align-items:center;gap:8px 10px;width:fit-content;max-width:100%;
  padding:7px 8px 7px 12px;background:#f8fafc;border:1px solid var(--line);border-radius:12px}
.st .wc-upi.no{padding:0;background:none;border:0}
.st .wc-id{font-weight:600;font-size:13.5px;word-break:break-all}
.st .wc .wc-upi .btn{margin:0;height:34px;padding:0 14px;font-size:12.5px;border-radius:9px}

/* job chips */
.st .wc-jobs{grid-area:jobs;display:flex;flex-wrap:wrap;gap:6px}
.st .jc{display:inline-flex;align-items:center;gap:6px;padding:4px 11px;border-radius:999px;background:#eff6ff;color:var(--b2);
  font-size:12px;font-weight:600;text-decoration:none;transition:background .2s,color .2s,transform .2s}
.st .jc b{color:var(--ink);font-weight:800}
.st .jc:hover{background:var(--b);color:#fff;transform:translateY(-1px)}
.st .jc:hover b{color:#fff}

/* QR on the right, centered, with a caption */
.st .uq{grid-area:qr;justify-self:end;align-self:center;margin:0 0 0 20px;width:auto!important;padding:9px 9px 6px;text-align:center}
.st .uq svg{display:block;width:110px;height:110px}
.st .uq::after{content:"Scan to pay";display:block;margin-top:4px;font-size:11px;font-weight:600;letter-spacing:.04em;color:var(--muted)}

/* reference form: small, aligned */
.st .wc-form{grid-area:form;display:flex;align-items:center;gap:8px;margin:0;padding-top:12px;border-top:1px dashed var(--line)}
.st .wc-form input:not([type=hidden]){flex:1;max-width:420px;min-width:0;height:36px;padding:0 12px;font-size:13px}
.st .wc .wc-form button{flex:none;width:auto;height:36px;padding:0 14px;gap:5px;font-size:12.5px;border-radius:9px;white-space:nowrap}

/* dark mode */
body.dark .st .wc-name{color:#e2e8f0}
body.dark .st .wc-sum,body.dark .st .jc{background:#1e2a4a;color:#93b4ff}
body.dark .st .jc b{color:#e2e8f0}
body.dark .st .wc-upi{background:#2a2e47;border-color:#3a4066}
body.dark .st .wc-upi.no{background:none}

/* phone: stack everything, QR centered */
@media (max-width:600px){
  .st .wc{grid-template-columns:1fr;grid-template-areas:"head" "upi" "jobs" "qr" "form"}
  .st .uq{justify-self:center;margin:4px 0}
  .st .wc-form input:not([type=hidden]){max-width:none}
}

@media (max-width:600px){.st>h2:first-of-type{padding:18px!important}.st .wc form{flex-wrap:wrap}.st .wc form button{flex:1 1 100%}.st .wc .btn{margin:6px 0 0}}
@media (prefers-reduced-motion:reduce){.st *,.st *::before,.st *::after{animation-duration:.01ms!important;animation-iteration-count:1!important;transition-duration:.01ms!important}}
</style>

<div class="st"><h2><span class="material-icons mi">attach_money</span> Worker Settlements</h2><p class="err"><?= e(
    $msg,
) ?></p>
<div class="grid"><div class="card">To pay workers<h2>₹<?= $pend ?></h2></div><div class="card">Already paid<h2>₹<?= $done ?></h2></div></div>
<p><small>The platform collects the full amount and keeps the 10% fee. Pay each worker their share (UPI/bank), then record the reference here. Only released money (escrow confirmed, no dispute) is listed.</small></p>
<?php
$i = 0;
foreach ($by as $wid => $L) {
    $sum = array_sum(array_column($L, "amt"));
    $hasUpi = validUpi($L[0]["upi_id"]);
    echo '<div class="card wc" style="animation-delay:' .
        min($i * 0.07, 0.6) .
        's"><div class="wc-head"><b class="wc-name">' .
        e($L[0]["name"]) .
        '</b><span class="wc-ph"><span class="material-icons mi">phone</span> ' .
        e($L[0]["phone"]) .
        '</span><span class="wc-sum"><b>₹' .
        $sum .
        "</b> for " .
        count($L) .
        " job(s)</span></div>";
    if ($hasUpi) {
        echo '<div class="wc-upi"><span class="material-icons mi">credit_card</span> <span class="wc-id">' .
            e($L[0]["upi_id"]) .
            '</span> <a class="btn" href="upi://pay?pa=' .
            rawurlencode($L[0]["upi_id"]) .
            "&pn=" .
            rawurlencode($L[0]["name"]) .
            "&am=" .
            number_format($sum, 2, ".", "") .
            "&cu=INR&tn=" .
            rawurlencode("Workonnect earnings") .
            '"><span class="material-icons mi-xs">payments</span> Pay by UPI</a></div>';
    } else {
        echo '<div class="wc-upi no"><span class="err">This worker has not added a UPI ID yet.</span></div>';
    }
    echo '<div class="wc-jobs">';
    foreach ($L as $r) {
        echo '<a class="jc" href="job.php?id=' .
            $r["id"] .
            '">#' .
            $r["id"] .
            " " .
            e($r["title"]) .
            " <b>₹" .
            $r["amt"] .
            "</b></a>";
    }
    echo "</div>";
    if ($hasUpi) {
        echo '<div class="uq" data-u="upi://pay?pa=' .
            e(rawurlencode($L[0]["upi_id"])) .
            "&amp;pn=" .
            e(rawurlencode($L[0]["name"])) .
            "&amp;am=" .
            number_format($sum, 2, ".", "") .
            '&amp;cu=INR&amp;tn=Workonnect%20earnings"></div>';
    }
    echo '<form method="post" class="wc-form"><input type="hidden" name="w" value="' .
        $wid .
        '"><input type="hidden" name="ids" value="' .
        implode(",", array_column($L, "id")) .
        '"><input name="ref" maxlength="40" placeholder="Payment reference (UPI ref / note)" required><button><span class="material-icons mi-xs">check_circle</span> Mark as paid</button></form></div>';
    $i++;
}

if (!$by) {
    echo "<p>Nothing to pay right now.</p>";
}
?>
<h3>Recent settlements</h3><div style="overflow-x:auto"><table><tr><th>Date</th><th>Worker</th><th>Jobs</th><th>Amount</th><th>Reference</th></tr>
<?php foreach (
    $pdo->query(
        "SELECT j.worker_id,u.name,j.settled_at,j.settle_ref,COUNT(*) n,SUM(j.price-j.commission+j.tip) a FROM jobs j JOIN users u ON u.id=j.worker_id WHERE j.settled=1 GROUP BY j.worker_id,u.name,j.settled_at,j.settle_ref ORDER BY j.settled_at DESC LIMIT 30",
    )
    as $x
) {
    echo "<tr><td>" .
        $x["settled_at"] .
        "</td><td>" .
        e($x["name"]) .
        "</td><td>" .
        $x["n"] .
        "</td><td>₹" .
        (int) $x["a"] .
        "</td><td>" .
        e($x["settle_ref"]) .
        "</td></tr>";
} ?></table></div></div><script src="qrcode.js"></script><style>.uq svg{width:110px;height:110px}</style><script>document.querySelectorAll(".uq").forEach(function(d){var q=qrcode(0,"M");q.addData(d.dataset.u);q.make();d.innerHTML=q.createSvgTag(3,0)})</script><?php foot();