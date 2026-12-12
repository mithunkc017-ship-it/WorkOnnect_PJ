<?php
// Homepage v16: premium landing design + motion layer (background video, poster showcase, marquee, animations).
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
    '<meta name="description" content="Workonnect connects you with trusted local professionals. Post a job, get offers and track the work in one place."><link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Outfit:wght@500;600;700&family=Caveat:wght@600;700&display=swap" rel="stylesheet"><link rel="stylesheet" href="landing.css"><link rel="stylesheet" href="landing_motion.css?v=' . (int) @filemtime(__DIR__ . "/landing_motion.css") . '"><script>document.documentElement.classList.add("wk-js")</script></head>',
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