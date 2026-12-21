<?php // Pro dashboard (overview): KPI cards, charts, tables. Different content for admin / worker / customer. The old list pages are under "Manage" / "My jobs" (dashboard.php).
require "config.php";
need();
$u = me();
expireJobs($pdo);
$M = d_months();
$mk = array_keys($M);
$ml = array_values($M);
$cur = date("Y-m");
$prev = date("Y-m", strtotime("-1 month", strtotime(date("Y-m-01"))));
$hr = (int) date("G");
$hi =
    $hr < 12 ? "Good morning" : ($hr < 17 ? "Good afternoon" : "Good evening");
$PAL = [
    "#2f5bff",
    "#22c55e",
    "#f59e0b",
    "#a855f7",
    "#ef4444",
    "#06b6d4",
    "#94a3b8",
];
function d_head($title, $sub, $btns = "")
{
    echo '<div class="pd-head"><div><h1>' .
        e($title) .
        "</h1><p>" .
        e($sub) .
        '</p></div><div class="pd-btns">' .
        $btns .
        "</div></div>";
}
function d_jobs_table($rows, $who = "cn")
{
    $o =
        '<table class="pd-tb"><tr><th>Job</th><th>' .
        ($who == "cn" ? "Customer" : "Worker") .
        "</th><th>Status</th><th>Amount</th><th>Date</th></tr>";
    foreach ($rows as $r) {
        $nm = $r[$who] ?? "—";
        $o .=
            '<tr><td><a href="job.php?id=' .
            $r["id"] .
            '">' .
            e($r["title"]) .
            '</a><br><small class="pd-mute">' .
            e($r["category"]) .
            '</small></td><td><span class="pd-who">' .
            d_av($nm, 28) .
            e($nm) .
            "</span></td><td>" .
            d_pill($r["status"]) .
            "</td><td>" .
            ($r["price"] ? d_money($r["price"]) : "—") .
            "</td><td><small>" .
            e(date("d M", strtotime($r["created"]))) .
            "</small></td></tr>";
    }
    return $o .
        (!$rows
            ? '<tr><td colspan="5" class="pd-mute">Nothing here yet.</td></tr>'
            : "") .
        "</table>";
}
head("Dashboard");
echo d_top("dash.php");
echo '<div class="pd">';
if ($u["role"] == "admin") {
    $T = $pdo
        ->query(
            "SELECT COUNT(*) jobs,COALESCE(SUM(status='completed'),0) done,COALESCE(SUM(CASE WHEN paid=1 AND refunded=0 THEN commission END),0) com,COALESCE(SUM(CASE WHEN paid=1 AND refunded=0 THEN price END),0) col FROM jobs",
        )
        ->fetch();
    $U = $pdo
        ->query(
            "SELECT COALESCE(SUM(role='worker'),0) w,COALESCE(SUM(role='worker' AND verified=1),0) vw,COALESCE(SUM(role='customer'),0) c FROM users",
        )
        ->fetch();
    $rev = [];
    foreach (
        $pdo
            ->query(
                "SELECT DATE_FORMAT(COALESCE(paid_at,created),'%Y-%m') m,SUM(commission) com,SUM(price) col FROM jobs WHERE paid=1 AND refunded=0 GROUP BY m",
            )
            ->fetchAll()
        as $r
    ) {
        $rev[$r["m"]] = $r;
    }
    $pj = [];
    foreach (
        $pdo
            ->query(
                "SELECT DATE_FORMAT(created,'%Y-%m') m,COUNT(*) n,COALESCE(SUM(status='completed'),0) d FROM jobs GROUP BY m",
            )
            ->fetchAll()
        as $r
    ) {
        $pj[$r["m"]] = $r;
    }
    d_head(
        $hi . ", " . $u["name"] . " ",
        "Here is how the platform is doing.",
        '<a class="pd-b dark" href="settlements.php"><span class="material-icons mi">attach_money</span> Settlements</a><a class="pd-b" href="analytics.php"><span class="material-icons mi">trending_up</span> Analytics</a><a class="pd-b" href="dashboard.php">Manage</a>',
    );
    echo '<div class="pd-g4">' .
        d_kpi(
            "Platform revenue (10% fee)",
            d_money($T["com"]),
            "Collected " . d_money($T["col"]),
            '<span class="material-icons mi">payments</span>',
            true,
            d_pct($rev[$cur]["com"] ?? 0, $rev[$prev]["com"] ?? 0),
        ) .
        d_kpi(
            "Jobs",
            (int) $T["jobs"],
            "Completed " .
                ($T["jobs"] ? round(($T["done"] / $T["jobs"]) * 100) : 0) .
                "%",
            '<span class="material-icons mi">assignment</span>',
        ) .
        d_kpi(
            "Workers",
            (int) $U["w"],
            "Verified " . (int) $U["vw"],
            '<span class="material-icons mi">engineering</span>',
        ) .
        d_kpi(
            "Customers",
            (int) $U["c"],
            "Registered",
            '<span class="material-icons mi">people</span>',
        ) .
        "</div>";
    $s1 = [
        [
            "name" => "Platform fee",
            "color" => "#2f5bff",
            "v" => d_series($rev, $mk, "com"),
        ],
        [
            "name" => "Collected",
            "color" => "#22c55e",
            "v" => d_series($rev, $mk, "col"),
        ],
    ];
    $s2 = [
        [
            "name" => "Posted",
            "color" => "#2f5bff",
            "v" => d_series($pj, $mk, "n"),
        ],
        [
            "name" => "Completed",
            "color" => "#22c55e",
            "v" => d_series($pj, $mk, "d"),
        ],
    ];
    echo '<div class="pd-g2"><div class="pd-card"><div class="pd-ct">Revenue</div>' .
        d_legend($s1) .
        d_line($ml, $s1, 600, 230, true) .
        '</div><div class="pd-card"><div class="pd-ct">Jobs: posted vs completed</div>' .
        d_legend($s2) .
        d_line($ml, $s2) .
        "</div></div>";
    $cat = [];
    foreach (
        $pdo
            ->query(
                "SELECT category,COUNT(*) n FROM jobs GROUP BY category ORDER BY n DESC LIMIT 6",
            )
            ->fetchAll()
        as $i => $r
    ) {
        $cat[] = [$r["category"], (int) $r["n"], $PAL[$i]];
    }
    $fn = [
        ["Posted", (int) $T["jobs"]],
        [
            "Received offers",
            (int) d_n($pdo, "SELECT COUNT(DISTINCT job_id) FROM offers"),
        ],
        [
            "Worker assigned",
            (int) d_n(
                $pdo,
                "SELECT COUNT(*) FROM jobs WHERE worker_id IS NOT NULL",
            ),
        ],
        ["Completed", (int) $T["done"]],
        [
            "Paid",
            (int) d_n(
                $pdo,
                "SELECT COUNT(*) FROM jobs WHERE paid=1 AND refunded=0",
            ),
        ],
    ];
    $fr = [];
    foreach ($fn as $f) {
        $fr[] = [
            e($f[0]),
            $f[1],
            $f[1] .
            " · " .
            ($T["jobs"] ? round(($f[1] / $T["jobs"]) * 100) : 0) .
            "%",
        ];
    }
    $tw = [];
    foreach (
        $pdo
            ->query(
                "SELECT u.id,u.name,u.skill,COUNT(j.id) n,(SELECT ROUND(AVG(stars),1) FROM reviews WHERE worker_id=u.id) r FROM users u JOIN jobs j ON j.worker_id=u.id AND j.status='completed' WHERE u.role='worker' GROUP BY u.id,u.name,u.skill ORDER BY n DESC LIMIT 5",
            )
            ->fetchAll()
        as $r
    ) {
        $tw[] = [
            '<span class="pd-who">' .
            d_av($r["name"], 24) .
            '<a href="worker.php?id=' .
            $r["id"] .
            '">' .
            e($r["name"]) .
            "</a></span>",
            (int) $r["n"],
            $r["n"] .
            " jobs" .
            ($r["r"]
                ? " · " .
                    $r["r"] .
                    ' <span class="material-icons mi-xs">star</span>'
                : ""),
        ];
    }
    echo '<div class="pd-g3"><div class="pd-card"><div class="pd-ct">Jobs by category</div>' .
        d_donut($cat, (string) (int) $T["jobs"], "jobs") .
        '</div><div class="pd-card"><div class="pd-ct">Job funnel</div>' .
        d_bars($fr) .
        '</div><div class="pd-card"><div class="pd-ct">Top workers</div>' .
        ($tw
            ? d_bars($tw, "#22c55e")
            : '<p class="pd-mute">No completed jobs yet.</p>') .
        "</div></div>";
    $A = [
        [
            "disputes.php",
            "Open disputes",
            d_n($pdo, "SELECT COUNT(*) FROM disputes WHERE status='open'"),
        ],
        [
            "qr_payments.php",
            "UPI / QR payments to confirm",
            d_n(
                $pdo,
                "SELECT COUNT(*) FROM qr_payments WHERE status='submitted'",
            ),
        ],
        [
            "verifications.php",
            "Worker ID verifications",
            d_n(
                $pdo,
                "SELECT COUNT(*) FROM verifications WHERE status='pending'",
            ),
        ],
        [
            "certificates.php",
            "Certificates to review",
            d_n(
                $pdo,
                "SELECT COUNT(*) FROM certificates WHERE status='pending'",
            ),
        ],
        [
            "complaints.php",
            "Open complaints",
            d_n($pdo, "SELECT COUNT(*) FROM complaints WHERE status='open'"),
        ],
        [
            "settlements.php",
            "Workers waiting for payment (₹)",
            (int) d_n(
                $pdo,
                "SELECT COALESCE(SUM(j.price-j.commission+j.tip),0) FROM jobs j WHERE j.paid=1 AND j.refunded=0 AND j.disputed=0 AND (j.escrow=0 OR j.confirmed=1) AND j.settled=0",
            ),
        ],
    ];
    $al = "";
    foreach ($A as $a) {
        $al .=
            '<a href="' .
            $a[0] .
            '"><span>' .
            e($a[1]) .
            '</span><b class="' .
            ($a[2] ? "" : "ok") .
            '">' .
            ($a[2]
                ? (int) $a[2]
                : '<span class="material-icons mi-xs">verified</span>') .
            "</b></a>";
    }
    $rj = $pdo
        ->query(
            "SELECT j.*,c.name cn,w.name wn FROM jobs j JOIN users c ON c.id=j.customer_id LEFT JOIN users w ON w.id=j.worker_id ORDER BY j.id DESC LIMIT 8",
        )
        ->fetchAll();
    echo '<div class="pd-g2" style="grid-template-columns:1fr 2fr"><div class="pd-card"><div class="pd-ct">Needs attention</div><div class="pd-list">' .
        $al .
        '</div></div><div class="pd-card"><div class="pd-ct">Recent jobs</div><div style="overflow-x:auto">' .
        d_jobs_table($rj) .
        "</div></div></div>";
} elseif ($u["role"] == "worker") {
    $id = $u["id"];
    $cond =
        "worker_id=? AND paid=1 AND refunded=0 AND disputed=0 AND (escrow=0 OR confirmed=1)";
    $E = d_n(
        $pdo,
        "SELECT COALESCE(SUM(price-commission+tip),0) FROM jobs WHERE $cond",
        [$id],
    );
    $P = d_n(
        $pdo,
        "SELECT COALESCE(SUM(price-commission+tip),0) FROM jobs WHERE $cond AND settled=0",
        [$id],
    );
    $mon = [];
    $s = $pdo->prepare(
        "SELECT DATE_FORMAT(COALESCE(paid_at,created),'%Y-%m') m,SUM(price-commission+tip) e,COUNT(*) n FROM jobs WHERE $cond GROUP BY m",
    );
    $s->execute([$id]);
    foreach ($s->fetchAll() as $r) {
        $mon[$r["m"]] = $r;
    }
    $done = (int) d_n(
        $pdo,
        "SELECT COUNT(*) FROM jobs WHERE worker_id=? AND status='completed'",
        [$id],
    );
    $rt = $pdo->prepare(
        "SELECT ROUND(AVG(stars),1) r,COUNT(*) n FROM reviews WHERE worker_id=?",
    );
    $rt->execute([$id]);
    $rt = $rt->fetch();
    $hr2 = $pdo->prepare(
        "SELECT COUNT(*) sent,COALESCE(SUM(j.worker_id=o.worker_id AND j.status<>'cancelled'),0) won FROM offers o JOIN jobs j ON j.id=o.job_id WHERE o.worker_id=?",
    );
    $hr2->execute([$id]);
    $hr2 = $hr2->fetch();
    $stt = [];
    $s = $pdo->prepare(
        "SELECT status,COUNT(*) n FROM jobs WHERE worker_id=? GROUP BY status",
    );
    $s->execute([$id]);
    foreach ($s->fetchAll() as $i => $r) {
        $stt[] = [
            ucfirst(str_replace("_", " ", $r["status"])),
            (int) $r["n"],
            $PAL[$i % 7],
        ];
    }
    d_head(
        $hi . ", " . $u["name"] . " ",
        "Your work and earnings at a glance.",
        '<a class="pd-b blue" href="open_jobs.php"><span class="material-icons mi">lock_open</span> Find work</a><a class="pd-b" href="my_upi.php"><span class="material-icons mi">credit_card</span> ' .
            ($u["upi_id"] ? "My UPI ID" : "Add UPI ID") .
            '</a><a class="pd-b" href="dashboard.php">My jobs</a>',
    );
    if (!validUpi($u["upi_id"] ?? "")) {
        echo '<div class="pd-card" style="margin-bottom:16px;background:#fef3c7;color:#92400e"><span class="material-icons mi-xs">warning</span> Add your UPI ID so customers and the admin can pay you. <a href="my_upi.php">Add now</a></div>';
    }
    echo '<div class="pd-g4">' .
        d_kpi(
            "Your earnings (after 10% fee)",
            d_money($E),
            "Waiting to be paid: " . d_money($P),
            '<span class="material-icons mi">payments</span>',
            true,
            d_pct(
                (float) ($mon[$cur]["e"] ?? 0),
                (float) ($mon[$prev]["e"] ?? 0),
            ),
        ) .
        d_kpi(
            "Jobs completed",
            $done,
            "All time",
            '<span class="material-icons mi-xs">check_circle</span>',
        ) .
        d_kpi(
            "Rating",
            $rt["n"]
                ? $rt["r"] . ' <span class="material-icons mi-xs">star</span>'
                : "New",
            $rt["n"] . " review(s)",
            '<span class="material-icons mi-xs">star</span>',
        ) .
        d_kpi(
            "Hired on",
            $hr2["sent"]
                ? round((100 * $hr2["won"]) / $hr2["sent"]) . "%"
                : "—",
            (int) $hr2["sent"] . " offers sent",
            '<span class="material-icons mi">email</span>',
        ) .
        "</div>";

    // ===== NEW worker widgets (read-only, no database changes) =====
    $wf_all = function ($sql, $args) use ($pdo) {
        try {
            $q = $pdo->prepare($sql);
            $q->execute($args);
            return $q->fetchAll();
        } catch (Exception $x) {
            return [];
        }
    };

    // 1) Earnings snapshot: today / this week / this month / held in escrow
    $wf_t = $wf_w = $wf_m = 0;
    $wf_today = date("Y-m-d");
    $wf_mon = strtotime("monday this week 00:00");
    foreach ($wf_all("SELECT price,commission,tip,paid_at,created FROM jobs WHERE $cond", [$id]) as $r_) {
        $amt = (float) $r_["price"] - (float) $r_["commission"] + (float) $r_["tip"];
        $ts = strtotime((string) ($r_["paid_at"] ?: $r_["created"]));
        if (!$ts) { continue; }
        if (date("Y-m-d", $ts) == $wf_today) { $wf_t += $amt; }
        if ($ts >= $wf_mon) { $wf_w += $amt; }
        if (date("Y-m", $ts) == $cur) { $wf_m += $amt; }
    }
    $wf_hold = 0;
    foreach ($wf_all("SELECT price,commission,tip FROM jobs WHERE worker_id=? AND paid=1 AND refunded=0 AND disputed=0 AND escrow=1 AND confirmed=0", [$id]) as $r_) {
        $wf_hold += (float) $r_["price"] - (float) $r_["commission"] + (float) $r_["tip"];
    }

    // 2) Level progress (same thresholds as level())
    $wf_r = (float) ($rt["r"] ?? 0);
    if ($done < 3) {
        $wf_next = "Bronze"; $wf_need = (3 - $done) . " more completed job(s)";
    } elseif ($done < 10 || $wf_r < 4) {
        $wf_next = "Silver"; $wf_need = max(0, 10 - $done) . " more job(s) and a 4.0+ rating";
    } elseif ($done < 20 || $wf_r < 4.5) {
        $wf_next = "Gold"; $wf_need = max(0, 20 - $done) . " more job(s) and a 4.5+ rating";
    } else {
        $wf_next = ""; $wf_need = "";
    }
    $wf_target = $done < 3 ? 3 : ($done < 10 ? 10 : 20);
    $wf_lp = $wf_next ? min(100, round(($done / $wf_target) * 100)) : 100;

    // 3) Profile completeness
    $wf_items = [
        ["Skill / category set", !empty($u["skill"]), "profile.php"],
        ["UPI ID added", validUpi($u["upi_id"] ?? ""), "my_upi.php"],
        ["ID verified", !empty($u["verified"]), "verify.php"],
        ["Working days set", !empty($u["work_days"]), "profile.php"],
        ["Working hours set", !empty($u["work_from"]) && !empty($u["work_to"]), "profile.php"],
        ["First job completed", $done > 0, "open_jobs.php"],
    ];
    $wf_ok = 0;
    $wf_miss = "";
    foreach ($wf_items as $it) {
        if ($it[1]) { $wf_ok++; }
        else { $wf_miss .= '<a href="' . $it[2] . '"><span>' . e($it[0]) . '</span><b>+</b></a>'; }
    }
    $wf_pc = round(($wf_ok / count($wf_items)) * 100);

    // 4) Rating breakdown
    $wf_st = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
    foreach ($wf_all("SELECT stars FROM reviews WHERE worker_id=?", [$id]) as $r_) {
        $k_ = (int) round((float) $r_["stars"]);
        if (isset($wf_st[$k_])) { $wf_st[$k_]++; }
    }
    $wf_rows = [];
    foreach ($wf_st as $k_ => $n_) {
        $wf_rows[] = [$k_ . ' <span class="material-icons mi-xs">star</span>', $n_, (string) $n_];
    }

    // 5) Offer tracker
    $wf_off = [];
    foreach ($wf_all("SELECT status FROM offers WHERE worker_id=?", [$id]) as $r_) {
        $k_ = ucfirst((string) $r_["status"]);
        $wf_off[$k_] = ($wf_off[$k_] ?? 0) + 1;
    }
    $wf_orows = [];
    foreach ($wf_off as $k_ => $n_) { $wf_orows[] = [e($k_), $n_, (string) $n_]; }

    // 6) Reliability
    $wf_c = ["completed" => 0, "cancelled" => 0, "all" => 0];
    foreach ($wf_all("SELECT status FROM jobs WHERE worker_id=?", [$id]) as $r_) {
        $wf_c["all"]++;
        if (isset($wf_c[$r_["status"]])) { $wf_c[$r_["status"]]++; }
    }
    $wf_fin = $wf_c["completed"] + $wf_c["cancelled"];

    // 7) Repeat customers
    $wf_rc = [];
    foreach ($wf_all("SELECT j.customer_id,c.name cn FROM jobs j JOIN users c ON c.id=j.customer_id WHERE j.worker_id=? AND j.status='completed'", [$id]) as $r_) {
        $k_ = $r_["customer_id"];
        $wf_rc[$k_] = ["n" => ($wf_rc[$k_]["n"] ?? 0) + 1, "name" => $r_["cn"]];
    }
    $wf_rc = array_filter($wf_rc, function ($v) { return $v["n"] > 1; });
    uasort($wf_rc, function ($a, $b) { return $b["n"] <=> $a["n"]; });
    $wf_rl = "";
    foreach (array_slice($wf_rc, 0, 5) as $v) {
        $wf_rl .= '<a href="dashboard.php"><span class="pd-who">' . d_av($v["name"], 24) . e($v["name"]) . '</span><b>' . (int) $v["n"] . ' jobs</b></a>';
    }

    // 8) Schedule clash warning (same 120-minute rule as clash())
    $wf_slots = [];
    foreach ($wf_all("SELECT id,title,slot FROM jobs WHERE worker_id=? AND status IN('assigned','in_progress') AND slot IS NOT NULL", [$id]) as $r_) {
        $wf_slots[] = $r_;
    }
    $wf_clash = "";
    for ($a_ = 0; $a_ < count($wf_slots); $a_++) {
        for ($b_ = $a_ + 1; $b_ < count($wf_slots); $b_++) {
            if (abs(strtotime((string) $wf_slots[$a_]["slot"]) - strtotime((string) $wf_slots[$b_]["slot"])) < 7200) {
                $wf_clash .= '<a href="job.php?id=' . (int) $wf_slots[$a_]["id"] . '"><span>' . e($wf_slots[$a_]["title"]) . ' ↔ ' . e($wf_slots[$b_]["title"]) . '</span><b>!</b></a>';
            }
        }
    }

    // ---- output of the new widgets (every block has its own style and shape) ----
    $wf_lvn = ($done >= 20 && $wf_r >= 4.5) ? "Gold" : (($done >= 10 && $wf_r >= 4) ? "Silver" : ($done >= 3 ? "Bronze" : "Starter"));
    $wf_lvi = ["Gold" => "workspace_premium", "Silver" => "military_tech", "Bronze" => "sports", "Starter" => "rocket_launch"][$wf_lvn];
    $wf_circ = 2 * M_PI * 40;
    $wf_ring = round($wf_circ * (1 - $wf_lp / 100), 2);
    $wf_gl = M_PI * 50;
    $wf_gd = round($wf_gl * $wf_pc / 100, 2);

    // profile chips
    $wf_chips = "";
    foreach ($wf_items as $it) {
        if (!$it[1]) { $wf_chips .= '<a class="chip" href="' . e($it[2]) . '">+ ' . e($it[0]) . '</a>'; }
    }

    // rating bars + stars
    $wf_rbars = "";
    foreach ($wf_st as $k_ => $n_) {
        $pw_ = $rt["n"] ? round(($n_ / $rt["n"]) * 100) : 0;
        $wf_rbars .= '<div class="rb"><span>' . (int) $k_ . '★</span><div class="tr"><i style="width:' . $pw_ . '%"></i></div><b>' . (int) $n_ . '</b></div>';
    }
    $wf_stars = "";
    for ($q_ = 1; $q_ <= 5; $q_++) {
        $wf_stars .= '<span class="material-icons mi-xs" style="color:' . ($q_ <= round($wf_r) ? '#f59e0b' : '#d1d5db') . '">star</span>';
    }

    // offers: stacked bar + legend
    $wf_ocol = ["Pending" => "#f59e0b", "Accepted" => "#22c55e", "Rejected" => "#ef4444"];
    $wf_otot = array_sum($wf_off);
    $wf_oseg = "";
    $wf_oleg = "";
    foreach ($wf_off as $k_ => $n_) {
        $c_ = $wf_ocol[$k_] ?? "#94a3b8";
        $wf_oseg .= '<i style="width:' . round(($n_ / max(1, $wf_otot)) * 100, 1) . '%;background:' . $c_ . '"></i>';
        $wf_oleg .= '<span class="lg"><em style="background:' . $c_ . '"></em>' . e($k_) . ' <b>' . (int) $n_ . '</b></span>';
    }

    // repeat customers as cards
    $wf_rcards = "";
    foreach (array_slice($wf_rc, 0, 6) as $v) {
        $wf_rcards .= '<a class="rc" href="dashboard.php">' . d_av($v["name"], 42) . '<strong>' . e($v["name"]) . '</strong><small>Booked you</small><span class="x">×' . (int) $v["n"] . '</span></a>';
    }

    echo <<<'CSS'
<style>
.wfx{display:grid;gap:16px;margin-bottom:16px}
.wfx.r1{grid-template-columns:1.5fr 1fr 1fr}
.wfx.r2{grid-template-columns:1fr 1.2fr 1fr}
@media(max-width:900px){.wfx.r1,.wfx.r2{grid-template-columns:1fr}}
.wfx-card{position:relative;padding:20px;transition:transform .25s ease,box-shadow .25s ease;overflow:hidden;animation:wfxIn .6s cubic-bezier(.22,1,.36,1) backwards}
.wfx-card:hover{transform:translateY(-6px);box-shadow:0 18px 34px -14px rgba(0,0,0,.35)}
.wfx-card a{text-decoration:none;color:inherit}
.wfx-tt{display:flex;align-items:center;gap:6px;font-weight:700;font-size:.92rem;margin-bottom:12px}
@keyframes wfxIn{from{opacity:0;transform:translateY(14px)}to{opacity:1;transform:none}}

/* 1. EARNINGS: purple gradient, big number, glass tiles */
.wfx-earn{background:linear-gradient(135deg,#2f5bff 0%,#7c3aed 60%,#ec4899 100%);color:#fff;border-radius:28px 28px 28px 6px;box-shadow:0 14px 30px -12px rgba(124,58,237,.6)}
.wfx-earn:before{content:"";position:absolute;right:-40px;top:-40px;width:150px;height:150px;border-radius:50%;background:rgba(255,255,255,.14)}
.wfx-earn .big{font-size:2.3rem;font-weight:800;line-height:1.1}
.wfx-earn .lbl{opacity:.85;font-size:.85rem;margin-bottom:14px}
.wfx-earn .mini{display:grid;grid-template-columns:repeat(3,1fr);gap:8px}
.wfx-earn .mini a{background:rgba(255,255,255,.18);backdrop-filter:blur(6px);border-radius:14px;padding:10px;display:block}
.wfx-earn .mini small{display:block;opacity:.85;font-size:.72rem}
.wfx-earn .mini b{font-size:1rem}

/* 2. LEVEL: dark navy leaf shape with ring */
.wfx-lvl{background:linear-gradient(160deg,#0f172a,#1e293b);color:#fff;border-radius:60px 20px 60px 20px;text-align:center;box-shadow:0 14px 30px -12px rgba(15,23,42,.7)}
.wfx-lvl .wfx-tt{justify-content:center}
.wfx-lvl .ringw{position:relative;width:130px;height:130px;margin:0 auto 10px}
.wfx-lvl svg{width:130px;height:130px}
.wfx-lvl .bg{fill:none;stroke:rgba(255,255,255,.12);stroke-width:9}
.wfx-lvl .fg{fill:none;stroke:#fbbf24;stroke-width:9;stroke-linecap:round;filter:drop-shadow(0 0 6px rgba(251,191,36,.7))}
.wfx-lvl .ct{position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center}
.wfx-lvl .ct .material-icons{font-size:30px;color:#fbbf24}
.wfx-lvl p{margin:0;font-size:.82rem;opacity:.8}

/* 3. PROFILE: dashed card with half-circle gauge and chips */
.wfx-prof{background:#fff;border:2px dashed #22c55e;border-radius:20px;text-align:center}
.wfx-prof svg{width:170px;height:auto}
.wfx-prof .bg{fill:none;stroke:#e5e7eb;stroke-width:10;stroke-linecap:round}
.wfx-prof .fg{fill:none;stroke:#22c55e;stroke-width:10;stroke-linecap:round}
.wfx-prof text{font-size:20px;font-weight:800;fill:#166534}
.wfx-prof .chip{display:inline-block;margin:3px;padding:5px 11px;border-radius:999px;background:#dcfce7;color:#166534;font-size:.78rem;font-weight:600}
.wfx-prof .chip:hover{background:#22c55e;color:#fff}

/* 4. RATING: warm yellow, big score left, bars right, cut corners */
.wfx-rate{background:linear-gradient(180deg,#fffbeb,#fef3c7);border-radius:8px 32px 8px 32px;color:#78350f;border-left:6px solid #f59e0b}
.wfx-rate .row{display:flex;gap:16px;align-items:center}
.wfx-rate .score{text-align:center;min-width:80px}
.wfx-rate .score b{display:block;font-size:2.4rem;line-height:1;font-weight:800}
.wfx-rate .rb{display:flex;align-items:center;gap:6px;font-size:.78rem;margin:3px 0}
.wfx-rate .rb span{width:26px}
.wfx-rate .tr{flex:1;height:8px;border-radius:9px;background:rgba(120,53,15,.12);overflow:hidden}
.wfx-rate .tr i{display:block;height:100%;background:linear-gradient(90deg,#fbbf24,#f59e0b);border-radius:9px}
.wfx-rate .rbs{flex:1}

/* 5. OFFERS: stacked pill bar, left accent */
.wfx-off{background:#faf5ff;border-radius:14px;border-left:8px solid #a855f7;color:#581c87}
.wfx-off .stack{display:flex;height:22px;border-radius:999px;overflow:hidden;background:#e9d5ff;margin-bottom:12px}
.wfx-off .stack i{display:block;height:100%}
.wfx-off .lg{display:inline-flex;align-items:center;gap:5px;margin:3px 10px 3px 0;font-size:.82rem}
.wfx-off .lg em{width:10px;height:10px;border-radius:50%;display:inline-block}

/* 6. RELIABILITY: hexagon badges */
.wfx-rel{background:linear-gradient(135deg,#ecfeff,#cffafe);border-radius:40px;color:#155e75}
.wfx-rel .hx{display:flex;justify-content:space-around;gap:6px}
.wfx-rel .hex{width:88px;height:98px;display:flex;flex-direction:column;align-items:center;justify-content:center;color:#fff;clip-path:polygon(50% 0,100% 25%,100% 75%,50% 100%,0 75%,0 25%);text-align:center}
.wfx-rel .hex b{font-size:1.25rem;line-height:1.1}
.wfx-rel .hex small{font-size:.62rem;opacity:.9;padding:0 6px}

/* 7. REPEAT CUSTOMERS: ticket cards */
.wfx-rep{background:linear-gradient(135deg,#fdf2f8,#ffe4e6);border-radius:24px;color:#9d174d;margin-bottom:16px}
.wfx-rep .rcs{display:flex;gap:12px;overflow-x:auto;padding-bottom:4px}
.wfx-rep .rc{position:relative;flex:0 0 150px;background:#fff;border-radius:18px 18px 18px 4px;padding:14px 10px;text-align:center;box-shadow:0 6px 14px -8px rgba(157,23,77,.5);display:flex;flex-direction:column;align-items:center;gap:4px}
.wfx-rep .rc strong{font-size:.88rem}
.wfx-rep .rc small{opacity:.7;font-size:.72rem}
.wfx-rep .rc .x{position:absolute;top:-8px;right:-6px;background:#ec4899;color:#fff;border-radius:999px;padding:2px 9px;font-weight:800;font-size:.8rem}

/* 8. CLASH ALERT: striped, pulsing */
.wfx-clash{background:repeating-linear-gradient(45deg,#fee2e2,#fee2e2 14px,#fecaca 14px,#fecaca 28px);border:2px solid #ef4444;border-radius:16px;color:#7f1d1d;margin-bottom:16px;animation:wfxPulse 2s infinite}
.wfx-clash .li{display:flex;justify-content:space-between;gap:10px;padding:6px 0;border-top:1px dashed rgba(127,29,29,.35);font-size:.88rem}
@keyframes wfxPulse{0%,100%{box-shadow:0 0 0 0 rgba(239,68,68,.45)}50%{box-shadow:0 0 0 10px rgba(239,68,68,0)}}

/* dark mode */
body.dark .wfx-prof{background:#0f2a1c;border-color:#22c55e}
body.dark .wfx-prof text{fill:#86efac}
body.dark .wfx-prof .bg{stroke:#1f3a2b}
body.dark .wfx-prof .chip{background:#14532d;color:#bbf7d0}
body.dark .wfx-rate{background:linear-gradient(180deg,#2b2108,#3a2c0b);color:#fde68a}
body.dark .wfx-rate .tr{background:rgba(253,230,138,.15)}
body.dark .wfx-off{background:#2a1740;color:#e9d5ff}
body.dark .wfx-off .stack{background:#3b2160}
body.dark .wfx-rel{background:linear-gradient(135deg,#0b2a33,#0e3a46);color:#a5f3fc}
body.dark .wfx-rep{background:linear-gradient(135deg,#3a1226,#4a1630);color:#fbcfe8}
body.dark .wfx-rep .rc{background:#1f1020;color:#fce7f3}
body.dark .wfx-clash{background:repeating-linear-gradient(45deg,#3b1212,#3b1212 14px,#4c1717 14px,#4c1717 28px);color:#fecaca}

/* ===== ANIMATION LAYER (only .wfx blocks) ===== */
.wfx .wfx-card:nth-child(1){animation-delay:.05s}
.wfx .wfx-card:nth-child(2){animation-delay:.2s}
.wfx .wfx-card:nth-child(3){animation-delay:.35s}
.wfx-card:after{content:"";position:absolute;inset:0;pointer-events:none;opacity:0;transition:opacity .3s;background:radial-gradient(200px circle at var(--sx,-300px) var(--sy,-300px),rgba(255,255,255,.28),transparent 60%)}
.wfx-card:hover:after{opacity:1}

/* earnings: moving gradient, floating bubble, shine on tiles */
.wfx-earn{background-size:220% 220%;animation:wfxIn .6s cubic-bezier(.22,1,.36,1) backwards,wfxShift 8s ease-in-out infinite}
@keyframes wfxShift{0%,100%{background-position:0% 50%}50%{background-position:100% 50%}}
.wfx-earn:before{animation:wfxFloat 6s ease-in-out infinite}
@keyframes wfxFloat{0%,100%{transform:translate(0,0) scale(1)}50%{transform:translate(-22px,26px) scale(1.2)}}
.wfx-earn .mini a{position:relative;overflow:hidden}
.wfx-earn .mini a:before{content:"";position:absolute;top:0;left:-80%;width:50%;height:100%;background:linear-gradient(90deg,transparent,rgba(255,255,255,.5),transparent);transform:skewX(-20deg);animation:wfxShine 3.6s infinite}
.wfx-earn .mini a:nth-child(2):before{animation-delay:.6s}
.wfx-earn .mini a:nth-child(3):before{animation-delay:1.2s}
@keyframes wfxShine{0%{left:-80%}55%,100%{left:140%}}

/* level: ring draws itself, icon bobs, stars twinkle */
.wfx-lvl .fg{animation:wfxRing 1.8s cubic-bezier(.22,1,.36,1) .35s backwards}
@keyframes wfxRing{from{stroke-dashoffset:var(--circ)}to{stroke-dashoffset:var(--off)}}
.wfx-lvl .ct .material-icons{animation:wfxBob 2.4s ease-in-out infinite}
@keyframes wfxBob{0%,100%{transform:translateY(0) rotate(0)}50%{transform:translateY(-5px) rotate(-8deg)}}
.wfx-lvl:before{content:"";position:absolute;inset:0;pointer-events:none;background:radial-gradient(2px 2px at 18% 28%,#fff,transparent),radial-gradient(2px 2px at 82% 18%,#fff,transparent),radial-gradient(1.5px 1.5px at 72% 82%,#fff,transparent),radial-gradient(1.5px 1.5px at 28% 76%,#fff,transparent);animation:wfxTw 3s ease-in-out infinite}
@keyframes wfxTw{0%,100%{opacity:.15}50%{opacity:1}}

/* profile: gauge fills, chips pop, soft green glow */
.wfx-prof{animation:wfxIn .6s cubic-bezier(.22,1,.36,1) backwards,wfxGlow 3.2s ease-in-out infinite}
@keyframes wfxGlow{0%,100%{box-shadow:0 0 0 0 rgba(34,197,94,.35)}50%{box-shadow:0 0 0 9px rgba(34,197,94,0)}}
.wfx-prof .fg{animation:wfxGauge 1.6s cubic-bezier(.22,1,.36,1) .45s backwards}
@keyframes wfxGauge{from{stroke-dasharray:0 var(--gl)}to{stroke-dasharray:var(--gd) var(--gl)}}
.wfx-prof .chip{animation:wfxPop .55s cubic-bezier(.34,1.56,.64,1) backwards}
.wfx-prof .chip:nth-child(1){animation-delay:.9s}
.wfx-prof .chip:nth-child(2){animation-delay:1.1s}
.wfx-prof .chip:nth-child(3){animation-delay:1.3s}
.wfx-prof .chip:nth-child(4){animation-delay:1.5s}
.wfx-prof .chip:nth-child(5){animation-delay:1.7s}
.wfx-prof .chip:nth-child(6){animation-delay:1.9s}
@keyframes wfxPop{from{opacity:0;transform:scale(.3)}to{opacity:1;transform:scale(1)}}

/* rating: bars grow, stars twinkle */
.wfx-rate .tr i{transform-origin:left;animation:wfxGrow 1.2s cubic-bezier(.22,1,.36,1) backwards}
.wfx-rate .rb:nth-child(1) i{animation-delay:.4s}
.wfx-rate .rb:nth-child(2) i{animation-delay:.52s}
.wfx-rate .rb:nth-child(3) i{animation-delay:.64s}
.wfx-rate .rb:nth-child(4) i{animation-delay:.76s}
.wfx-rate .rb:nth-child(5) i{animation-delay:.88s}
@keyframes wfxGrow{from{transform:scaleX(0)}to{transform:scaleX(1)}}
.wfx-rate .score .material-icons{animation:wfxTwinkle 2.2s ease-in-out infinite}
.wfx-rate .score .material-icons:nth-of-type(2){animation-delay:.25s}
.wfx-rate .score .material-icons:nth-of-type(3){animation-delay:.5s}
.wfx-rate .score .material-icons:nth-of-type(4){animation-delay:.75s}
.wfx-rate .score .material-icons:nth-of-type(5){animation-delay:1s}
@keyframes wfxTwinkle{0%,100%{transform:scale(1) rotate(0)}50%{transform:scale(1.35) rotate(14deg)}}

/* offers: bar grows, shimmer sweep, pulsing dots */
.wfx-off .stack{position:relative}
.wfx-off .stack i{transform-origin:left;animation:wfxGrow 1.2s cubic-bezier(.22,1,.36,1) .4s backwards}
.wfx-off .stack:after{content:"";position:absolute;top:0;left:-40%;width:40%;height:100%;background:linear-gradient(90deg,transparent,rgba(255,255,255,.6),transparent);animation:wfxSweep 2.8s ease-in-out 1.4s infinite}
@keyframes wfxSweep{0%{left:-40%}100%{left:110%}}
.wfx-off .lg em{animation:wfxDot 1.8s ease-in-out infinite}
@keyframes wfxDot{0%,100%{transform:scale(1)}50%{transform:scale(1.55)}}

/* reliability: hexagons spin in then float */
.wfx-rel .hex{animation:wfxHexIn .8s cubic-bezier(.34,1.56,.64,1) backwards,wfxBob2 3.2s ease-in-out infinite}
.wfx-rel .hex:nth-child(1){animation-delay:.3s,1.1s}
.wfx-rel .hex:nth-child(2){animation-delay:.5s,1.5s}
.wfx-rel .hex:nth-child(3){animation-delay:.7s,1.9s}
@keyframes wfxHexIn{from{opacity:0;transform:rotate(-120deg) scale(.2)}to{opacity:1;transform:none}}
@keyframes wfxBob2{0%,100%{transform:translateY(0)}50%{transform:translateY(-8px)}}

/* repeat customers: cards slide in, badge bounces */
.wfx-rep .rc{transition:transform .2s;animation:wfxSlide .6s cubic-bezier(.22,1,.36,1) backwards}
.wfx-rep .rc:nth-child(1){animation-delay:.3s}
.wfx-rep .rc:nth-child(2){animation-delay:.4s}
.wfx-rep .rc:nth-child(3){animation-delay:.5s}
.wfx-rep .rc:nth-child(4){animation-delay:.6s}
.wfx-rep .rc:nth-child(5){animation-delay:.7s}
.wfx-rep .rc:nth-child(6){animation-delay:.8s}
.wfx-rep .rc:hover{transform:translateY(-5px) rotate(-1.5deg)}
@keyframes wfxSlide{from{opacity:0;transform:translateX(40px)}to{opacity:1;transform:none}}
.wfx-rep .rc .x{animation:wfxBounce 1.6s ease-in-out infinite}
@keyframes wfxBounce{0%,100%{transform:translateY(0)}50%{transform:translateY(-4px)}}

/* clash alert: icon shakes */
.wfx-clash .material-icons{animation:wfxShake 1.6s ease-in-out infinite}
@keyframes wfxShake{0%,60%,100%{transform:rotate(0)}10%,30%,50%{transform:rotate(-14deg)}20%,40%{transform:rotate(14deg)}}

/* respect users who turn animations off */
@media (prefers-reduced-motion:reduce){.wfx-card,.wfx-card *,.wfx-card:before,.wfx-card:after{animation:none!important;transition:none!important}}
</style>
CSS;

    if ($wf_clash) {
        $wf_cl = "";
        for ($a_ = 0; $a_ < count($wf_slots); $a_++) {
            for ($b_ = $a_ + 1; $b_ < count($wf_slots); $b_++) {
                if (abs(strtotime((string) $wf_slots[$a_]["slot"]) - strtotime((string) $wf_slots[$b_]["slot"])) < 7200) {
                    $wf_cl .= '<a class="li" href="job.php?id=' . (int) $wf_slots[$a_]["id"] . '"><span>' . e($wf_slots[$a_]["title"]) . ' ↔ ' . e($wf_slots[$b_]["title"]) . '</span><b>Fix</b></a>';
                }
            }
        }
        echo '<div class="wfx-card wfx-clash"><div class="wfx-tt"><span class="material-icons mi">warning</span> Schedule clash: two jobs are less than 2 hours apart</div>' . $wf_cl . '</div>';
    }

    // row 1: earnings / level / profile
    echo '<div class="wfx r1">'
        . '<div class="wfx-card wfx-earn"><div class="wfx-tt"><span class="material-icons mi">payments</span> Earnings snapshot</div>'
        . '<div class="big cu">' . d_money($wf_m) . '</div><div class="lbl">Earned this month</div>'
        . '<div class="mini"><a href="earnings.php"><small>Today</small><b class="cu">' . d_money($wf_t) . '</b></a>'
        . '<a href="earnings.php"><small>This week</small><b class="cu">' . d_money($wf_w) . '</b></a>'
        . '<a href="earnings.php"><small>In escrow</small><b class="cu">' . d_money($wf_hold) . '</b></a></div></div>'

        . '<div class="wfx-card wfx-lvl"><div class="wfx-tt">Your level</div>'
        . '<div class="ringw"><svg viewBox="0 0 100 100"><circle cx="50" cy="50" r="40" class="bg"/><circle cx="50" cy="50" r="40" class="fg" stroke-dasharray="' . round($wf_circ, 2) . ' ' . round($wf_circ, 2) . '" stroke-dashoffset="' . $wf_ring . '" style="--circ:' . round($wf_circ, 2) . ';--off:' . $wf_ring . '" transform="rotate(-90 50 50)"/></svg>'
        . '<div class="ct"><span class="material-icons">' . $wf_lvi . '</span><b>' . e($wf_lvn) . '</b></div></div>'
        . ($wf_next
            ? '<p>Next: <b>' . e($wf_next) . '</b> · needs ' . e($wf_need) . '</p>'
            : '<p>Top level reached. Great work!</p>')
        . '</div>'

        . '<div class="wfx-card wfx-prof"><div class="wfx-tt" style="justify-content:center">Profile completeness</div>'
        . '<svg viewBox="0 0 120 70"><path d="M10 60 A50 50 0 0 1 110 60" class="bg"/><path d="M10 60 A50 50 0 0 1 110 60" class="fg" stroke-dasharray="' . $wf_gd . ' ' . round($wf_gl, 2) . '" style="--gd:' . $wf_gd . ';--gl:' . round($wf_gl, 2) . '"/><text x="60" y="58" text-anchor="middle">' . (int) $wf_pc . '%</text></svg>'
        . '<div>' . ($wf_chips ?: '<span class="chip"><span class="material-icons mi-xs">verified</span> Profile complete</span>') . '</div></div>'
        . '</div>';

    // row 2: rating / offers / reliability
    echo '<div class="wfx r2">'
        . '<div class="wfx-card wfx-rate"><div class="wfx-tt"><span class="material-icons mi">star</span> Rating breakdown</div>'
        . ($rt["n"]
            ? '<div class="row"><div class="score"><b class="cu">' . e($rt["r"]) . '</b>' . $wf_stars . '<small style="display:block;opacity:.7">' . (int) $rt["n"] . ' review(s)</small></div><div class="rbs">' . $wf_rbars . '</div></div>'
            : '<p style="margin:0;opacity:.8">No reviews yet. Finish a job to get your first rating.</p>')
        . '</div>'

        . '<div class="wfx-card wfx-off"><div class="wfx-tt"><span class="material-icons mi">email</span> Offer tracker</div>'
        . ($wf_otot
            ? '<div class="stack">' . $wf_oseg . '</div><div>' . $wf_oleg . '</div>'
            : '<p style="margin:0;opacity:.8">No offers sent yet. <a href="open_jobs.php"><b>Find work</b></a></p>')
        . '</div>'

        . '<div class="wfx-card wfx-rel"><div class="wfx-tt"><span class="material-icons mi">verified_user</span> Reliability</div><div class="hx">'
        . '<div class="hex" style="background:linear-gradient(160deg,#06b6d4,#0e7490)"><b class="cu">' . ($wf_fin ? round(($wf_c["completed"] / $wf_fin) * 100) . '%' : '—') . '</b><small>Completion</small></div>'
        . '<div class="hex" style="background:linear-gradient(160deg,#f97316,#c2410c)"><b class="cu">' . (int) $wf_c["cancelled"] . '</b><small>Cancelled</small></div>'
        . '<div class="hex" style="background:linear-gradient(160deg,#8b5cf6,#5b21b6)"><b class="cu">' . (int) $wf_c["all"] . '</b><small>Total jobs</small></div>'
        . '</div></div>'
        . '</div>';

    if ($wf_rcards) {
        echo '<div class="wfx-card wfx-rep"><div class="wfx-tt"><span class="material-icons mi">favorite</span> Repeat customers</div><div class="rcs">' . $wf_rcards . '</div></div>';
    }

    echo <<<'WFXJS'
<script>
(function () {
  var cards = document.querySelectorAll(".wfx-card");
  cards.forEach(function (c) {
    c.addEventListener("mousemove", function (e) {
      var r = c.getBoundingClientRect();
      c.style.setProperty("--sx", (e.clientX - r.left) + "px");
      c.style.setProperty("--sy", (e.clientY - r.top) + "px");
    });
  });
  if (window.matchMedia && matchMedia("(prefers-reduced-motion: reduce)").matches) return;
  document.querySelectorAll(".wfx-card .cu").forEach(function (el, i) {
    var full = el.textContent.trim();
    var m = full.match(/^(\D*)([\d,]+(?:\.\d+)?)(\D*)$/);
    if (!m) return;
    var end = parseFloat(m[2].replace(/,/g, ""));
    if (!isFinite(end) || end <= 0) return;
    var dec = (m[2].split(".")[1] || "").length, comma = m[2].indexOf(",") > -1, t0 = null, dur = 1300;
    function fmt(v) {
      var s = v.toFixed(dec);
      if (comma) s = Number(s).toLocaleString("en-IN", { minimumFractionDigits: dec, maximumFractionDigits: dec });
      return m[1] + s + m[3];
    }
    el.textContent = fmt(0);
    function step(t) {
      if (t0 === null) t0 = t;
      var p = Math.min((t - t0) / dur, 1), k = 1 - Math.pow(1 - p, 3);
      el.textContent = fmt(end * k);
      if (p < 1) requestAnimationFrame(step); else el.textContent = full;
    }
    setTimeout(function () { requestAnimationFrame(step); }, 300 + i * 70);
  });
})();
</script>
WFXJS;
    // ===== end of new worker widgets =====

    $s1 = [
        [
            "name" => "Earnings",
            "color" => "#2f5bff",
            "v" => d_series($mon, $mk, "e"),
        ],
    ];
    echo '<div class="pd-g2"><div class="pd-card"><div class="pd-ct">Earnings by month</div>' .
        d_line($ml, $s1, 600, 230, true) .
        '</div><div class="pd-card"><div class="pd-ct">My jobs by status</div>' .
        d_donut($stt, (string) array_sum(array_column($stt, 1)), "jobs") .
        "</div></div>";
    $up = $pdo->prepare(
        "SELECT j.*,c.name cn FROM jobs j JOIN users c ON c.id=j.customer_id WHERE j.worker_id=? AND j.status IN('requested','assigned','in_progress') ORDER BY j.slot IS NULL,j.slot,j.id LIMIT 6",
    );
    $up->execute([$id]);
    $om = $pdo->prepare(
        "SELECT j.*,c.name cn FROM jobs j JOIN users c ON c.id=j.customer_id WHERE j.status='open' AND j.category=? ORDER BY j.urgent DESC,j.id DESC LIMIT 6",
    );
    $om->execute([$u["skill"] ?? ""]);
    echo '<div class="pd-g2"><div class="pd-card"><div class="pd-ct">Upcoming work</div><div style="overflow-x:auto">' .
        d_jobs_table($up->fetchAll()) .
        '</div></div><div class="pd-card"><div class="pd-ct">Open jobs for your skill (' .
        e($u["skill"] ?? "—") .
        ')</div><div style="overflow-x:auto">' .
        d_jobs_table($om->fetchAll()) .
        "</div></div></div>";
} else {
    $id = $u["id"];
    $pc = "customer_id=? AND paid=1 AND refunded=0";
    $S = d_n($pdo, "SELECT COALESCE(SUM(price+tip),0) FROM jobs WHERE $pc", [
        $id,
    ]);
    $act = (int) d_n(
        $pdo,
        "SELECT COUNT(*) FROM jobs WHERE customer_id=? AND status IN('open','requested','assigned','in_progress')",
        [$id],
    );
    $cmp = (int) d_n(
        $pdo,
        "SELECT COUNT(*) FROM jobs WHERE customer_id=? AND status='completed'",
        [$id],
    );
    $mon = [];
    $s = $pdo->prepare(
        "SELECT DATE_FORMAT(COALESCE(paid_at,created),'%Y-%m') m,SUM(price+tip) sp FROM jobs WHERE $pc GROUP BY m",
    );
    $s->execute([$id]);
    foreach ($s->fetchAll() as $r) {
        $mon[$r["m"]] = $r;
    }
    $cat = [];
    $s = $pdo->prepare(
        "SELECT category,COUNT(*) n FROM jobs WHERE customer_id=? GROUP BY category ORDER BY n DESC LIMIT 6",
    );
    $s->execute([$id]);
    foreach ($s->fetchAll() as $i => $r) {
        $cat[] = [$r["category"], (int) $r["n"], $PAL[$i]];
    }
    d_head(
        $hi . ", " . $u["name"] . " ",
        "Your jobs, spending and workers in one place.",
        '<a class="pd-b blue" href="post_job.php">+ Post a job</a><a class="pd-b" href="match.php"><span class="material-icons mi">gps_fixed</span> Smart match</a><a class="pd-b" href="dashboard.php">My jobs</a>',
    );
    echo '<div class="pd-g4">' .
        d_kpi(
            "Total spent",
            d_money($S),
            "On paid jobs",
            '<span class="material-icons mi">credit_card</span>',
            true,
            d_pct(
                (float) ($mon[$cur]["sp"] ?? 0),
                (float) ($mon[$prev]["sp"] ?? 0),
            ),
        ) .
        d_kpi(
            "Active jobs",
            $act,
            "Open or in progress",
            '<span class="material-icons mi">handyman</span>',
        ) .
        d_kpi(
            "Completed jobs",
            $cmp,
            "All time",
            '<span class="material-icons mi-xs">check_circle</span>',
        ) .
        d_kpi(
            "Wallet balance",
            d_money($u["wallet"] ?? 0),
            '<a href="wallet.php">Top up</a>',
            '<span class="material-icons mi">account_balance_wallet</span>',
        ) .
        "</div>";
    $s1 = [
        [
            "name" => "Spending",
            "color" => "#2f5bff",
            "v" => d_series($mon, $mk, "sp"),
        ],
    ];
    echo '<div class="pd-g2"><div class="pd-card"><div class="pd-ct">Spending by month</div>' .
        d_line($ml, $s1, 600, 230, true) .
        '</div><div class="pd-card"><div class="pd-ct">My jobs by category</div>' .
        d_donut($cat, (string) array_sum(array_column($cat, 1)), "jobs") .
        "</div></div>";
    $todo = [];
    $s = $pdo->prepare(
        "SELECT j.id,j.title,COUNT(o.id) n FROM jobs j JOIN offers o ON o.job_id=j.id AND o.status='pending' WHERE j.customer_id=? AND j.status='open' GROUP BY j.id,j.title",
    );
    $s->execute([$id]);
    foreach ($s->fetchAll() as $r) {
        $todo[] = [
            "job.php?id=" . $r["id"],
            $r["title"] . " – " . $r["n"] . " offer(s) to compare",
            $r["n"],
        ];
    }
    $s = $pdo->prepare(
        "SELECT id,title,confirmed,paid FROM jobs WHERE customer_id=? AND status='completed' AND refunded=0 AND (confirmed=0 OR paid=0)",
    );
    $s->execute([$id]);
    foreach ($s->fetchAll() as $r) {
        $todo[] = [
            "job.php?id=" . $r["id"],
            $r["title"] .
            ($r["confirmed"] ? " – ready to pay" : " – confirm the work"),
            "!",
        ];
    }
    $al = "";
    foreach ($todo as $a) {
        $al .=
            '<a href="' .
            e($a[0]) .
            '"><span>' .
            e($a[1]) .
            "</span><b>" .
            e($a[2]) .
            "</b></a>";
    }
    if (!$al) {
        $al =
            '<a href="post_job.php"><span>Nothing waiting for you</span><b class="ok"><span class="material-icons mi-xs">verified</span></b></a>';
    }
    $fv = $pdo->prepare(
        "SELECT u.id,u.name,u.skill FROM favorites f JOIN users u ON u.id=f.worker_id WHERE f.customer_id=? LIMIT 5",
    );
    $fv->execute([$id]);
    $fl = "";
    foreach ($fv->fetchAll() as $r) {
        $fl .=
            '<a href="worker.php?id=' .
            $r["id"] .
            '"><span class="pd-who">' .
            d_av($r["name"], 28) .
            e($r["name"]) .
            '</span><small class="pd-mute">' .
            e($r["skill"]) .
            "</small></a>";
    }
    $rj = $pdo->prepare(
        "SELECT j.*,w.name wn FROM jobs j LEFT JOIN users w ON w.id=j.worker_id WHERE j.customer_id=? ORDER BY j.id DESC LIMIT 6",
    );
    $rj->execute([$id]);
    echo '<div class="pd-g3"><div class="pd-card"><div class="pd-ct">To do</div><div class="pd-list">' .
        $al .
        '</div></div><div class="pd-card"><div class="pd-ct">Favorite workers</div><div class="pd-list">' .
        ($fl ?:
            '<p class="pd-mute">Save workers from their profile with <span class="material-icons mi">favorite</span>️.</p>') .
        "</div></div></div>";
    echo '<div class="pd-card"><div class="pd-ct">Recent jobs</div><div style="overflow-x:auto">' .
        d_jobs_table($rj->fetchAll(), "wn") .
        "</div></div>";
}
echo "</div>";
// Visual-only helpers: count-up numbers, card pointer glow, highlight of the current sidebar link.
// (no data is read or changed here)
echo <<<'JS'
<script>
(function () {
  var reduce = window.matchMedia && matchMedia("(prefers-reduced-motion: reduce)").matches;

  // highlight the current page in the sidebar list
  var here = location.pathname.split("/").pop() || "dash.php";
  document.querySelectorAll("body > nav > div > a[href]").forEach(function (a) {
    if (a.getAttribute("href").split("?")[0] === here) a.classList.add("on");
  });

  // pointer glow on cards
  document.querySelectorAll(".pd-card").forEach(function (c) {
    c.addEventListener("mousemove", function (e) {
      var r = c.getBoundingClientRect();
      c.style.setProperty("--mx", (e.clientX - r.left) + "px");
      c.style.setProperty("--my", (e.clientY - r.top) + "px");
    });
  });

  // count-up for plain numbers such as 12 or ₹4,500 (skipped when the value has icons/links inside)
  if (reduce) return;
  document.querySelectorAll(".pd-kv").forEach(function (el) {
    if (el.children.length) return;
    var m = el.textContent.trim().match(/^(\D*)([\d,]+(?:\.\d+)?)(\D*)$/);
    if (!m) return;
    var end = parseFloat(m[2].replace(/,/g, ""));
    if (!isFinite(end) || end <= 0) return;
    var dec = (m[2].split(".")[1] || "").length, comma = m[2].indexOf(",") > -1;
    var t0 = null, dur = 900;
    function fmt(v) {
      var s = v.toFixed(dec);
      if (comma) s = Number(s).toLocaleString("en-IN", { minimumFractionDigits: dec, maximumFractionDigits: dec });
      return m[1] + s + m[3];
    }
    el.textContent = fmt(0);
    function step(t) {
      if (t0 === null) t0 = t;
      var p = Math.min((t - t0) / dur, 1), e = 1 - Math.pow(1 - p, 3);
      el.textContent = fmt(end * e);
      if (p < 1) requestAnimationFrame(step); else el.textContent = m[0].trim();
    }
    requestAnimationFrame(step);
  });
})();
</script>
JS;
foot();