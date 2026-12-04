<?php
// JSON endpoint for register.php: sends and checks the e-mail / phone codes BEFORE the account is created.
// Codes are kept hashed in the session (10 minutes, 5 wrong tries), one new code per 30 seconds, and per-IP limited.
require "config.php";
header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

function otp_out($ok, $msg, $extra = [])
{
    echo json_encode(array_merge(["ok" => $ok, "msg" => $msg], $extra));
    exit();
}

// at most $limit codes per IP within $window seconds (small file counter in the system temp folder)
function otp_ip_ok($ip, $limit = 10, $window = 900)
{
    $f = sys_get_temp_dir() . "/wk_otp_" . md5($ip) . ".json";
    $fh = @fopen($f, "c+");
    if (!$fh) {
        return true;
    }
    flock($fh, LOCK_EX);
    $now = time();
    $d = json_decode((string) stream_get_contents($fh), true) ?: [];
    $d = array_values(array_filter($d, function ($t) use ($now, $window) {
        return $now - $t < $window;
    }));
    $ok = count($d) < $limit;
    if ($ok) {
        $d[] = $now;
    }
    ftruncate($fh, 0);
    rewind($fh);
    fwrite($fh, json_encode($d));
    flock($fh, LOCK_UN);
    fclose($fh);
    return $ok;
}

// SMS sender. Set SMS_API_KEY in settings.php to use Fast2SMS (OTP route) - check the provider's current docs/DLT rules.
// With no key it only works on localhost and writes the code to sms_log.txt (development).
function reg_sms($phone, $code)
{
    if (defined("SMS_API_KEY") && SMS_API_KEY !== "") {
        if (!function_exists("curl_init")) {
            return false;
        }
        $ch = curl_init("https://www.fast2sms.com/dev/bulkV2");
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_HTTPHEADER => [
                "authorization: " . SMS_API_KEY,
                "Content-Type: application/json",
            ],
            CURLOPT_POSTFIELDS => json_encode([
                "route" => "otp",
                "variables_values" => $code,
                "numbers" => $phone,
            ]),
        ]);
        $r = curl_exec($ch);
        curl_close($ch);
        $j = json_decode((string) $r, true);
        return is_array($j) && !empty($j["return"]);
    }
    if (in_array($_SERVER["REMOTE_ADDR"] ?? "", ["127.0.0.1", "::1"], true)) {
        @file_put_contents(
            __DIR__ . "/sms_log.txt",
            date("c") . " TO $phone | Workonnect verification code $code\n",
            FILE_APPEND,
        );
        return true;
    }
    return false;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    otp_out(false, "Invalid request.");
}
$act = $_POST["act"] ?? "";
$type = $_POST["type"] ?? "";
if (!in_array($type, ["email", "phone"], true)) {
    otp_out(false, "Invalid request.");
}
$st = $_SESSION["reg_otp"][$type] ?? [];
$target = trim($_POST["target"] ?? "");
if ($type === "email") {
    $target = strtolower($target);
}

if ($act === "send") {
    if ($type === "email") {
        if (!filter_var($target, FILTER_VALIDATE_EMAIL)) {
            otp_out(false, "Enter a valid email address.");
        }
        $q = $pdo->prepare("SELECT id FROM users WHERE email=?");
        $q->execute([$target]);
        if ($q->fetchColumn()) {
            otp_out(false, "This email is already registered. Please log in.");
        }
    } elseif (!preg_match('/^[0-9]{10}$/', $target)) {
        otp_out(false, "Enter a valid 10-digit phone number.");
    }
    $gap = 30;
    if (!empty($st["sent"]) && time() - $st["sent"] < $gap) {
        $w = $gap - (time() - $st["sent"]);
        otp_out(false, "Please wait $w seconds before asking for another code.", ["wait" => $w]);
    }
    if (!otp_ip_ok($_SERVER["REMOTE_ADDR"] ?? "")) {
        otp_out(false, "Too many codes requested. Please try again in a few minutes.");
    }
    $code = sprintf("%06d", random_int(0, 999999));
    if ($type === "email") {
        $sent = send_mail(
            $target,
            "Your Workonnect verification code",
            "Your Workonnect verification code is " . $code . ". It is valid for 10 minutes.",
            false, // never write the code to mail_log.txt
        );
    } else {
        $sent = reg_sms($target, $code);
    }
    if (!$sent) {
        otp_out(false, "We could not send the code. Please try again.");
    }
    $_SESSION["reg_otp"][$type] = [
        "target" => $target,
        "hash" => hash("sha256", $code),
        "exp" => time() + 600,
        "tries" => 0,
        "sent" => time(),
        "ok" => false,
    ];
    otp_out(true, $type === "email" ? "Code sent. Check your inbox." : "Code sent by SMS.", ["wait" => $gap]);
}

if ($act === "verify") {
    $code = trim($_POST["code"] ?? "");
    if (!empty($st["ok"]) && ($st["target"] ?? "") === $target) {
        otp_out(true, "Verified.");
    }
    if (empty($st["hash"]) || ($st["target"] ?? "") !== $target) {
        otp_out(false, "Please request a code first.");
    }
    if (time() > $st["exp"]) {
        unset($_SESSION["reg_otp"][$type]);
        otp_out(false, "That code has expired. Request a new one.");
    }
    $st["tries"]++;
    if ($st["tries"] > 5) {
        unset($_SESSION["reg_otp"][$type]);
        otp_out(false, "Too many wrong codes. Request a new one.");
    }
    if (!preg_match('/^[0-9]{6}$/', $code) || !hash_equals($st["hash"], hash("sha256", $code))) {
        $_SESSION["reg_otp"][$type] = $st;
        otp_out(false, "That code is not correct.");
    }
    $st["ok"] = true;
    $st["hash"] = "";
    $_SESSION["reg_otp"][$type] = $st;
    otp_out(true, "Verified.");
}

otp_out(false, "Invalid request.");