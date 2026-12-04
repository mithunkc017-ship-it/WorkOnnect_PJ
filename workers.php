<?php // Search / filter workers by name, skill, availability and distance from the visitor ("Near me")
require "config.php";
$k = "%" . ($_GET["q"] ?? "") . "%";
$c = $_GET["cat"] ?? "";
$ar = trim($_GET["ar"] ?? "");
$la = (float) ($_GET["lat"] ?? 0);
$ln = (float) ($_GET["lng"] ?? 0);
$s = $pdo->prepare(
    "SELECT u.*,(SELECT ROUND(AVG(stars),1) FROM reviews WHERE worker_id=u.id) r,(SELECT COUNT(*) FROM reviews WHERE worker_id=u.id) rc,(SELECT COUNT(*) FROM jobs WHERE worker_id=u.id AND status='completed') done,
 IF(u.lat IS NULL,NULL,ROUND(6371*ACOS(LEAST(1,COS(RADIANS(?))*COS(RADIANS(u.lat))*COS(RADIANS(u.lng)-RADIANS(?))+SIN(RADIANS(?))*SIN(RADIANS(u.lat)))),1)) dist
 FROM users u WHERE role='worker' AND name LIKE ? AND (?='' OR skill=?) AND (?=0 OR available=1) AND (?='' OR area LIKE ?) ORDER BY " .
        ($la ? "dist IS NULL,dist," : "") .
        "verified DESC,r DESC",
);
$s->execute([
    $la,
    $ln,
    $la,
    $k,
    $c,
    $c,
    isset($_GET["av"]) ? 1 : 0,
    $ar,
    "%" . $ar . "%",
]);
$u = me();
ob_start();
head("Find Workers");
$pageHead = ob_get_clean();
if (!$u) {
    // only visitors who are not logged in get the simple logo header
    $pageHead = preg_replace(
        '#<nav\b[^>]*>.*?</nav>#s',
        '<header class="wc-header"><a class="wc-brand" href="index.php" aria-label="Workonnect home"><span class="wc-mark" aria-hidden="true"><span class="material-icons">handyman</span></span><span class="wc-name">Work<span>onnect</span></span></a><span class="wc-tag">Find trusted local workers</span></header>',
        $pageHead,
        1,
        $navReplaced,
    );
    if ($navReplaced !== 1) {
        throw new RuntimeException("Could not simplify the Find Workers page header.");
    }
}
$pageHead = str_replace('</head>', '<link rel="stylesheet" href="theme.css"></head>', $pageHead);
echo $pageHead;
echo d_top("workers.php");
?>
<!-- Colours/animations live in theme.css (shared by the whole app) -->
<div class="wk-workers">
<h2 class="wk-title">Find Workers</h2><span class="wk-title-bar" aria-hidden="true"></span>
<form method="get" class="wk-filter"><input name="q" placeholder="Search by name" value="<?= e(
    $_GET["q"] ?? "",
) ?>">
<select name="cat"><option value="">All skills</option><?php foreach (
    $CATS
    as $x
) {
    echo "<option" . ($c == $x ? " selected" : "") . ">" . $x . "</option>";
} ?></select>
<label style="white-space:nowrap"><input type="checkbox" name="av" style="width:auto"> Available only</label>
<input type="hidden" name="lat" id="lat" value="<?= $la ?:
    "" ?>"><input type="hidden" name="lng" id="lng" value="<?= $ln ?: "" ?>">
<input name="ar" placeholder="Area (e.g. Sagar)" value="<?= e(
    $ar,
) ?>"><button>Search</button><button type="button" onclick="navigator.geolocation.getCurrentPosition(p=>{lat.value=p.coords.latitude;lng.value=p.coords.longitude;this.form.submit()})"><span class="material-icons mi">place</span> Near me</button></form>
<div class="grid"><?php
$wkIdx = 0;
foreach ($s as $w) {
    $wkInitial = function_exists("mb_substr")
        ? mb_strtoupper(mb_substr((string) $w["name"], 0, 1))
        : strtoupper(substr((string) $w["name"], 0, 1));
    echo '<div class="card wk-wcard" style="--i:' .
        min($wkIdx++, 12) .
        '">' .
        '<div class="wk-wtop">' .
        (!empty($w["photo"]) && is_file(__DIR__ . "/" . $w["photo"])
            ? '<img class="wk-avatar wk-avatar-img" src="' . e($w["photo"]) . '" alt="">'
            : '<span class="wk-avatar" aria-hidden="true">' . e($wkInitial) . '</span>') .
        '<div class="wk-wname"><b>' .
        e($w["name"]) .
        "</b> " .
        badge($w["verified"]) .
        top($w["r"], $w["rc"]) .
        level($w["done"], $w["r"]) .
        "</div></div>" .
        '<div class="wk-meta">' .
        e($w["skill"]) .
        " · " .
        ($w["available"]
            ? '<span class="dot-green"></span> Available'
            : '<span class="dot-red"></span> Busy') .
        "</div>" .
        '<div class="wk-meta">' .
        ($w["r"]
            ? $w["r"] . ' <span class="material-icons mi-xs">star</span>'
            : "No reviews") .
        "</div>" .
        ($la && $w["dist"] !== null
            ? '<div class="wk-meta"><span class="material-icons mi">place</span> ' .
                $w["dist"] .
                " km away</div>"
            : "") .
        '<a class="btn" href="worker.php?id=' .
        $w["id"] .
        '">View Profile</a></div>';
} ?></div>
</div>
<?php foot(); ?>