<?php // Settings page (all roles): profile (name, UPI, photo), e-mail change with e-mail OTP, password change, display / notification / security.
// Display preferences are stored only in this browser. Profile, e-mail and password use the same users table as the rest of the site.
require "config.php";
need();
$u = me();
$role = $u["role"];
$err = "";
$msg = $_SESSION["st_msg"] ?? "";
unset($_SESSION["st_msg"]);
$openTab = "";

// ---------- small helpers ----------
function sx_col($u, $cands)
{
    foreach ($cands as $c) {
        if (array_key_exists($c, $u)) {
            return $c;
        }
    }
    return "";
}
// If your database uses other column names, add them to these two lists.
$pwCol = sx_col($u, ["password", "pass", "password_hash", "passwd", "pwd"]);
$phCol = sx_col($u, ["photo", "avatar", "profile_photo", "profile_pic", "profile_image", "image", "picture", "pic", "img"]);

function sx_photo($v)
{
    // turns the stored photo value into a safe URL (file name, folder path, web link or inline image)
    $v = trim((string) $v);
    if ($v === "") {
        return "";
    }
    if (preg_match('~^data:image/(png|jpe?g|gif|webp);base64,~i', $v)) {
        return $v;
    }
    if (preg_match("~^https?://~i", $v)) {
        return $v;
    }
    if (preg_match("~^(javascript|data|vbscript):~i", $v) || strpos($v, "..") !== false) {
        return "";
    }
    $v = ltrim($v, "/");
    foreach (["", "uploads/", "uploads/photos/", "uploads/profile/", "photos/", "images/"] as $d) {
        if (is_file(__DIR__ . "/" . $d . $v)) {
            return $d . $v;
        }
    }
    return "uploads/" . $v;
}
function sx_mask($m)
{
    $p = explode("@", (string) $m, 2);
    if (count($p) < 2) {
        return (string) $m;
    }
    return substr($p[0], 0, 2) . str_repeat("•", max(2, strlen($p[0]) - 2)) . "@" . $p[1];
}
function sx_dev($ua)
{
    $ua = (string) $ua;
    $os = preg_match("/Android/i", $ua) ? "Android" : (preg_match("/iPhone|iPad/i", $ua) ? "iOS" : (preg_match("/Windows/i", $ua) ? "Windows" : (preg_match("/Mac OS/i", $ua) ? "macOS" : (preg_match("/Linux/i", $ua) ? "Linux" : "Unknown device"))));
    $br = preg_match("/Edg/i", $ua) ? "Edge" : (preg_match("/OPR|Opera/i", $ua) ? "Opera" : (preg_match("/Chrome/i", $ua) ? "Chrome" : (preg_match("/Firefox/i", $ua) ? "Firefox" : (preg_match("/Safari/i", $ua) ? "Safari" : ""))));
    return $br ? $br . " · " . $os : $os;
}
function sx_time($r)
{
    foreach (["created", "at", "time", "ts", "login_at", "created_at"] as $k) {
        if (!empty($r[$k])) {
            $t = strtotime((string) $r[$k]);
            if ($t) {
                return $t;
            }
        }
    }
    return 0;
}
function sx_clear_email_flow()
{
    foreach (["em_new", "em_h", "em_exp", "em_tries"] as $k) {
        unset($_SESSION[$k]);
    }
}

// ---------- POST actions ----------
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // (the CSRF token is checked for every POST in config.php)
    $act = (string) ($_POST["act"] ?? "profile");

    if ($act === "profile") {
        $name = trim(preg_replace("/\s+/", " ", (string) ($_POST["name"] ?? "")));
        $upi = trim((string) ($_POST["upi_id"] ?? ""));
        if (mb_strlen($name) < 2 || mb_strlen($name) > 60) {
            $err = "Name must be 2 to 60 characters.";
        } elseif ($role == "worker" && $upi !== "" && !validUpi($upi)) {
            $err = "That UPI ID does not look right. Example: yourname@upi";
        } else {
            $pdo->prepare("UPDATE users SET name=? WHERE id=?")->execute([$name, $u["id"]]);
            if ($role == "worker") {
                $pdo->prepare("UPDATE users SET upi_id=? WHERE id=?")->execute([$upi, $u["id"]]);
            }
            logit("Updated profile (settings)", $u["id"]);
            $_SESSION["st_msg"] = "Profile saved.";
            header("Location: account_settings.php");
            exit();
        }
    } elseif ($act === "email_send") {
        // step 1: send a 6-digit code to the NEW e-mail address
        $openTab = "security";
        $new = strtolower(trim((string) ($_POST["new_email"] ?? "")));
        $recent = array_filter($_SESSION["em_log"] ?? [], function ($t) { return $t > time() - 3600; });
        $wait = 60 - (time() - (int) ($_SESSION["em_t"] ?? 0));
        if (!filter_var($new, FILTER_VALIDATE_EMAIL) || strlen($new) > 100) {
            $err = "Enter a valid e-mail address.";
        } elseif ($new === strtolower((string) $u["email"])) {
            $err = "That is already your e-mail address.";
        } elseif ($wait > 0) {
            $err = "Please wait " . $wait . " seconds before asking for another code.";
        } elseif (count($recent) >= 5) {
            $err = "Too many codes requested. Please try again in an hour.";
        } else {
            $s = $pdo->prepare("SELECT id FROM users WHERE email=?");
            $s->execute([$new]);
            if ($s->fetch()) {
                $err = "That e-mail is already registered to another account.";
            } else {
                $code = sprintf("%06d", random_int(0, 999999));
                $sent = send_mail(
                    $new,
                    "Confirm your new Workonnect e-mail",
                    "Your code to confirm this new e-mail address is " . $code . ". It is valid for 10 minutes. If you did not ask for this, you can ignore this message.",
                    false, // never write the code to mail_log.txt
                );
                if ($sent) {
                    $_SESSION["em_new"] = $new;
                    $_SESSION["em_h"] = hash("sha256", $code);
                    $_SESSION["em_exp"] = time() + 600;
                    $_SESSION["em_tries"] = 0;
                    $_SESSION["em_t"] = time();
                    $recent[] = time();
                    $_SESSION["em_log"] = array_values($recent);
                    $_SESSION["st_msg"] = "We sent a 6-digit code to " . sx_mask($new) . ".";
                    header("Location: account_settings.php#security");
                    exit();
                }
                $err = "The e-mail could not be sent. Please check the e-mail settings and try again.";
            }
        }
    } elseif ($act === "email_verify") {
        // step 2: check the code, then switch the e-mail
        $openTab = "security";
        $code = preg_replace("/\D/", "", (string) ($_POST["code"] ?? ""));
        $new = (string) ($_SESSION["em_new"] ?? "");
        if ($new === "" || time() > (int) ($_SESSION["em_exp"] ?? 0)) {
            sx_clear_email_flow();
            $err = "The code has expired. Please request a new one.";
        } elseif ((int) ($_SESSION["em_tries"] ?? 0) >= 5) {
            sx_clear_email_flow();
            $err = "Too many wrong attempts. Please request a new code.";
        } elseif (!hash_equals((string) $_SESSION["em_h"], hash("sha256", $code))) {
            $_SESSION["em_tries"] = (int) ($_SESSION["em_tries"] ?? 0) + 1;
            $err = "That code is not correct. " . (5 - (int) $_SESSION["em_tries"]) . " attempt(s) left.";
        } else {
            $s = $pdo->prepare("SELECT id FROM users WHERE email=? AND id<>?");
            $s->execute([$new, $u["id"]]);
            if ($s->fetch()) {
                sx_clear_email_flow();
                $err = "That e-mail was just registered by another account. Please use a different one.";
            } else {
                $old = (string) $u["email"];
                $pdo->prepare("UPDATE users SET email=? WHERE id=?")->execute([$new, $u["id"]]);
                send_mail($old, "Your Workonnect e-mail was changed", "The e-mail address of your Workonnect account was changed to " . sx_mask($new) . ". If this was not you, contact the admin immediately.", false);
                logit("Changed e-mail address (OTP verified)", $u["id"]);
                sx_clear_email_flow();
                $_SESSION["st_msg"] = "Your e-mail address was changed. Use " . $new . " to log in from now on.";
                header("Location: account_settings.php#security");
                exit();
            }
        }
    } elseif ($act === "email_cancel") {
        sx_clear_email_flow();
        header("Location: account_settings.php#security");
        exit();
    } elseif ($act === "pw_change") {
        $openTab = "security";
        $hash = $pwCol !== "" ? (string) ($u[$pwCol] ?? "") : "";
        $info = $hash !== "" ? password_get_info($hash) : [];
        $cur = (string) ($_POST["cur"] ?? "");
        $n1 = (string) ($_POST["new"] ?? "");
        $n2 = (string) ($_POST["new2"] ?? "");
        if ($pwCol === "" || empty($info["algo"])) {
            $err = "Password change is not available for this account.";
        } elseif ((int) ($_SESSION["pw_fail"] ?? 0) >= 5 && time() < (int) ($_SESSION["pw_lock"] ?? 0)) {
            $err = "Too many wrong attempts. Please try again in a few minutes.";
        } elseif (!password_verify($cur, $hash)) {
            $_SESSION["pw_fail"] = (int) ($_SESSION["pw_fail"] ?? 0) + 1;
            if ($_SESSION["pw_fail"] >= 5) {
                $_SESSION["pw_lock"] = time() + 600;
            }
            $err = "Your current password is not correct.";
        } elseif (strlen($n1) < 8) {
            $err = "The new password must be at least 8 characters.";
        } elseif (!preg_match("/[A-Za-z]/", $n1) || !preg_match("/\d/", $n1)) {
            $err = "Use at least one letter and one number in the new password.";
        } elseif ($n1 !== $n2) {
            $err = "The two new passwords do not match.";
        } elseif (password_verify($n1, $hash)) {
            $err = "The new password must be different from the current one.";
        } else {
            $pdo->prepare("UPDATE users SET $pwCol=? WHERE id=?")->execute([password_hash($n1, PASSWORD_DEFAULT), $u["id"]]);
            unset($_SESSION["pw_fail"], $_SESSION["pw_lock"]);
            session_regenerate_id(true);
            logit("Changed password (settings)", $u["id"]);
            notify($u["id"], '<span class="material-icons mi-xs">lock</span> Your password was changed. If this was not you, contact the admin.', "account_settings.php#security");
            send_mail((string) $u["email"], "Your Workonnect password was changed", "The password of your Workonnect account was just changed. If this was not you, contact the admin immediately.", false);
            $_SESSION["st_msg"] = "Password updated.";
            header("Location: account_settings.php#security");
            exit();
        }
    }
}

// ---------- read-only data for the cards ----------
$hist = [];
try {
    $q = $pdo->prepare("SELECT * FROM login_history WHERE user_id=? ORDER BY id DESC LIMIT 6");
    $q->execute([$u["id"]]);
    $hist = $q->fetchAll();
} catch (Exception $x) {
    $hist = [];
}
$lastLogin = 0;
foreach ($hist as $h) {
    if (!empty($h["ok"]) && sx_time($h)) {
        $lastLogin = sx_time($h);
        break;
    }
}
$since = 0;
foreach (["created", "created_at", "joined"] as $k) {
    if (!empty($u[$k]) && strtotime((string) $u[$k])) {
        $since = strtotime((string) $u[$k]);
        break;
    }
}
$absLeft = max(0, 43200 - (time() - (int) ($_SESSION["started"] ?? time())));
$photo = $phCol !== "" ? sx_photo($u[$phCol] ?? "") : "";

// pending e-mail change?
$pending = "";
if (!empty($_SESSION["em_new"]) && time() <= (int) ($_SESSION["em_exp"] ?? 0)) {
    $pending = (string) $_SESSION["em_new"];
} elseif (!empty($_SESSION["em_new"])) {
    sx_clear_email_flow();
}
$cool = max(0, 60 - (time() - (int) ($_SESSION["em_t"] ?? 0)));
$pwOk = $pwCol !== "" && !empty(password_get_info((string) ($u[$pwCol] ?? ""))["algo"]);

// profile completeness (per role)
$items = [["Name added", mb_strlen(trim((string) $u["name"])) >= 2, "#profile"]];
if ($role == "worker") {
    $items[] = ["Photo uploaded", $photo !== "", "profile.php"];
    $items[] = ["UPI ID added", validUpi($u["upi_id"] ?? ""), "#profile"];
    $items[] = ["ID verified", !empty($u["verified"]), "verify.php"];
    $items[] = ["Skill selected", !empty($u["skill"]), "profile.php"];
    $items[] = ["Working hours set", !empty($u["work_from"]) && !empty($u["work_to"]), "profile.php"];
} elseif ($role == "customer") {
    $items[] = ["Posted a job", (int) d_n($pdo, "SELECT COUNT(*) FROM jobs WHERE customer_id=?", [$u["id"]]) > 0, "post_job.php"];
    $items[] = ["Wallet has balance", (float) ($u["wallet"] ?? 0) > 0, "wallet.php"];
} else {
    $items[] = ["Platform UPI ID set", validUpi($u["upi_id"] ?? ""), "dashboard.php"];
}
$okN = 0;
foreach ($items as $it) {
    if ($it[1]) {
        $okN++;
    }
}
$pc = (int) round(($okN / count($items)) * 100);
$circ = round(2 * M_PI * 34, 2);

head("Settings");
echo d_top("account_settings.php");
$shownName = ($err && ($_POST["act"] ?? "profile") === "profile") ? (string) ($_POST["name"] ?? $u["name"]) : (string) $u["name"];
$shownUpi = ($err && ($_POST["act"] ?? "profile") === "profile") ? (string) ($_POST["upi_id"] ?? "") : (string) ($u["upi_id"] ?? "");
$tabs = [["profile", "person", "Profile"], ["display", "palette", "Display"], ["alerts", "notifications", "Alerts"], ["security", "shield", "Security"], ["account", "manage_accounts", "Account"]];
// avatar: the uploaded photo as it is, with the initials as a fallback
function sx_avatar($name, $photo, $size)
{
    $fb = d_av($name, $size);
    if ($photo === "") {
        return $fb;
    }
    return '<img class="sx-photo sx-zoom" src="' . e($photo) . '" alt="' . e($name) . '" title="Click to view the full photo" onerror="this.style.display=\'none\';this.nextElementSibling.hidden=false"><span hidden>' . $fb . "</span>";
}
?>
<style>
/* =====================  FUTURISTIC SETTINGS  (scoped to .st-page)  ===================== */
.st-page{
  --ink:#0f172a; --mut:#64748b; --card:rgba(255,255,255,.72); --solid:#ffffff; --bd:rgba(148,163,184,.38); --soft:rgba(148,163,184,.16);
  --ac:#2563eb; --ac2:#7c3aed; --acr:37,99,235; --ac2r:124,58,237;
  position:relative; isolation:isolate; max-width:1040px; margin:0 auto; padding:6px 0 40px; color:var(--ink);
}
body.dark .st-page{ --ink:#e6edf7; --mut:#9aa8c0; --card:rgba(18,24,46,.66); --solid:#141a30; --bd:rgba(120,140,210,.26); --soft:rgba(120,140,210,.14); }
.st-page::before,.st-page::after{content:"";position:absolute;z-index:-1;border-radius:50%;filter:blur(70px);opacity:.45;pointer-events:none}
.st-page::before{width:420px;height:420px;left:-120px;top:-60px;background:rgba(var(--acr),.55);animation:sxDrift 14s ease-in-out infinite alternate}
.st-page::after{width:380px;height:380px;right:-100px;top:140px;background:rgba(var(--ac2r),.5);animation:sxDrift 18s ease-in-out infinite alternate-reverse}
@keyframes sxDrift{from{transform:translate(0,0) scale(1)}to{transform:translate(50px,40px) scale(1.2)}}
body.dark .st-page::before,body.dark .st-page::after{opacity:.38}
.st-page *{box-sizing:border-box}
.st-page button{width:auto;margin:0;font:inherit;box-shadow:none}
.st-page [hidden]{display:none!important}
.sx-glass{background:var(--card);-webkit-backdrop-filter:blur(16px) saturate(140%);backdrop-filter:blur(16px) saturate(140%);border:1px solid var(--bd);border-radius:22px;box-shadow:0 18px 40px -22px rgba(15,23,42,.45)}

/* HERO */
.sx-hero{position:relative;overflow:hidden;display:flex;align-items:center;gap:22px;flex-wrap:wrap;padding:24px 26px;margin-bottom:18px;border:1px solid transparent;border-radius:26px;
  background:linear-gradient(var(--card),var(--card)) padding-box,linear-gradient(120deg,var(--ac),var(--ac2),rgba(var(--acr),.1) 70%) border-box;
  -webkit-backdrop-filter:blur(16px);backdrop-filter:blur(16px);animation:sxUp .6s cubic-bezier(.22,1,.36,1) both}
.sx-hero::before{content:"";position:absolute;left:-30%;top:0;width:30%;height:100%;background:linear-gradient(100deg,transparent,rgba(var(--acr),.18),transparent);transform:skewX(-18deg);animation:sxScan 6s ease-in-out infinite;pointer-events:none}
@keyframes sxScan{0%{left:-35%}60%,100%{left:120%}}
.sx-avwrap{position:relative;width:92px;height:92px;flex:none;display:grid;place-items:center}
.sx-avwrap::before{content:"";position:absolute;inset:0;border-radius:50%;background:conic-gradient(from 0deg,var(--ac),var(--ac2),#06b6d4,var(--ac));animation:sxSpin 6s linear infinite;filter:drop-shadow(0 0 10px rgba(var(--acr),.6))}
.sx-avwrap::after{content:"";position:absolute;inset:4px;border-radius:50%;background:var(--solid)}
.sx-avwrap .pd-av{position:relative;z-index:1;width:78px!important;height:78px!important;font-size:1.6rem}
.sx-avwrap .sx-photo{position:relative;z-index:1;width:78px;height:78px;border-radius:50%;object-fit:cover;cursor:zoom-in;display:block}
@keyframes sxSpin{to{transform:rotate(360deg)}}
.sx-who{flex:1;min-width:200px}
.sx-who h1{margin:0 0 2px;font-size:1.7rem;line-height:1.15;background:linear-gradient(90deg,var(--ink),var(--ac));-webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent;color:transparent}
.sx-who .mail{color:var(--mut);font-size:.92rem;word-break:break-all}
.sx-chips{display:flex;flex-wrap:wrap;gap:8px;margin-top:10px}
.sx-chip{display:inline-flex;align-items:center;gap:5px;padding:5px 12px;border-radius:999px;font-size:.78rem;font-weight:700;background:rgba(var(--acr),.12);color:var(--ac);border:1px solid rgba(var(--acr),.28)}
.sx-chip .material-icons{font-size:15px;color:inherit}
.sx-ring{position:relative;width:96px;height:96px;flex:none;text-align:center}
.sx-ring svg{width:96px;height:96px;transform:rotate(-90deg)}
.sx-ring .bg{fill:none;stroke:var(--soft);stroke-width:8}
.sx-ring .fg{fill:none;stroke:url(#sxg);stroke-width:8;stroke-linecap:round;stroke-dasharray:<?= $circ ?>;stroke-dashoffset:<?= round($circ * (1 - $pc / 100), 2) ?>;animation:sxRing 1.6s cubic-bezier(.22,1,.36,1) .3s backwards;filter:drop-shadow(0 0 5px rgba(var(--acr),.7))}
@keyframes sxRing{from{stroke-dashoffset:<?= $circ ?>}}
.sx-ring b{position:absolute;inset:0;display:grid;place-items:center;font-size:1.25rem;font-weight:800}
.sx-stats{width:100%;display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin-top:4px}
.sx-stat{padding:10px 12px;border-radius:14px;background:var(--soft);border:1px solid var(--bd)}
.sx-stat small{display:block;color:var(--mut);font-size:.7rem;font-weight:600;text-transform:uppercase;letter-spacing:.06em}
.sx-stat b{font-size:.95rem}

/* LAYOUT */
.sx-grid{display:grid;grid-template-columns:220px 1fr;gap:18px;align-items:start}
.sx-nav{position:sticky;top:14px;display:flex;flex-direction:column;gap:6px;padding:10px;animation:sxUp .6s .1s cubic-bezier(.22,1,.36,1) both}
.st-page .sx-tab{position:relative;display:flex;align-items:center;gap:11px;width:100%;padding:12px 14px;border:0;border-radius:14px;background:transparent;color:var(--mut);font-weight:700;text-align:left;cursor:pointer;transition:background .2s,color .2s,transform .2s}
.st-page .sx-tab .material-icons{font-size:21px;color:inherit}
.st-page .sx-tab:hover{background:var(--soft);color:var(--ink);transform:translateX(3px)}
.st-page .sx-tab.active{color:#fff;background:linear-gradient(120deg,var(--ac),var(--ac2));box-shadow:0 8px 22px -8px rgba(var(--acr),.8)}
.st-page .sx-tab.active::after{content:"";position:absolute;right:12px;width:7px;height:7px;border-radius:50%;background:#fff;box-shadow:0 0 10px #fff;animation:sxBlink 1.8s infinite}
@keyframes sxBlink{50%{opacity:.35}}

/* PANELS */
.sx-panel{padding:24px;animation:sxPanel .45s cubic-bezier(.22,1,.36,1) both}
@keyframes sxPanel{from{opacity:0;transform:translateX(24px)}to{opacity:1;transform:none}}
@keyframes sxUp{from{opacity:0;transform:translateY(18px)}to{opacity:1;transform:none}}
.sx-h{display:flex;align-items:center;gap:10px;margin:0 0 4px;font-size:1.2rem;font-weight:800}
.sx-h .material-icons{width:36px;height:36px;display:grid;place-items:center;border-radius:12px;font-size:20px;color:#fff;background:linear-gradient(135deg,var(--ac),var(--ac2));box-shadow:0 8px 18px -8px rgba(var(--acr),.9)}
.sx-sub{margin:0 0 18px;color:var(--mut);font-size:.9rem}
.sx-sec{margin:22px 0 10px;font-size:.72rem;font-weight:800;letter-spacing:.12em;text-transform:uppercase;color:var(--mut)}
.sx-alert{display:flex;align-items:center;gap:8px;padding:12px 16px;margin-bottom:14px;border-radius:14px;font-weight:600;animation:sxUp .4s both}
.sx-alert.bad{background:rgba(220,38,38,.12);color:#dc2626;border:1px solid rgba(220,38,38,.35)}
.sx-alert.ok{background:rgba(22,163,74,.12);color:#16a34a;border:1px solid rgba(22,163,74,.35)}

/* photo card */
.sx-photocard{display:flex;align-items:center;gap:18px;flex-wrap:wrap;padding:16px;margin-bottom:6px;border-radius:20px;background:var(--soft);border:1px dashed rgba(var(--acr),.5)}
.sx-photocard .big{max-width:100%;max-height:240px;width:auto;height:auto;border-radius:16px;display:block;cursor:zoom-in;box-shadow:0 14px 30px -14px rgba(0,0,0,.5)}
.sx-photocard .noimg{width:110px;height:110px;border-radius:20px;display:grid;place-items:center;background:var(--solid);color:var(--mut)}
.sx-photocard .noimg .material-icons{font-size:44px}
.sx-photocard .info{flex:1;min-width:180px}
.sx-photocard .info b{display:block;margin-bottom:4px}
.sx-photocard .info small{color:var(--mut);display:block;margin-bottom:10px}
.sx-lb{position:fixed;inset:0;z-index:3000;display:grid;place-items:center;padding:24px;background:rgba(5,8,20,.82);-webkit-backdrop-filter:blur(8px);backdrop-filter:blur(8px);cursor:zoom-out;animation:sxFade .25s both}
.sx-lb img{max-width:96vw;max-height:90vh;border-radius:18px;box-shadow:0 30px 80px -20px #000}
@keyframes sxFade{from{opacity:0}}

/* forms */
.st-page .sx-form{display:flex;flex-direction:column;gap:8px;margin:0;padding:0;background:none;border:0;box-shadow:none}
.st-page .sx-form label{margin:10px 0 0;font-weight:700;font-size:.9rem}
.st-page .sx-form label small{font-weight:400;color:var(--mut)}
.st-page .sx-form input{width:100%;margin:0;padding:13px 15px;border:1px solid var(--bd);border-radius:14px;background:var(--soft);color:var(--ink);transition:border-color .2s,box-shadow .2s,background .2s}
.st-page .sx-form input:focus{outline:0;border-color:var(--ac);background:var(--solid);box-shadow:0 0 0 4px rgba(var(--acr),.18),0 0 20px -4px rgba(var(--acr),.5)}
.st-page .sx-form input:disabled{opacity:.7}
.st-page .sx-form input.otp{text-align:center;font-size:1.6rem;font-weight:800;letter-spacing:.5em;padding-left:.5em}
.sx-help{min-height:1.2em;font-size:.8rem;color:var(--mut)}
.sx-help.bad{color:#dc2626}.sx-help.good{color:#16a34a}
.sx-actions{display:flex;flex-wrap:wrap;align-items:center;gap:10px;margin-top:14px}
.st-page .sx-btn,.st-page .sx-save{display:inline-flex;align-items:center;justify-content:center;gap:7px;min-height:44px;padding:0 18px;border-radius:14px;border:1px solid var(--bd);background:var(--soft);color:var(--ink);font-weight:700;font-size:.9rem;text-decoration:none;cursor:pointer;transition:transform .2s,box-shadow .2s,background .2s}
.st-page .sx-btn .material-icons,.st-page .sx-save .material-icons{font-size:19px;color:inherit}
.st-page .sx-btn:hover:not(:disabled){transform:translateY(-2px);background:var(--solid);box-shadow:0 10px 20px -12px rgba(var(--acr),.8)}
.st-page .sx-save{border:0;color:#fff;background:linear-gradient(120deg,var(--ac),var(--ac2));box-shadow:0 10px 24px -10px rgba(var(--acr),.9)}
.st-page .sx-save:hover:not(:disabled){transform:translateY(-2px);box-shadow:0 14px 28px -10px rgba(var(--acr),1)}
.st-page .sx-btn.red{background:linear-gradient(120deg,#ef4444,#dc2626);border:0;color:#fff!important}
.st-page button:disabled{opacity:.5;cursor:not-allowed}
.st-page button:focus-visible,.st-page a:focus-visible,.st-page input:focus-visible{outline:3px solid rgba(var(--acr),.5);outline-offset:2px}
#st-dirty{color:#d97706;font-weight:700;font-size:.85rem}
.sx-pwrow{position:relative}
.st-page .sx-eye{position:absolute;right:8px;top:50%;transform:translateY(-50%);width:36px;height:36px;display:grid;place-items:center;border:0;border-radius:10px;background:transparent;color:var(--mut);cursor:pointer}
.st-page .sx-eye:hover{color:var(--ac)}
.st-page .sx-pwrow input{padding-right:48px}
.sx-meter{display:grid;grid-template-columns:repeat(4,1fr);gap:6px;margin-top:2px}
.sx-meter i{height:6px;border-radius:9px;background:var(--soft);transition:background .25s}
.sx-meter i.s1{background:#ef4444}.sx-meter i.s2{background:#f59e0b}.sx-meter i.s3{background:#22c55e}.sx-meter i.s4{background:#06b6d4}

/* sub-cards */
.sx-card{padding:18px;margin-bottom:16px;border-radius:20px;background:var(--soft);border:1px solid var(--bd)}
.sx-card h3{display:flex;align-items:center;gap:8px;margin:0 0 4px;font-size:1.02rem}
.sx-card h3 .material-icons{color:var(--ac);font-size:21px}
.sx-card .sx-sub{margin-bottom:8px}
.sx-steps{display:flex;gap:8px;margin:10px 0 4px}
.sx-steps span{flex:1;height:5px;border-radius:9px;background:var(--bd)}
.sx-steps span.on{background:linear-gradient(90deg,var(--ac),var(--ac2));box-shadow:0 0 10px rgba(var(--acr),.6)}

/* completeness */
.sx-check{display:flex;flex-wrap:wrap;gap:8px}
.sx-check a{display:inline-flex;align-items:center;gap:6px;padding:7px 12px;border-radius:999px;font-size:.8rem;font-weight:700;text-decoration:none;border:1px solid var(--bd);transition:transform .2s}
.sx-check a:hover{transform:translateY(-2px)}
.sx-check a.done{background:rgba(22,163,74,.12);color:#16a34a;border-color:rgba(22,163,74,.35)}
.sx-check a.todo{background:rgba(245,158,11,.12);color:#d97706;border-color:rgba(245,158,11,.4)}
.sx-check .material-icons{font-size:16px;color:inherit}

/* rows + switch */
.sx-row{display:flex;align-items:center;justify-content:space-between;gap:16px;padding:14px 16px;margin-bottom:10px;border-radius:16px;background:var(--soft);border:1px solid transparent;transition:border-color .2s,transform .2s}
.sx-row:hover{border-color:rgba(var(--acr),.4);transform:translateX(3px)}
.sx-row .l{display:flex;align-items:center;gap:13px;font-weight:700}
.sx-row .l .ic{width:40px;height:40px;flex:none;display:grid;place-items:center;border-radius:13px;background:rgba(var(--acr),.14);color:var(--ac)}
.sx-row .l .ic .material-icons{font-size:21px;color:inherit}
.sx-row small{display:block;font-weight:400;color:var(--mut);font-size:.8rem}
.st-page .sx-sw{flex:none;position:relative;width:54px;height:30px;padding:0;border:0;border-radius:999px;background:#94a3b8;cursor:pointer;transition:background .25s,box-shadow .25s}
.st-page .sx-sw::after{content:"";position:absolute;top:3px;left:3px;width:24px;height:24px;border-radius:50%;background:#fff;transition:transform .28s cubic-bezier(.34,1.56,.64,1);box-shadow:0 2px 6px rgba(0,0,0,.3)}
.st-page .sx-sw.on{background:linear-gradient(120deg,var(--ac),var(--ac2));box-shadow:0 0 18px -2px rgba(var(--acr),.9)}
.st-page .sx-sw.on::after{transform:translateX(24px)}
.sx-swatches{display:flex;flex-wrap:wrap;gap:12px}
.st-page .sx-dot{position:relative;width:42px;height:42px;padding:0;border:3px solid transparent;border-radius:50%;cursor:pointer;transition:transform .2s,box-shadow .2s}
.st-page .sx-dot:hover{transform:scale(1.14)}
.st-page .sx-dot.on{border-color:var(--solid);box-shadow:0 0 0 3px var(--ink),0 0 18px -2px currentColor;transform:scale(1.1)}
.sx-prev{margin-top:14px;padding:16px;border-radius:18px;background:var(--soft);border:1px dashed rgba(var(--acr),.5)}
.sx-prev .mock{display:flex;align-items:center;gap:12px;padding:12px;border-radius:14px;background:var(--solid);border:1px solid var(--bd)}
.sx-prev .mock i{width:38px;height:38px;border-radius:12px;background:linear-gradient(135deg,var(--ac),var(--ac2));flex:none}
.sx-prev .mock span{flex:1}.sx-prev .mock b{display:block}
.sx-prev .mock em{font-style:normal;font-size:.78rem;color:var(--mut)}
.sx-prev .mock u{text-decoration:none;padding:6px 14px;border-radius:999px;color:#fff;font-size:.78rem;font-weight:700;background:linear-gradient(120deg,var(--ac),var(--ac2))}

/* security */
.sx-timer{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:14px;padding:18px;border-radius:18px;background:linear-gradient(135deg,rgba(var(--acr),.14),rgba(var(--ac2r),.14));border:1px solid rgba(var(--acr),.3)}
.sx-timer .clock{font-size:2rem;font-weight:800;letter-spacing:.04em;font-variant-numeric:tabular-nums;background:linear-gradient(90deg,var(--ac),var(--ac2));-webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent;color:transparent}
.sx-timer small{color:var(--mut);display:block}
.sx-log{list-style:none;margin:0;padding:0}
.sx-log li{display:flex;align-items:center;gap:13px;padding:12px 14px;margin-bottom:8px;border-radius:14px;background:var(--soft);animation:sxUp .4s both}
.sx-log .ic{width:38px;height:38px;flex:none;display:grid;place-items:center;border-radius:12px;background:rgba(var(--acr),.14);color:var(--ac)}
.sx-log .ic .material-icons{font-size:20px;color:inherit}
.sx-log .t{flex:1;min-width:0}.sx-log .t b{display:block;font-size:.92rem}.sx-log .t small{color:var(--mut)}
.sx-pill{padding:3px 11px;border-radius:999px;font-size:.72rem;font-weight:800}
.sx-pill.ok{background:rgba(22,163,74,.14);color:#16a34a}.sx-pill.no{background:rgba(220,38,38,.14);color:#dc2626}
.sx-empty{padding:18px;text-align:center;color:var(--mut);border-radius:14px;background:var(--soft)}
.sx-tip{display:flex;gap:10px;padding:14px;border-radius:14px;background:rgba(245,158,11,.1);border:1px solid rgba(245,158,11,.35);color:var(--ink);font-size:.86rem;margin-top:14px}
.sx-tip .material-icons{color:#d97706;font-size:20px}
#st-toast{position:fixed;left:50%;bottom:26px;transform:translate(-50%,24px);padding:12px 22px;border-radius:999px;background:linear-gradient(120deg,var(--ac,#2563eb),var(--ac2,#7c3aed));color:#fff;font-weight:700;font-size:.9rem;opacity:0;pointer-events:none;transition:.3s;z-index:2000;box-shadow:0 14px 30px -10px rgba(0,0,0,.5)}
#st-toast.show{opacity:1;transform:translate(-50%,0)}

@media(max-width:820px){
  .sx-grid{grid-template-columns:1fr}
  .sx-nav{position:static;flex-direction:row;overflow-x:auto;padding:8px}
  .st-page .sx-tab{width:auto;flex:none;padding:10px 14px}
  .st-page .sx-tab.active::after{display:none}
  .sx-hero{padding:20px}
}
@media(max-width:520px){.sx-stats{grid-template-columns:1fr}.sx-panel{padding:18px}}
body.calm .st-page *,body.calm .st-page::before,body.calm .st-page::after,body.calm #st-toast{animation:none!important;transition:none!important}
@media(prefers-reduced-motion:reduce){.st-page *,.st-page::before,.st-page::after,#st-toast{animation:none!important;transition:none!important}}
</style>

<div class="st-page" id="st-root">
  <svg width="0" height="0" style="position:absolute" aria-hidden="true"><defs><linearGradient id="sxg" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#2563eb"/><stop offset="1" stop-color="#7c3aed"/></linearGradient></defs></svg>

  <!-- HERO -->
  <div class="sx-hero">
    <div class="sx-avwrap"><?= sx_avatar($u["name"], $photo, 78) ?></div>
    <div class="sx-who">
      <h1><?= e($u["name"]) ?></h1>
      <div class="mail"><?= e($u["email"] ?? "") ?></div>
      <div class="sx-chips">
        <span class="sx-chip"><span class="material-icons">badge</span><?= e(ucfirst($role)) ?></span>
        <?= $role == "worker" ? badge($u["verified"] ?? 0) : "" ?>
        <span class="sx-chip"><span class="material-icons">bolt</span>Settings</span>
      </div>
    </div>
    <div class="sx-ring" title="Profile completeness">
      <svg viewBox="0 0 80 80"><circle class="bg" cx="40" cy="40" r="34"/><circle class="fg" cx="40" cy="40" r="34"/></svg>
      <b><?= $pc ?>%</b>
    </div>
    <div class="sx-stats">
      <div class="sx-stat"><small>Account type</small><b><?= e(ucfirst($role)) ?></b></div>
      <div class="sx-stat"><small>Member since</small><b><?= $since ? e(date("M Y", $since)) : "—" ?></b></div>
      <div class="sx-stat"><small>Last login</small><b><?= $lastLogin ? e(date("d M, h:i A", $lastLogin)) : "This session" ?></b></div>
    </div>
  </div>

  <?= $err ? '<div class="sx-alert bad" role="alert"><span class="material-icons mi-xs">error</span> ' . e($err) . "</div>" : "" ?>
  <?= $msg ? '<div class="sx-alert ok" role="status"><span class="material-icons mi-xs">check_circle</span> ' . e($msg) . "</div>" : "" ?>

  <div class="sx-grid">
    <nav class="sx-nav sx-glass" aria-label="Settings sections">
      <?php foreach ($tabs as $t) { ?>
      <button type="button" class="sx-tab" data-tab="<?= $t[0] ?>"><span class="material-icons"><?= $t[1] ?></span><?= $t[2] ?></button>
      <?php } ?>
    </nav>

    <div>
      <!-- PROFILE -->
      <section class="sx-panel sx-glass" data-panel="profile">
        <h2 class="sx-h"><span class="material-icons">person</span>Edit profile</h2>
        <p class="sx-sub">Keep your details up to date so customers and admins can trust you.</p>

        <div class="sx-sec">Profile photo</div>
        <div class="sx-photocard">
          <?php if ($photo !== "") { ?>
          <img class="big sx-zoom" src="<?= e($photo) ?>" alt="Your photo" title="Click to enlarge" onerror="this.style.display='none';this.nextElementSibling.hidden=false">
          <div class="noimg" hidden><span class="material-icons">broken_image</span></div>
          <?php } else { ?>
          <div class="noimg"><span class="material-icons">add_a_photo</span></div>
          <?php } ?>
          <div class="info">
            <b><?= $photo !== "" ? "Your uploaded photo" : "No photo yet" ?></b>
            <small><?= $photo !== "" ? "Shown exactly as you uploaded it. Click it to view full size." : "A clear photo helps customers trust you." ?></small>
            <?= $role == "worker" ? '<a class="sx-btn" href="profile.php"><span class="material-icons mi">photo_camera</span> ' . ($photo !== "" ? "Change photo" : "Add photo") . "</a>" : "" ?>
          </div>
        </div>

        <div class="sx-sec">Profile completeness</div>
        <div class="sx-check">
          <?php foreach ($items as $it) { ?>
          <a href="<?= e($it[2]) ?>" class="<?= $it[1] ? "done" : "todo" ?>"><span class="material-icons"><?= $it[1] ? "check_circle" : "radio_button_unchecked" ?></span><?= e($it[0]) ?></a>
          <?php } ?>
        </div>

        <form method="post" class="sx-form" id="st-form" autocomplete="off" style="margin-top:8px">
          <input type="hidden" name="act" value="profile">
          <label for="st-name">Full name</label>
          <input id="st-name" name="name" value="<?= e($shownName) ?>" data-saved="<?= e($u["name"]) ?>" minlength="2" maxlength="60" required>
          <div class="sx-help" id="st-count"></div>

          <label for="st-mail">E-mail <small>(change it safely with a code in the Security tab)</small></label>
          <input id="st-mail" value="<?= e($u["email"] ?? "") ?>" disabled>
          <div style="display:flex;gap:10px;flex-wrap:wrap">
            <button type="button" class="sx-btn" id="st-copy"><span class="material-icons mi">content_copy</span> Copy e-mail</button>
            <a class="sx-btn" href="#security"><span class="material-icons mi">alternate_email</span> Change e-mail</a>
          </div>

          <?php if ($role == "worker") { ?>
          <label for="st-upi">UPI ID <small>(customers and the admin pay you here)</small></label>
          <input id="st-upi" name="upi_id" value="<?= e($shownUpi) ?>" data-saved="<?= e($u["upi_id"] ?? "") ?>" placeholder="yourname@upi" maxlength="80">
          <div class="sx-help" id="st-upimsg" aria-live="polite"></div>
          <div><button type="button" class="sx-btn" id="st-copyupi"><span class="material-icons mi">content_copy</span> Copy UPI ID</button></div>
          <?php } ?>

          <div class="sx-actions">
            <button class="sx-save" type="submit" id="st-save"><span class="material-icons mi">save</span> Save changes</button>
            <button class="sx-btn" type="button" id="st-undo" hidden><span class="material-icons mi">undo</span> Undo</button>
            <span id="st-dirty" hidden>● Unsaved changes</span>
            <?= $role == "worker" ? '<a class="sx-btn" href="profile.php"><span class="material-icons mi">tune</span> Skills &amp; work details</a>' : "" ?>
          </div>
          <div class="sx-help">Tip: press Ctrl + S to save.</div>
        </form>
      </section>

      <!-- DISPLAY -->
      <section class="sx-panel sx-glass" data-panel="display" hidden>
        <h2 class="sx-h"><span class="material-icons">palette</span>Display</h2>
        <p class="sx-sub">Make Workonnect look the way you like. Saved in this browser.</p>
        <?php foreach ([
            ["dark", "dark_mode", "Dark mode", "Easier on the eyes at night"],
            ["compact", "view_compact", "Compact layout", "Tighter cards, more on screen"],
            ["big", "format_size", "Larger text", "Bigger, easier-to-read letters"],
            ["calm", "motion_photos_off", "Reduce animations", "Turn off moving effects"],
        ] as $p) { ?>
        <div class="sx-row">
          <div class="l"><span class="ic"><span class="material-icons"><?= $p[1] ?></span></span><div><?= $p[2] ?><small><?= $p[3] ?></small></div></div>
          <button type="button" class="sx-sw" data-pref="<?= $p[0] ?>" role="switch" aria-checked="false" aria-label="<?= $p[2] ?>"></button>
        </div>
        <?php } ?>
        <div class="sx-sec">Accent colour</div>
        <div class="sx-swatches" id="sx-swatches"></div>
        <div class="sx-prev"><div class="mock"><i></i><span><b>Live preview</b><em>Your accent colour on this page</em></span><u>Button</u></div></div>
        <div class="sx-help" style="margin-top:8px">The accent colour is applied to this settings page.</div>
      </section>

      <!-- ALERTS -->
      <section class="sx-panel sx-glass" data-panel="alerts" hidden>
        <h2 class="sx-h"><span class="material-icons">notifications</span>Notifications</h2>
        <p class="sx-sub">Choose how you hear about new activity.</p>
        <div class="sx-row">
          <div class="l"><span class="ic"><span class="material-icons">notifications_active</span></span><div>Browser alerts<small id="st-nstate">Checking…</small></div></div>
          <button type="button" class="sx-btn" id="st-nbtn"><span class="material-icons mi">notifications_active</span> Enable</button>
        </div>
        <div class="sx-row">
          <div class="l"><span class="ic"><span class="material-icons">volume_up</span></span><div>Alert sound<small>Short beep when a new alert arrives (this browser)</small></div></div>
          <button type="button" class="sx-sw" data-pref="sound" role="switch" aria-checked="false" aria-label="Alert sound"></button>
        </div>
        <div class="sx-row">
          <div class="l"><span class="ic"><span class="material-icons">send</span></span><div>Test alert<small>See what a notification looks like</small></div></div>
          <button type="button" class="sx-btn" id="st-test"><span class="material-icons mi">send</span> Send test</button>
        </div>
        <div class="sx-row">
          <div class="l"><span class="ic"><span class="material-icons">graphic_eq</span></span><div>Play sound now<small>Check your volume</small></div></div>
          <button type="button" class="sx-btn" id="st-beep"><span class="material-icons mi">play_arrow</span> Play</button>
        </div>
      </section>

      <!-- SECURITY -->
      <section class="sx-panel sx-glass" data-panel="security" hidden>
        <h2 class="sx-h"><span class="material-icons">shield</span>Security</h2>
        <p class="sx-sub">Change your e-mail or password, and see your recent sign-ins.</p>

        <!-- change e-mail with OTP -->
        <div class="sx-card">
          <h3><span class="material-icons">alternate_email</span>Change e-mail</h3>
          <p class="sx-sub">Current: <b><?= e(sx_mask($u["email"] ?? "")) ?></b>. We send a 6-digit code to the new address to prove it is yours.</p>
          <div class="sx-steps"><span class="on"></span><span class="<?= $pending ? "on" : "" ?>"></span></div>
          <?php if (!$pending) { ?>
          <form method="post" class="sx-form" autocomplete="off">
            <input type="hidden" name="act" value="email_send">
            <label for="em-new">New e-mail address</label>
            <input id="em-new" name="new_email" type="email" placeholder="you@example.com" maxlength="100" required autocomplete="email">
            <div class="sx-actions"><button class="sx-save" type="submit"><span class="material-icons mi">mark_email_read</span> Send code</button></div>
          </form>
          <?php } else { ?>
          <form method="post" class="sx-form" autocomplete="off">
            <input type="hidden" name="act" value="email_verify">
            <label for="em-code">Enter the 6-digit code sent to <b><?= e(sx_mask($pending)) ?></b> <small>(valid for 10 minutes)</small></label>
            <input id="em-code" class="otp" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" placeholder="••••••" autocomplete="one-time-code" required>
            <div class="sx-actions">
              <button class="sx-save" type="submit"><span class="material-icons mi">verified</span> Verify &amp; change e-mail</button>
            </div>
          </form>
          <div class="sx-actions" style="margin-top:8px">
            <form method="post" class="sx-form" style="display:inline"><input type="hidden" name="act" value="email_send"><input type="hidden" name="new_email" value="<?= e($pending) ?>"><button class="sx-btn" type="submit" id="em-resend" data-cool="<?= (int) $cool ?>"><span class="material-icons mi">refresh</span> <span>Resend code</span></button></form>
            <form method="post" class="sx-form" style="display:inline"><input type="hidden" name="act" value="email_cancel"><button class="sx-btn" type="submit"><span class="material-icons mi">close</span> Cancel</button></form>
          </div>
          <?php } ?>
        </div>

        <!-- change password -->
        <div class="sx-card">
          <h3><span class="material-icons">lock_reset</span>Change password</h3>
          <?php if ($pwOk) { ?>
          <p class="sx-sub">Use at least 8 characters with a letter and a number.</p>
          <form method="post" class="sx-form" autocomplete="off" id="pw-form">
            <input type="hidden" name="act" value="pw_change">
            <label for="pw-cur">Current password</label>
            <div class="sx-pwrow"><input id="pw-cur" type="password" name="cur" autocomplete="current-password" required><button type="button" class="sx-eye" data-for="pw-cur" aria-label="Show password"><span class="material-icons">visibility</span></button></div>
            <label for="pw-new">New password</label>
            <div class="sx-pwrow"><input id="pw-new" type="password" name="new" autocomplete="new-password" minlength="8" required><button type="button" class="sx-eye" data-for="pw-new" aria-label="Show password"><span class="material-icons">visibility</span></button></div>
            <div class="sx-meter" id="pw-meter"><i></i><i></i><i></i><i></i></div>
            <div class="sx-help" id="pw-hint"></div>
            <label for="pw-new2">Confirm new password</label>
            <div class="sx-pwrow"><input id="pw-new2" type="password" name="new2" autocomplete="new-password" minlength="8" required><button type="button" class="sx-eye" data-for="pw-new2" aria-label="Show password"><span class="material-icons">visibility</span></button></div>
            <div class="sx-help" id="pw-match"></div>
            <div class="sx-actions"><button class="sx-save" type="submit"><span class="material-icons mi">key</span> Update password</button></div>
          </form>
          <?php } else { ?>
          <div class="sx-empty">Password change is not available for this account.</div>
          <?php } ?>
        </div>

        <div class="sx-timer">
          <div>
            <small>Auto-logout after inactivity in</small>
            <div class="clock" id="sx-clock">02:00:00</div>
            <small>Hard limit: this session ends within <?= (int) floor($absLeft / 3600) ?>h <?= (int) floor(($absLeft % 3600) / 60) ?>m</small>
          </div>
          <button type="button" class="sx-btn" id="sx-extend"><span class="material-icons mi">update</span> Stay signed in</button>
        </div>

        <div class="sx-sec">Recent sign-ins</div>
        <?php if ($hist) { ?>
        <ul class="sx-log">
          <?php foreach ($hist as $i => $h) {
              $dev = sx_dev($h["ua"] ?? "");
              $tm = sx_time($h);
              $phone = preg_match("/Android|iOS/", $dev); ?>
          <li style="animation-delay:<?= $i * 0.07 ?>s">
            <span class="ic"><span class="material-icons"><?= $phone ? "smartphone" : "computer" ?></span></span>
            <div class="t"><b><?= e($dev) ?></b><small><?= e($h["ip"] ?? "") ?><?= $tm ? " · " . e(date("d M, h:i A", $tm)) : "" ?></small></div>
            <span class="sx-pill <?= !empty($h["ok"]) ? "ok" : "no" ?>"><?= !empty($h["ok"]) ? "Success" : "Failed" ?></span>
          </li>
          <?php } ?>
        </ul>
        <?php } else { ?>
        <div class="sx-empty">No sign-in history to show yet.</div>
        <?php } ?>
        <div class="sx-tip"><span class="material-icons">tips_and_updates</span><div>Don't recognise a sign-in? Change your password now, then log out below and contact the admin from the Help page.</div></div>
      </section>

      <!-- ACCOUNT -->
      <section class="sx-panel sx-glass" data-panel="account" hidden>
        <h2 class="sx-h"><span class="material-icons">manage_accounts</span>Account &amp; data</h2>
        <p class="sx-sub">Backup your display settings or sign out.</p>
        <div class="sx-row">
          <div class="l"><span class="ic"><span class="material-icons">download</span></span><div>Export display settings<small>Download your choices as a small file</small></div></div>
          <button type="button" class="sx-btn" id="sx-export"><span class="material-icons mi">download</span> Export</button>
        </div>
        <div class="sx-row">
          <div class="l"><span class="ic"><span class="material-icons">upload</span></span><div>Import display settings<small>Restore from an exported file</small></div></div>
          <button type="button" class="sx-btn" id="sx-import"><span class="material-icons mi">upload</span> Import</button>
          <input type="file" id="sx-file" accept="application/json,.json" hidden>
        </div>
        <div class="sx-row">
          <div class="l"><span class="ic"><span class="material-icons">restart_alt</span></span><div>Reset display settings<small>Clears display, sound and colour choices on this browser only</small></div></div>
          <button type="button" class="sx-btn" id="st-reset"><span class="material-icons mi">restart_alt</span> Reset</button>
        </div>
        <div class="sx-row">
          <div class="l"><span class="ic" style="background:rgba(220,38,38,.14);color:#dc2626"><span class="material-icons">logout</span></span><div>Log out<small>Sign out of this device</small></div></div>
          <a class="sx-btn red" href="logout.php"><span class="material-icons mi">logout</span> Logout</a>
        </div>
      </section>
    </div>
  </div>
</div>
<div id="st-toast" role="status"></div>

<script>
(function () {
  function $(id) { return document.getElementById(id); }
  var root = $("st-root"), timer, FORCE = <?= json_encode($openTab) ?>, submitting = false;
  function toast(text) {
    var t = $("st-toast");
    t.textContent = text; t.classList.add("show");
    clearTimeout(timer);
    timer = setTimeout(function () { t.classList.remove("show"); }, 2300);
  }

  // ---- tabs ----
  var tabs = document.querySelectorAll(".sx-tab"), panels = document.querySelectorAll(".sx-panel");
  function open(name) {
    if (!document.querySelector('[data-panel="' + name + '"]')) name = "profile";
    tabs.forEach(function (t) { var on = t.dataset.tab === name; t.classList.toggle("active", on); t.setAttribute("aria-pressed", on); });
    panels.forEach(function (p) { p.hidden = p.dataset.panel !== name; });
  }
  tabs.forEach(function (t) {
    t.addEventListener("click", function () { history.replaceState(null, "", "#" + t.dataset.tab); open(t.dataset.tab); });
  });
  open(FORCE || location.hash.slice(1));
  addEventListener("hashchange", function () { open(location.hash.slice(1)); });

  // ---- photo viewer ----
  document.addEventListener("click", function (e) {
    var im = e.target.closest ? e.target.closest("img.sx-zoom") : null;
    if (!im) return;
    var lb = document.createElement("div"); lb.className = "sx-lb";
    var big = document.createElement("img"); big.src = im.src; big.alt = im.alt;
    lb.appendChild(big);
    lb.addEventListener("click", function () { lb.remove(); });
    document.addEventListener("keydown", function esc(ev) { if (ev.key === "Escape") { lb.remove(); document.removeEventListener("keydown", esc); } });
    document.body.appendChild(lb);
  });

  // ---- display preferences ----
  var P = { dark: ["d", "dark"], compact: ["cp", "compact"], big: ["bt", "bigtext"], calm: ["rm", "calm"], sound: ["snd", ""] };
  function get(k) { try { return !!localStorage.getItem(k); } catch (e) { return false; } }
  function set(k, on) { try { if (on) localStorage.setItem(k, "1"); else localStorage.removeItem(k); } catch (e) {} }
  var sws = document.querySelectorAll(".sx-sw");
  function apply() { Object.keys(P).forEach(function (n) { if (P[n][1]) document.body.classList.toggle(P[n][1], get(P[n][0])); }); }
  function paint() {
    sws.forEach(function (b) {
      var d = P[b.dataset.pref], on = d[1] ? document.body.classList.contains(d[1]) : get(d[0]);
      b.classList.toggle("on", on);
      b.setAttribute("aria-checked", on ? "true" : "false");
    });
  }
  sws.forEach(function (b) {
    b.addEventListener("click", function () {
      var d = P[b.dataset.pref], on = !(d[1] ? document.body.classList.contains(d[1]) : get(d[0]));
      set(d[0], on);
      if (d[1]) document.body.classList.toggle(d[1], on);
      paint();
      toast(b.getAttribute("aria-label") + (on ? " on" : " off"));
      if (b.dataset.pref === "sound" && on) beep();
    });
  });

  // ---- accent colour ----
  var SW = [
    ["#2563eb", "#7c3aed", "37,99,235", "124,58,237", "Blue"],
    ["#7c3aed", "#ec4899", "124,58,237", "236,72,153", "Violet"],
    ["#06b6d4", "#2563eb", "6,182,212", "37,99,235", "Cyan"],
    ["#10b981", "#06b6d4", "16,185,129", "6,182,212", "Emerald"],
    ["#ec4899", "#f97316", "236,72,153", "249,115,22", "Pink"],
    ["#f97316", "#ef4444", "249,115,22", "239,68,68", "Sunset"]
  ];
  var swBox = $("sx-swatches");
  SW.forEach(function (s, i) {
    var b = document.createElement("button");
    b.type = "button"; b.className = "sx-dot"; b.title = s[4]; b.setAttribute("aria-label", s[4] + " accent");
    b.style.background = "linear-gradient(135deg," + s[0] + "," + s[1] + ")"; b.style.color = s[0];
    b.addEventListener("click", function () { try { localStorage.setItem("acc", i); } catch (e) {} accent(); toast(s[4] + " accent"); });
    swBox.appendChild(b);
  });
  function accent() {
    var i = 0; try { i = parseInt(localStorage.getItem("acc"), 10) || 0; } catch (e) {}
    if (i < 0 || i >= SW.length) i = 0;
    var s = SW[i];
    root.style.setProperty("--ac", s[0]); root.style.setProperty("--ac2", s[1]);
    root.style.setProperty("--acr", s[2]); root.style.setProperty("--ac2r", s[3]);
    $("st-toast").style.setProperty("--ac", s[0]); $("st-toast").style.setProperty("--ac2", s[1]);
    var stops = document.querySelectorAll("#sxg stop");
    if (stops.length) { stops[0].setAttribute("stop-color", s[0]); stops[1].setAttribute("stop-color", s[1]); }
    [].forEach.call(swBox.children, function (b, k) { b.classList.toggle("on", k === i); });
  }
  apply(); paint(); accent();
  new MutationObserver(paint).observe(document.body, { attributes: true, attributeFilter: ["class"] });
  addEventListener("storage", function () { apply(); paint(); accent(); });

  // ---- reset / export / import ----
  $("st-reset").addEventListener("click", function () {
    Object.keys(P).forEach(function (n) { set(P[n][0], false); });
    try { localStorage.removeItem("acc"); } catch (e) {}
    apply(); paint(); accent(); toast("Display settings reset");
  });
  $("sx-export").addEventListener("click", function () {
    var o = { app: "Workonnect", d: get("d"), cp: get("cp"), bt: get("bt"), rm: get("rm"), snd: get("snd"), acc: 0 };
    try { o.acc = parseInt(localStorage.getItem("acc"), 10) || 0; } catch (e) {}
    var a = document.createElement("a");
    a.href = URL.createObjectURL(new Blob([JSON.stringify(o, null, 2)], { type: "application/json" }));
    a.download = "workonnect-settings.json"; document.body.appendChild(a); a.click(); a.remove();
    toast("Settings exported");
  });
  $("sx-import").addEventListener("click", function () { $("sx-file").click(); });
  $("sx-file").addEventListener("change", function () {
    var f = this.files[0], inp = this; if (!f) return;
    var r = new FileReader();
    r.onload = function () {
      try {
        var o = JSON.parse(r.result);
        ["d", "cp", "bt", "rm", "snd"].forEach(function (k) { set(k, !!o[k]); });
        var a = parseInt(o.acc, 10); if (a >= 0 && a < SW.length) { try { localStorage.setItem("acc", a); } catch (e) {} }
        apply(); paint(); accent(); toast("Settings imported");
      } catch (e) { toast("That file could not be read"); }
      inp.value = "";
    };
    r.readAsText(f);
  });

  // ---- profile form helpers ----
  var form = $("st-form"), name = $("st-name"), upi = $("st-upi");
  var fields = [name, upi].filter(Boolean);
  function check() {
    var dirty = fields.some(function (f) { return f.value !== f.dataset.saved; });
    $("st-dirty").hidden = $("st-undo").hidden = !dirty;
    $("st-count").textContent = name.value.length + " / 60 characters";
    if (upi) {
      var v = upi.value.trim(), ok = /^[a-zA-Z0-9._-]{2,64}@[a-zA-Z0-9]{2,32}$/.test(v), m = $("st-upimsg");
      m.textContent = !v ? "" : ok ? "✓ Format looks right" : "Use this format: yourname@upi";
      m.className = "sx-help" + (!v ? "" : ok ? " good" : " bad");
    }
    return dirty;
  }
  fields.forEach(function (f) { f.addEventListener("input", check); });
  $("st-undo").addEventListener("click", function () { fields.forEach(function (f) { f.value = f.dataset.saved; }); check(); });
  document.querySelectorAll("form.sx-form").forEach(function (f) { f.addEventListener("submit", function () { submitting = true; }); });
  form.addEventListener("submit", function () { setTimeout(function () { $("st-save").disabled = true; }, 0); });
  addEventListener("pageshow", function () { $("st-save").disabled = false; submitting = false; });
  addEventListener("beforeunload", function (e) { if (!submitting && check()) { e.preventDefault(); e.returnValue = ""; } });
  addEventListener("keydown", function (e) {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === "s" && !document.querySelector('[data-panel="profile"]').hidden) {
      e.preventDefault(); if (form.reportValidity()) form.requestSubmit ? form.requestSubmit() : form.submit();
    }
  });
  check();
  function copy(text, ok) {
    if (!navigator.clipboard) { toast("Copy is not available in this browser"); return; }
    navigator.clipboard.writeText(text).then(function () { toast(ok); }, function () { toast("Could not copy"); });
  }
  $("st-copy").addEventListener("click", function () { copy($("st-mail").value, "E-mail copied"); });
  if ($("st-copyupi")) $("st-copyupi").addEventListener("click", function () {
    if (!upi.value.trim()) { toast("Add a UPI ID first"); return; } copy(upi.value.trim(), "UPI ID copied");
  });

  // ---- e-mail code box: digits only, resend countdown ----
  var code = $("em-code");
  if (code) { code.addEventListener("input", function () { code.value = code.value.replace(/\D/g, "").slice(0, 6); }); code.focus(); }
  var rs = $("em-resend");
  if (rs) {
    var c = parseInt(rs.dataset.cool, 10) || 0, lab = rs.querySelector("span:last-child");
    (function t() {
      if (c > 0) { rs.disabled = true; lab.textContent = "Resend in " + c + "s"; c--; setTimeout(t, 1000); }
      else { rs.disabled = false; lab.textContent = "Resend code"; }
    })();
  }

  // ---- password helpers ----
  document.querySelectorAll(".sx-eye").forEach(function (b) {
    b.addEventListener("click", function () {
      var i = $(b.dataset.for), show = i.type === "password";
      i.type = show ? "text" : "password";
      b.firstChild.textContent = show ? "visibility_off" : "visibility";
      b.setAttribute("aria-label", show ? "Hide password" : "Show password");
    });
  });
  var pn = $("pw-new"), pn2 = $("pw-new2");
  if (pn) {
    var bars = document.querySelectorAll("#pw-meter i"), labels = ["Too weak", "Weak", "Good", "Strong", "Very strong"];
    function strength() {
      var v = pn.value, n = 0;
      if (v.length >= 8) n++;
      if (/[a-z]/.test(v) && /[A-Z]/.test(v)) n++;
      if (/\d/.test(v)) n++;
      if (/[^A-Za-z0-9]/.test(v) || v.length >= 12) n++;
      if (!v) n = 0;
      bars.forEach(function (x, k) { x.className = k < n ? "s" + n : ""; });
      $("pw-hint").textContent = v ? labels[n] : "";
      var m = $("pw-match");
      if (pn2.value) { var ok = pn2.value === v; m.textContent = ok ? "✓ Passwords match" : "Passwords do not match"; m.className = "sx-help " + (ok ? "good" : "bad"); }
      else { m.textContent = ""; m.className = "sx-help"; }
    }
    pn.addEventListener("input", strength); pn2.addEventListener("input", strength);
  }

  // ---- notifications ----
  var st = $("st-nstate"), nb = $("st-nbtn"), tb = $("st-test");
  function note() {
    if (!window.Notification) { st.textContent = "Not supported in this browser"; nb.style.display = "none"; tb.disabled = true; return; }
    var p = Notification.permission;
    st.textContent = p === "granted" ? "On – you will get alerts for new activity"
                  : p === "denied" ? "Blocked – allow it in your browser's site settings"
                  : "Off – turn on to get alerts";
    nb.style.display = p === "default" ? "" : "none";
    tb.disabled = p !== "granted";
  }
  nb.addEventListener("click", function () { Notification.requestPermission().then(note); });
  tb.addEventListener("click", function () {
    var o = { body: "This is how your alerts will look.", icon: "icons/icon-192.png" };
    try { new Notification("Workonnect", o); }
    catch (e) { if (navigator.serviceWorker) navigator.serviceWorker.ready.then(function (r) { r.showNotification("Workonnect", o); }); }
    toast("Test alert sent");
    if (get("snd")) beep();
  });
  $("st-beep").addEventListener("click", beep);
  addEventListener("focus", note);
  note();
  function beep() {
    try {
      var C = window.AudioContext || window.webkitAudioContext, c = new C(), o = c.createOscillator(), g = c.createGain();
      o.type = "sine"; o.frequency.value = 880; g.gain.value = .08;
      o.connect(g); g.connect(c.destination); o.onended = function () { c.close(); };
      o.start(); o.stop(c.currentTime + .18);
    } catch (e) {}
  }

  // ---- session timer ----
  var left = 7200, clock = $("sx-clock");
  function pad(n) { return (n < 10 ? "0" : "") + n; }
  function tick() {
    if (left <= 0) { clock.textContent = "Expired"; return; }
    clock.textContent = pad(Math.floor(left / 3600)) + ":" + pad(Math.floor(left % 3600 / 60)) + ":" + pad(left % 60);
    left--;
  }
  tick(); setInterval(tick, 1000);
  $("sx-extend").addEventListener("click", function () {
    fetch(location.pathname + "?keep=" + Date.now(), { credentials: "same-origin", cache: "no-store" })
      .then(function (r) { if (r.ok) { left = 7200; tick(); toast("Session extended"); } else toast("Please log in again"); })
      .catch(function () { toast("Could not reach the server"); });
  });
})();
</script>
<?php foot();