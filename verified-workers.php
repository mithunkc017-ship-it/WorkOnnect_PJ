<?php
require "config.php";
$workers = $pdo
    ->query(
        "SELECT u.id,u.name,u.skill,u.area,u.available,
            (SELECT ROUND(AVG(stars),1) FROM reviews WHERE worker_id=u.id) rating,
            (SELECT COUNT(*) FROM reviews WHERE worker_id=u.id) rc
         FROM users u
         WHERE u.role='worker' AND u.verified=1
         ORDER BY rating DESC, rc DESC LIMIT 12",
    )
    ->fetchAll();
ob_start();
head("Verified Workers");
// This page has its own header, so the site's top navigation is removed here only.
echo preg_replace('#<nav\b[^>]*>.*?</nav>#s', '', ob_get_clean(), 1);
?>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Outfit:wght@600;700;800&display=swap" rel="stylesheet">
<style>
.vw{max-width:1100px;margin:0 auto;padding:18px 16px 56px;font:16px/1.6 "DM Sans",system-ui,sans-serif;color:#0b1b3a;text-align:left}
.vw *{box-sizing:border-box}
.vw-top{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:16px}
.vw .vw-logo{font:800 24px "Outfit",sans-serif;color:#0b1b3a;text-decoration:none}.vw-logo span{color:#1a5ee6}
.vw .vw-back{padding:9px 18px;border-radius:30px;background:#fff;border:1px solid #dbe6ff;color:#1a5ee6;font-weight:700;text-decoration:none;transition:transform .2s}
.vw .vw-back:hover{transform:translateX(-3px)}
.vw-hero{position:relative;overflow:hidden;border-radius:28px;padding:44px clamp(20px,5vw,48px);background:linear-gradient(125deg,#0b1b3a,#1a5ee6 75%,#4f8cff);color:#fff;animation:vwUp .7s both}
.vw-hero::before,.vw-hero::after{content:"";position:absolute;border-radius:50%;background:rgba(255,255,255,.12);animation:vwFloat 9s ease-in-out infinite alternate}
.vw-hero::before{width:220px;height:220px;right:-50px;top:-70px}.vw-hero::after{width:120px;height:120px;right:170px;bottom:-60px;animation-delay:-4s}
.vw .vw-hero h1{position:relative;margin:0 0 10px;color:#fff;font:800 clamp(30px,5vw,48px)/1.1 "Outfit",sans-serif}
.vw-hero p{position:relative;margin:0;max-width:58ch;color:#dbe7ff}
.vw-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:18px;margin-top:24px}
.vw-card{display:flex;flex-direction:column;align-items:center;gap:8px;text-align:center;background:#fff;border:1px solid #e3eaf6;border-radius:24px;padding:26px 20px 20px;box-shadow:0 8px 24px rgba(11,27,58,.06);animation:vwUp .6s cubic-bezier(.2,1.2,.3,1) backwards;transition:translate .3s,box-shadow .3s,border-color .3s}
.vw-card:hover{translate:0 -7px;border-color:#9dbdff;box-shadow:0 20px 40px rgba(26,94,230,.18)}
.vw-av{width:76px;height:76px;border-radius:50%;display:grid;place-items:center;background:linear-gradient(135deg,#4f8cff,#1a5ee6);color:#fff;font:800 30px "Outfit",sans-serif;box-shadow:0 0 0 6px #eaf1ff;transition:rotate .4s,scale .4s}
.vw-card:hover .vw-av{rotate:-8deg;scale:1.08}
.vw .vw-card h2{margin:8px 0 0;color:#0b1b3a;font:700 20px "Outfit",sans-serif}
.vw-skill{padding:4px 14px;border-radius:30px;background:#eaf1ff;color:#1a5ee6;font-weight:700;font-size:14px}
.vw-card p{margin:0;color:#5b6b8c;font-size:14px}
.vw-card .material-icons{vertical-align:-3px;margin-right:4px;font-size:17px}
.vw-card .vw-rate .material-icons{color:#f59e0b}
.vw-state{display:inline-flex;align-items:center;gap:8px;font-weight:700;font-size:13px;color:#64748b}
.vw-state i{width:9px;height:9px;border-radius:50%;background:#94a3b8}
.vw-state.on{color:#0f8a4a}.vw-state.on i{background:#22c55e;animation:vwPulse 1.8s infinite}
.vw .vw-btn{display:block;width:100%;margin-top:auto;padding:12px;border-radius:30px;background:#1a5ee6;color:#fff;font-weight:700;text-decoration:none;transition:background .25s,letter-spacing .25s}
.vw .vw-btn:hover{background:#0f49bd;letter-spacing:.4px}
.vw a:focus-visible{outline:3px solid #fbbf24;outline-offset:3px}
.vw-empty{margin-top:24px}
@keyframes vwUp{from{opacity:0;transform:translateY(28px)}}
@keyframes vwFloat{to{transform:translate(-30px,24px) scale(1.15)}}
@keyframes vwPulse{0%{box-shadow:0 0 0 0 rgba(34,197,94,.6)}100%{box-shadow:0 0 0 9px rgba(34,197,94,0)}}
@media(prefers-reduced-motion:reduce){.vw *,.vw *::before,.vw *::after{animation:none!important;transition:none!important}}
</style>
<div class="vw">
    <div class="vw-top">
        <a class="vw-logo" href="index.php">Work<span>onnect</span></a>
        <a class="vw-back" href="index.php">← Back to home</a>
    </div>
    <div class="vw-hero">
        <h1 id="workers-title">Meet verified local workers</h1>
        <p>Browse workers whose submitted ID has been approved. Check each profile for skills and more details before you book.</p>
    </div>

    <?php if ($workers) { ?>
        <div class="vw-grid">
            <?php foreach ($workers as $i => $worker) {
                $initial = preg_match("/./u", (string) $worker["name"], $m) ? $m[0] : "?"; ?>
                <article class="vw-card" style="animation-delay:<?= $i * 0.08 ?>s">
                    <span class="vw-av" aria-hidden="true"><?= e($initial) ?></span>
                    <h2><?= e($worker["name"]) ?> <?= badge(1) ?></h2>
                    <span class="vw-skill"><?= e($worker["skill"]) ?></span>
                    <?php if ($worker["area"]) { ?>
                        <p><span class="material-icons" aria-hidden="true">place</span><?= e($worker["area"]) ?></p>
                    <?php } ?>
                    <p class="vw-rate">
                        <?php if ($worker["rating"]) { ?>
                            <span class="material-icons" aria-hidden="true">star</span><?= e($worker["rating"]) ?> · <?= (int) $worker["rc"] ?> reviews
                        <?php } else { ?>
                            New to Workonnect
                        <?php } ?>
                    </p>
                    <span class="vw-state<?= $worker["available"] ? " on" : "" ?>"><i></i><?= $worker["available"] ? "Available for requests" : "Currently busy" ?></span>
                    <a class="vw-btn" href="worker.php?id=<?= (int) $worker["id"] ?>">View Profile</a>
                </article>
            <?php } ?>
        </div>
    <?php } else { ?>
        <div class="vw-card vw-empty">
            <h2>More verified profiles are on the way</h2>
            <p>There are no verified worker profiles to show right now. You can still browse all worker profiles.</p>
            <a class="vw-btn" href="workers.php">Browse Workers</a>
        </div>
    <?php } ?>
</div>
<?php // foot() is not called, so this page has no chat button or footer
echo "</body></html>";