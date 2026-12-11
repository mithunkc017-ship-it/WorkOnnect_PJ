<?php // Admin: list of all disputes
require_once __DIR__ . "/config.php";
need("admin");
head("Disputes");
?>
<?= d_top("disputes.php") ?>
<style>
.dp-wrap { --p:#4f46e5; --p2:#7c3aed; --bg:#f6f7fd; --txt:#1e293b; --mut:#64748b;
  animation: dpFade .5s ease both; }
@keyframes dpFade { from{opacity:0; transform:translateY(12px)} to{opacity:1; transform:none} }
@keyframes dpRow  { from{opacity:0; transform:translateX(-16px)} to{opacity:1; transform:none} }
@keyframes dpGrad { 0%,100%{background-position:0% 50%} 50%{background-position:100% 50%} }
@keyframes dpPulse { 0%,100%{box-shadow:0 0 0 0 rgba(245,158,11,.5)} 50%{box-shadow:0 0 0 7px rgba(245,158,11,0)} }

.dp-title { display:flex; align-items:center; gap:10px; color:#fff; margin:0 0 16px;
  padding:16px 22px; border-radius:16px; font-size:1.3rem;
  background:linear-gradient(120deg,var(--p),var(--p2),#ec4899); background-size:200% 200%;
  animation:dpGrad 8s ease infinite; box-shadow:0 10px 25px rgba(79,70,229,.28); }

.dp-card { background:#fff; border-radius:16px; padding:6px; box-shadow:0 8px 30px rgba(30,41,59,.08); overflow-x:auto; }
.dp-card table { width:100%; border-collapse:separate; border-spacing:0 6px; }
.dp-card th { text-align:left; padding:12px 14px; font-size:.75rem; letter-spacing:.06em;
  text-transform:uppercase; color:var(--mut); background:none; border:0; }
.dp-card td { padding:13px 14px; background:var(--bg); color:var(--txt); border:0; vertical-align:top; }
.dp-card td:first-child { border-radius:12px 0 0 12px; }
.dp-card td:last-child  { border-radius:0 12px 12px 0; }
.dp-card tr.dp-r { animation:dpRow .45s ease both; transition:transform .25s; }
.dp-card tr.dp-r:hover { transform:translateY(-2px); }
.dp-card tr.dp-r:hover td { background:#eceefe; }
.dp-card a { color:var(--p); font-weight:600; text-decoration:none; }
.dp-card a:hover { text-decoration:underline; }

.dp-badge { display:inline-block; padding:4px 12px; border-radius:999px; font-size:.78rem;
  font-weight:600; text-transform:capitalize; background:#e2e8f0; color:#334155; }
.dp-badge.open { background:#fef3c7; color:#b45309; animation:dpPulse 1.8s infinite; }
.dp-badge.closed, .dp-badge.resolved { background:#dcfce7; color:#15803d; }

body.dark .dp-card { background:#1e293b; }
body.dark .dp-card td { background:#273449; color:#e2e8f0; }
body.dark .dp-card tr.dp-r:hover td { background:#2f3e57; }
</style>

<div class="dp-wrap">
<h2 class="dp-title"><span class="material-icons mi">balance</span> Disputes</h2>
<div class="dp-card"><table><tr><th>Job</th><th>Opened by</th><th>Reason</th><th>Status</th><th>Decision</th></tr>
<?php $i = 0; foreach (
    $pdo->query(
        "SELECT d.*,u.name FROM disputes d JOIN users u ON u.id=d.opened_by ORDER BY d.status='open' DESC,d.id DESC LIMIT 100",
    )
    as $x
) {
    echo '<tr class="dp-r" style="animation-delay:' . min($i++ * 0.05, 1.5) . 's"><td><a href="dispute.php?job=' .
        $x["job_id"] .
        '">#' .
        $x["job_id"] .
        "</a></td><td>" .
        e($x["name"]) .
        "</td><td>" .
        e($x["reason"]) .
        '</td><td><span class="dp-badge ' . e(strtolower($x["status"])) . '">' .
        e($x["status"]) .
        "</span></td><td>" .
        e($x["decision"]) .
        "</td></tr>";
} ?></table></div></div>

<?php foot();