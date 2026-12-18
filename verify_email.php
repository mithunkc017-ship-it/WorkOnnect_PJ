<?php // Email OTP verification (6-digit code, valid 10 minutes, max 5 wrong tries)
require "config.php";
$em = trim($_GET["e"] ?? ($_POST["e"] ?? ""));
$err = "";
$msg = "";
$s = $pdo->prepare("SELECT *,otp_expires>NOW() live FROM users WHERE email=?");
$s->execute([$em]);
$u = $s->fetch();
if (!$u || $u["email_verified"]) {
    header("Location: login.php");
    exit();
}
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST["resend"])) {
        if (($_SESSION["otp_t"] ?? 0) > time() - 60) {
            $err = "Please wait a minute before asking for a new code.";
        } else {
            send_otp($pdo, $em);
            $_SESSION["otp_t"] = time();
            $msg = "A new code has been sent.";
        }
    } else {
        $c = trim($_POST["code"] ?? "");
        if ($u["otp_tries"] >= 5) {
            $err = "Too many wrong attempts. Ask for a new code.";
        } elseif (
            $u["otp"] &&
            $u["live"] &&
            hash_equals($u["otp"], hash("sha256", $c))
        ) {
            $pdo->prepare(
                "UPDATE users SET email_verified=1,otp=NULL,otp_tries=0 WHERE id=?",
            )->execute([$u["id"]]);
            logit("Email verified", $u["id"]);
            header("Location: login.php?ok=1");
            exit();
        } else {
            $pdo->prepare(
                "UPDATE users SET otp_tries=otp_tries+1 WHERE id=?",
            )->execute([$u["id"]]);
            $err = "Wrong or expired code.";
        }
    }
}
head("Verify Email");
auth_open(
    "Verify email",
    "Check your email.",
    "Enter the 6-digit code sent to your email.",
);
?>
<p class="alt" style="margin-top:-8px;font-size:13px"><b><?= e($em) ?></b></p>
<p class="err"><?= e($err) ?></p><?= $msg
    ? '<p class="ok">' . e($msg) . "</p>"
    : "" ?>
<?php if (SHOW_OTP_DEMO && SMTP_HOST === "" && !empty($_SESSION["demo_otp"])) {
    echo '<p class="ok">Demo mode: your code is <b>' .
        e($_SESSION["demo_otp"]) .
        "</b></p>";
} ?>
<input type="hidden" name="e" value="<?= e($em) ?>">
<?= fld(
    "Verification code",
    "#",
    '<input name="code" placeholder="6-digit code" inputmode="numeric" maxlength="6" pattern="[0-9]{6}" autocomplete="one-time-code" required>',
) ?>
<button class="cta verify-btn" data-busy="<?= e(
    t("Verifying…"),
) ?>"><span>Verify</span><b class="go">→</b></button>
<button class="ghost" name="resend" value="1" formnovalidate>Resend code</button>

<style>
/* ===== Animated Verify button (visual only) ===== */
.verify-btn{
  position:relative; overflow:hidden; isolation:isolate; cursor:pointer;
  color:#fff !important;
  background:linear-gradient(110deg,transparent 35%,rgba(255,255,255,.28) 50%,transparent 65%) 220% 0/220% 100% no-repeat,
             linear-gradient(135deg,#2563eb,#1d4ed8) !important;
  box-shadow:0 12px 24px -10px rgba(29,78,216,.75);
  transition:transform .25s cubic-bezier(.2,.7,.2,1),box-shadow .25s ease,filter .2s ease;
  animation:vb-ring 2.8s ease-in-out infinite;
}
.verify-btn span{position:relative;z-index:1;transition:opacity .25s ease,transform .25s ease}
.verify-btn .go{position:relative;z-index:1;display:inline-block;transition:transform .35s cubic-bezier(.3,1.4,.5,1),opacity .25s ease}

/* hover: light sweeps across, arrow glides forward */
.verify-btn:hover{
  transform:translateY(-2px);
  box-shadow:0 18px 30px -10px rgba(29,78,216,.85);
  background-position:-120% 0,0 0 !important;
  transition:transform .25s cubic-bezier(.2,.7,.2,1),box-shadow .25s ease,background-position .9s ease;
}
.verify-btn:hover .go{transform:translateX(7px)}
.verify-btn:active{transform:translateY(0) scale(.97);filter:brightness(.95)}
.verify-btn:focus-visible{outline:3px solid #93b4ff;outline-offset:3px}

/* soft pulse while idle */
@keyframes vb-ring{
  0%,100%{box-shadow:0 12px 24px -10px rgba(29,78,216,.75),0 0 0 0 rgba(37,99,235,.35)}
  50%{box-shadow:0 12px 24px -10px rgba(29,78,216,.75),0 0 0 10px rgba(37,99,235,0)}
}

/* click ripple */
.verify-btn .vb-ripple{
  position:absolute; z-index:0; border-radius:50%; pointer-events:none;
  width:12px; height:12px; margin:-6px 0 0 -6px;
  background:rgba(255,255,255,.55); transform:scale(0);
  animation:vb-rip .65s ease-out forwards;
}
@keyframes vb-rip{to{transform:scale(28);opacity:0}}

/* checking the code: arrow flies off, spinner and moving light appear */
.verify-btn.is-loading,
.verify-btn:disabled{
  cursor:progress; transform:none;
  background:linear-gradient(110deg,transparent 30%,rgba(255,255,255,.3) 50%,transparent 70%) 0 0/200% 100% repeat-x,
             linear-gradient(135deg,#2563eb,#1d4ed8) !important;
  animation:vb-load 1.1s linear infinite;
}
@keyframes vb-load{to{background-position:-200% 0,0 0}}
.verify-btn.is-loading .go,
.verify-btn:disabled .go{transform:translateX(46px);opacity:0}
.verify-btn.is-loading::after,
.verify-btn:disabled::after{
  content:""; position:absolute; z-index:1; right:20px; top:50%;
  width:18px; height:18px; margin-top:-9px; border-radius:50%;
  border:2.5px solid rgba(255,255,255,.35); border-top-color:#fff;
  animation:vb-spin .7s linear infinite;
}
@keyframes vb-spin{to{transform:rotate(360deg)}}

@media (prefers-reduced-motion:reduce){
  .verify-btn,.verify-btn *,.verify-btn::after{animation:none !important;transition:none !important}
}
</style>
<script>
/* Visual only: ripple on click and a "checking" look when the code is submitted.
   It never blocks, delays or changes the form submission. The Resend button is
   left alone, so only the Verify button shows the loading look. */
(function () {
  var btn = document.querySelector('.verify-btn');
  if (!btn) return;

  btn.addEventListener('click', function (e) {
    var r = btn.getBoundingClientRect();
    var d = document.createElement('i');
    d.className = 'vb-ripple';
    d.style.left = ((e.clientX - r.left) || r.width / 2) + 'px';
    d.style.top  = ((e.clientY - r.top)  || r.height / 2) + 'px';
    btn.appendChild(d);
    setTimeout(function () { if (d.parentNode) d.parentNode.removeChild(d); }, 700);
  });

  if (btn.form) {
    btn.form.addEventListener('submit', function (ev) {
      var s = ev.submitter;
      if (s && s !== btn) return; // Resend code was pressed
      setTimeout(function () { btn.classList.add('is-loading'); }, 0);
    });
  }
  // coming back with the browser Back button: reset the button
  window.addEventListener('pageshow', function (ev) {
    if (ev.persisted) btn.classList.remove('is-loading');
  });
})();
</script>
<?php
auth_close("");
foot();