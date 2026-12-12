<?php
require "config.php";

$err = "";
$mailFail = false;
$ip = $_SERVER["REMOTE_ADDR"] ?? "";
$u = null;

$n = $pdo->prepare(
    "SELECT COUNT(*) FROM login_attempts WHERE ip=? AND ts>DATE_SUB(NOW(),INTERVAL 5 MINUTE)"
);
$n->execute([$ip]);

if ($n->fetchColumn() >= 5) {
    $err = "Too many failed attempts. Try again in 5 minutes.";

} elseif ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    $s = $pdo->prepare("SELECT * FROM users WHERE email=?");
    $s->execute([$email]);
    $u = $s->fetch();

    if (
        $u &&
        $u["banned"] &&
        password_verify($password, $u["password"])
    ) {
        $err = "Your account is suspended. Reason: " . $u["ban_reason"];

    } elseif ($u && password_verify($password, $u["password"])) {

        if (!$u["email_verified"]) {
            send_otp($pdo, $u["email"]);
            header("Location: verify_email.php?e=" . urlencode($u["email"]));
            exit();
        }

        // Localhost-only admin login without OTP
        if (
            ($u["role"] ?? "") === "admin" &&
            defined("ADMIN_2FA") &&
            ADMIN_2FA === false &&
            in_array($ip, ["127.0.0.1", "::1"], true)
        ) {
            session_regenerate_id(true);
            $_SESSION["u"] = $u;

            logit("Logged in (local admin development)", $u["id"]);
            lh($pdo, $u["id"], $u["email"], 1, "local admin login without OTP");

            $pdo->prepare("DELETE FROM login_attempts WHERE ip=?")->execute([$ip]);

            header("Location: dash.php");
            exit();
        }

        // Normal login requires email OTP
        $r = login_otp_issue($pdo, $u);

        if ($r["ok"] || isset($r["wait"])) {
            session_regenerate_id(true);
            $_SESSION["pre2fa"] = ["id" => $u["id"], "t" => time()];

            if (isset($r["wait"])) {
                $_SESSION["otp_notice"] =
                    "A code was already sent a moment ago. Please check your e-mail.";
            }

            lh($pdo, $u["id"], $u["email"], 1, "password ok, code pending");
            header("Location: admin_2fa.php");
            exit();
        }

        $err = $r["err"];
        $mailFail = true;
        lh($pdo, $u["id"], $u["email"], 0, "code e-mail failed");
    }

    if (!$mailFail) {
        $pdo->prepare("INSERT INTO login_attempts(ip)VALUES(?)")->execute([$ip]);

        $err = $err ?: "Wrong email or password.";

        lh(
            $pdo,
            $u["id"] ?? null,
            $email,
            0,
            $u && $u["banned"]
                ? "suspended account"
                : ($u ? "wrong password" : "unknown email")
        );
    }
}

head("Login");
auth_open(
    "Welcome back",
    "Log in to your account.",
    "Log in to Workonnect to continue.",
);
?>
<p class="err"><?= e($err) ?></p><?= isset($_GET["ok"])
    ? '<p class="ok">Email verified! Please login.</p>'
    : "" ?>
<?= fld(
    "Email address",
    "@",
    '<input type="email" name="email" value="' .
        e($_POST["email"] ?? "") .
        '" placeholder="you@example.com" autocomplete="email" required>',
) ?>
<?= pwf("Password", "password", "Your password", false, "current-password") ?>
<button class="cta login-btn" data-busy="<?= e(
    t("Logging in…"),
) ?>"><span>Log in</span><b class="go">→</b></button>

<style>
/* ===== Animated login button (visual only) ===== */
.login-btn{
  position:relative; overflow:hidden; isolation:isolate; cursor:pointer;
  color:#fff !important;
  background:linear-gradient(110deg,transparent 35%,rgba(255,255,255,.28) 50%,transparent 65%) 220% 0/220% 100% no-repeat,
             linear-gradient(135deg,#2563eb,#1d4ed8) !important;
  box-shadow:0 12px 24px -10px rgba(29,78,216,.75);
  transition:transform .25s cubic-bezier(.2,.7,.2,1),box-shadow .25s ease,filter .2s ease;
  animation:lb-ring 2.8s ease-in-out infinite;
}
.login-btn span{position:relative;z-index:1;transition:opacity .25s ease,transform .25s ease}
.login-btn .go{position:relative;z-index:1;display:inline-block;transition:transform .35s cubic-bezier(.3,1.4,.5,1),opacity .25s ease}

/* hover: light sweeps across, arrow glides forward */
.login-btn:hover{
  transform:translateY(-2px);
  box-shadow:0 18px 30px -10px rgba(29,78,216,.85);
  background-position:-120% 0,0 0 !important;
  transition:transform .25s cubic-bezier(.2,.7,.2,1),box-shadow .25s ease,background-position .9s ease;
}
.login-btn:hover .go{transform:translateX(7px)}
.login-btn:active{transform:translateY(0) scale(.97);filter:brightness(.95)}
.login-btn:focus-visible{outline:3px solid #93b4ff;outline-offset:3px}

/* soft pulse while idle */
@keyframes lb-ring{
  0%,100%{box-shadow:0 12px 24px -10px rgba(29,78,216,.75),0 0 0 0 rgba(37,99,235,.35)}
  50%{box-shadow:0 12px 24px -10px rgba(29,78,216,.75),0 0 0 10px rgba(37,99,235,0)}
}

/* click ripple */
.login-btn .lb-ripple{
  position:absolute; z-index:0; border-radius:50%; pointer-events:none;
  width:12px; height:12px; margin:-6px 0 0 -6px;
  background:rgba(255,255,255,.55); transform:scale(0);
  animation:lb-rip .65s ease-out forwards;
}
@keyframes lb-rip{to{transform:scale(28);opacity:0}}

/* sending: arrow flies off, spinner and moving light appear */
.login-btn.is-loading,
.login-btn:disabled{
  animation:none; cursor:progress; transform:none;
  background:linear-gradient(110deg,transparent 30%,rgba(255,255,255,.3) 50%,transparent 70%) 0 0/200% 100% repeat-x,
             linear-gradient(135deg,#2563eb,#1d4ed8) !important;
  animation:lb-load 1.1s linear infinite;
}
@keyframes lb-load{to{background-position:-200% 0,0 0}}
.login-btn.is-loading .go,
.login-btn:disabled .go{transform:translateX(46px);opacity:0}
.login-btn.is-loading::after,
.login-btn:disabled::after{
  content:""; position:absolute; z-index:1; right:20px; top:50%;
  width:18px; height:18px; margin-top:-9px; border-radius:50%;
  border:2.5px solid rgba(255,255,255,.35); border-top-color:#fff;
  animation:lb-spin .7s linear infinite;
}
@keyframes lb-spin{to{transform:rotate(360deg)}}

@media (prefers-reduced-motion:reduce){
  .login-btn,.login-btn *,.login-btn::after{animation:none !important;transition:none !important}
}
</style>
<script>
/* Visual only: adds a ripple on click and a "loading" look when the form is
   submitted. It never blocks, delays or changes the form submission. */
(function () {
  var btn = document.querySelector('.login-btn');
  if (!btn) return;

  btn.addEventListener('click', function (e) {
    var r = btn.getBoundingClientRect();
    var d = document.createElement('i');
    d.className = 'lb-ripple';
    d.style.left = (e.clientX - r.left || r.width / 2) + 'px';
    d.style.top  = (e.clientY - r.top  || r.height / 2) + 'px';
    btn.appendChild(d);
    setTimeout(function () { if (d.parentNode) d.parentNode.removeChild(d); }, 700);
  });

  if (btn.form) {
    btn.form.addEventListener('submit', function () {
      setTimeout(function () { btn.classList.add('is-loading'); }, 0);
    });
  }
  // coming back with the browser Back button: reset the button
  window.addEventListener('pageshow', function (ev) {
    if (ev.persisted) btn.classList.remove('is-loading');
  });
})();
</script>

<p class="alt" style="margin-top:14px">Can’t remember your password? <a href="forgot.php">Recover it</a>.</p>
<?php
auth_close('New to Workonnect? <a href="register.php">Create an account</a>');
foot();