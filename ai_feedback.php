<?php
/**
 * WorkOnnect AI - feedback storage (server side).
 *
 * WHAT IT DOES
 *   Receives feedback sent by the chat widget (action = "feedback"), saves it in a
 *   small SQLite database, and gives the admin page (admin_ai_feedback.php) the
 *   functions it needs to list / export / delete it.
 *
 * HOW TO CONNECT IT (one line, in ai_chat.php)
 *   Put this right after your session start + login check, BEFORE the normal chat logic:
 *
 *       require_once __DIR__ . "/ai_feedback.php";
 *       if (wai_fb_is_request()) { wai_fb_handle(); }   // saves the feedback, replies {"ok":1}, exits
 *
 * WHERE IT IS STORED
 *   data/ai_feedback.sqlite  (created automatically next to this file).
 *   Best practice: set WAI_FB_DB below to a path OUTSIDE your public web folder.
 *   A .htaccess that blocks direct download is also created for Apache.
 *
 * Want MySQL instead? Replace wai_fb_db() with your own PDO connection and keep the
 * table the same (the CREATE TABLE below works on MySQL with AUTO_INCREMENT).
 */

if (!defined("WAI_FB_DB")) {
    define("WAI_FB_DB", __DIR__ . "/data/ai_feedback.sqlite");
}

function wai_fb_db(): PDO
{
    static $pdo = null;
    if ($pdo) {
        return $pdo;
    }
    $dir = dirname(WAI_FB_DB);
    if (!is_dir($dir)) {
        @mkdir($dir, 0750, true);
    }
    $ht = $dir . "/.htaccess";
    if (!file_exists($ht)) {
        @file_put_contents($ht, "Require all denied\nDeny from all\n");
    }
    $pdo = new PDO("sqlite:" . WAI_FB_DB);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec("CREATE TABLE IF NOT EXISTS ai_feedback (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        fid TEXT UNIQUE,
        created_at TEXT NOT NULL,
        user_id INTEGER,
        user_name TEXT,
        role TEXT,
        kind TEXT,
        value INTEGER,
        stars INTEGER,
        reason TEXT,
        comment TEXT,
        question TEXT,
        reply TEXT,
        lang TEXT,
        page TEXT,
        user_agent TEXT,
        status TEXT NOT NULL DEFAULT 'new'
    )");
    $pdo->exec("CREATE INDEX IF NOT EXISTS ai_fb_created ON ai_feedback(created_at)");
    return $pdo;
}

function wai_fb_input(): array
{
    static $in = null;
    if ($in === null) {
        $raw = file_get_contents("php://input");
        $j = json_decode((string) $raw, true);
        $in = is_array($j) ? $j : [];
    }
    return $in;
}

function wai_fb_is_request(): bool
{
    return ($_SERVER["REQUEST_METHOD"] ?? "") === "POST" && (wai_fb_input()["action"] ?? "") === "feedback";
}

function wai_fb_clip($v, int $max): string
{
    $v = trim((string) $v);
    $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', "", $v) ?? "";
    return function_exists("mb_substr") ? mb_substr($v, 0, $max) : substr($v, 0, $max);
}

/** Save (or update) one feedback record. $user = array with id, name, role (or null). */
function wai_fb_save(array $in, ?array $user): int
{
    $db = wai_fb_db();
    $fid = wai_fb_clip($in["fid"] ?? "", 40);
    if ($fid === "") {
        $fid = bin2hex(random_bytes(8));
    }
    $value = (int) ($in["value"] ?? 0);
    $value = $value > 0 ? 1 : ($value < 0 ? -1 : 0);
    $stars = (int) ($in["stars"] ?? 0);
    $stars = ($stars >= 1 && $stars <= 5) ? $stars : null;
    $row = [
        ":fid" => $fid,
        ":created_at" => gmdate("Y-m-d H:i:s"),
        ":user_id" => $user["id"] ?? null,
        ":user_name" => wai_fb_clip($user["name"] ?? "", 80),
        ":role" => wai_fb_clip($user["role"] ?? "", 20),
        ":kind" => wai_fb_clip($in["kind"] ?? "reply", 20),
        ":value" => $value,
        ":stars" => $stars,
        ":reason" => wai_fb_clip($in["reason"] ?? "", 60),
        ":comment" => wai_fb_clip($in["comment"] ?? "", 1000),
        ":question" => wai_fb_clip($in["question"] ?? "", 500),
        ":reply" => wai_fb_clip($in["reply"] ?? "", 1500),
        ":lang" => wai_fb_clip($in["lang"] ?? "", 5),
        ":page" => wai_fb_clip($in["page"] ?? "", 200),
        ":user_agent" => wai_fb_clip($_SERVER["HTTP_USER_AGENT"] ?? "", 200),
    ];
    $ex = $db->prepare("SELECT id FROM ai_feedback WHERE fid = :fid");
    $ex->execute([":fid" => $fid]);
    $id = $ex->fetchColumn();
    if ($id) {
        // same feedback sent again with more detail (e.g. thumbs-down, then a reason): update it
        $db->prepare("UPDATE ai_feedback SET value=:value, stars=:stars, reason=:reason, comment=:comment,
            question=:question, reply=:reply WHERE id=:id")->execute([
            ":value" => $row[":value"], ":stars" => $row[":stars"], ":reason" => $row[":reason"],
            ":comment" => $row[":comment"], ":question" => $row[":question"], ":reply" => $row[":reply"], ":id" => $id,
        ]);
        return (int) $id;
    }
    $db->prepare("INSERT INTO ai_feedback (fid, created_at, user_id, user_name, role, kind, value, stars, reason,
        comment, question, reply, lang, page, user_agent)
        VALUES (:fid,:created_at,:user_id,:user_name,:role,:kind,:value,:stars,:reason,:comment,:question,:reply,:lang,:page,:user_agent)")
        ->execute($row);
    return (int) $db->lastInsertId();
}

/** Called from ai_chat.php: checks the CSRF token, rate-limits, saves, answers JSON and exits. */
function wai_fb_handle(): void
{
    header("Content-Type: application/json; charset=utf-8");
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    $tok = $_SERVER["HTTP_X_CSRF"] ?? "";
    if (empty($_SESSION["ai_csrf"]) || !hash_equals((string) $_SESSION["ai_csrf"], (string) $tok)) {
        http_response_code(403);
        echo json_encode(["ok" => 0, "error" => "csrf"]);
        exit;
    }
    $user = function_exists("me") ? me() : null;
    if (!$user) {
        http_response_code(401);
        echo json_encode(["ok" => 0, "error" => "login"]);
        exit;
    }
    try {
        // simple flood protection: at most 60 feedback records per user per hour
        $c = wai_fb_db()->prepare("SELECT COUNT(*) FROM ai_feedback WHERE user_id = :u AND created_at > :t");
        $c->execute([":u" => $user["id"], ":t" => gmdate("Y-m-d H:i:s", time() - 3600)]);
        if ((int) $c->fetchColumn() >= 60) {
            http_response_code(429);
            echo json_encode(["ok" => 0, "error" => "rate"]);
            exit;
        }
        $id = wai_fb_save(wai_fb_input(), $user);
        echo json_encode(["ok" => 1, "id" => $id]);
    } catch (Throwable $e) {
        error_log("ai_feedback: " . $e->getMessage());
        http_response_code(500);
        echo json_encode(["ok" => 0, "error" => "server"]);
    }
    exit;
}

/** Admin check used by admin_ai_feedback.php. Change this if your site decides "admin" differently. */
function wai_fb_is_admin(): bool
{
    $u = function_exists("me") ? me() : null;
    return $u && (($u["role"] ?? "") === "admin");
}

/** Health check shown at the top of the admin page, so a "blank" dashboard always explains itself. */
function wai_fb_diag(): array
{
    $d = [];
    $d["PHP version"] = [PHP_VERSION, version_compare(PHP_VERSION, "7.1.0", ">=")];
    $d["PDO SQLite driver"] = [extension_loaded("pdo_sqlite") ? "loaded" : "MISSING - ask your host to enable pdo_sqlite", extension_loaded("pdo_sqlite")];
    $dir = dirname(WAI_FB_DB);
    $d["Data folder"] = [$dir . (is_dir($dir) ? "" : "  (does not exist yet)"), is_dir($dir)];
    $writable = is_dir($dir) ? is_writable($dir) : is_writable(dirname($dir));
    $d["Folder writable"] = [$writable ? "yes" : "NO - give the web server write permission to this folder", $writable];
    $d["Database file"] = [file_exists(WAI_FB_DB) ? WAI_FB_DB : "not created yet (appears after the first feedback)", true];
    return $d;
}