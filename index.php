<?php
// Homepage v17: premium landing design + motion layer + Latest Announcements section (with details popup).
// English only - no Kannada on this page.
// Styles: landing.css + landing_motion.css | behaviour: landing.js + landing_motion.js | icons: landing_icons.svg | nav/footer: landing_nav.php, landing_footer.php
// Optional background video: put files in /media/ named workonnect-hero.mp4 (and/or .webm) and optionally hero-poster.jpg
require "config.php";

if (($_SESSION["lang"] ?? "en") == "kn" && ob_get_level() > 1) {
    // English-only page: close config.php's Kannada translation buffer. The saved language preference is not changed; other pages stay as they are.
    ob_end_flush();
}

$c = fn($q) => (float) $pdo->query($q)->fetchColumn();
$nW = (int) $c("SELECT COUNT(*) FROM users WHERE role='worker'");
$nD = (int) $c("SELECT COUNT(*) FROM jobs WHERE status='completed'");
$nV = (int) $c("SELECT COUNT(*) FROM users WHERE role='worker' AND verified=1");
$avg = round($c("SELECT AVG(stars) FROM reviews"), 1);
$q = $pdo
    ->query(
        "SELECT r.stars,r.comment,u.name FROM reviews r JOIN users u ON u.id=r.customer_id WHERE r.stars>=4 AND r.comment<>'' ORDER BY r.id DESC LIMIT 3",
    )
    ->fetchAll();

// ---- presentation helpers (no database writes, no business logic) ----
$u = me();
$wkIco = [
    "Electrician" => "bolt",
    "Plumber" => "drop",
    "Carpenter" => "ruler",
    "Painter" => "roller",
    "Cleaner" => "sparkle",
    "Driver" => "car",
    "Mechanic" => "wrench",
    "AC Technician" => "snow",
];
$wkIconOf = function ($cat) use ($wkIco) {
    return $wkIco[$cat] ?? "tools";
};
$wkSvg = function ($id, $cls = "wk-i") {
    return '<svg class="' .
        $cls .
        '" aria-hidden="true" focusable="false"><use href="#i-' .
        $id .
        '"/></svg>';
};

// ---- Latest Announcements section (read-only; same visibility rules as the top banner) ----
$waList = [];
try {
    $waRole = $u["role"] ?? "guest";
    foreach ($pdo->query("SELECT * FROM announcements WHERE active=1 ORDER BY id DESC LIMIT 3")->fetchAll() as $waRow) {
        if (!empty($waRow["expires_at"]) && strtotime($waRow["expires_at"]) <= time()) {
            continue;
        }
        $waAudRow = $waRow["audience"] ?? "all";
        if ($waAudRow != "all" && $waAudRow != $waRole) {
            continue;
        }
        $waList[] = $waRow;
    }
} catch (Exception $waEx) {
    $waList = [];
}
$waTitle = function ($t) {
    $w = preg_split("/\s+/", trim((string) $t));
    $n = count($w);
    $k = $n >= 3 ? 2 : ($n == 2 ? 1 : 0);
    if (!$k) {
        return e($t);
    }
    return e(implode(" ", array_slice($w, 0, $n - $k))) . " <em>" . e(implode(" ", array_slice($w, $n - $k))) . "</em>";
};

$wkStars = function ($n) {
    $o = "";
    for ($i = 1; $i <= 5; $i++) {
        $o .=
            '<svg class="wk-star' .
            ($i <= (int) $n ? " on" : "") .
            '" aria-hidden="true" focusable="false"><use href="#i-star"/></svg>';
    }
    return $o;
};
$wkIni = function ($name) {
    return preg_match("/./u", (string) $name, $m) ? $m[0] : "?";
}; // first character (UTF-8 safe)
$wkAvg = $avg ? $avg : "–";
$wkLinks = [
    ["index.php", "Home", " is-active", ' aria-current="page"'],
    ["workers.php", "Find Workers", "", ""],
    ["how-it-works.php", "How It Works", "", ""],
    ["why-workonnect.php", "Why Workonnect", "", ""],
    ["quick-answers.php", "Quick Answers", "", ""],
];
$wkMenuIco = [
    "post_job.php" => "file",
    "wallet.php" => "wallet",
    "open_jobs.php" => "tools",
    "profile.php" => "user",
    "earnings.php" => "wallet",
    "portfolio.php" => "roller",
    "verify.php" => "shield",
    "categories.php" => "tools",
    "complaints.php" => "alert",
    "verifications.php" => "shield",
    "coupons.php" => "wallet",
    "log.php" => "activity",
];

// ---- motion layer helpers ----
// Poster taglines per service (generic wording, no made-up claims). Unknown services get a default line.
$wmLines = [
    "Electrician" => ["Power cut? Wiring trouble?", "Book a skilled electrician in your area."],
    "Plumber" => ["Leaking tap? Blocked pipe?", "Find a plumber who can fix it today."],
    "Carpenter" => ["Furniture and woodwork, made right.", "Hire a local carpenter for repairs and new builds."],
    "Painter" => ["Give your walls a fresh look.", "Find painters for homes and shops."],
    "Cleaner" => ["A cleaner space starts here.", "Book cleaners for home, office or move-in."],
    "Driver" => ["Need a reliable driver?", "Connect with local drivers for your trips."],
    "Mechanic" => ["Vehicle trouble on the road?", "Find a mechanic near you."],
    "AC Technician" => ["Beat the heat with a working AC.", "Book an AC technician for repair or service."],
];
$wmSlides = array_slice($CATS, 0, 6);
$wmWords = implode("|", array_slice($CATS, 0, 8));
// Media folders (just drop files in, no code change needed):
//   media/videos/  -> .mp4 / .webm clips (background playlist + featured reel)
//   media/photos/  -> .jpg / .png / .webp real work photos (gallery + hero fallback)
$wmScan = function ($dir, $ext) {
    $o = [];
    foreach (glob(__DIR__ . "/media/$dir/*.{" . $ext . "}", GLOB_BRACE) ?: [] as $f) {
        $o[] = "media/$dir/" . rawurlencode(basename($f));
    }
    sort($o);
    return array_slice($o, 0, 12);
};
$wmVideos = $wmScan("videos", "mp4,webm,MP4,WEBM");
foreach (["mp4", "webm"] as $wmX) {
    if (is_file(__DIR__ . "/media/workonnect-hero.$wmX")) {
        array_unshift($wmVideos, "media/workonnect-hero.$wmX");
    }
}
$wmPhotos = $wmScan("photos", "jpg,jpeg,png,webp,JPG,JPEG,PNG,WEBP");
$wmVid = count($wmVideos) > 0;
$wmPoster = is_file(__DIR__ . "/media/hero-poster.jpg") ? "media/hero-poster.jpg" : "";
$wmCap = function ($p) {
    return ucfirst(trim(preg_replace("/[-_]+/", " ", pathinfo(rawurldecode($p), PATHINFO_FILENAME))));
};
$wmReel = $wmVideos ? $wmVideos[min(1, count($wmVideos) - 1)] : "";

// ---- facts & tips (real numbers come from the database; tips are general safety / care advice) ----
$wmFacts = [];
if ($nW > 0 && $nV > 0) {
    $wmFacts[] = ["real", "shield", min(100, round(($nV / $nW) * 100)) . "% of workers here are ID-verified", "Verified profiles help you choose someone you can trust.", "", "On Workonnect"];
}
if ($avg) {
    $wmFacts[] = ["real", "star", "Customers rate their jobs " . $avg . " out of 5", "Read honest reviews before you pick a professional.", "", "On Workonnect"];
}
if ($nD > 0) {
    $wmFacts[] = ["real", "check", number_format($nD) . " job" . ($nD == 1 ? "" : "s") . " completed on Workonnect", "Every finished job adds a review that helps the next customer.", "", "On Workonnect"];
}
$wmFacts[] = ["tip", "bolt", "Switch off the main supply first", "Before any electrical repair, turn the power off at the main switch and never touch wiring with wet hands. If you are unsure, call an electrician.", "Electrician", "Quick tip"];
$wmFacts[] = ["tip", "drop", "A dripping tap adds up", "A tap that drips steadily can waste thousands of litres of water in a year. A new washer or cartridge usually fixes it.", "Plumber", "Quick tip"];
$wmFacts[] = ["tip", "snow", "Clean filters help your AC", "Dirty filters make an air conditioner work harder. Regular cleaning or servicing helps it cool better and use less power.", "AC Technician", "Quick tip"];
$wmFacts[] = ["tip", "roller", "Dry walls, better paint", "Paint sticks best to clean, dry walls. Painting over damp patches often peels, so fix the leak first.", "Painter", "Quick tip"];
$wmFacts[] = ["tip", "car", "Check tyre pressure regularly", "Correct tyre pressure is safer and helps your tyres last longer. Check it every month and before long trips.", "Mechanic", "Quick tip"];
$wmHasCat = function ($c) use ($CATS) {
    return $c !== "" && in_array($c, $CATS, true);
};
// Animated call-to-action button (hover fill, click morph -> spinner -> tick -> go). Styles: landing_motion.css, behaviour: landing_motion.js
// Optional hero photo: a transparent PNG/WebP of a worker, saved as media/hero-worker.png (or .webp / .jpg)
$wmWorker = "";
foreach (["images/hero-worker.png", "media/hero-worker.png", "media/hero-worker.webp", "media/hero-worker.jpg"] as $wmWf) {
    if (is_file(__DIR__ . "/" . $wmWf)) {
        $wmWorker = $wmWf;
        break;
    }
}
$wmCta = function ($href, $label, $mod = "") use ($wkSvg) {
    return '<a class="wm-cta' . $mod . '" href="' . e($href) . '"><span class="wm-cta-t">' . e($label) . '</span><span class="wm-cta-ic" aria-hidden="true">' . $wkSvg("arrow", "wk-i arr") . '<svg class="wm-cta-ck" viewBox="0 0 24 24" focusable="false"><path pathLength="1" d="M5 12.5l4.5 4.5L19 7.5"/></svg></span></a>';
};

// ---- shared header: reuse head(), swap its generic <nav> for the landing navigation ----
ob_start();
head("Home");
$wkH = ob_get_clean();
// Take the signed-in links (bell, role links, logout) from head()'s own nav so every existing destination and role rule is kept.
$wkBell = "";
$wkMenu = [];
$wkLogout = null;
$wkHelp = false;
if (preg_match('#<nav>(.*?)</nav>#s', $wkH, $m)) {
    $wkIn = $m[1];
    if (preg_match('#<span id="bell".*?</span>#s', $wkIn, $b)) {
        $wkBell = str_replace("🔔", $wkSvg("bell"), $b[0]);
        $wkIn = str_replace($b[0], "", $wkIn);
    }
    if (preg_match_all('#<a\s([^>]*)>(.*?)</a>#s', $wkIn, $mm, PREG_SET_ORDER)) {
        foreach ($mm as $a) {
            if (!preg_match('#href="([^"]*)"#', $a[1], $h)) {
                continue;
            }
            $href = $h[1];
            if (
                $href === "" ||
                $href[0] == "#" ||
                strpos($href, "lang=") !== false
            ) {
                continue; // skip bell/dark toggle/language links
            }
            // FIX: remove the Material Icons text (e.g. "person", "payments") before reading the label
            $raw = trim(
                strip_tags(
                    preg_replace(
                        '#<span class="material-icons[^"]*">.*?</span>#s',
                        "",
                        $a[2],
                    ),
                ),
            );
            $lab = preg_replace('/^[^\p{L}\p{N}]+/u', "", $raw);
            $label = trim($lab === null ? $raw : $lab);
            if ($label === "") {
                continue;
            }
            $f = strtok($href, "?");
            if ($f == "logout.php") {
                $wkLogout = [$href, $label];
            } elseif ($f == "help.php") {
                $wkHelp = true;
            } elseif (
                !in_array(
                    $f,
                    ["index.php", "dash.php", "workers.php", "login.php", "register.php"],
                    true,
                )
            ) {
                $wkMenu[] = [$href, $label, $wkMenuIco[$f] ?? "arrow"];
            }
        }
    }
}
if ($u && $wkLogout === null) {
    $wkLogout = ["logout.php", "Logout"];
}
$wkH = str_replace(
    "</head>",
    '<meta name="description" content="Workonnect connects you with trusted local professionals. Post a job, get offers and track the work in one place."><link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Outfit:wght@500;600;700;800&family=Caveat:wght@600;700&display=swap" rel="stylesheet"><link rel="stylesheet" href="landing.css"><link rel="stylesheet" href="landing_motion.css?v=' . (int) @filemtime(__DIR__ . "/landing_motion.css") . '"><script>document.documentElement.classList.add("wk-js")</script></head>',
    $wkH,
);
$wkH = preg_replace_callback("#<body\b([^>]*)>#i", function ($m) {
    if (preg_match('/class="([^"]*)"/', $m[1])) {
        return "<body" .
            preg_replace('/class="([^"]*)"/', 'class="$1 wk-page"', $m[1], 1) .
            ">";
    }
    return '<body class="wk-page"' . $m[1] . ">";
}, $wkH, 1);
ob_start();
include __DIR__ . "/landing_nav.php";
$wkNav = ob_get_clean();
$wkH2 = preg_replace_callback(
    "#<nav>.*?</nav>#s",
    function ($m) use ($wkNav) {
        return $wkNav;
    },
    $wkH,
    1,
    $wkDone,
);
echo $wkDone && $wkH2 !== null ? $wkH2 : $wkH; // if the generic nav is ever not found, the page simply keeps it
readfile(__DIR__ . "/landing_icons.svg");
?>
<div class="wm-progress" aria-hidden="true"></div>
<div id="sp"></div>
<section class="wk-hero" id="top" tabindex="-1" aria-labelledby="home-title">
    <div class="wk-hero-bg" aria-hidden="true">
        <?php if ($wmVid) { ?>
            <div class="wm-vwrap" data-list="<?= e(json_encode($wmVideos)) ?>">
                <video class="wm-video" muted playsinline preload="none" <?= $wmPoster ? 'poster="' . e($wmPoster) . '"' : "" ?>></video>
                <video class="wm-video" muted playsinline preload="none"></video>
            </div>
        <?php } elseif ($wmPhotos) { ?>
            <div class="wm-kbs">
                <?php foreach (array_slice($wmPhotos, 0, 6) as $p) { ?>
                    <img src="<?= e($p) ?>" alt="" loading="lazy">
                <?php } ?>
            </div>
        <?php } ?>
        <i class="wm-veil"></i>
        <i class="wm-aurora"></i>
        <i class="wm-beam wm-bm1"></i>
        <i class="wm-beam wm-bm2"></i>
        <canvas class="wm-net"></canvas>
        <?php
        $wmFl = array_values($CATS ?: ["Electrician"]);
        for ($k = 0; $k < 12; $k++) {
            $x = $wmFl[$k % count($wmFl)]; ?>
            <span class="wm-fl" style="--x:<?= 4 + ($k * 8) % 92 ?>%;--s:<?= 22 + ($k * 7) % 22 ?>px;--t:<?= 14 + ($k * 3) % 12 ?>s;--d:-<?= ($k * 2) % 17 ?>s"><?= $wkSvg($wkIconOf($x)) ?></span>
        <?php } ?>
        <i class="wk-blob wk-b1"></i>
        <i class="wk-blob wk-b2"></i>
        <i class="wk-dots"></i>
    </div>
    <?php if ($wmVid) { ?>
        <button type="button" class="wm-vctl" aria-pressed="false"><i></i><span>Pause video</span></button>
    <?php } ?>
    <div class="wk-wrap wk-hero-in">
        <div class="wk-hero-copy">
            <span class="wk-pill"><i></i><span>Trusted local professionals · Karnataka</span></span>
            <h1 id="home-title"><span>Find Skilled<br>Workers</span> <span class="wk-h1b">Near You</span></h1>
            <p class="wm-rotor" aria-hidden="true">Hire a <em data-words="<?= e($wmWords) ?>"></em></p>
            <p class="wk-lead">Post a job, get offers, track progress – all in one place.</p>
            <form class="wk-search" action="workers.php" method="get" role="search" data-wm-search>
                <label class="wk-f">
                    <span class="wk-sr">Service category</span><?= $wkSvg("tools") ?>
                    <select name="cat">
                    <option value=""><?= $wkSvg("tools") ?><span>All services</span></option>
                    <?php foreach ($CATS as $x) { ?>
                        <option value="<?= e($x) ?>"><?= $wkSvg($wkIconOf($x)) ?><span><?= e($x) ?></span></option>
                    <?php } ?>
                </select>
                </label>
                <label class="wk-f">
                    <span class="wk-sr">Search area</span><?= $wkSvg("pin") ?>
                    <input name="ar" placeholder="Your area (e.g. Sagar)" autocomplete="off" aria-keyshortcuts="/">
                </label>
                <button type="submit" class="wk-btn wk-btn-accent">
                    <?= $wkSvg("search") ?><span>Search</span>
                </button>
            </form>
            <div class="wm-recent" data-wm-recent hidden><span class="wm-rc-l">Recent searches</span><span class="wm-rc-list"></span><button type="button" class="wm-rc-x" aria-label="Clear recent searches">Clear</button></div>
            <!-- Temporarily hidden; keep these calls to action for later reuse.
            <div class="wk-cta-row">
                <a class="wk-btn wk-btn-light" href="post_job.php">
                    <span>Post a Job</span><?= $wkSvg("arrow") ?>
                </a>
                <a class="wk-btn wk-btn-outline" href="register.php">
                    <span>Join as Worker</span>
                </a>
            </div>
            -->
            <ul class="wk-trust">
                <li><?= $wkSvg("shield") ?><span>ID-verified workers</span></li>
                <li><?= $wkSvg("alert") ?><span>Emergency booking</span></li>
                <li><?= $wkSvg("chat") ?><span>Live chat</span></li>
            </ul>
        </div>
        <div class="wk-hero-art<?= $wmWorker ? " wm-has-worker" : "" ?>" aria-hidden="true">
            <span class="wm-hand">Your Work<br>Our Support<svg viewBox="0 0 200 20" preserveAspectRatio="none"><path d="M4 14 C 60 3 130 3 196 8" fill="none" stroke="#1a5ee6" stroke-width="3.5" stroke-linecap="round"/></svg></span>
            <div class="wk-orb">
                <i class="wk-ring wk-r1"></i>
                <i class="wk-ring wk-r2"></i>
                <div class="wk-core"><?= $wkSvg("pin") ?></div>
            </div>
            <?php if ($wmWorker) { ?><img class="wm-worker" src="<?= e($wmWorker) ?>" alt="" decoding="async"><?php } ?>
            <?php foreach (["Electrician", "Plumber", "Painter"] as $i => $x) { ?>
                <span class="wk-chip wk-c<?= $i ?>">
                    <b><?= $wkSvg($wkIconOf($x)) ?></b>
                    <span><?= e($x) ?></span>
                </span>
            <?php } ?>
        </div>
    </div>
        <div class="wk-wrap wm-how wk-reveal">
            <div class="wm-how-h"><span class="wm-how-k">How It Works</span><p class="wm-how-t">Get Started in 3 Simple Steps</p></div>
            <ol class="wm-how-steps">
                <li><span class="wm-how-n">1</span><span class="wm-how-ic"><?= $wkSvg("search") ?></span><span><b>Find a Service</b><small>Search for the service you need</small></span></li>
                <li class="wm-how-arrow" aria-hidden="true"><?= $wkSvg("arrow") ?></li>
                <li><span class="wm-how-n">2</span><span class="wm-how-ic"><?= $wkSvg("users") ?></span><span><b>Get Offers</b><small>Compare &amp; choose the best worker</small></span></li>
                <li class="wm-how-arrow" aria-hidden="true"><?= $wkSvg("arrow") ?></li>
                <li><span class="wm-how-n">3</span><span class="wm-how-ic ok"><?= $wkSvg("check") ?></span><span><b>Track Progress</b><small>Stay updated until completion</small></span></li>
            </ol>
        </div>
</section>

<section class="wk-stats-wrap" aria-label="Platform statistics">
    <div class="wk-wrap">
        <ul class="wk-stats wk-reveal">
            <li class="wk-stat">
                <span class="wk-ic"><?= $wkSvg("users") ?></span>
                <b class="wk-num" data-n="<?= $nW ?>"><?= $nW ?></b>
                <span class="wk-stat-l">Workers</span>
            </li>
            <li class="wk-stat">
                <span class="wk-ic"><?= $wkSvg("shield") ?></span>
                <b class="wk-num" data-n="<?= $nV ?>"><?= $nV ?></b>
                <span class="wk-stat-l">Verified</span>
            </li>
            <li class="wk-stat">
                <span class="wk-ic"><?= $wkSvg("check") ?></span>
                <b class="wk-num" data-n="<?= $nD ?>"><?= $nD ?></b>
                <span class="wk-stat-l">Jobs completed</span>
            </li>
            <li class="wk-stat">
                <span class="wk-ic"><?= $wkSvg("star") ?></span>
                <b class="wk-num"><?= $wkAvg ?></b>
                <span class="wk-stat-l">Average rating</span>
            </li>
        </ul>
    </div>
</section>

<?php if ($waList) { ?>
<!-- Latest Announcements: carousel of live announcements; click the megaphone for full details -->
<section class="wk-sec wa-sec" id="announcements" aria-labelledby="wa-title">
    <div class="wk-wrap">
        <div class="wa-head wk-reveal">
            <div class="wa-pillrow"><span class="wa-pill"><?= $wkSvg("bell") ?>Latest Updates</span></div>
            <h2 id="wa-title">Latest <em>Announcements</em></h2>
            <p class="wa-sub">Stay updated with the latest news, features and improvements from Workonnect.</p>
        </div>
        <div class="wa-stage wk-reveal" data-wa role="region" aria-roledescription="carousel" aria-label="Announcements">
            <?php foreach ($waList as $i => $a) {
                $ts = !empty($a["created"]) ? strtotime($a["created"]) : (int) ($a["pub_at"] ?? 0);
                $ttl = trim((string) ($a["title"] ?? "")) !== "" ? $a["title"] : "Announcement";
                $mt = $a["media_type"] ?? "";
                $mu = $a["media_url"] ?? "";
                $waAud = ["all" => "Everyone", "customer" => "Customers", "worker" => "Workers"][$a["audience"] ?? "all"] ?? "Everyone"; ?>
                <article class="wa-card<?= $i == 0 ? " on" : "" ?>">
                    <i class="wa-wave" aria-hidden="true"></i>
                    <i class="wa-dotsbg" aria-hidden="true"></i>
                    <span class="wa-corner" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="#1a5ee6" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M3 11v3a1 1 0 0 0 1 1h2l5 4V6L6 10H4a1 1 0 0 0-1 1z"/><path d="M15 8.5a5 5 0 0 1 0 7M18 5.5a9 9 0 0 1 0 13"/></svg>
                    </span>
                    <button type="button" class="wa-art" data-wa-open aria-label="View announcement details">
                        <svg viewBox="0 0 200 200" aria-hidden="true">
                            <defs>
                                <linearGradient id="wacone<?= $i ?>" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#ffffff"/><stop offset="1" stop-color="#cfe0ff"/></linearGradient>
                                <linearGradient id="wablue<?= $i ?>" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#3b82f6"/><stop offset="1" stop-color="#1a4fd0"/></linearGradient>
                            </defs>
                            <g stroke="#1a5ee6" stroke-width="9" stroke-linecap="round" fill="none">
                                <path d="M112 34l-6 22"/><path d="M142 44l-14 16"/><path d="M168 66l-22 6"/>
                            </g>
                            <g transform="rotate(-24 100 112)">
                                <rect x="82" y="120" width="20" height="46" rx="9" fill="url(#wablue<?= $i ?>)"/>
                                <path d="M34 96q0-14 14-14h20v52H48q-14 0-14-14z" fill="url(#wablue<?= $i ?>)"/>
                                <path d="M66 82L140 44v104L66 134z" fill="url(#wacone<?= $i ?>)"/>
                                <ellipse cx="142" cy="96" rx="19" ry="54" fill="url(#wablue<?= $i ?>)"/>
                                <ellipse cx="142" cy="96" rx="11" ry="43" fill="#eaf1ff"/>
                            </g>
                        </svg>
                        <span class="wa-hint">Tap for details</span>
                    </button>
                    <div class="wa-body">
                        <span class="wa-tag"><?= $wkSvg("bolt") ?>New Update</span>
                        <h3><?= $waTitle($ttl) ?></h3>
                        <p><?= e($a["msg"]) ?></p>
                        <ul class="wa-chips">
                            <li><span class="wa-ci"><?= $wkSvg("users") ?></span><span>Trusted<br>Professionals</span></li>
                            <li><span class="wa-ci"><svg viewBox="0 0 24 24" fill="none" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l7 3v5c0 4.5-3 8-7 10-4-2-7-5.5-7-10V6z" fill="#16a34a" stroke="#0f7a37" stroke-width="1.4"/><path d="M8.5 12l2.5 2.5 4.5-5" stroke="#fff" stroke-width="2"/></svg></span><span>Safe &amp; Secure</span></li>
                            <li><span class="wa-ci"><?= $wkSvg("bolt") ?></span><span>Fast &amp; Easy</span></li>
                        </ul>
                        <div class="wa-foot">
                            <?php if ($ts) { ?>
                                <span class="wa-date"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M3 10h18M8 3v4M16 3v4"/></svg><?= e(date("M j, Y", $ts)) ?></span>
                            <?php } else { ?><span></span><?php } ?>
                            <?php if (!empty($a["link"])) { ?>
                                <a class="wa-btn" href="<?= e($a["link"]) ?>"><span><?= e($a["cta"] ?: "Explore Now") ?></span><?= $wkSvg("arrow") ?></a>
                            <?php } ?>
                        </div>
                    </div>
                    <!-- details shown in the popup when the megaphone is clicked (loaded only on open) -->
                    <template class="wa-tpl">
                        <span class="wa-tag"><?= $wkSvg("bolt") ?>Announcement details</span>
                        <h3><?= $waTitle($ttl) ?></h3>
                        <p><?= nl2br(e($a["msg"])) ?></p>
                        <?php if ($mu !== "" && $mt == "embed") { ?>
                            <div class="wa-media"><iframe src="<?= e($mu) ?>" title="Announcement video" allow="encrypted-media;picture-in-picture;fullscreen" allowfullscreen loading="lazy"></iframe></div>
                        <?php } elseif ($mu !== "" && $mt == "video") { ?>
                            <div class="wa-media"><video src="<?= e($mu) ?>" controls playsinline preload="metadata"></video></div>
                        <?php } elseif ($mu !== "" && $mt == "image") { ?>
                            <div class="wa-media"><img src="<?= e($mu) ?>" alt=""></div>
                        <?php } ?>
                        <dl class="wa-info">
                            <div><dt>Published</dt><dd><?= $ts ? e(date("M j, Y", $ts)) : "-" ?></dd></div>
                            <div><dt>Valid until</dt><dd><?= !empty($a["expires_at"]) ? e(date("M j, Y, g:i a", strtotime($a["expires_at"]))) : "Until further notice" ?></dd></div>
                            <div><dt>For</dt><dd><?= e($waAud) ?></dd></div>
                        </dl>
                        <?php if (!empty($a["link"])) { ?>
                            <a class="wa-btn" href="<?= e($a["link"]) ?>"><span><?= e($a["cta"] ?: "Explore Now") ?></span><?= $wkSvg("arrow") ?></a>
                        <?php } ?>
                    </template>
                </article>
            <?php } ?>
            <?php if (count($waList) > 1) { ?>
                <div class="wa-dots">
                    <?php foreach ($waList as $i => $a) { ?><button type="button" class="<?= $i == 0 ? "on" : "" ?>" aria-label="Show announcement <?= $i + 1 ?>"></button><?php } ?>
                </div>
            <?php } ?>
        </div>
    </div>
</section>

<!-- announcement details popup -->
<div class="wa-modal" id="wa-modal" hidden role="dialog" aria-modal="true" aria-label="Announcement details">
    <div class="wa-mcard">
        <button type="button" class="wa-mx" aria-label="Close">&times;</button>
        <div class="wa-mbody"></div>
    </div>
</div>

<style>
.wa-sec{position:relative;overflow:hidden;padding:36px 0 40px}
.wa-sec::before{content:"";position:absolute;top:-190px;right:-130px;width:560px;height:320px;border-radius:50%;background:linear-gradient(135deg,#dbe9ff,#7fb0ff);opacity:.7;pointer-events:none}
.wa-sec>.wk-wrap{position:relative;z-index:1}
.wa-head{text-align:center}
.wa-pillrow{display:flex;align-items:center;justify-content:center;gap:18px}
.wa-pillrow::before,.wa-pillrow::after{content:"";flex:1;max-width:380px;height:1px;background:linear-gradient(90deg,transparent,#8fb3f3)}
.wa-pillrow::after{transform:scaleX(-1)}
.wa-pill{display:inline-flex;align-items:center;gap:10px;padding:12px 28px;border-radius:999px;background:#eaf1ff;color:#1a5ee6;font-weight:700;font-size:1.05rem;box-shadow:0 8px 20px -12px rgba(26,94,230,.5)}
.wa-pill svg{width:22px;height:22px}
.wa-head h2{margin:14px 0 8px;font:800 clamp(2rem,5vw,3.4rem)/1.1 Outfit,"DM Sans",sans-serif;color:#0b1b4d}
.wa-head h2 em,.wa-card h3 em,.wa-mcard h3 em{font-style:normal;color:#1a5ee6}
.wa-sub{margin:0 auto;max-width:62ch;color:#2f3a63;font-size:1.05rem}
.wa-head::after{content:"";display:block;width:60px;height:5px;border-radius:5px;background:#1a5ee6;margin:18px auto 0}
.wa-stage{display:grid;margin-top:28px}
.wa-card{grid-area:1/1;position:relative;overflow:hidden;display:flex;align-items:center;gap:26px;padding:30px 38px 30px 26px;border-radius:30px;background:#fff;border:1px solid #e3ebfb;box-shadow:0 26px 50px -26px rgba(26,94,230,.45);opacity:0;visibility:hidden;transform:translateY(12px);transition:opacity .5s,transform .5s,visibility .5s}
.wa-card.on{opacity:1;visibility:visible;transform:none}
.wa-wave{position:absolute;left:-60px;bottom:-70px;width:420px;height:170px;border-radius:50%;background:linear-gradient(90deg,#cfe0ff,rgba(207,224,255,0));pointer-events:none}
.wa-dotsbg{position:absolute;left:24px;top:22px;width:110px;height:86px;background:radial-gradient(#b4c9f2 1.7px,transparent 2.2px) 0 0/16px 16px;pointer-events:none}
.wa-corner{position:absolute;top:-30px;right:-14px;width:150px;height:118px;border-radius:50%;background:#e4eeff;display:flex;align-items:flex-end;justify-content:flex-start;padding:0 0 18px 34px}
.wa-corner svg{width:52px;height:52px}
/* clickable megaphone */
.wa-art{position:relative;z-index:1;flex:none;width:230px;height:230px;border:0;padding:0;cursor:pointer;font:inherit;border-radius:50%;background:radial-gradient(circle at 40% 40%,#eaf1ff,#dbe8ff);display:grid;place-items:center;animation:waf 4s ease-in-out infinite alternate}
.wa-art svg{width:86%;height:86%;transition:transform .3s}
.wa-art:hover svg{transform:scale(1.07) rotate(-4deg)}
.wa-art:focus-visible{outline:3px solid #1a5ee6;outline-offset:4px}
.wa-art::after{content:"";position:absolute;inset:0;border-radius:50%;border:2px solid #1a5ee6;opacity:0;animation:wapulse 2.6s ease-out infinite;pointer-events:none}
@keyframes waf{to{transform:translateY(-6px)}}
@keyframes wapulse{0%{transform:scale(.92);opacity:.5}100%{transform:scale(1.12);opacity:0}}
.wa-hint{position:absolute;left:50%;bottom:-8px;transform:translateX(-50%);padding:5px 14px;border-radius:999px;background:#1a5ee6;color:#fff;font-size:.78rem;font-weight:700;white-space:nowrap;box-shadow:0 8px 16px -8px #1a5ee6}
.wa-body{position:relative;z-index:1;flex:1;min-width:0}
.wa-tag{display:inline-flex;align-items:center;gap:8px;padding:8px 18px;border-radius:999px;background:#eaf1ff;color:#1a5ee6;font-weight:700}
.wa-tag svg{width:18px;height:18px}
.wa-card h3{margin:14px 0 8px;font:800 clamp(1.7rem,3.6vw,2.7rem)/1.1 Outfit,"DM Sans",sans-serif;color:#0b1b4d}
.wa-card p{margin:0;max-width:56ch;color:#2f3a63;font-size:1.1rem;line-height:1.5;overflow-wrap:anywhere}
.wa-chips{list-style:none;display:flex;flex-wrap:wrap;margin:20px 0 0;padding:0}
.wa-chips li{display:flex;align-items:center;gap:12px;padding:0 22px;border-left:1px solid #d6e0f5;font-size:.95rem;color:#1b2650;line-height:1.25}
.wa-chips li:first-child{padding-left:0;border-left:0}
.wa-ci{flex:none;width:52px;height:52px;border-radius:14px;background:#eaf1ff;display:grid;place-items:center;color:#1a5ee6}
.wa-ci svg{width:26px;height:26px;stroke:currentColor}
.wa-chips li:nth-child(2) .wa-ci svg{stroke:none}
.wa-foot{display:flex;justify-content:space-between;align-items:flex-end;gap:16px;flex-wrap:wrap;margin-top:22px}
.wa-date{display:inline-flex;align-items:center;gap:10px;color:#4a5578;font-size:1rem}
.wa-date svg{width:22px;height:22px;color:#1a5ee6}
.wa-btn{display:inline-flex;align-items:center;gap:10px;padding:14px 30px;border-radius:999px;background:linear-gradient(135deg,#1a5ee6,#0a3fb8);color:#fff!important;font-weight:700;font-size:1.05rem;text-decoration:none;box-shadow:0 14px 24px -12px #1a5ee6;transition:transform .15s,box-shadow .15s}
.wa-btn:hover{transform:translateY(-2px);box-shadow:0 18px 28px -12px #1a5ee6}
.wa-btn svg{width:18px;height:18px}
.wa-dots{grid-area:2/1;display:flex;justify-content:center;gap:10px;margin-top:22px}
.wa-dots button{width:13px;height:13px;padding:0;border:0;border-radius:50%;background:#c3cbe4;cursor:pointer;transition:all .25s}
.wa-dots button.on{background:#1a5ee6;transform:scale(1.15)}
/* details popup */
.wa-modal{position:fixed;inset:0;z-index:100001;display:grid;place-items:center;padding:16px;background:rgba(10,20,50,.6);backdrop-filter:blur(4px);animation:wam .2s}
.wa-modal[hidden]{display:none}
@keyframes wam{from{opacity:0}}
.wa-mcard{position:relative;width:min(560px,100%);max-height:90vh;overflow:auto;padding:30px 28px 26px;border-radius:26px;background:linear-gradient(160deg,#fff 55%,#eaf1ff);box-shadow:0 30px 70px -20px rgba(10,30,90,.55);animation:wamp .35s cubic-bezier(.2,.9,.3,1.2) both}
@keyframes wamp{from{opacity:0;transform:scale(.9) translateY(14px)}}
.wa-mx{position:absolute;top:12px;right:12px;width:36px;height:36px;padding:0;border:0;border-radius:50%;background:#eaf1ff;color:#1a5ee6;font-size:22px;line-height:1;cursor:pointer;transition:background .15s,color .15s}
.wa-mx:hover{background:#1a5ee6;color:#fff}
.wa-mcard h3{margin:12px 0 8px;font:800 clamp(1.5rem,4vw,2.1rem)/1.15 Outfit,"DM Sans",sans-serif;color:#0b1b4d}
.wa-mcard p{margin:0;color:#2f3a63;line-height:1.55;overflow-wrap:anywhere}
.wa-media{margin-top:16px}
.wa-media iframe,.wa-media video,.wa-media img{display:block;width:100%;aspect-ratio:16/9;border:0;border-radius:14px;background:#000;object-fit:contain}
.wa-info{display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:10px;margin:18px 0 0}
.wa-info div{padding:10px 14px;border-radius:14px;background:#eef3ff}
.wa-info dt{font-size:.78rem;font-weight:600;color:#5b6690}
.wa-info dd{margin:2px 0 0;font-weight:700;color:#0b1b4d}
.wa-mcard .wa-btn{margin-top:20px}
body.dark .wa-card{background:#151b30;border-color:#2a3558}
body.dark .wa-head h2,body.dark .wa-card h3,body.dark .wa-mcard h3,body.dark .wa-info dd{color:#eef2ff}
body.dark .wa-sub,body.dark .wa-card p,body.dark .wa-date,body.dark .wa-chips li,body.dark .wa-mcard p,body.dark .wa-info dt{color:#aab4d6}
body.dark .wa-pill,body.dark .wa-tag,body.dark .wa-ci,body.dark .wa-corner,body.dark .wa-info div,body.dark .wa-mx{background:#1b2a4d}
body.dark .wa-mcard{background:linear-gradient(160deg,#151b30 55%,#1b2a4d)}
@media(max-width:900px){
 .wa-card{flex-direction:column;text-align:center;padding:26px 20px;gap:18px}
 .wa-art{width:170px;height:170px}
 .wa-corner{width:110px;height:88px;padding:0 0 12px 24px}.wa-corner svg{width:38px;height:38px}
 .wa-chips{justify-content:center;gap:12px 0}
 .wa-chips li{padding:0 14px}
 .wa-foot{justify-content:center;flex-direction:column;align-items:center}
 .wa-pillrow::before,.wa-pillrow::after{display:none}
}
@media(max-width:520px){.wa-chips li{border-left:0;padding:0 8px}.wa-ci{width:44px;height:44px}}
@media(prefers-reduced-motion:reduce){.wa-card,.wa-art,.wa-modal,.wa-mcard{transition:none;animation:none}.wa-art::after{animation:none}}
</style>
<script>
(function(){
var s=document.querySelector("[data-wa]");if(!s)return;
/* carousel */
var c=s.querySelectorAll(".wa-card"),d=s.querySelectorAll(".wa-dots button"),i=0,t;
function go(n){i=(n+c.length)%c.length;c.forEach(function(x,k){x.classList.toggle("on",k===i)});d.forEach(function(x,k){x.classList.toggle("on",k===i)})}
function run(){if(c.length<2||matchMedia("(prefers-reduced-motion:reduce)").matches)return;clearInterval(t);t=setInterval(function(){go(i+1)},6000)}
d.forEach(function(b,k){b.addEventListener("click",function(){go(k);run()})});
s.addEventListener("mouseenter",function(){clearInterval(t)});s.addEventListener("mouseleave",run);run();
/* details popup */
var m=document.getElementById("wa-modal"),body=m.querySelector(".wa-mbody"),last=null;
function open(btn){var tp=btn.closest(".wa-card").querySelector("template.wa-tpl");if(!tp)return;
 last=btn;body.innerHTML="";body.appendChild(tp.content.cloneNode(true));m.hidden=false;
 document.documentElement.style.overflow="hidden";clearInterval(t);m.querySelector(".wa-mx").focus()}
function shut(){m.hidden=true;body.innerHTML="";document.documentElement.style.overflow="";run();if(last)last.focus()}
document.addEventListener("click",function(e){var b=e.target.closest("[data-wa-open]");
 if(b){open(b);return}
 if(!m.hidden&&(e.target===m||e.target.closest(".wa-mx")))shut()});
document.addEventListener("keydown",function(e){if(e.key==="Escape"&&!m.hidden)shut()});
})();
</script>
<?php } ?>

<!-- promo cards: join the family / refer / trusted profile -->
<section class="wm-ads" aria-label="Join Workonnect">
    <div class="wk-wrap">
        <div class="wm-adgrid wk-reveal">
            <button type="button" class="wm-ad wm-ad1" data-open="join">
                <span class="wm-adic"><?= $wkSvg("users") ?></span>
                <b>Join the Workonnect family</b>
                <span>Customers and skilled workers, together in one place.</span>
                <em>Get started <?= $wkSvg("arrow") ?></em>
            </button>
            <button type="button" class="wm-ad wm-ad2" data-open="refer">
                <span class="wm-adic"><?= $wkSvg("chat") ?></span>
                <b>Refer friends and family</b>
                <span>Know someone who needs a worker, or has a skill? Share Workonnect.</span>
                <em>Share now <?= $wkSvg("arrow") ?></em>
            </button>
            <a class="wm-ad wm-ad3" href="#trust">
                <span class="wm-adic"><?= $wkSvg("shield") ?></span>
                <b>Build a trusted profile</b>
                <span>A clean, verified, complete profile earns customer trust.</span>
                <em>See how <?= $wkSvg("arrow") ?></em>
            </a>
        </div>
    </div>
</section>

<!-- scrolling services strip -->
<div class="wm-marq" aria-hidden="true">
    <div class="wm-track">
        <?php for ($rep = 0; $rep < 2; $rep++) {
            foreach ($CATS as $x) { ?>
                <a href="workers.php?cat=<?= urlencode($x) ?>" tabindex="-1"><?= $wkSvg($wkIconOf($x)) ?><?= e($x) ?><b></b></a>
            <?php }
        } ?>
    </div>
</div>



<?php if ($wmSlides) { ?>
<!-- animated poster showcase -->
<section class="wk-sec wm-posters" aria-labelledby="posters-title">
    <div class="wk-wrap">
        <div class="wk-head wk-reveal">
            <div>
                <h2 id="posters-title">What do you need done today?</h2>
                <p class="wk-sub">Tap a poster to see local professionals for that service.</p>
            </div>
        </div>
        <div class="wm-stage wk-reveal" data-wm-slider role="region" aria-roledescription="carousel" aria-label="Service posters">
            <?php foreach ($wmSlides as $i => $x) {
                $ln = $wmLines[$x] ?? ["Need a trusted " . $x . "?", "Find a local " . $x . " and book in minutes."]; ?>
                <article class="wm-slide wm-t<?= $i % 6 ?>" aria-label="<?= e($x) ?>">
                    <div>
                        <span class="wm-tag wm-in"><?= $wkSvg($wkIconOf($x)) ?><?= e($x) ?></span>
                        <h3 class="wm-in"><?= e($ln[0]) ?></h3>
                        <p class="wm-in"><?= e($ln[1]) ?></p>
                        <div class="wm-in">
                            <a class="wk-btn wk-btn-accent" href="workers.php?cat=<?= urlencode($x) ?>"><span>Find <?= e($x) ?></span><?= $wkSvg("arrow") ?></a>
                            <a class="wk-btn wk-btn-outline" href="post_job.php"><span>Post a Job</span></a>
                        </div>
                    </div>
                    <div class="wm-art" aria-hidden="true"><i></i><i></i><div class="wm-big"><?= $wkSvg($wkIconOf($x)) ?></div></div>
                </article>
            <?php } ?>
            <button type="button" class="wm-nav wm-prev" aria-label="Previous poster">&#8249;</button>
            <button type="button" class="wm-nav wm-next" aria-label="Next poster">&#8250;</button>
            <div class="wm-dots">
                <?php foreach ($wmSlides as $i => $x) { ?><button type="button" aria-label="Show <?= e($x) ?> poster"></button><?php } ?>
            </div>
            <i class="wm-bar" aria-hidden="true"></i>
        </div>
    </div>
</section>
<?php } ?>

<?php if ($wmPhotos) { ?>
<!-- real photo gallery: two rows of moving photos, click to enlarge -->
<section class="wk-sec wm-gal" aria-labelledby="gal-title">
    <div class="wk-wrap">
        <div class="wk-head wk-reveal">
            <div>
                <h2 id="gal-title">Real work, real people</h2>
                <p class="wk-sub">A look at the skills and trades you can hire on Workonnect.</p>
            </div>
        </div>
    </div>
    <div class="wm-rows" data-wm-gallery>
        <?php foreach ([false, true] as $wmRev) {
            $wmSet = $wmRev ? array_reverse($wmPhotos) : $wmPhotos; ?>
            <div class="wm-row<?= $wmRev ? " rev" : "" ?>">
                <?php for ($rep = 0; $rep < 2; $rep++) {
                    foreach ($wmSet as $p) { ?>
                        <figure class="wm-ph" <?= !$wmRev && $rep == 0 ? "data-o" : "" ?> data-src="<?= e($p) ?>" data-cap="<?= e($wmCap($p)) ?>" <?= $rep ? 'aria-hidden="true"' : 'tabindex="0" role="button" aria-label="Enlarge photo"' ?>>
                            <img src="<?= e($p) ?>" alt="<?= $rep ? "" : e($wmCap($p)) ?>" loading="lazy">
                            <figcaption><?= e($wmCap($p)) ?></figcaption>
                        </figure>
                    <?php }
                } ?>
            </div>
        <?php } ?>
    </div>
</section>
<?php } ?>

<?php if ($wmReel) { ?>
<!-- featured video reel: plays when scrolled into view -->
<section class="wk-sec wm-reelsec" aria-labelledby="reel-title">
    <div class="wk-wrap">
        <div class="wk-head wk-reveal">
            <div>
                <h2 id="reel-title">See Workonnect in action</h2>
                <p class="wk-sub">Skilled local professionals, ready when you need them.</p>
            </div>
        </div>
        <div class="wm-reelbox wk-reveal" data-wm-reel>
            <video class="wm-reel" muted loop playsinline preload="none" data-src="<?= e($wmReel) ?>"></video>
            <div class="wm-reelcap"><span class="wm-live"><i></i>Now playing</span><b>Find a trusted professional near you</b></div>
            <div class="wm-reelctl">
                <button type="button" data-act="snd">Sound off</button>
                <button type="button" data-act="fs">Full screen</button>
            </div>
        </div>
    </div>
</section>
<?php } ?>

<section class="wk-sec" id="services" aria-labelledby="services-title">
    <div class="wk-wrap">
        <div class="wk-head wk-reveal">
            <div>
                <h2 id="services-title">Services</h2>
                <p class="wk-sub">Pick a service to see the workers who offer it.</p>
            </div>
            <a class="wk-textlink wk-dark-link" href="workers.php">
                <span>Find Workers</span><?= $wkSvg("arrow") ?>
            </a>
        </div>
        <ul class="wk-svc-grid wk-reveal">
            <?php foreach ($CATS as $x) { ?>
                <li>
                    <a class="wk-svc" href="workers.php?cat=<?= urlencode($x) ?>">
                        <span class="wk-svc-ic"><?= $wkSvg($wkIconOf($x)) ?></span>
                        <span class="wk-svc-n"><?= e($x) ?></span>
                        <?= $wkSvg("arrow", "wk-i wk-go") ?>
                    </a>
                </li>
            <?php } ?>
        </ul>
    </div>
</section>

<!-- animated job journey: steps light up one after another, forever -->
<section class="wk-sec wm-flow" aria-labelledby="flow-title">
    <div class="wk-wrap">
        <div class="wk-head wk-reveal">
            <div>
                <h2 id="flow-title">From problem to done</h2>
                <p class="wk-sub">Four simple steps, all in one place.</p>
            </div>
        </div>
        <ol class="wm-steps wk-reveal">
            <li class="wm-step" style="--i:0"><span class="wm-sic"><?= $wkSvg("file") ?></span><h3>Post your job</h3><p>Say what you need and where.</p></li>
            <li class="wm-step" style="--i:1"><span class="wm-sic"><?= $wkSvg("users") ?></span><h3>Get offers</h3><p>Local professionals respond to you.</p></li>
            <li class="wm-step" style="--i:2"><span class="wm-sic"><?= $wkSvg("chat") ?></span><h3>Chat and confirm</h3><p>Agree the details and book.</p></li>
            <li class="wm-step" style="--i:3"><span class="wm-sic"><?= $wkSvg("check") ?></span><h3>Job done</h3><p>Track the work and leave a review.</p></li>
        </ol>
        <div class="wm-track-line" aria-hidden="true"><i></i></div>
    </div>
</section>

<!-- did you know: real numbers + tips, rotating -->
<section class="wk-sec wm-facts" aria-labelledby="facts-title">
    <div class="wk-wrap">
        <div class="wk-head wk-reveal">
            <div>
                <h2 id="facts-title">Did you know?</h2>
                <p class="wk-sub">Real numbers from Workonnect and quick tips from the trades.</p>
            </div>
        </div>
        <div class="wm-factbox wk-reveal" data-wm-facts role="region" aria-roledescription="carousel" aria-label="Facts and tips">
            <i class="wm-fbar" aria-hidden="true"></i>
            <div class="wm-fstack">
                <?php foreach ($wmFacts as $f) { ?>
                    <article class="wm-fact k-<?= e($f[0]) ?>">
                        <span class="wm-fic"><?= $wkSvg($f[1]) ?></span>
                        <div class="wm-fbody">
                            <span class="wm-ftag"><?= e($f[5]) ?></span>
                            <h3><?= e($f[2]) ?></h3>
                            <p><?= e($f[3]) ?></p>
                            <?php if ($wmHasCat($f[4])) { ?>
                                <a class="wk-btn wk-btn-accent wm-fbtn" href="workers.php?cat=<?= urlencode($f[4]) ?>"><span>Find <?= e($f[4]) ?></span><?= $wkSvg("arrow") ?></a>
                            <?php } ?>
                        </div>
                    </article>
                <?php } ?>
            </div>
            <div class="wm-fctl">
                <button type="button" class="wm-fnav" data-f="prev" aria-label="Previous fact">&#8249;</button>
                <div class="wm-fdots"><?php foreach ($wmFacts as $i => $f) { ?><button type="button" aria-label="Show fact <?= $i + 1 ?>"></button><?php } ?></div>
                <span class="wm-fcount" aria-hidden="true"></span>
                <button type="button" class="wm-fnav" data-f="next" aria-label="Next fact">&#8250;</button>
            </div>
        </div>
    </div>
</section>

<!-- trusted profile: animated example -->
<section class="wk-sec wm-trust" id="trust" aria-labelledby="trust-title">
    <div class="wk-wrap">
        <div class="wm-trustgrid wk-reveal">
            <div class="wm-trustcopy">
                <span class="wm-kick"><?= $wkSvg("shield") ?>For skilled workers</span>
                <h2 id="trust-title">Build a clean, trusted profile</h2>
                <p class="wk-sub">Customers choose people they can trust. A complete, verified profile helps you stand out and get more offers.</p>
                <ul class="wm-checks">
                    <li style="--i:0"><?= $wkSvg("check") ?><span>Verify your identity</span></li>
                    <li style="--i:1"><?= $wkSvg("check") ?><span>Add your skills and service area</span></li>
                    <li style="--i:2"><?= $wkSvg("check") ?><span>Upload photos of your real work</span></li>
                    <li style="--i:3"><?= $wkSvg("check") ?><span>Collect honest customer reviews</span></li>
                    <li style="--i:4"><?= $wkSvg("check") ?><span>Keep it neat, polite and professional</span></li>
                </ul>
                <div class="wm-trustbtn">
                    <?= $wmCta("register.php", "Create my profile") ?>
                    <a class="wk-textlink wk-dark-link" href="verified-workers.php"><span>See verified workers</span><?= $wkSvg("arrow") ?></a>
                </div>
            </div>
            <div class="wm-pcard" aria-label="Example of a complete profile">
                <span class="wm-ex">Example profile</span>
                <div class="wm-pring">
                    <svg viewBox="0 0 120 120"><defs><linearGradient id="wmrg"><stop offset="0" stop-color="#22d3ee"/><stop offset="1" stop-color="#8b5cf6"/></linearGradient></defs><circle class="tr" cx="60" cy="60" r="52"/><circle class="fg" cx="60" cy="60" r="52"/></svg>
                    <b data-wm-count="100">0%</b>
                </div>
                <p class="wm-ptitle">Profile strength</p>
                <ul class="wm-badges">
                    <li style="--i:0"><?= $wkSvg("shield") ?>ID verified</li>
                    <li style="--i:1"><?= $wkSvg("tools") ?>Skills added</li>
                    <li style="--i:2"><?= $wkSvg("roller") ?>Work photos</li>
                    <li style="--i:3"><?= $wkSvg("star") ?>Customer reviews</li>
                </ul>
            </div>
        </div>
    </div>
</section>

<section class="wk-sec wk-band" id="explore" aria-labelledby="explore-title">
    <div class="wk-wrap">
        <div class="wk-head wk-reveal">
            <div>
                <h2 id="explore-title">Explore Workonnect</h2>
                <p class="wk-sub">Learn how the marketplace works, what to expect, and how to get started.</p>
            </div>
        </div>
        <ul class="wk-feats wk-reveal">
            <li>
                <a class="wk-feat" href="how-it-works.php">
                    <span class="wk-ic"><?= $wkSvg("activity") ?></span>
                    <h3>How it works</h3>
                    <p>Follow the steps from posting a job to completing and paying for it.</p>
                    <span class="wk-gol"><span>See how it works</span><?= $wkSvg("arrow") ?></span>
                </a>
            </li>
            <li>
                <a class="wk-feat" href="why-workonnect.php">
                    <span class="wk-ic"><?= $wkSvg("users") ?></span>
                    <h3>Why Workonnect?</h3>
                    <p>See the tools that help customers and local professionals work together.</p>
                    <span class="wk-gol"><span>Why choose us</span><?= $wkSvg("arrow") ?></span>
                </a>
            </li>
            <li>
                <a class="wk-feat" href="verified-workers.php">
                    <span class="wk-ic"><?= $wkSvg("shield") ?></span>
                    <h3>Verified workers</h3>
                    <p>Browse profiles, skills, customer ratings, and verification details.</p>
                    <span class="wk-gol"><span>Meet the workers</span><?= $wkSvg("arrow") ?></span>
                </a>
            </li>
            <li>
                <a class="wk-feat" href="quick-answers.php">
                    <span class="wk-ic"><?= $wkSvg("chat") ?></span>
                    <h3>Quick answers</h3>
                    <p>Get clear answers about accounts, bookings, payments, and support.</p>
                    <span class="wk-gol"><span>Read the FAQs</span><?= $wkSvg("arrow") ?></span>
                </a>
            </li>
        </ul>
    </div>
</section>

<?php if ($q) { ?>
<section class="wk-sec" id="reviews" aria-labelledby="reviews-title">
    <div class="wk-wrap">
        <div class="wk-head wk-reveal">
            <div>
                <h2 id="reviews-title">What customers say</h2>
            </div>
        </div>
        <ul class="wk-voices wk-reveal">
            <?php foreach ($q as $x) { ?>
                <li class="wk-voice">
                    <?= $wkSvg("quote", "wk-i wk-qi") ?>
                    <span class="wk-stars" role="img" aria-label="<?= (int) $x["stars"] ?> / 5">
                        <?= $wkStars($x["stars"]) ?>
                    </span>
                    <blockquote>
                        <p><?= e($x["comment"]) ?></p>
                    </blockquote>
                    <div class="wk-by">
                        <span class="wk-av wk-av-sm"><?= e($wkIni($x["name"])) ?></span>
                        <span><?= e($x["name"]) ?></span>
                    </div>
                </li>
            <?php } ?>
        </ul>
    </div>
</section>
<?php } ?>

<section class="wk-sec wk-cta-sec" aria-labelledby="cta-title">
    <div class="wk-wrap">
        <div class="wk-cta wk-reveal">
            <i class="wk-blob wk-b1" aria-hidden="true"></i>
            <i class="wk-blob wk-b2" aria-hidden="true"></i>
            <h2 id="cta-title">Find Skilled Workers Near You</h2>
            <p>Post a job, get offers, track progress – all in one place.</p>
            <div class="wk-cta-btns">
                <a class="wk-btn wk-btn-accent" href="post_job.php">
                    <span>Post a Job</span>
                </a>
                <?= $wmCta("register.php", "Register now", " wm-cta--light") ?>
            </div>
        </div>
    </div>
</section>

<button
    id="up"
    type="button"
    onclick="scrollTo({top:0,behavior:'smooth'})"
    title="Back to top"
    aria-label="Back to top"
    hidden
><?= $wkSvg("up") ?></button>
<!-- pop-ups -->
<div class="wm-modal" id="wm-join" hidden role="dialog" aria-modal="true" aria-labelledby="wm-join-t">
    <div class="wm-mcard">
        <button type="button" class="wm-mx" data-close aria-label="Close">&times;</button>
        <span class="wm-mic"><?= $wkSvg("users") ?></span>
        <h2 id="wm-join-t">Welcome to the Workonnect family</h2>
        <p>Whether you need a job done or have a skill to share, there is a place for you here.</p>
        <div class="wm-choice">
            <a class="wm-pick" href="post_job.php"><b>I need work done</b><span>Post a job and get offers from local professionals.</span><em><?= $wkSvg("arrow") ?></em></a>
            <a class="wm-pick wm-pick2" href="register.php"><b>I am a skilled worker</b><span>Create a trusted profile and find customers near you.</span><em><?= $wkSvg("arrow") ?></em></a>
        </div>
        <ul class="wm-mini">
            <li><?= $wkSvg("shield") ?>ID-verified workers</li>
            <li><?= $wkSvg("alert") ?>Emergency booking</li>
            <li><?= $wkSvg("chat") ?>Live chat</li>
        </ul>
        <button type="button" class="wm-later" data-close>Maybe later</button>
    </div>
</div>

<div class="wm-modal" id="wm-refer" hidden role="dialog" aria-modal="true" aria-labelledby="wm-refer-t">
    <div class="wm-mcard">
        <button type="button" class="wm-mx" data-close aria-label="Close">&times;</button>
        <!-- Workonnect refer emblem: two people joined by a link -->
        <div class="wr-emblem" aria-hidden="true">
            <i></i><i></i>
            <svg viewBox="0 0 120 80">
                <path class="wr-link" d="M32 30 Q60 2 88 30"/>
                <g class="wr-a"><circle cx="30" cy="42" r="10"/><path d="M14 70c0-22 32-22 32 0z"/></g>
                <g class="wr-b"><circle cx="90" cy="42" r="10"/><path d="M74 70c0-22 32-22 32 0z"/></g>
                <circle class="wr-dot" r="5"><animateMotion dur="2.4s" repeatCount="indefinite" path="M32 30 Q60 2 88 30"/></circle>
            </svg>
        </div>
        <h2 id="wm-refer-t">Refer friends &amp; family</h2>
        <p>Help someone find a trusted local worker, or a place to offer their skills.</p>
        <div class="wm-linkbox"><input type="text" readonly aria-label="Workonnect link" data-wm-link><button type="button" data-wm-copy>Copy link</button></div>
        <?php
        // Official app logos: save them as media/brands/whatsapp.svg and telegram.svg (or .png). A plain icon shows until then.
        $wrIcon = function ($name, $path) {
            foreach (["svg", "png"] as $x) {
                if (is_file(__DIR__ . "/media/brands/$name.$x")) {
                    return '<span class="wr-ic wr-logo"><img src="media/brands/' . $name . '.' . $x . '" alt=""></span>';
                }
            }
            return '<span class="wr-ic"><svg viewBox="0 0 24 24"><path d="' . $path . '"/></svg></span>';
        };
        ?>
        <div class="wm-share">
            <a data-wm-wa target="_blank" rel="noopener" class="wr-wa"><?= $wrIcon("whatsapp", "M21 12a9 8 0 1 1-4-6.7A8 8 0 0 1 21 12zM7 19l-3 2 1-5") ?>WhatsApp</a>
            <a data-wm-tg target="_blank" rel="noopener" class="wr-tg"><?= $wrIcon("telegram", "M6 18 18 6M9 6h9v9") ?>Telegram</a>
            <a data-wm-sms class="wr-sm"><?= $wrIcon("message", "M3 6h18v12H3zM3 7l9 7 9-7") ?>Message</a>
            <button type="button" data-wm-native hidden class="wr-more"><span class="wr-ic"><svg viewBox="0 0 24 24"><path d="M5 12h.01M12 12h.01M19 12h.01"/></svg></span>More</button>
        </div>
        <button type="button" class="wm-later" data-close>Close</button>
    </div>
</div>

<button type="button" class="wm-fab" data-open="refer" aria-label="Refer friends and family"><?= $wkSvg("users") ?><span>Refer &amp; share</span></button>
<div class="wm-nudge" role="status" hidden>Know someone who needs a skilled worker? <button type="button" data-open="refer">Share Workonnect</button><button type="button" class="wm-nx" aria-label="Dismiss">&times;</button></div>

<div class="wm-toast" role="status" aria-live="polite"></div>
<div class="wm-lb" hidden role="dialog" aria-modal="true" aria-label="Photo viewer">
    <button type="button" class="wm-lbx" aria-label="Close">&times;</button>
    <button type="button" class="wm-lbp" aria-label="Previous photo">&#8249;</button>
    <figure><img alt=""><figcaption></figcaption></figure>
    <button type="button" class="wm-lbn" aria-label="Next photo">&#8250;</button>
</div>
<?php if (!$u) { ?>
<div class="wm-sticky" role="complementary" aria-label="Get started">
    <span><b>Need a job done?</b> Post it in minutes and get offers from local professionals.</span>
    <a class="wk-btn wk-btn-accent" href="post_job.php"><span>Post a Job</span></a>
    <a class="wm-sx" href="register.php">Join as Worker</a>
    <button type="button" class="wm-sclose" aria-label="Dismiss">&times;</button>
</div>
<?php } ?>
<script src="landing.js" defer></script>
<script src="landing_motion.js?v=<?= (int) @filemtime(__DIR__ . "/landing_motion.js") ?>" defer></script>
<?php
// ---- shared footer: reuse foot() (chat widget, install prompt, notifications, dark-mode script), swap its generic <footer> for the landing footer ----
ob_start();
foot();
$wkF = ob_get_clean();
ob_start();
include __DIR__ . "/landing_footer.php";
$wkFoot = ob_get_clean();
$wkF2 = preg_replace_callback(
    "#<footer\b[^>]*>.*?</footer>#s",
    function ($m) use ($wkFoot) {
        return $wkFoot;
    },
    $wkF,
    1,
    $wkDone,
);
echo $wkDone && $wkF2 !== null ? $wkF2 : $wkF;