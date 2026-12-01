<?php // Public worker profile with rating and reviews
require "config.php";
$id = (int) ($_GET["id"] ?? 0);
$s = $pdo->prepare(
    "SELECT u.*,(SELECT ROUND(AVG(stars),1) FROM reviews WHERE worker_id=u.id) r,(SELECT COUNT(*) FROM reviews WHERE worker_id=u.id) rc,(SELECT COUNT(*) FROM jobs WHERE worker_id=u.id AND status='completed') done FROM users u WHERE id=? AND role='worker'",
);
$s->execute([$id]);
$w = $s->fetch();
if (!$w) {
    die("Worker not found");
}
$u = me();
$isf = false;
if ($u && $u["role"] == "customer") {
    $f = $pdo->prepare(
        "SELECT 1 FROM favorites WHERE customer_id=? AND worker_id=?",
    );
    $f->execute([$u["id"], $id]);
    $isf = $f->fetch();
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        if ($isf) {
            $pdo->prepare(
                "DELETE FROM favorites WHERE customer_id=? AND worker_id=?",
            )->execute([$u["id"], $id]);
        } else {
            $pdo->prepare(
                "INSERT INTO favorites(customer_id,worker_id)VALUES(?,?)",
            )->execute([$u["id"], $id]);
        }
        header("Location: worker.php?id=$id");
        exit();
    }
}
ob_start();
head($w["name"]);
$pageHead = ob_get_clean();

// Remove the whole top bar (logo + menu) and show only a Back button
$pageHead = preg_replace(
    '#<nav\b[^>]*>.*?</nav>#s',
    '<div class="wp-topbar"><a class="wp-back" href="workers.php" onclick="if(history.length>1){history.back();return false}"><span class="material-icons">arrow_back</span> Back</a></div>',
    $pageHead,
    1
);
echo $pageHead;

$wkInitial = function_exists("mb_substr")
    ? mb_strtoupper(mb_substr((string) $w["name"], 0, 1))
    : strtoupper(substr((string) $w["name"], 0, 1));
$hasPhoto = !empty($w["photo"]) && is_file(__DIR__ . "/" . $w["photo"]);
?>
<style>
/* ===== Back button (replaces the top Workonnect bar) ===== */
.wp-topbar { max-width: 820px; margin: 16px auto 0; padding: 0 clamp(12px, 3vw, 20px); }
.wp-back {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 9px 18px 9px 12px;
    border-radius: 999px;
    background: #2563eb;
    color: #fff;
    font-size: 14px;
    font-weight: 600;
    text-decoration: none;
    box-shadow: 0 6px 16px rgba(37, 99, 235, .3);
    transition: background .2s ease, transform .2s ease;
}
.wp-back .material-icons { font-size: 18px; }
.wp-back:hover { background: #1d4ed8; transform: translateX(-3px); }

/* ===== Worker profile – simple, compact, blue theme ===== */
.wk-profile {
    /* Change this one colour to re-theme the whole page. */
    --wk-a: #2563eb;
    --wk-soft: color-mix(in srgb, var(--wk-a) 7%, #ffffff);
    --wk-mid:  color-mix(in srgb, var(--wk-a) 28%, #ffffff);
    --wk-b:    #38bdf8;
    --wk-ink: #0f172a;
    --wk-muted: #5b6678;
    --wk-line: #e5e9f0;
    max-width: 820px;
    margin: 16px auto 36px;
    padding: 0 clamp(12px, 3vw, 20px);
}
.wk-profile * { box-sizing: border-box; }
/* one size for every icon on this page */
.wk-profile .material-icons { font-size: 18px; vertical-align: middle; }
.wk-profile .mi-xs { font-size: 15px; }

@keyframes wk-fade-up {
    from { opacity: 0; transform: translateY(8px); }
    to   { opacity: 1; transform: translateY(0); }
}

/* ---------- hero ---------- */
.wk-profile .wk-hero {
    margin: 0 0 8px;
    padding: 0;
    border-radius: 16px;
    background: #fff;
    border: 1px solid var(--wk-line);
    box-shadow: 0 8px 24px -18px color-mix(in srgb, var(--wk-a) 50%, transparent);
    overflow: hidden;
    animation: wk-fade-up .4s ease both;
}

/* ---------- new profile header (photo left, details right) ---------- */
html body .wk-profile .wp-head {
    display: flex !important;
    flex-direction: row !important;
    align-items: center !important;
    justify-content: flex-start !important;
    gap: 26px !important;
    padding: 28px clamp(18px, 3vw, 30px) 24px !important;
    background: linear-gradient(135deg, #eef2ff, #f5f3ff 60%, #fdf2f8);
    border-bottom: 1px solid var(--wk-line);
}
html body .wk-profile .wp-photo {
    position: relative !important;
    flex: 0 0 120px !important;
    width: 120px !important;
    height: 120px !important;
    margin: 0 !important;
    border-radius: 50% !important;
    border: 5px solid #fff !important;
    background: #fff;
    box-shadow: 0 0 0 3px #6366f1, 0 10px 26px rgba(79, 70, 229, .3) !important;
}
html body .wk-profile .wp-photo img {
    width: 100% !important;
    height: 100% !important;
    border-radius: 50% !important;
    object-fit: cover !important;
    object-position: center top !important;
    display: block !important;
    margin: 0 !important;
}
html body .wk-profile .wp-letter {
    width: 100%;
    height: 100%;
    border-radius: 50%;
    display: grid;
    place-items: center;
    background: linear-gradient(135deg, #4f46e5, #7c3aed);
    color: #fff;
    font-size: 48px;
    font-weight: 700;
}
html body .wk-profile .wp-dot {
    position: absolute;
    right: 6px;
    bottom: 6px;
    width: 20px;
    height: 20px;
    border-radius: 50%;
    border: 4px solid #fff;
}
.wk-profile .wp-dot.on  { background: #22c55e; }
.wk-profile .wp-dot.off { background: #ef4444; }

html body .wk-profile .wp-info { flex: 1 !important; min-width: 0 !important; text-align: left !important; }
html body .wk-profile .wp-name {
    margin: 0 0 8px !important;
    font-size: clamp(1.5rem, 3.5vw, 2rem) !important;
    font-weight: 800;
    color: var(--wk-ink);
    line-height: 1.15;
}
html body .wk-profile .wp-badges { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 10px; }
html body .wk-profile .wp-chips  { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 10px; }
html body .wk-profile .wp-chip {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 5px 14px;
    border-radius: 999px;
    background: #fff;
    border: 1px solid #c7d2fe;
    color: #4338ca;
    font-size: .88rem;
    font-weight: 600;
}
html body .wk-profile .wp-chip .material-icons { font-size: 16px; }
html body .wk-profile .wp-chip.g { color: #15803d; border-color: #bbf7d0; background: #f0fdf4; }
html body .wk-profile .wp-chip.r { color: #b91c1c; border-color: #fecaca; background: #fef2f2; }
html body .wk-profile .wp-rate   { margin: 0; color: var(--wk-muted); font-size: .95rem; }
html body .wk-profile .wp-rate b { color: var(--wk-ink); }
html body .wk-profile .wp-rate .material-icons { color: #f59e0b; }

.wk-profile .wk-body { padding: 16px clamp(16px, 3vw, 26px) 22px; }
.wk-profile .wk-bio {
    margin: 0 0 16px;
    line-height: 1.65;
    color: var(--wk-muted);
    font-size: .96rem;
    max-width: 70ch;
}

/* key facts */
.wk-profile .wk-info {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
    gap: 10px;
    margin: 0 0 18px;
}
.wk-profile .wk-tile {
    display: flex;
    gap: 10px;
    align-items: center;
    padding: 10px 12px;
    border-radius: 12px;
    background: var(--wk-soft);
    border: 1px solid transparent;
    transition: border-color .2s ease;
}
.wk-profile .wk-tile:hover { border-color: var(--wk-mid); }
.wk-profile .wk-tile .material-icons {
    flex: 0 0 auto;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 30px;
    height: 30px;
    border-radius: 9px;
    font-size: 17px;
    color: var(--wk-a);
    background: #fff;
    border: 1px solid var(--wk-mid);
}
.wk-profile .wk-tile small {
    display: block;
    font-size: .72rem;
    color: var(--wk-muted);
}
.wk-profile .wk-tile b { font-size: .92rem; color: var(--wk-ink); word-break: break-word; }

/* action buttons: small, simple */
.wk-profile .wk-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    align-items: center;
}
.wk-profile .wk-actions form { display: inline-flex; margin: 0; }
.wk-profile .wk-actions .btn,
.wk-profile .wk-actions button,
.wk-profile .wk-actions .wk-ghost {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 7px 14px;
    border-radius: 8px;
    font: inherit;
    font-size: .86rem;
    font-weight: 600;
    line-height: 1.3;
    text-decoration: none;
    cursor: pointer;
    transition: background .2s ease, border-color .2s ease;
}
.wk-profile .wk-actions .btn {
    border: 1px solid var(--wk-a);
    color: #fff;
    background: var(--wk-a);
}
.wk-profile .wk-actions .btn:hover { background: color-mix(in srgb, var(--wk-a) 82%, #000); }
.wk-profile .wk-actions button,
.wk-profile .wk-actions .wk-ghost {
    color: var(--wk-ink);
    background: #fff;
    border: 1px solid var(--wk-line);
}
.wk-profile .wk-actions button:hover,
.wk-profile .wk-actions .wk-ghost:hover {
    background: var(--wk-soft);
    border-color: var(--wk-mid);
}
.wk-profile .wk-actions .material-icons { font-size: 16px; color: var(--wk-a); }
.wk-profile .wk-actions .btn .material-icons { color: #fff; }
.wk-profile .wk-actions form button .material-icons { color: #e11d48; }

/* ---------- section headings ---------- */
.wk-profile h3 {
    display: flex;
    align-items: center;
    gap: 8px;
    margin: 26px 0 12px;
    font-size: 1.08rem;
    color: var(--wk-ink);
}
.wk-profile h3 .material-icons {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 28px;
    height: 28px;
    border-radius: 8px;
    font-size: 16px;
    color: var(--wk-a);
    background: var(--wk-soft);
    border: 1px solid var(--wk-mid);
}
.wk-profile h3::after {
    content: "";
    flex: 1 1 auto;
    height: 1px;
    background: var(--wk-line);
}

/* price list */
.wk-profile .wk-table-wrap {
    overflow-x: auto;
    border-radius: 12px;
    border: 1px solid var(--wk-line);
    background: #fff;
}
.wk-profile .wk-table-wrap table { width: 100%; border-collapse: collapse; }
.wk-profile .wk-table-wrap td { padding: 10px 14px; border-top: 1px solid var(--wk-line); font-size: .92rem; color: var(--wk-ink); }
.wk-profile .wk-table-wrap tr:first-child td { border-top: 0; }
.wk-profile .wk-table-wrap td:last-child { text-align: right; font-weight: 700; color: var(--wk-a); white-space: nowrap; }
.wk-profile .wk-table-wrap tr:hover { background: var(--wk-soft); }

/* portfolio */
.wk-profile .grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(170px, 1fr));
    gap: 12px;
}
.wk-profile .wk-work {
    margin: 0;
    padding: 0;
    overflow: hidden;
    border-radius: 12px;
    background: #fff;
    border: 1px solid var(--wk-line);
    font-size: .88rem;
    color: var(--wk-muted);
    transition: box-shadow .25s ease;
    animation: wk-fade-up .4s ease both;
}
.wk-profile .wk-work:hover { box-shadow: 0 10px 22px -16px color-mix(in srgb, var(--wk-a) 60%, transparent); }
.wk-profile .wk-work .wk-imgbox { overflow: hidden; background: var(--wk-soft); }
.wk-profile .wk-work img {
    display: block;
    width: 100%;
    height: 120px;
    object-fit: cover;
    transition: transform .4s ease;
}
.wk-profile .wk-work:hover img { transform: scale(1.04); }
.wk-profile .wk-work .wk-cap { display: block; padding: 8px 12px 12px; line-height: 1.45; }

/* reviews */
.wk-profile .wk-review {
    margin: 0 0 10px !important;
    padding: 12px 14px;
    border-radius: 12px;
    background: #fff;
    border: 1px solid var(--wk-line);
    font-size: .92rem;
    color: var(--wk-muted);
    line-height: 1.55;
}
.wk-profile .wk-review .mi-xs { color: #f59e0b; }
.wk-profile .wk-review b { color: var(--wk-ink); }
.wk-profile .wk-review form { align-items: center; }
.wk-profile .wk-review form input {
    flex: 1 1 auto;
    min-width: 0;
    padding: 7px 11px;
    border-radius: 8px;
    border: 1px solid var(--wk-line);
    font: inherit;
    font-size: .88rem;
}
.wk-profile .wk-review form input:focus {
    outline: none;
    border-color: var(--wk-a);
    box-shadow: 0 0 0 3px color-mix(in srgb, var(--wk-a) 15%, transparent);
}
.wk-profile .wk-review form button {
    padding: 7px 14px;
    border: 1px solid var(--wk-a);
    border-radius: 8px;
    font: inherit;
    font-size: .86rem;
    font-weight: 600;
    color: #fff;
    cursor: pointer;
    background: var(--wk-a);
}
.wk-profile .wk-review form button:hover { background: color-mix(in srgb, var(--wk-a) 82%, #000); }

.wk-profile a:focus-visible,
.wk-profile button:focus-visible,
.wk-profile input:focus-visible {
    outline: 2px solid var(--wk-a);
    outline-offset: 2px;
}
@media (max-width: 640px) {
    html body .wk-profile .wp-head { flex-direction: column !important; text-align: center !important; gap: 14px !important; }
    html body .wk-profile .wp-info { text-align: center !important; }
    html body .wk-profile .wp-badges,
    html body .wk-profile .wp-chips { justify-content: center; }
    .wk-profile .wk-actions { justify-content: center; }
}
@media (prefers-reduced-motion: reduce) {
    .wk-profile *, .wk-profile *::before, .wk-profile *::after {
        animation: none !important;
        transition: none !important;
    }
}
</style>

<div class="wk-profile">
<div class="card wk-hero">

<div class="wp-head">
  <div class="wp-photo">
    <?php if ($hasPhoto) {
        echo '<img src="' . e($w["photo"]) . '" alt="' . e($w["name"]) . '">';
    } else {
        echo '<span class="wp-letter">' . e($wkInitial) . "</span>";
    } ?>
    <i class="wp-dot <?= $w["available"] ? "on" : "off" ?>"></i>
  </div>
  <div class="wp-info">
    <h2 class="wp-name"><?= e($w["name"]) ?></h2>
    <div class="wp-badges"><?= badge($w["verified"]) ?> <?= top($w["r"], $w["rc"]) ?> <?= level($w["done"], $w["r"]) ?></div>
    <div class="wp-chips">
      <span class="wp-chip"><span class="material-icons">handyman</span> <?= e($w["skill"]) ?></span>
      <span class="wp-chip <?= $w["available"] ? "g" : "r" ?>"><?= $w["available"] ? "Available" : "Busy" ?></span>
    </div>
    <p class="wp-rate"><?= $w["r"]
        ? "<b>" . $w["r"] . '</b> <span class="material-icons">star</span> (' . (int) $w["rc"] . ((int) $w["rc"] == 1 ? " review)" : " reviews)")
        : "No reviews yet" ?></p>
  </div>
</div>

<div class="wk-body">
<p class="wk-bio"><?= e($w["bio"]) ?></p>
<div class="wk-info">
<div class="wk-tile"><span class="material-icons mi">workspace_premium</span><div><small>Experience</small><b><?= e(
    $w["experience"] ?: "Not added",
) ?></b></div></div>
<div class="wk-tile"><span class="material-icons mi">place</span><div><small>Area</small><b><?= e(
    $w["area"] ?: "Area not set",
) ?></b></div></div>
<div class="wk-tile"><span class="material-icons mi">task_alt</span><div><small>Jobs completed</small><b><?= $w[
    "done"
] ?></b></div></div>
</div>
<div class="wk-actions">
<?php if ($u && $u["role"] == "customer") {
    echo '<a class="btn" href="hire.php?w=' .
        $id .
        '"><span class="material-icons mi">handshake</span> Hire this worker</a> <form method="post" style="display:inline"><button>' .
        ($isf
            ? '<span class="material-icons mi">heart_broken</span> Remove favorite'
            : '<span class="material-icons mi">favorite</span> Save as favorite') .
        "</button></form>";
} ?>
<a class="wk-ghost" href="workers.php"><span class="material-icons mi">arrow_back</span> All workers</a>
<button type="button" class="wk-share" id="wkShare"><span class="material-icons mi">share</span> <span class="wk-share-t">Share profile</span></button>
</div>
</div>
</div>
<?php
$pp = $pdo->prepare("SELECT * FROM service_prices WHERE worker_id=?");
$pp->execute([$id]);
$pp = $pp->fetchAll();
if ($pp) {
    echo '<h3><span class="material-icons mi">payments</span> Price List</h3><div class="wk-table-wrap"><table>';
    foreach ($pp as $x) {
        echo "<tr><td>" .
            e($x["service"]) .
            "</td><td>₹" .
            $x["price"] .
            "</td></tr>";
    }
    echo "</table></div>";
}
$pf = $pdo->prepare("SELECT * FROM portfolio WHERE worker_id=?");
$pf->execute([$id]);
$pf = $pf->fetchAll();
if ($pf) {
    echo '<h3><span class="material-icons mi">photo_library</span> Portfolio</h3><div class="grid">';
    $wkI = 0;
    foreach ($pf as $x) {
        echo '<div class="card wk-work" style="animation-delay:' .
            min($wkI++, 10) * 0.06 .
            's"><div class="wk-imgbox"><img class="p" src="' .
            e($x["photo"]) .
            '" alt=""></div><span class="wk-cap">' .
            e($x["caption"]) .
            "</span></div>";
    }
    echo "</div>";
}
?>
<h3><span class="material-icons mi">reviews</span> Reviews</h3>
<?php
$r = $pdo->prepare(
    "SELECT r.*,u.name FROM reviews r JOIN users u ON u.id=r.customer_id WHERE worker_id=? ORDER BY r.id DESC",
);
$r->execute([$id]);
foreach ($r as $x) {
    echo '<div class="card wk-review" style="margin:8px 0">' .
        str_repeat(
            '<span class="material-icons mi-xs">star</span>',
            $x["stars"],
        ) .
        " <b>" .
        e($x["name"]) .
        "</b><br>" .
        e($x["comment"]) .
        ($x["reply"]
            ? '<div style="margin:8px 0 0 14px;border-left:3px solid var(--wk-mid,#ccc);padding-left:8px"><small>Reply from the worker:</small><br>' .
                e($x["reply"]) .
                "</div>"
            : ($u && $u["id"] == $id
                ? '<form method="post" action="review_reply.php" style="display:flex;gap:8px;margin-top:8px"><input type="hidden" name="rid" value="' .
                    $x["id"] .
                    '"><input name="reply" maxlength="300" placeholder="Write a reply" required><button>Reply</button></form>'
                : "")) .
        "</div>";
}
?>
</div>

<script>
/* Cosmetic helper: "Share profile" copies this page's link. */
(function () {
    var b = document.getElementById('wkShare');
    if (!b) return;
    b.addEventListener('click', function () {
        var label = b.querySelector('.wk-share-t');
        var done = function () {
            label.textContent = 'Link copied!';
            setTimeout(function () { label.textContent = 'Share profile'; }, 2000);
        };
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(location.href).then(done, function () {
                window.prompt('Copy this link:', location.href);
            });
        } else {
            window.prompt('Copy this link:', location.href);
        }
    });
})();
</script>
<?php
foot();