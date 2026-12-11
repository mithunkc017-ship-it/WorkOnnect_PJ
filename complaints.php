<?php // Admin: view and resolve complaints
require "config.php";
need("admin");
if (isset($_POST["refund"])) {
    $s = $pdo->prepare("SELECT * FROM jobs WHERE id=? AND paid=1");
    $s->execute([(int) $_POST["refund"]]);
    $jb = $s->fetch();
    if ($jb) {
        $amt = $jb["price"] + $jb["tip"];
        wallet($pdo, $jb["customer_id"], $amt, "Refund for job #" . $jb["id"]);
        $pdo->prepare(
            "UPDATE jobs SET paid=0,refunded=1,commission=0,tip=0 WHERE id=?",
        )->execute([$jb["id"]]);
        notify(
            $jb["customer_id"],
            "Refund of ₹" . $amt . " added to your wallet",
            "wallet.php",
        );
        notify(
            $jb["worker_id"],
            'Job "' . $jb["title"] . '" was refunded by the admin',
            "job.php?id=" . $jb["id"],
        );
        logit("Refunded job #" . $jb["id"]);
    }
    header("Location: complaints.php");
    exit();
}
if (isset($_POST["r"])) {
    $s = $pdo->prepare("SELECT user_id,job_id FROM complaints WHERE id=?");
    $s->execute([(int) $_POST["r"]]);
    $c = $s->fetch();
    $pdo->prepare(
        "UPDATE complaints SET status='resolved' WHERE id=?",
    )->execute([(int) $_POST["r"]]);
    if ($c) {
        notify(
            $c["user_id"],
            "Your complaint on job #" . $c["job_id"] . " was resolved",
            "job.php?id=" . $c["job_id"],
        );
    }
    header("Location: complaints.php");
    exit();
}

head("Complaints");
echo d_top("complaints.php");

$rows = $pdo
    ->query(
        "SELECT c.*,u.name,j.paid jp FROM complaints c JOIN users u ON u.id=c.user_id JOIN jobs j ON j.id=c.job_id ORDER BY c.status,c.id DESC",
    )
    ->fetchAll();
$open = 0;
foreach ($rows as $x) {
    if ($x["status"] == "open") {
        $open++;
    }
}
$total = count($rows);
?>
<style>
.cp { --blue:#2563eb; --ink:#1e293b; --mut:#64748b; --line:#e5e9f2; --card:#fff; --soft:#f1f5f9; }
body.dark .cp { --ink:#e2e8f0; --mut:#94a3b8; --line:#2e3350; --card:#1f2233; --soft:#2a2e47; }
.cp h2.cp-title { display:flex; align-items:center; gap:10px; margin:0 0 18px; padding:20px 24px; border:0; border-radius:16px;
  background:var(--blue); color:#fff; font-size:1.35rem; box-shadow:0 10px 24px -12px rgba(37,99,235,.7); animation:cpDrop .6s ease both; }
.cp-title .material-icons { color:#fff; font-size:26px; }
.cp-stats { display:grid; grid-template-columns:repeat(auto-fit,minmax(180px,1fr)); gap:14px; margin-bottom:18px; }
.cp-stat { display:flex; align-items:center; gap:14px; padding:16px 18px; background:var(--card); border:1px solid var(--line); border-radius:16px;
  color:var(--mut); animation:cpRise .5s ease both; transition:transform .25s; }
.cp-stat:hover { transform:translateY(-4px); }
.cp-stat .material-icons { padding:10px; border-radius:12px; color:var(--c); background:color-mix(in srgb,var(--c) 15%,transparent); }
.cp-stat b { display:block; font-size:1.6rem; line-height:1.1; color:var(--ink); }
.cp-card { background:var(--card); border:1px solid var(--line); border-radius:16px; overflow-x:auto; animation:cpRise .6s .15s ease both; }
.cp table { width:100%; min-width:720px; margin:0; border-collapse:collapse; background:transparent; }
.cp th { padding:13px 16px; text-align:left; font-size:.82rem; color:var(--mut); background:var(--soft); border:0; }
.cp td { padding:14px 16px; color:var(--ink); border:0; border-top:1px solid var(--line); vertical-align:middle; transition:background .2s; }
.cp tr.cp-r { animation:cpRow .45s ease both; }
.cp tr.cp-r:hover td { background:var(--soft); }
.cp tr.open td:first-child { box-shadow:inset 4px 0 0 #f59e0b; }
.cp .cp-job { display:inline-block; padding:6px 12px; border-radius:9px; background:var(--soft); color:var(--blue); font-weight:700; text-decoration:none; }
body.dark .cp .cp-job { color:#93c5fd; }
.cp-msg { max-width:420px; line-height:1.45; overflow-wrap:anywhere; }
.cp-chip { display:inline-block; padding:4px 12px; border-radius:999px; font-size:.78rem; font-weight:700; text-transform:capitalize; background:#e2e8f0; color:#334155; }
.cp-chip.open { background:#fef3c7; color:#b45309; animation:cpPulse 1.8s infinite; }
.cp-chip.resolved { background:#dcfce7; color:#15803d; }
.cp-act { display:flex; flex-wrap:wrap; gap:8px; }
.cp td form { margin:0; padding:0; background:none; border:0; box-shadow:none; }
.cp td button { display:inline-flex; align-items:center; gap:6px; width:auto; margin:0; padding:9px 15px; border:0; border-radius:9px;
  background:var(--blue); color:#fff; font-weight:700; cursor:pointer; transition:transform .2s, filter .2s; }
.cp td button.cp-refund { background:#dc2626; }
.cp td button .material-icons { font-size:18px; color:#fff; }
.cp td button:hover { transform:translateY(-2px); filter:brightness(1.1); }
.cp td button:focus-visible, .cp .cp-job:focus-visible { outline:3px solid rgba(37,99,235,.4); outline-offset:2px; }
.cp .cp-empty { padding:32px; text-align:center; color:var(--mut); }
@keyframes cpDrop { from{opacity:0; transform:translateY(-16px)} to{opacity:1; transform:none} }
@keyframes cpRise { from{opacity:0; transform:translateY(18px)} to{opacity:1; transform:none} }
@keyframes cpRow { from{opacity:0; transform:translateX(-14px)} to{opacity:1; transform:none} }
@keyframes cpPulse { 0%,100%{box-shadow:0 0 0 0 rgba(245,158,11,.5)} 50%{box-shadow:0 0 0 6px rgba(245,158,11,0)} }
@media (prefers-reduced-motion:reduce) { .cp * { animation:none !important; transition:none !important; } }
</style>

<div class="cp">
<h2 class="cp-title"><span class="material-icons">flag</span> Complaints</h2>

<div class="cp-stats">
  <div class="cp-stat" style="--c:#2563eb"><span class="material-icons">forum</span><div><b><?= $total ?></b>Total complaints</div></div>
  <div class="cp-stat" style="--c:#d97706;animation-delay:.07s"><span class="material-icons">pending_actions</span><div><b><?= $open ?></b>Open</div></div>
  <div class="cp-stat" style="--c:#16a34a;animation-delay:.14s"><span class="material-icons">task_alt</span><div><b><?= $total - $open ?></b>Resolved</div></div>
</div>

<div class="cp-card">
<table><tr><th>Job</th><th>By</th><th>Problem</th><th>Status</th><th>Action</th></tr>
<?php
if (!$rows) {
    echo '<tr><td colspan="5" class="cp-empty">No complaints yet.</td></tr>';
}
$i = 0;
foreach ($rows as $x) {
    echo '<tr class="cp-r ' . e($x["status"]) . '" style="animation-delay:' . min($i++ * 0.05, 1) . 's"><td><a class="cp-job" href="job.php?id=' .
        (int) $x["job_id"] .
        '">#' .
        (int) $x["job_id"] .
        "</a></td><td><b>" .
        e($x["name"]) .
        '</b></td><td><div class="cp-msg">' .
        e($x["msg"]) .
        '</div></td><td><span class="cp-chip ' . e($x["status"]) . '">' .
        e($x["status"]) .
        '</span></td><td><div class="cp-act">' .
        ($x["status"] == "open"
            ? '<form method="post"><input type="hidden" name="r" value="' .
                (int) $x["id"] .
                '"><button><span class="material-icons">check_circle</span>Resolve</button></form>'
            : "") .
        ($x["jp"]
            ? '<form method="post"><input type="hidden" name="refund" value="' .
                (int) $x["job_id"] .
                '"><button class="cp-refund"><span class="material-icons">undo</span>Refund</button></form>'
            : "") .
        "</div></td></tr>";
}
?></table>
</div>
</div>
<?php foot();