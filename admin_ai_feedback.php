<?php
/**
 * Workonnect - AI chat feedback (admin page).   URL: admin_ai_feedback.php
 * Left: admin sidebar.  Right: feedback centre (stats, trend, reasons, filters, list).
 * Uses the site's session + admin login (need("admin")). The site's top bar is covered on this page.
 */

/* The file that starts the session and defines me(), need(), head(), foot().
   It is the file your other pages include first (the one that begins "Shared setup: database, session...").
   Change the name here if yours is not config.php */
$WAI_BOOTSTRAP = "config.php";
if (!function_exists("me") && file_exists(__DIR__ . "/" . $WAI_BOOTSTRAP)) {
    require_once __DIR__ . "/" . $WAI_BOOTSTRAP;
}
require_once __DIR__ . "/ai_feedback.php";
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
if (!function_exists("e")) {
    function e($s) { return htmlspecialchars((string) ($s ?? ""), ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8"); }
}
if (!function_exists("head")) { // only used if the bootstrap file was not found
    function head($t) { echo '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . e($t) . '</title><body><main>'; }
    function foot() { echo "</main></body>"; }
}

/* ---- admins only ---- */
if (function_exists("need")) {
    need("admin"); // sends non-admins to login.php
}
if (!wai_fb_is_admin()) {
    $me = function_exists("me") ? me() : null;
    http_response_code(403);
    exit("Admin only. " . (function_exists("me")
        ? ($me ? "You are signed in with role '" . e($me["role"] ?? "?") . "', not 'admin'." : "You are not signed in.")
        : "The function me() was not found - set \$WAI_BOOTSTRAP at the top of admin_ai_feedback.php to your start-up file."));
}
ini_set("display_errors", "1");
error_reporting(E_ALL);
if (empty($_SESSION["fb_admin_csrf"])) {
    $_SESSION["fb_admin_csrf"] = bin2hex(random_bytes(16));
}

/* ---- database ---- */
$dbError = null;
$db = null;
try {
    $db = wai_fb_db();
} catch (Throwable $ex) {
    $dbError = $ex->getMessage();
}
if ($db === null) {
    head("AI Feedback");
    ?><div style="max-width:720px;margin:30px auto;line-height:1.6;padding:0 16px">
    <h2>AI feedback: the database could not be opened</h2>
    <p style="background:#fdeceb;color:#7a1511;padding:12px;border-radius:10px"><b>Error:</b> <?= e($dbError) ?></p>
    <h3>Checks</h3><ul>
    <?php foreach (wai_fb_diag() as $k => $v): ?><li><?= $v[1] ? "OK" : "PROBLEM" ?> - <b><?= e($k) ?>:</b> <?= e($v[0]) ?></li><?php endforeach; ?>
    </ul><p>Fix the item marked PROBLEM, then reload this page.</p></div><?php
    foot();
    exit;
}

/* ---- actions: mark reviewed / mark all reviewed / delete / test row (POST + token) ---- */
if (($_SERVER["REQUEST_METHOD"] ?? "") === "POST") {
    if (!hash_equals($_SESSION["fb_admin_csrf"], (string) ($_POST["t"] ?? ""))) {
        http_response_code(403);
        exit("Bad token. Go back and reload the page.");
    }
    $id = (int) ($_POST["id"] ?? 0);
    $do = $_POST["do"] ?? "";
    if ($do === "review") {
        $db->prepare("UPDATE ai_feedback SET status = CASE status WHEN 'new' THEN 'reviewed' ELSE 'new' END WHERE id = ?")->execute([$id]);
    } elseif ($do === "review_all") {
        $db->exec("UPDATE ai_feedback SET status = 'reviewed' WHERE status = 'new'");
    } elseif ($do === "test") {
        wai_fb_save(["fid" => "test" . bin2hex(random_bytes(4)), "kind" => "reply", "value" => 1, "stars" => 5,
            "comment" => "Test feedback created from the admin page.", "question" => "Test question", "reply" => "Test reply", "lang" => "en"], function_exists("me") ? me() : null);
    } elseif ($do === "delete") {
        $db->prepare("DELETE FROM ai_feedback WHERE id = ?")->execute([$id]);
    }
    header("Location: admin_ai_feedback.php" . (!empty($_POST["back"]) ? "?" . ltrim((string) $_POST["back"], "?") : ""));
    exit;
}

/* ---- filters ---- */
$f = [
    "v" => $_GET["v"] ?? "", "s" => $_GET["s"] ?? "", "q" => trim((string) ($_GET["q"] ?? "")),
    "d" => $_GET["d"] ?? "", "o" => $_GET["o"] ?? "",
];
$where = [];
$args = [];
if ($f["v"] === "up") { $where[] = "value = 1"; }
if ($f["v"] === "down") { $where[] = "value = -1"; }
if ($f["v"] === "general") { $where[] = "kind = 'general'"; }
if ($f["s"] === "new" || $f["s"] === "reviewed") { $where[] = "status = ?"; $args[] = $f["s"]; }
if ($f["d"] === "today") { $where[] = "created_at >= ?"; $args[] = gmdate("Y-m-d 00:00:00"); }
if ($f["d"] === "7") { $where[] = "created_at >= ?"; $args[] = gmdate("Y-m-d H:i:s", time() - 7 * 86400); }
if ($f["d"] === "30") { $where[] = "created_at >= ?"; $args[] = gmdate("Y-m-d H:i:s", time() - 30 * 86400); }
if ($f["q"] !== "") {
    $where[] = "(comment LIKE ? OR question LIKE ? OR reply LIKE ? OR user_name LIKE ?)";
    $like = "%" . $f["q"] . "%";
    array_push($args, $like, $like, $like, $like);
}
$W = $where ? "WHERE " . implode(" AND ", $where) : "";
$ORDER = $f["o"] === "old" ? "id ASC" : ($f["o"] === "low" ? "(stars IS NULL), stars ASC, id DESC" : "id DESC");

/* ---- CSV export ---- */
if (isset($_GET["export"])) {
    $st = $db->prepare("SELECT * FROM ai_feedback $W ORDER BY $ORDER");
    $st->execute($args);
    while (ob_get_level()) { ob_end_clean(); }
    header("Content-Type: text/csv; charset=utf-8");
    header("Content-Disposition: attachment; filename=ai_feedback_" . date("Ymd") . ".csv");
    $out = fopen("php://output", "w");
    fwrite($out, "\xEF\xBB\xBF");
    $first = true;
    while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
        if ($first) { fputcsv($out, array_keys($r)); $first = false; }
        foreach ($r as $k => $v) { // stop spreadsheet formula injection
            if (is_string($v) && $v !== "" && strpos("=+-@", $v[0]) !== false) { $r[$k] = "'" . $v; }
        }
        fputcsv($out, $r);
    }
    exit;
}

/* ---- numbers + rows ---- */
$tot = $db->query("SELECT COUNT(*) total, SUM(value=1) up, SUM(value=-1) down, SUM(status='new') fresh,
                          ROUND(AVG(stars),2) avgstars, MAX(created_at) last FROM ai_feedback")->fetch(PDO::FETCH_ASSOC);
$up = (int) $tot["up"];
$down = (int) $tot["down"];
$happy = ($up + $down) ? (int) round($up * 100 / ($up + $down)) : null;

// 14-day trend
$days = [];
for ($i = 13; $i >= 0; $i--) { $days[gmdate("Y-m-d", time() - $i * 86400)] = ["up" => 0, "down" => 0, "all" => 0]; }
$tr = $db->prepare("SELECT substr(created_at,1,10) d, SUM(value=1) up, SUM(value=-1) down, COUNT(*) n FROM ai_feedback WHERE created_at >= ? GROUP BY d");
$tr->execute([gmdate("Y-m-d 00:00:00", time() - 13 * 86400)]);
foreach ($tr->fetchAll(PDO::FETCH_ASSOC) as $r) {
    if (isset($days[$r["d"]])) { $days[$r["d"]] = ["up" => (int) $r["up"], "down" => (int) $r["down"], "all" => (int) $r["n"]]; }
}
$maxDay = max(1, max(array_map(function ($x) { return $x["all"]; }, $days)));

// top reasons + languages
$reasons = $db->query("SELECT reason, COUNT(*) n FROM ai_feedback WHERE reason <> '' GROUP BY reason ORDER BY n DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
$langs = $db->query("SELECT lang, COUNT(*) n FROM ai_feedback WHERE lang <> '' GROUP BY lang ORDER BY n DESC")->fetchAll(PDO::FETCH_ASSOC);
$maxReason = max(1, $reasons ? (int) $reasons[0]["n"] : 1);
$langName = ["en" => "English", "kn" => "ಕನ್ನಡ", "hi" => "हिन्दी"];

$per = 20;
$page = max(1, (int) ($_GET["p"] ?? 1));
$cnt = $db->prepare("SELECT COUNT(*) FROM ai_feedback $W");
$cnt->execute($args);
$n = (int) $cnt->fetchColumn();
$pages = max(1, (int) ceil($n / $per));
$st = $db->prepare("SELECT * FROM ai_feedback $W ORDER BY $ORDER LIMIT $per OFFSET " . (($page - 1) * $per));
$st->execute($args);
$rows = $st->fetchAll(PDO::FETCH_ASSOC);

function fb_qs(array $o) {
    return "?" . http_build_query(array_filter(array_merge($_GET, $o), function ($x) { return $x !== "" && $x !== null; }));
}
function fb_ago($utc) {
    $t = strtotime($utc . " UTC");
    $d = max(0, time() - $t);
    if ($d < 60) { return "just now"; }
    if ($d < 3600) { return floor($d / 60) . " min ago"; }
    if ($d < 86400) { return floor($d / 3600) . " h ago"; }
    if ($d < 86400 * 30) { return floor($d / 86400) . " d ago"; }
    return gmdate("d M Y", $t);
}
$tok = e($_SESSION["fb_admin_csrf"]);
$back = e(http_build_query($_GET));
$u = function_exists("me") ? me() : null;
$uname = $u["name"] ?? "Admin";

/* sidebar links: same admin pages as the site's admin menu */
function fb_icon($n) {
    $p = [
        "grid" => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
        "tune" => '<path d="M4 6h10M18 6h2M4 12h4M12 12h8M4 18h12M20 18h0"/><circle cx="16" cy="6" r="2"/><circle cx="10" cy="12" r="2"/><circle cx="18" cy="18" r="2"/>',
        "chart" => '<path d="M4 20V10M10 20V4M16 20v-8M22 20H2"/>',
        "pay" => '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/>',
        "scale" => '<path d="M12 3v18M5 7h14M5 7l-3 7a3 3 0 0 0 6 0zM19 7l-3 7a3 3 0 0 0 6 0z"/>',
        "check" => '<path d="M9 12l2 2 4-4"/><rect x="3" y="3" width="18" height="18" rx="3"/>',
        "flag" => '<path d="M5 21V4M5 4h12l-2 4 2 4H5"/>',
        "mega" => '<path d="M3 11v2a1 1 0 0 0 1 1h3l7 4V6L7 10H4a1 1 0 0 0-1 1zM18 9a4 4 0 0 1 0 6"/>',
        "hist" => '<path d="M3 12a9 9 0 1 0 3-6.7M3 4v5h5M12 7v5l3 2"/>',
        "star" => '<path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z"/>',
        "apps" => '<circle cx="5" cy="5" r="1.6"/><circle cx="12" cy="5" r="1.6"/><circle cx="19" cy="5" r="1.6"/><circle cx="5" cy="12" r="1.6"/><circle cx="12" cy="12" r="1.6"/><circle cx="19" cy="12" r="1.6"/><circle cx="5" cy="19" r="1.6"/><circle cx="12" cy="19" r="1.6"/><circle cx="19" cy="19" r="1.6"/>',
        "gear" => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M4.9 4.9l2.1 2.1M17 17l2.1 2.1M4.9 19.1L7 17M17 7l2.1-2.1"/>',
        "out" => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
        "home" => '<path d="M3 11l9-8 9 8M5 10v10h14V10"/>',
        "menu" => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        "refresh" => '<path d="M20 12a8 8 0 1 1-2.5-5.8M20 4v5h-5"/>',
        "copy" => '<rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V5a2 2 0 0 1 2-2h10"/>',
        "down" => '<path d="M7 13V4H4v9zM7 13l4 8a2 2 0 0 0 2-2v-4h6a2 2 0 0 0 2-2l-1.5-7A2 2 0 0 0 17.5 4H7"/>',
        "up" => '<path d="M7 11v9H4v-9zM7 11l4-8a2 2 0 0 1 2 2v4h6a2 2 0 0 1 2 2l-1.5 7a2 2 0 0 1-2 1.6H7"/>',
        "chat" => '<path d="M4 5h16v11H9l-5 4z"/>',
        "trash" => '<path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13M10 11v6M14 11v6"/>',
        "dl" => '<path d="M12 3v12M7 11l5 5 5-5M4 21h16"/>',
    ];
    return '<svg viewBox="0 0 24 24" aria-hidden="true">' . ($p[$n] ?? "") . "</svg>";
}
$nav = [
    ["dash.php", "grid", "Dashboard"], ["dashboard.php", "tune", "Manage"], ["analytics.php", "chart", "Analytics"],
    ["qr_payments.php", "pay", "Payments"], ["disputes.php", "scale", "Disputes"], ["verifications.php", "check", "Verifications"],
    ["complaints.php", "flag", "Complaints"], ["announcements.php", "mega", "Announcements"], ["log.php", "hist", "Activity"],
    ["admin_ai_feedback.php", "star", "AI Feedback"],
];

head("AI Feedback");
?>
<style>
/* cover the site's top bar / footer: this page is a full-screen admin panel */
.fbshell{position:fixed;inset:0;z-index:1000;display:grid;grid-template-columns:250px minmax(0,1fr);background:var(--bg);color:var(--ink);font:14px/1.5 Inter,system-ui,-apple-system,"Segoe UI",sans-serif;
  --ink:#14213d;--mute:#5f6f8c;--line:#e2e9f4;--bg:#f2f6fc;--card:#fff;--b:#2563eb;--b2:#4f46e5;--ok:#12a150;--bad:#e5484d;--gold:#f5a623}
body.dark .fbshell{--ink:#e8eefc;--mute:#9db0d3;--line:#243558;--bg:#0b1428;--card:#13203d}
.fbshell *{box-sizing:border-box}
.fbscrim{display:none}
.fbshell svg{width:20px;height:20px;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round;flex:none}
.fbshell a{color:inherit}
.fbshell button,.fbshell select,.fbshell input{font:inherit}

/* ---------- sidebar ---------- */
.fbside{display:flex;flex-direction:column;gap:4px;padding:18px 14px;color:#dbe7ff;overflow-y:auto;
  background:radial-gradient(circle at 0 0,rgba(99,102,241,.45),transparent 55%),linear-gradient(180deg,#0f2a6b,#0b1c4a 60%,#081436)}
.fbside .logo{display:flex;align-items:center;gap:10px;padding:4px 8px 16px;font-weight:800;font-size:1.15rem;color:#fff;text-decoration:none;letter-spacing:-.01em}
.fbside .logo i{width:34px;height:34px;border-radius:11px;display:grid;place-items:center;background:linear-gradient(135deg,#60a5fa,#6366f1);box-shadow:0 6px 16px rgba(99,102,241,.5);font-style:normal;font-size:1rem}
.fbside .logo small{display:block;font-weight:500;font-size:.68rem;opacity:.7;letter-spacing:.06em;text-transform:uppercase}
.fbside a.it{display:flex;align-items:center;gap:12px;padding:10px 12px;border-radius:12px;color:#c9daff;text-decoration:none;font-weight:600;font-size:.9rem;position:relative;transition:background .2s,transform .2s,color .2s}
.fbside a.it:hover{background:rgba(255,255,255,.1);color:#fff;transform:translateX(3px)}
.fbside a.it.on{background:linear-gradient(90deg,#3b82f6,#6366f1);color:#fff;box-shadow:0 8px 20px rgba(59,130,246,.45)}
.fbside .sp{flex:1}
.fbside .who{display:flex;align-items:center;gap:10px;padding:10px;border-radius:14px;background:rgba(255,255,255,.08);margin-top:8px}
.fbside .who b{display:block;color:#fff;font-size:.85rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:130px}
.fbside .who small{opacity:.7;font-size:.7rem}
.fbside .av{width:36px;height:36px;border-radius:50%;display:grid;place-items:center;background:linear-gradient(135deg,#60a5fa,#a78bfa);color:#fff;font-weight:800;flex:none}
.fbside a.out{color:#ffb4b4}.fbside a.out:hover{background:rgba(255,80,80,.2);color:#fff}

/* ---------- main ---------- */
.fbmain{overflow-y:auto;scroll-behavior:smooth}
.fbbar{display:none;position:sticky;top:0;z-index:5;align-items:center;gap:10px;padding:10px 14px;background:var(--card);border-bottom:1px solid var(--line)}
.fbbar button{width:38px;height:38px;border-radius:12px;border:1px solid var(--line);background:var(--card);color:var(--ink);display:grid;place-items:center;cursor:pointer}
.fbwrap{max-width:1100px;margin:0 auto;padding:22px 20px 70px}
.hero{position:relative;overflow:hidden;border-radius:22px;padding:24px 26px;color:#fff;margin-bottom:18px;
  background:linear-gradient(120deg,#1d4ed8,#6366f1 55%,#a855f7);background-size:200% 200%;animation:fbShift 12s ease infinite;box-shadow:0 14px 34px rgba(79,70,229,.35)}
.hero::before,.hero::after{content:"";position:absolute;border-radius:50%;background:rgba(255,255,255,.12);animation:fbFloat 7s ease-in-out infinite}
.hero::before{width:180px;height:180px;right:-40px;top:-60px}.hero::after{width:110px;height:110px;right:140px;bottom:-50px;animation-delay:-3s}
.hero h1{margin:0;font-size:1.55rem;letter-spacing:-.02em;position:relative}
.hero p{margin:4px 0 0;opacity:.9;position:relative}
.hero .acts{display:flex;flex-wrap:wrap;gap:8px;margin-top:14px;position:relative}
.btn{display:inline-flex;align-items:center;gap:7px;padding:8px 14px;border-radius:12px;border:1px solid var(--line);background:var(--card);color:var(--ink);text-decoration:none;cursor:pointer;font-weight:600;font-size:.84rem;transition:transform .15s,box-shadow .2s,background .2s}
.btn:hover{transform:translateY(-2px);box-shadow:0 8px 18px rgba(30,60,160,.18)}
.btn svg{width:16px;height:16px}
.hero .btn{background:rgba(255,255,255,.18);color:#fff;border-color:rgba(255,255,255,.3);backdrop-filter:blur(4px)}
.hero .btn:hover{background:rgba(255,255,255,.3)}
.btn.p{background:linear-gradient(135deg,#3b82f6,#6366f1);color:#fff;border-color:transparent}

.stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;margin-bottom:16px}
.sc{position:relative;background:var(--card);border-radius:18px;padding:14px 16px;box-shadow:0 2px 10px rgba(30,60,160,.08);overflow:hidden;transition:transform .25s,box-shadow .25s}
.sc:hover{transform:translateY(-4px);box-shadow:0 14px 28px rgba(30,60,160,.16)}
.sc .ic{width:36px;height:36px;border-radius:12px;display:grid;place-items:center;color:#fff;margin-bottom:8px}
.sc b{display:block;font-size:1.7rem;line-height:1.1;letter-spacing:-.02em}
.sc span.l{color:var(--mute);font-size:.78rem;font-weight:600}
.sc.new.pulse::after{content:"";position:absolute;top:12px;right:12px;width:10px;height:10px;border-radius:50%;background:var(--bad);animation:fbPulse 1.6s infinite}

.grid2{display:grid;grid-template-columns:1.6fr 1fr;gap:12px;margin-bottom:16px}
.pn{background:var(--card);border-radius:18px;padding:16px;box-shadow:0 2px 10px rgba(30,60,160,.08)}
.pn h3{margin:0 0 10px;font-size:.95rem;display:flex;align-items:center;gap:8px}
.pn h3 small{font-weight:500;color:var(--mute)}
.fbshell svg.chart{display:block;width:100%;height:auto;overflow:visible;fill:none;stroke:none}
.chart .bar{transform-box:fill-box;transform-origin:bottom;animation:fbGrow .8s cubic-bezier(.2,.9,.3,1.2) both}
.chart text{fill:var(--mute);font-size:9px;text-anchor:middle}
.lg{display:flex;gap:14px;font-size:.74rem;color:var(--mute);margin-top:6px}.lg i{display:inline-block;width:9px;height:9px;border-radius:3px;margin-right:5px}
.ring{display:flex;align-items:center;gap:16px}
.ring svg.r{width:120px;height:120px;stroke-width:11;flex:none;transform:rotate(-90deg)}
.ring .t{stroke:var(--line)}.ring .v{stroke:url(#fbg);stroke-dasharray:264;stroke-dashoffset:264;animation:fbRing 1.3s .2s cubic-bezier(.3,.9,.3,1) forwards}
.ring .num{font-size:2rem;font-weight:800;letter-spacing:-.03em;line-height:1}
.ring small{color:var(--mute)}
.rb{margin:9px 0}.rb .tp{display:flex;justify-content:space-between;font-size:.8rem;font-weight:600}
.rb .tr{height:8px;border-radius:99px;background:var(--line);overflow:hidden;margin-top:4px}
.rb .tr i{display:block;height:100%;border-radius:99px;background:linear-gradient(90deg,#f59e0b,#ef4444);width:0;animation:fbW 1s .3s cubic-bezier(.3,.9,.3,1) forwards}
.rb.l .tr i{background:linear-gradient(90deg,#38bdf8,#6366f1)}
.empty{text-align:center;color:var(--mute);padding:26px 10px}

.tools{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-bottom:12px}
.chips{display:flex;flex-wrap:wrap;gap:6px}
.chip{padding:6px 13px;border-radius:99px;background:var(--card);border:1px solid var(--line);color:var(--ink);text-decoration:none;font-weight:600;font-size:.8rem;transition:all .2s}
.chip:hover{border-color:var(--b);color:var(--b)}
.chip.on{background:linear-gradient(135deg,#3b82f6,#6366f1);color:#fff;border-color:transparent;box-shadow:0 6px 14px rgba(59,130,246,.35)}
form.f{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 14px}
form.f input,form.f select{padding:9px 12px;border-radius:12px;border:1px solid var(--line);background:var(--card);color:var(--ink);width:auto;margin:0}
form.f input[name=q]{flex:1;min-width:200px}

.item{position:relative;background:var(--card);border-radius:18px;padding:14px 16px 14px 18px;margin-bottom:12px;box-shadow:0 2px 10px rgba(30,60,160,.08);
  opacity:0;transform:translateY(14px);animation:fbIn .5s cubic-bezier(.2,.9,.3,1) forwards;transition:transform .2s,box-shadow .2s}
.item:hover{transform:translateY(-2px);box-shadow:0 12px 26px rgba(30,60,160,.14)}
.item::before{content:"";position:absolute;left:0;top:14px;bottom:14px;width:4px;border-radius:0 4px 4px 0;background:var(--line)}
.item.up::before{background:var(--ok)}.item.down::before{background:var(--bad)}
.item.isnew{outline:2px solid rgba(59,130,246,.25)}
.ih{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
.ih .av{width:34px;height:34px;border-radius:50%;display:grid;place-items:center;background:linear-gradient(135deg,#60a5fa,#a78bfa);color:#fff;font-weight:800;flex:none}
.ih .nm{font-weight:700}.ih .mt{color:var(--mute);font-size:.76rem}
.ih .sp{flex:1}
.pill{padding:3px 10px;border-radius:99px;font-weight:700;font-size:.72rem;background:#eef4ff;color:#2563eb}
.pill.up{background:#e3f7ec;color:#12804a}.pill.down{background:#fdeceb;color:#c0392b}.pill.new{background:#2563eb;color:#fff}
body.dark .pill{background:#1b2c52}body.dark .pill.up{background:#12331f}body.dark .pill.down{background:#3a1717}
.stars{color:var(--gold);letter-spacing:1px}
.cm{font-weight:600;margin:10px 0 4px;white-space:pre-wrap;word-break:break-word}
.q{margin:8px 0 0;padding:9px 12px;border-radius:12px;background:var(--bg);white-space:pre-wrap;word-break:break-word;position:relative}
.q small{display:block;color:var(--mute);font-weight:700;font-size:.7rem;text-transform:uppercase;letter-spacing:.05em;margin-bottom:2px}
.q.clamp{max-height:5.6em;overflow:hidden}
.more{background:none;border:0;color:var(--b);font-weight:700;font-size:.76rem;cursor:pointer;padding:2px 0}
.act{display:flex;flex-wrap:wrap;gap:8px;margin-top:12px}.act form{margin:0}
.act button{display:inline-flex;align-items:center;gap:6px;padding:6px 13px;border-radius:99px;border:1px solid var(--line);background:var(--card);color:var(--ink);cursor:pointer;font-weight:600;font-size:.78rem;transition:all .2s;width:auto;margin:0}
.act button svg{width:14px;height:14px}
.act button:hover{border-color:var(--b);color:var(--b);transform:translateY(-1px)}
.act .del:hover{border-color:var(--bad);color:var(--bad)}
.pg{display:flex;gap:8px;align-items:center;justify-content:center;margin-top:18px;color:var(--mute)}
details.st{background:var(--card);border-radius:16px;padding:12px 16px;margin-bottom:16px;box-shadow:0 2px 10px rgba(30,60,160,.08)}
details.st summary{cursor:pointer;font-weight:700}details.st li{margin:4px 0}
details.st code{background:var(--bg);padding:1px 6px;border-radius:6px}
.toast{position:fixed;left:50%;bottom:26px;transform:translate(-50%,30px);background:#14213d;color:#fff;padding:10px 18px;border-radius:12px;opacity:0;pointer-events:none;transition:all .3s;z-index:1100;font-weight:600}
.toast.show{opacity:1;transform:translate(-50%,0)}
.live{display:flex;align-items:center;gap:8px;font-size:.78rem;color:var(--mute);font-weight:600;cursor:pointer;user-select:none}
.live i{width:34px;height:20px;border-radius:99px;background:var(--line);position:relative;transition:background .2s}
.live i::after{content:"";position:absolute;top:3px;left:3px;width:14px;height:14px;border-radius:50%;background:#fff;transition:transform .2s;box-shadow:0 1px 3px rgba(0,0,0,.3)}
.live.on i{background:var(--ok)}.live.on i::after{transform:translateX(14px)}

@keyframes fbIn{to{opacity:1;transform:none}}
@keyframes fbGrow{from{transform:scaleY(0)}to{transform:scaleY(1)}}
@keyframes fbRing{to{stroke-dashoffset:var(--off)}}
@keyframes fbW{to{width:var(--w)}}
@keyframes fbPulse{0%{box-shadow:0 0 0 0 rgba(229,72,77,.5)}70%{box-shadow:0 0 0 10px rgba(229,72,77,0)}100%{box-shadow:0 0 0 0 rgba(229,72,77,0)}}
@keyframes fbShift{0%,100%{background-position:0 50%}50%{background-position:100% 50%}}
@keyframes fbFloat{0%,100%{transform:translateY(0)}50%{transform:translateY(14px)}}

@media(max-width:900px){
  .fbshell{grid-template-columns:1fr}
  .fbside{position:fixed;inset:0 auto 0 0;width:250px;z-index:20;transform:translateX(-105%);transition:transform .3s}
  .fbshell.open .fbside{transform:none;box-shadow:12px 0 40px rgba(0,0,0,.4)}
  .fbscrim{position:fixed;inset:0;z-index:15;background:rgba(0,0,0,.45)}
  .fbshell.open .fbscrim{display:block}
  .fbbar{display:flex}
  .grid2{grid-template-columns:1fr}
  .fbwrap{padding:16px 14px 70px}
}
@media(prefers-reduced-motion:reduce){.fbshell *{animation-duration:.01ms!important;animation-delay:0s!important;transition-duration:.01ms!important}.item{opacity:1;transform:none}.ring .v{stroke-dashoffset:var(--off)}.rb .tr i{width:var(--w)}}
</style>

<div class="fbshell" id="fbShell">
  <aside class="fbside" aria-label="Admin menu">
    <a class="logo" href="dash.php"><i>W</i><span>Workonnect<small>Admin panel</small></span></a>
    <?php foreach ($nav as $x): ?>
      <a class="it<?= $x[0] === "admin_ai_feedback.php" ? " on" : "" ?>" href="<?= e($x[0]) ?>"><?= fb_icon($x[1]) ?><span><?= e($x[2]) ?></span></a>
    <?php endforeach; ?>
    <a class="it" href="dash.php"><?= fb_icon("apps") ?><span>More Tools</span></a>
    <div class="sp"></div>
    <a class="it" href="account_settings.php"><?= fb_icon("gear") ?><span>Settings</span></a>
    <a class="it" href="index.php"><?= fb_icon("home") ?><span>Back to site</span></a>
    <div class="who"><div class="av"><?= e(function_exists("mb_substr") ? mb_strtoupper(mb_substr($uname, 0, 1)) : strtoupper(substr($uname, 0, 1))) ?></div><div><b><?= e($uname) ?></b><small>Administrator</small></div></div>
    <a class="it out" href="logout.php"><?= fb_icon("out") ?><span>Logout</span></a>
  </aside>
  <div class="fbscrim" onclick="document.getElementById('fbShell').classList.remove('open')"></div>

  <div class="fbmain">
    <div class="fbbar"><button type="button" aria-label="Menu" onclick="document.getElementById('fbShell').classList.add('open')"><?= fb_icon("menu") ?></button><b>AI Feedback</b></div>
    <div class="fbwrap">

      <div class="hero">
        <h1>AI Feedback Center</h1>
        <p>What users think about the assistant: ratings, reasons and comments in one place.</p>
        <div class="acts">
          <a class="btn" href="<?= e(fb_qs(["export" => 1])) ?>"><?= fb_icon("dl") ?>Download CSV</a>
          <a class="btn" href="<?= e(fb_qs([])) ?>"><?= fb_icon("refresh") ?>Refresh</a>
          <?php if ((int) $tot["fresh"] > 0): ?>
            <form method="post" style="margin:0" onsubmit="return confirm('Mark all new feedback as reviewed?')"><input type="hidden" name="t" value="<?= $tok ?>"><input type="hidden" name="do" value="review_all"><input type="hidden" name="back" value="<?= $back ?>">
              <button class="btn" type="submit"><?= fb_icon("check") ?>Mark all reviewed</button></form>
          <?php endif; ?>
          <label class="live" id="liveT" title="Reload this page every minute"><i></i>Auto-refresh</label>
        </div>
      </div>

      <details class="st"<?= $tot["total"] ? "" : " open" ?>><summary>Status &amp; troubleshooting</summary>
        <ul><?php foreach (wai_fb_diag() as $k => $v): ?><li><?= $v[1] ? "&#10003;" : "&#9888;" ?> <b><?= e($k) ?>:</b> <?= e($v[0]) ?></li><?php endforeach; ?>
        <li><b>Saved records:</b> <?= (int) $tot["total"] ?><?= $tot["last"] ? " (latest: " . e($tot["last"]) . " UTC)" : "" ?></li></ul>
        <p>Nothing showing? 1) Press the test button: if a row appears, this page works and the problem is that the chat is not sending feedback to the server.
        2) Make sure <code>ai_chat.php</code> loads <code>ai_feedback.php</code> (the supplied <code>config.php</code> does this).
        3) In the browser Network tab, give a &#128077; in the chat and look at the <code>ai_chat.php</code> request: the answer must be <code>{"ok":1,...}</code>.</p>
        <form method="post"><input type="hidden" name="t" value="<?= $tok ?>"><input type="hidden" name="do" value="test"><button class="btn p" type="submit">Create a test feedback</button></form>
      </details>

      <div class="stats">
        <div class="sc"><div class="ic" style="background:linear-gradient(135deg,#3b82f6,#6366f1)"><?= fb_icon("chat") ?></div><b class="cnt" data-v="<?= (int) $tot["total"] ?>">0</b><span class="l">Total feedback</span></div>
        <div class="sc"><div class="ic" style="background:linear-gradient(135deg,#22c55e,#12a150)"><?= fb_icon("up") ?></div><b class="cnt" data-v="<?= $up ?>">0</b><span class="l">Helpful</span></div>
        <div class="sc"><div class="ic" style="background:linear-gradient(135deg,#f87171,#e5484d)"><?= fb_icon("down") ?></div><b class="cnt" data-v="<?= $down ?>">0</b><span class="l">Not helpful</span></div>
        <div class="sc new<?= (int) $tot["fresh"] ? " pulse" : "" ?>"><div class="ic" style="background:linear-gradient(135deg,#f59e0b,#f97316)"><?= fb_icon("flag") ?></div><b class="cnt" data-v="<?= (int) $tot["fresh"] ?>">0</b><span class="l">New to review</span></div>
        <div class="sc"><div class="ic" style="background:linear-gradient(135deg,#fbbf24,#f59e0b)"><?= fb_icon("star") ?></div><b><?= $tot["avgstars"] !== null ? e($tot["avgstars"]) : "–" ?><small style="font-size:1rem"> ★</small></b><span class="l">Average stars</span></div>
      </div>

      <div class="grid2">
        <div class="pn">
          <h3>Feedback in the last 14 days <small>(UTC)</small></h3>
          <?php
          $w = 420; $h = 110; $bw = 22; $gap = ($w - 14 * $bw) / 13; $i = 0;
          ?>
          <svg class="chart" viewBox="0 0 <?= $w ?> <?= $h + 16 ?>" role="img" aria-label="Feedback per day">
            <line x1="0" y1="<?= $h ?>" x2="<?= $w ?>" y2="<?= $h ?>" stroke="var(--line)"/>
            <?php foreach ($days as $d => $c):
                $x = $i * ($bw + $gap);
                $hu = $c["up"] / $maxDay * ($h - 6);
                $hd = $c["down"] / $maxDay * ($h - 6);
                $hg = max(0, $c["all"] - $c["up"] - $c["down"]) / $maxDay * ($h - 6);
                $y = $h; ?>
              <g style="animation-delay:<?= $i * 40 ?>ms">
                <?php if ($hg > 0): $y -= $hg; ?><rect class="bar" x="<?= round($x, 1) ?>" y="<?= round($y, 1) ?>" width="<?= $bw ?>" height="<?= round($hg, 1) ?>" rx="3" fill="#8aa4d6" style="animation-delay:<?= $i * 40 ?>ms"><title><?= e($d) ?>: <?= $c["all"] ?></title></rect><?php endif; ?>
                <?php if ($hd > 0): $y -= $hd; ?><rect class="bar" x="<?= round($x, 1) ?>" y="<?= round($y, 1) ?>" width="<?= $bw ?>" height="<?= round($hd, 1) ?>" rx="3" fill="#e5484d" style="animation-delay:<?= $i * 40 ?>ms"><title><?= e($d) ?>: <?= $c["down"] ?> not helpful</title></rect><?php endif; ?>
                <?php if ($hu > 0): $y -= $hu; ?><rect class="bar" x="<?= round($x, 1) ?>" y="<?= round($y, 1) ?>" width="<?= $bw ?>" height="<?= round($hu, 1) ?>" rx="3" fill="#22c55e" style="animation-delay:<?= $i * 40 ?>ms"><title><?= e($d) ?>: <?= $c["up"] ?> helpful</title></rect><?php endif; ?>
                <?php if ($c["all"] == 0): ?><rect x="<?= round($x, 1) ?>" y="<?= $h - 2 ?>" width="<?= $bw ?>" height="2" rx="1" fill="var(--line)"/><?php endif; ?>
                <text x="<?= round($x + $bw / 2, 1) ?>" y="<?= $h + 12 ?>"><?= (int) substr($d, 8, 2) ?></text>
              </g>
            <?php $i++; endforeach; ?>
          </svg>
          <div class="lg"><span><i style="background:#22c55e"></i>Helpful</span><span><i style="background:#e5484d"></i>Not helpful</span><span><i style="background:#8aa4d6"></i>Other</span></div>
        </div>
        <div class="pn">
          <h3>Happiness score</h3>
          <div class="ring">
            <svg class="r" viewBox="0 0 100 100" style="--off:<?= $happy === null ? 264 : round(264 - 264 * $happy / 100) ?>">
              <defs><linearGradient id="fbg" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#22c55e"/><stop offset="1" stop-color="#3b82f6"/></linearGradient></defs>
              <circle class="t" cx="50" cy="50" r="42"/><circle class="v" cx="50" cy="50" r="42"/>
            </svg>
            <div><div class="num"><?= $happy === null ? "–" : $happy . "%" ?></div><small>of rated replies were helpful</small></div>
          </div>
        </div>
      </div>

      <div class="grid2" style="grid-template-columns:1fr 1fr">
        <div class="pn"><h3>Top complaints</h3>
          <?php if (!$reasons): ?><div class="empty">No reasons given yet.</div><?php endif; ?>
          <?php foreach ($reasons as $r): ?><div class="rb"><div class="tp"><span><?= e($r["reason"]) ?></span><span><?= (int) $r["n"] ?></span></div><div class="tr"><i style="--w:<?= round($r["n"] / $maxReason * 100) ?>%"></i></div></div><?php endforeach; ?>
        </div>
        <div class="pn"><h3>Languages used</h3>
          <?php if (!$langs): ?><div class="empty">No data yet.</div><?php endif; ?>
          <?php $maxL = max(1, $langs ? (int) $langs[0]["n"] : 1); foreach ($langs as $r): ?><div class="rb l"><div class="tp"><span><?= e($langName[$r["lang"]] ?? $r["lang"]) ?></span><span><?= (int) $r["n"] ?></span></div><div class="tr"><i style="--w:<?= round($r["n"] / $maxL * 100) ?>%"></i></div></div><?php endforeach; ?>
        </div>
      </div>

      <div class="tools">
        <div class="chips">
          <a class="chip<?= $f["v"] === "" ? " on" : "" ?>" href="<?= e(fb_qs(["v" => "", "p" => ""])) ?>">All</a>
          <a class="chip<?= $f["v"] === "up" ? " on" : "" ?>" href="<?= e(fb_qs(["v" => "up", "p" => ""])) ?>">👍 Helpful</a>
          <a class="chip<?= $f["v"] === "down" ? " on" : "" ?>" href="<?= e(fb_qs(["v" => "down", "p" => ""])) ?>">👎 Not helpful</a>
          <a class="chip<?= $f["v"] === "general" ? " on" : "" ?>" href="<?= e(fb_qs(["v" => "general", "p" => ""])) ?>">General</a>
        </div>
        <div class="chips" style="margin-left:auto">
          <a class="chip<?= $f["s"] === "" ? " on" : "" ?>" href="<?= e(fb_qs(["s" => "", "p" => ""])) ?>">Any status</a>
          <a class="chip<?= $f["s"] === "new" ? " on" : "" ?>" href="<?= e(fb_qs(["s" => "new", "p" => ""])) ?>">New (<?= (int) $tot["fresh"] ?>)</a>
          <a class="chip<?= $f["s"] === "reviewed" ? " on" : "" ?>" href="<?= e(fb_qs(["s" => "reviewed", "p" => ""])) ?>">Reviewed</a>
        </div>
      </div>
      <form class="f" method="get">
        <input type="hidden" name="v" value="<?= e($f["v"]) ?>"><input type="hidden" name="s" value="<?= e($f["s"]) ?>">
        <input name="q" value="<?= e($f["q"]) ?>" placeholder="Search comment, question, reply, user…">
        <select name="d" onchange="this.form.submit()"><option value="">Any time</option>
          <option value="today"<?= $f["d"] === "today" ? " selected" : "" ?>>Today</option>
          <option value="7"<?= $f["d"] === "7" ? " selected" : "" ?>>Last 7 days</option>
          <option value="30"<?= $f["d"] === "30" ? " selected" : "" ?>>Last 30 days</option></select>
        <select name="o" onchange="this.form.submit()">
          <option value="">Newest first</option>
          <option value="old"<?= $f["o"] === "old" ? " selected" : "" ?>>Oldest first</option>
          <option value="low"<?= $f["o"] === "low" ? " selected" : "" ?>>Lowest stars first</option></select>
        <button class="btn p" type="submit">Search</button>
      </form>

      <?php if (!$rows): ?><div class="pn empty">No feedback found.</div><?php endif; ?>
      <?php $k = 0; foreach ($rows as $r): $k++;
          $cls = $r["value"] == 1 ? "up" : ($r["value"] == -1 ? "down" : ""); ?>
        <div class="item <?= $cls ?><?= $r["status"] === "new" ? " isnew" : "" ?>" style="animation-delay:<?= min($k, 10) * 55 ?>ms">
          <div class="ih">
            <div class="av"><?= e(function_exists("mb_substr") ? mb_strtoupper(mb_substr((string) ($r["user_name"] ?: "?"), 0, 1)) : strtoupper(substr((string) ($r["user_name"] ?: "?"), 0, 1))) ?></div>
            <div><div class="nm"><?= e($r["user_name"] ?: "User") ?></div><div class="mt"><?= e($r["role"]) ?> #<?= (int) $r["user_id"] ?> · <span title="<?= e($r["created_at"]) ?> UTC"><?= e(fb_ago($r["created_at"])) ?></span> · <?= e($langName[$r["lang"]] ?? $r["lang"]) ?></div></div>
            <div class="sp"></div>
            <?php if ($r["stars"]): ?><span class="stars"><?= str_repeat("★", (int) $r["stars"]) . str_repeat("☆", 5 - (int) $r["stars"]) ?></span><?php endif; ?>
            <?php if ($r["reason"]): ?><span class="pill"><?= e($r["reason"]) ?></span><?php endif; ?>
            <span class="pill <?= $cls ?>"><?= $r["kind"] === "general" ? "General" : ($r["value"] == 1 ? "👍 Helpful" : ($r["value"] == -1 ? "👎 Not helpful" : "Feedback")) ?></span>
            <?php if ($r["status"] === "new"): ?><span class="pill new">NEW</span><?php endif; ?>
          </div>
          <?php if ($r["comment"]): ?><div class="cm">“<?= e($r["comment"]) ?>”</div><?php endif; ?>
          <?php if ($r["question"]): ?><div class="q clamp"><small>User asked</small><?= e($r["question"]) ?></div><?php endif; ?>
          <?php if ($r["reply"]): ?><div class="q clamp"><small>Bot replied</small><?= e($r["reply"]) ?></div><?php endif; ?>
          <div class="act">
            <form method="post"><input type="hidden" name="t" value="<?= $tok ?>"><input type="hidden" name="back" value="<?= $back ?>"><input type="hidden" name="id" value="<?= (int) $r["id"] ?>"><input type="hidden" name="do" value="review">
              <button type="submit"><?= fb_icon("check") ?><?= $r["status"] === "new" ? "Mark reviewed" : "Mark new" ?></button></form>
            <button type="button" class="cp" data-t="<?= e(trim("Asked: " . $r["question"] . "\nReply: " . $r["reply"] . "\nComment: " . $r["comment"])) ?>"><?= fb_icon("copy") ?>Copy</button>
            <form method="post" onsubmit="return confirm('Delete this feedback?')"><input type="hidden" name="t" value="<?= $tok ?>"><input type="hidden" name="back" value="<?= $back ?>"><input type="hidden" name="id" value="<?= (int) $r["id"] ?>"><input type="hidden" name="do" value="delete">
              <button type="submit" class="del"><?= fb_icon("trash") ?>Delete</button></form>
          </div>
        </div>
      <?php endforeach; ?>

      <div class="pg">
        <?php if ($page > 1): ?><a class="btn" href="<?= e(fb_qs(["p" => $page - 1])) ?>">‹ Prev</a><?php endif; ?>
        <span>Page <?= $page ?> of <?= $pages ?> · <?= $n ?> result<?= $n == 1 ? "" : "s" ?></span>
        <?php if ($page < $pages): ?><a class="btn" href="<?= e(fb_qs(["p" => $page + 1])) ?>">Next ›</a><?php endif; ?>
      </div>
    </div>
  </div>
</div>
<div class="toast" id="fbToast"></div>
<script>
(function(){
  var reduce=window.matchMedia&&matchMedia("(prefers-reduced-motion:reduce)").matches;
  /* count-up numbers */
  document.querySelectorAll(".cnt").forEach(function(el){var to=+el.dataset.v||0;if(reduce||to<2){el.textContent=to;return}
    var t0=null;function step(t){if(!t0)t0=t;var p=Math.min(1,(t-t0)/900);el.textContent=Math.round(to*(1-Math.pow(1-p,3)));if(p<1)requestAnimationFrame(step)}requestAnimationFrame(step)});
  /* long text: show more / less */
  document.querySelectorAll(".q.clamp").forEach(function(q){if(q.scrollHeight<=q.clientHeight+2){q.classList.remove("clamp");return}
    var b=document.createElement("button");b.type="button";b.className="more";b.textContent="Show more";
    b.onclick=function(){var c=q.classList.toggle("clamp");b.textContent=c?"Show more":"Show less"};q.after(b)});
  /* copy */
  var tm;function toast(m){var t=document.getElementById("fbToast");t.textContent=m;t.classList.add("show");clearTimeout(tm);tm=setTimeout(function(){t.classList.remove("show")},1800)}
  document.querySelectorAll(".cp").forEach(function(b){b.onclick=function(){
    try{navigator.clipboard.writeText(b.dataset.t).then(function(){toast("Copied")},function(){toast("Copy failed")})}catch(e){toast("Copy failed")}}});
  /* auto refresh (remembered on this device) */
  var lt=document.getElementById("liveT"),on=false;try{on=localStorage.getItem("fb_auto")=="1"}catch(e){}
  lt.classList.toggle("on",on);
  lt.onclick=function(){on=!on;lt.classList.toggle("on",on);try{localStorage.setItem("fb_auto",on?"1":"0")}catch(e){}toast(on?"Auto-refresh on":"Auto-refresh off")};
  setInterval(function(){var a=document.activeElement;if(on&&!document.hidden&&!(a&&/INPUT|SELECT|TEXTAREA/.test(a.tagName)))location.reload()},60000);
  document.addEventListener("keydown",function(e){if(e.key=="Escape")document.getElementById("fbShell").classList.remove("open")});
})();
</script>
<?php foot(); ?>