<?php // Admin approves / rejects verification requests
require "config.php";
need("admin");
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $s = $pdo->prepare(
        "SELECT * FROM verifications WHERE id=? AND status='pending'",
    );
    $s->execute([(int) $_POST["id"]]);
    $v = $s->fetch();
    if ($v) {
        $ok = $_POST["a"] == "approve";
        $pdo->prepare(
            "UPDATE verifications SET status=?,note=? WHERE id=?",
        )->execute([
            $ok ? "approved" : "rejected",
            substr($_POST["note"], 0, 200),
            $v["id"],
        ]);
        if ($ok) {
            $pdo->prepare("UPDATE users SET verified=1 WHERE id=?")->execute([
                $v["user_id"],
            ]);
        }
        logit(
            ($ok ? "Approved" : "Rejected") .
                " verification of user #" .
                $v["user_id"],
        );
        notify(
            $v["user_id"],
            $ok
                ? '<span class="material-icons mi-xs">verified</span> You are now a verified worker!'
                : "Verification rejected: " . $_POST["note"],
            "verify.php",
        );
    }
    header("Location: verifications.php");
    exit();
}
head("Verifications");
echo d_top("verifications.php");
?>
<style>
.vf { --blue:#2563eb; --ink:#1e293b; --mut:#64748b; --line:#e5e9f2; --card:#fff; --soft:#f1f5f9; }
body.dark .vf { --ink:#e2e8f0; --mut:#94a3b8; --line:#2e3350; --card:#1f2233; --soft:#2a2e47; }
.vf h2.vf-title { display:flex; align-items:center; gap:10px; margin:0 0 18px; padding:20px 24px; border:0; border-radius:16px;
  background:var(--blue); color:#fff; font-size:1.35rem; box-shadow:0 10px 24px -12px rgba(37,99,235,.7); animation:vfDrop .6s ease both; }
.vf-title .material-icons { color:#fff; font-size:26px; }
.vf-card { background:var(--card); border:1px solid var(--line); border-radius:16px; overflow-x:auto; animation:vfRise .6s .1s ease both; }
.vf table { width:100%; min-width:720px; margin:0; border-collapse:collapse; background:transparent; }
.vf th { padding:13px 16px; text-align:left; font-size:.82rem; color:var(--mut); background:var(--soft); border:0; }
.vf td { padding:14px 16px; color:var(--ink); border:0; border-top:1px solid var(--line); vertical-align:middle; transition:background .2s; }
.vf tr.vf-r { animation:vfRow .45s ease both; }
.vf tr.vf-r:hover td { background:var(--soft); }
.vf tr.pending td:first-child { box-shadow:inset 4px 0 0 #f59e0b; }
.vf .vf-doc { display:inline-flex; align-items:center; gap:6px; padding:7px 13px; border-radius:9px; background:var(--soft);
  color:var(--blue); font-weight:700; text-decoration:none; transition:transform .2s; }
body.dark .vf .vf-doc { color:#93c5fd; }
.vf .vf-doc:hover { transform:translateY(-2px); }
.vf .vf-doc .material-icons { font-size:17px; }
.vf-chip { display:inline-block; padding:4px 12px; border-radius:999px; font-size:.78rem; font-weight:700; text-transform:capitalize; background:#e2e8f0; color:#334155; }
.vf-chip.pending { background:#fef3c7; color:#b45309; animation:vfPulse 1.8s infinite; }
.vf-chip.approved { background:#dcfce7; color:#15803d; }
.vf-chip.rejected { background:#fee2e2; color:#b91c1c; }
.vf td form { display:flex; flex-wrap:wrap; align-items:center; gap:8px; margin:0; padding:0; background:none; border:0; box-shadow:none; }
.vf td input[name="note"] { flex:1; min-width:150px; width:auto; margin:0; padding:9px 12px; border:1px solid var(--line); border-radius:9px;
  background:var(--card); color:var(--ink); }
.vf td input[name="note"]:focus { outline:0; border-color:var(--blue); box-shadow:0 0 0 3px rgba(37,99,235,.2); }
.vf td button { width:auto; margin:0; padding:9px 16px; border:0; border-radius:9px; color:#fff; font-weight:700; cursor:pointer;
  background:var(--blue); transition:transform .2s, filter .2s; }
.vf td button[value="reject"] { background:#dc2626; }
.vf td button:hover { transform:translateY(-2px); filter:brightness(1.1); }
.vf td button:focus-visible, .vf .vf-doc:focus-visible { outline:3px solid rgba(37,99,235,.4); outline-offset:2px; }
.vf .vf-empty { padding:32px; text-align:center; color:var(--mut); }
@keyframes vfDrop { from{opacity:0; transform:translateY(-16px)} to{opacity:1; transform:none} }
@keyframes vfRise { from{opacity:0; transform:translateY(18px)} to{opacity:1; transform:none} }
@keyframes vfRow { from{opacity:0; transform:translateX(-14px)} to{opacity:1; transform:none} }
@keyframes vfPulse { 0%,100%{box-shadow:0 0 0 0 rgba(245,158,11,.5)} 50%{box-shadow:0 0 0 6px rgba(245,158,11,0)} }
@media (prefers-reduced-motion:reduce) { .vf * { animation:none !important; transition:none !important; } }
</style>

<div class="vf">
<h2 class="vf-title"><span class="material-icons">verified</span> Verification Requests</h2>
<div class="vf-card">
<table><tr><th>Worker</th><th>Skill</th><th>ID proof</th><th>Status</th><th>Action</th></tr>
<?php $i = 0; foreach (
    $pdo->query(
        "SELECT v.*,u.name,u.skill FROM verifications v JOIN users u ON u.id=v.user_id ORDER BY v.status='pending' DESC,v.id DESC",
    )
    as $x
) {
    echo '<tr class="vf-r ' . e($x["status"]) . '" style="animation-delay:' . min($i++ * 0.05, 1) . 's"><td><b>' .
        e($x["name"]) .
        "</b></td><td>" .
        e($x["skill"]) .
        '</td><td><a class="vf-doc" target="_blank" href="viewdoc.php?id=' .
        $x["id"] .
        '"><span class="material-icons">visibility</span>View</a></td><td><span class="vf-chip ' . e($x["status"]) . '">' .
        e($x["status"]) .
        "</span></td><td>";
    if ($x["status"] == "pending") {
        echo '<form method="post"><input type="hidden" name="id" value="' .
            $x["id"] .
            '"><input name="note" placeholder="Note (for reject)"><button name="a" value="approve">Approve</button> <button name="a" value="reject">Reject</button></form>';
    }
    echo "</td></tr>";
}
if (!$i) {
    echo '<tr><td colspan="5" class="vf-empty">No verification requests yet. New requests from workers will appear here.</td></tr>';
} ?></table>
</div>
</div>
<?php foot();