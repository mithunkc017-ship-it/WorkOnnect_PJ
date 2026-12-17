<?php // Demand heatmap: which areas and services have the most job requests (last 60 days). For workers and admin.
require "config.php";
need();
$u = me();
if ($u["role"] == "customer") {
    header("Location: dashboard.php");
    exit();
}
$m = [];
$tot = [];
$cat = [];
$new = []; // requests in the last 30 days, per area
$pins = []; // GPS requests, rounded to about 1 km so exact addresses are not shown
$MAP_AREA = "Bangalore, Karnataka"; // optional "City, Country" added to area names so the map finds the right place
foreach (
    $pdo
        ->query(
            "SELECT location,category,created>DATE_SUB(NOW(),INTERVAL 30 DAY) AS recent FROM jobs WHERE created>DATE_SUB(NOW(),INTERVAL 60 DAY)",
        )
        ->fetchAll()
    as $r
) {
    $l = strtolower(trim($r["location"]));
    if (preg_match("/^-?\d+(\.\d+)?\s*,\s*-?\d+/", $l)) {
        $l = "gps pin";
    }
    if (preg_match("/^\s*(-?\d+(?:\.\d+)?)\s*,\s*(-?\d+(?:\.\d+)?)/", $r["location"], $g) && abs($g[1]) <= 90 && abs($g[2]) <= 180) {
        $k = round($g[1], 2) . "," . round($g[2], 2);
        $pins[$k][$r["category"]] = ($pins[$k][$r["category"]] ?? 0) + 1;
    }
    $l = substr($l, 0, 25);
    $m[$l][$r["category"]] = ($m[$l][$r["category"]] ?? 0) + 1;
    $tot[$l] = ($tot[$l] ?? 0) + 1;
    $cat[$r["category"]] = ($cat[$r["category"]] ?? 0) + 1;
    $new[$l] = ($new[$l] ?? 0) + (int) $r["recent"];
}
$all = array_sum($tot);
$areas = count($tot);
arsort($tot);
$tot = array_slice($tot, 0, 10, true);
arsort($cat);
$mx = 1;
foreach ($tot as $l => $n) {
    foreach ($m[$l] as $v) {
        $mx = max($mx, $v);
    }
}
$recent = array_sum($new);
$older = $all - $recent;
$change = $older ? round((100 * ($recent - $older)) / $older) : null;
$points = [];
foreach ($tot as $l => $n) {
    if ($l !== "gps pin" && $l !== "") {
        $points[] = ["name" => (string) $l, "ll" => null, "counts" => $m[$l]];
    }
}
foreach ($pins as $k => $c) {
    $points[] = ["name" => "gps pin", "ll" => array_map("floatval", explode(",", $k)), "counts" => $c];
}
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Demand map</title>
<script>
try { document.documentElement.dataset.theme = localStorage.getItem("theme") || ""; } catch (e) {}
if (!document.documentElement.dataset.theme) document.documentElement.dataset.theme = matchMedia("(prefers-color-scheme: light)").matches ? "light" : "dark";
</script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,800&family=Figtree:wght@400;600&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
<style>
:root{--bg:#151233;--panel:#211d4a;--line:#38326e;--ink:#f3f1ff;--mute:#aca6d6;--heat:#ff7a1a;--hot:#ffd23f;--cool:#47d7c4;--accent:#ffd23f;--glow:rgba(122,92,255,.28);color-scheme:dark}
:root[data-theme=light]{--bg:#f5f4fd;--panel:#ffffff;--line:#dcd8f3;--ink:#1b1740;--mute:#5d5785;--cool:#087a6c;--accent:#b84a00;--glow:rgba(255,150,60,.22);color-scheme:light}
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:Figtree,system-ui,sans-serif;background:var(--bg);color:var(--ink);line-height:1.5;min-height:100vh}
.wrap{max-width:1100px;margin:auto;padding:28px 18px 60px}
h1,h2,.big{font-family:"Bricolage Grotesque",Figtree,sans-serif;font-weight:800;line-height:1.05}
h1{font-size:clamp(2.4rem,7vw,4.6rem)}
h2{font-size:1.35rem;margin-bottom:14px}
.mute{color:var(--mute)}
.btn{display:inline-flex;align-items:center;gap:6px;border:1px solid var(--line);background:var(--panel);color:var(--ink);border-radius:99px;padding:9px 16px;font:600 .9rem Figtree,sans-serif;cursor:pointer;text-decoration:none;transition:transform .2s,background .2s}
.btn:hover{transform:translateY(-2px);background:var(--line)}
.btn[aria-pressed=true]{background:var(--heat);border-color:var(--heat);color:#1b0d00}
:focus-visible{outline:3px solid var(--cool);outline-offset:2px}
.material-icons{font-size:20px}
.top{display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:34px}
.hero{display:grid;grid-template-columns:1fr 220px;gap:24px;align-items:center;margin-bottom:30px}
.hero p{margin-top:14px;font-size:1.1rem;max-width:60ch}
.hero b{color:var(--accent)}
.radar{position:relative;width:200px;height:200px;border-radius:50%;justify-self:center;border:1px solid var(--line);background:radial-gradient(circle,transparent 32%,var(--line) 33%,transparent 34%,transparent 65%,var(--line) 66%,transparent 67%)}
.radar::before{content:"";position:absolute;inset:0;border-radius:50%;background:conic-gradient(transparent 270deg,rgba(255,122,26,.7));animation:spin 4s linear infinite}
.radar i{position:absolute;width:12px;height:12px;border-radius:50%;background:var(--hot);animation:ping 2s ease-out infinite}
.stats{display:flex;flex-wrap:wrap;gap:14px 44px;padding:18px 0;border-block:1px solid var(--line);margin-bottom:28px}
.big{font-size:2.3rem;display:block}
.bar-row{display:grid;grid-template-columns:minmax(90px,160px) 1fr 40px;gap:12px;align-items:center;margin:8px 0}
.track{height:12px;background:var(--panel);border-radius:9px;overflow:hidden}
.fill{display:block;height:100%;width:var(--w);border-radius:9px;background:linear-gradient(90deg,var(--heat),var(--hot));transform-origin:left;animation:grow 1s cubic-bezier(.2,.8,.2,1) both}
section{margin-bottom:34px}
.tools{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:12px}
input[type=search]{flex:1;min-width:200px;border:1px solid var(--line);background:var(--panel);color:var(--ink);border-radius:99px;padding:10px 18px;font:inherit}
.scroll{overflow-x:auto;background:var(--panel);border-radius:18px;padding:8px}
table{width:100%;border-collapse:separate;border-spacing:4px}
th{font-weight:600;color:var(--mute);padding:6px;white-space:nowrap}
th button{all:unset;cursor:pointer}
th button:focus-visible{outline:3px solid var(--cool)}
td{text-align:center;padding:11px 8px;border-radius:10px;min-width:64px;transition:transform .15s,opacity .2s}
td.cell{background:rgba(255,122,26,var(--a));animation:heat .6s ease backwards;animation-delay:var(--d)}
td.cell:hover{transform:scale(1.12);box-shadow:0 0 18px rgba(255,210,63,.6)}
td.name{text-align:left;font-weight:600;cursor:pointer;white-space:nowrap}
td.name button{all:unset;cursor:pointer}
td.name button:focus-visible{outline:3px solid var(--cool)}
.dim{opacity:.25}
.up{color:var(--cool);font-size:.8rem}
dialog{margin:auto;width:min(440px,92vw);background:var(--panel);color:var(--ink);border:1px solid var(--line);border-radius:22px;padding:24px}
dialog[open]{animation:pop .3s ease}
dialog::backdrop{background:rgba(8,6,24,.75);backdrop-filter:blur(4px)}
@keyframes spin{to{transform:rotate(360deg)}}
@keyframes ping{0%{box-shadow:0 0 0 0 rgba(255,210,63,.8)}100%{box-shadow:0 0 0 18px rgba(255,210,63,0)}}
@keyframes grow{from{transform:scaleX(0)}}
@keyframes heat{from{opacity:0;transform:scale(.6)}}
@keyframes pop{from{opacity:0;transform:translateY(20px) scale(.95)}}
@media(max-width:650px){.hero{grid-template-columns:1fr}.radar{display:none}}
@media(prefers-reduced-motion:reduce){*,*::before{animation:none!important;transition:none!important}}
body{background:radial-gradient(900px 500px at 85% -5%,var(--glow),transparent 70%) var(--bg);transition:background-color .35s,color .35s}
.hero{grid-template-columns:1fr}
.back{display:inline-flex;align-items:center;gap:12px;padding:6px 22px 6px 6px;border-radius:99px;background:var(--panel);border:1px solid var(--line);color:var(--ink);text-decoration:none;font-weight:600;box-shadow:0 8px 24px var(--glow);transition:transform .25s,box-shadow .25s}
.back span:first-child{display:grid;place-items:center;width:38px;height:38px;border-radius:50%;background:linear-gradient(135deg,var(--heat),var(--hot));color:#1b0d00;transition:transform .25s}
.back:hover{transform:translateY(-2px);box-shadow:0 12px 30px rgba(255,122,26,.4)}
.back:hover span:first-child{transform:translateX(-4px) rotate(-8deg)}
.actions{display:flex;gap:10px;align-items:center;flex-wrap:wrap}
.switch{position:relative;width:74px;height:40px;border-radius:99px;border:1px solid var(--line);background:var(--panel);cursor:pointer}
.switch span{position:absolute;top:4px;left:4px;display:grid;place-items:center;width:30px;height:30px;border-radius:50%;background:#6f5cff;color:#fff;transition:transform .4s cubic-bezier(.3,1.5,.5,1),background .3s}
[data-theme=light] .switch span{transform:translateX(34px);background:#ffb020;color:#1b0d00}
.stats{border:1px solid var(--line);background:var(--panel);border-radius:22px;padding:20px 26px;box-shadow:0 14px 40px var(--glow)}
#geo{height:clamp(320px,55vh,520px);border-radius:22px;border:1px solid var(--line);overflow:hidden;box-shadow:0 18px 50px var(--glow);z-index:0;background:var(--panel)}
[data-theme=dark] .leaflet-tile{filter:invert(1) hue-rotate(195deg) brightness(.9) contrast(.9)}
.spot{animation:breathe 2.4s ease-in-out infinite}
.leaflet-tooltip{font:600 13px Figtree,sans-serif}
td.cell.strong{color:#1b0d00;font-weight:600}
@keyframes breathe{50%{fill-opacity:.3;stroke-width:8}}
</style>
</head>
<body>
<main class="wrap">
<nav class="top">
  <a class="back" href="dashboard.php"><span class="material-icons" aria-hidden="true">arrow_back</span>Back to dashboard</a>
  <div class="actions">
    <?php if ($tot): ?><button class="btn" id="csv"><span class="material-icons">download</span>Download CSV</button><?php endif; ?>
    <button class="switch" id="theme" aria-label="Light mode"><span class="material-icons" aria-hidden="true">dark_mode</span></button>
  </div>
</nav>

<header class="hero">
  <div>
    <h1>Demand map</h1>
    <?php if ($tot): ?>
    <p>In the last 60 days, the busiest area was <b><?= e(key($tot)) ?></b> and the most requested service was <b><?= e(key($cat)) ?></b>.</p>
    <?php else: ?>
    <p>No jobs yet. New requests from the last 60 days will appear here.</p>
    <?php endif; ?>
  </div>
</header>

<?php if ($tot): ?>
<div class="stats">
  <div><span class="big" data-count="<?= $all ?>"><?= $all ?></span><span class="mute">job requests</span></div>
  <div><span class="big" data-count="<?= $areas ?>"><?= $areas ?></span><span class="mute">areas with requests</span></div>
  <div><span class="big" data-count="<?= $recent ?>"><?= $recent ?></span><span class="mute">in the last 30 days</span></div>
  <div><span class="big"><?= $change === null ? "New" : ($change > 0 ? "+" : "") . $change . "%" ?></span><span class="mute">compared with the 30 days before</span></div>
</div>

<section>
  <h2>Where the requests are</h2>
  <div id="geo" role="region" aria-label="Map of job requests"></div>
  <p class="mute" id="geostatus" role="status" style="margin-top:8px">Loading map…</p>
</section>

<section>
  <h2>Most requested services</h2>
  <?php
  $top = max($cat);
  foreach (array_slice($cat, 0, 5, true) as $c => $n): ?>
  <div class="bar-row"><span><?= e($c) ?></span><span class="track"><span class="fill" style="--w:<?= round((100 * $n) / $top) ?>%"></span></span><b><?= $n ?></b></div>
  <?php endforeach; ?>
</section>

<section>
  <h2>Requests by area</h2>
  <div class="tools">
    <input type="search" id="q" placeholder="Search an area" aria-label="Search an area">
  </div>
  <div class="tools" aria-label="Highlight a service">
    <?php $i = 0;
    foreach ($CATS as $c): $i++; ?>
    <button class="btn chip" aria-pressed="false" data-col="<?= $i ?>"><?= e($c) ?></button>
    <?php endforeach; ?>
  </div>
  <div class="scroll">
    <table id="map">
      <thead><tr>
        <th><button data-sort="0">Area</button></th>
        <?php $i = 0;
        foreach ($CATS as $c): $i++; ?><th><button data-sort="<?= $i ?>"><?= e($c) ?></button></th><?php endforeach; ?>
        <th><button data-sort="<?= $i + 1 ?>">Total</button></th>
      </tr></thead>
      <tbody>
      <?php $row = 0;
      foreach ($tot as $l => $n):
          $up = 2 * ($new[$l] ?? 0) > $n; ?>
        <tr>
          <td class="name"><button><?= e($l) ?></button><?php if ($up): ?> <span class="up" title="More requests in the last 30 days than the 30 before">▲ rising</span><?php endif; ?></td>
          <?php $col = 0;
          foreach ($CATS as $c):
              $v = $m[$l][$c] ?? 0;
              $a = $v ? round(0.15 + (0.75 * $v) / $mx, 2) : 0;
              $delay = ($row + $col++) * 0.04; ?>
          <td class="cell<?= $a > 0.6 ? " strong" : "" ?>" style="--a:<?= $a ?>;--d:<?= $delay ?>s"><?= $v ?: "" ?></td>
          <?php endforeach; ?>
          <td><b><?= $n ?></b></td>
        </tr>
      <?php $row++;
      endforeach; ?>
      </tbody>
    </table>
  </div>
  <p class="mute" id="none" hidden>No area matches your search. Try a shorter name.</p>
  <p class="mute" style="margin-top:12px">Darker means more requests. Select an area for its breakdown, or a column heading to sort. Workers: go where demand is high. Admin: find areas that need more workers.</p>
</section>

<dialog id="info" aria-labelledby="title">
  <h2 id="title"></h2>
  <div id="body"></div>
  <form method="dialog" style="margin-top:18px"><button class="btn">Close</button></form>
</dialog>
<?php endif; ?>
</main>

<script>
(() => {
  const btn = document.getElementById("theme");
  const show = () => {
    const light = document.documentElement.dataset.theme === "light";
    btn.setAttribute("aria-pressed", light);
    btn.firstChild.textContent = light ? "light_mode" : "dark_mode";
  };
  btn.addEventListener("click", () => {
    const next = document.documentElement.dataset.theme === "light" ? "dark" : "light";
    document.documentElement.dataset.theme = next;
    try { localStorage.setItem("theme", next); } catch (e) {}
    show();
  });
  show();
})();

(() => {
  const table = document.getElementById("map");
  if (!table) return;
  const tbody = table.tBodies[0];
  const rows = [...tbody.rows];
  const heads = [...table.tHead.rows[0].cells].map(c => c.textContent.trim());
  const name = r => r.cells[0].querySelector("button").textContent;
  const num = (r, i) => Number(r.cells[i].textContent) || 0;

  // Count-up numbers
  if (!matchMedia("(prefers-reduced-motion: reduce)").matches) {
    document.querySelectorAll("[data-count]").forEach(el => {
      const end = +el.dataset.count, start = performance.now();
      const step = t => {
        const p = Math.max(0, Math.min((t - start) / 900, 1));
        el.textContent = Math.round(end * p);
        if (p < 1) requestAnimationFrame(step);
      };
      requestAnimationFrame(step);
    });
  }

  // Search
  document.getElementById("q").addEventListener("input", e => {
    const q = e.target.value.trim().toLowerCase();
    let shown = 0;
    rows.forEach(r => { r.hidden = !name(r).includes(q); if (!r.hidden) shown++; });
    document.getElementById("none").hidden = shown > 0;
  });

  // Sort
  const sort = i => rows.sort((a, b) => i ? num(b, i) - num(a, i) : name(a).localeCompare(name(b)))
    .forEach(r => tbody.appendChild(r));
  table.tHead.addEventListener("click", e => {
    const b = e.target.closest("[data-sort]");
    if (b) sort(+b.dataset.sort);
  });

  // Highlight one service and rank areas by it
  const chips = [...document.querySelectorAll(".chip")];
  chips.forEach(chip => chip.addEventListener("click", () => {
    const on = chip.getAttribute("aria-pressed") !== "true";
    chips.forEach(c => c.setAttribute("aria-pressed", "false"));
    chip.setAttribute("aria-pressed", on);
    const col = +chip.dataset.col;
    rows.forEach(r => [...r.cells].forEach((c, i) =>
      c.classList.toggle("dim", on && i > 0 && i < heads.length - 1 && i !== col)));
    sort(on ? col : heads.length - 1);
  }));

  // Area breakdown (table and map)
  const dialog = document.getElementById("info");
  const breakdown = (title, items) => {
    items = items.filter(x => x[1]).sort((a, b) => b[1] - a[1]);
    document.getElementById("title").textContent = title;
    const body = document.getElementById("body");
    body.replaceChildren();
    items.forEach(([h, v]) => {
      const row = document.createElement("div");
      row.className = "bar-row";
      row.innerHTML = '<span></span><span class="track"><span class="fill"></span></span><b></b>';
      row.firstChild.textContent = h;
      row.querySelector(".fill").style.setProperty("--w", (100 * v / items[0][1]) + "%");
      row.lastChild.textContent = v;
      body.appendChild(row);
    });
    dialog.showModal();
  };
  tbody.addEventListener("click", e => {
    const cell = e.target.closest("td.name");
    if (!cell) return;
    const r = cell.parentElement;
    breakdown(name(r), heads.slice(1, -1).map((h, i) => [h, num(r, i + 1)]));
  });

  // Real map
  const points = <?= json_encode($points, JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE) ?>;
  const region = <?= json_encode($MAP_AREA, JSON_HEX_TAG) ?>;
  const status = document.getElementById("geostatus");
  if (window.L) {
    const map = L.map("geo", { scrollWheelZoom: false }).setView([20, 0], 2);
    L.tileLayer("https://tile.openstreetmap.org/{z}/{x}/{y}.png", {
      maxZoom: 18,
      attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
    }).addTo(map);
    const layer = L.layerGroup().addTo(map);

    const draw = () => {
      layer.clearLayers();
      const chip = chips.find(c => c.getAttribute("aria-pressed") === "true");
      const service = chip ? chip.textContent.trim() : null;
      const q = document.getElementById("q").value.trim().toLowerCase();
      const shown = points.filter(p => p.ll && p.name.includes(q))
        .map(p => [p, service ? (p.counts[service] || 0) : Object.values(p.counts).reduce((a, b) => a + b, 0)])
        .filter(x => x[1]);
      const max = Math.max(1, ...shown.map(x => x[1]));
      shown.forEach(([p, n]) => {
        const label = document.createElement("span");
        label.textContent = p.name + ": " + n + (n === 1 ? " request" : " requests");
        L.circleMarker(p.ll, {
          radius: 10 + 22 * Math.sqrt(n / max), className: "spot", weight: 2,
          color: "#ff7a1a", fillColor: n / max > 0.6 ? "#ff3d2e" : "#ffb020", fillOpacity: 0.65
        }).bindTooltip(label).on("click", () => breakdown(p.name, Object.entries(p.counts))).addTo(layer);
      });
      return shown.map(x => x[0].ll);
    };
    const fit = () => { const ll = draw(); if (ll.length) map.fitBounds(ll, { padding: [40, 40], maxZoom: 13 }); };
    chips.forEach(c => c.addEventListener("click", draw));
    document.getElementById("q").addEventListener("input", draw);

    // Look up area names one per second (OpenStreetMap usage limit) and remember the answers
    (async () => {
      let cache = {};
      try { cache = JSON.parse(localStorage.getItem("geo") || "{}"); } catch (e) {}
      let missing = 0;
      fit();
      for (const p of points.filter(p => !p.ll)) {
        const query = region ? p.name + ", " + region : p.name;
        if (!(query in cache)) {
          status.textContent = "Finding " + p.name + " on the map…";
          try {
            const res = await fetch("https://nominatim.openstreetmap.org/search?format=jsonv2&limit=1&q=" + encodeURIComponent(query));
            if (!res.ok) throw new Error(res.status);
            const hit = (await res.json())[0];
            cache[query] = hit ? [+hit.lat, +hit.lon] : null;
            try { localStorage.setItem("geo", JSON.stringify(cache)); } catch (e) {}
          } catch (e) {}
          await new Promise(done => setTimeout(done, 1100));
        }
        p.ll = cache[query] || null;
        if (!p.ll) missing++;
        fit();
      }
      status.textContent = "Bigger circles mean more requests. Select a circle for its breakdown." +
        (missing ? " Areas not found on the map: " + missing + ". They are still in the table." : "");
    })();
  } else {
    status.textContent = "The map could not load. Check your connection and reload the page.";
  }

  // CSV export of the rows on screen
  document.getElementById("csv").addEventListener("click", () => {
    const safe = s => '"' + String(s).replace(/^[=+\-@]/, "'$&").replace(/"/g, '""') + '"';
    const lines = [heads, ...[...tbody.rows].filter(r => !r.hidden).map(r =>
      [name(r), ...[...r.cells].slice(1).map((c, i) => num(r, i + 1))])];
    const url = URL.createObjectURL(new Blob(["\ufeff" + lines.map(l => l.map(safe).join(",")).join("\r\n")], { type: "text/csv" }));
    const a = Object.assign(document.createElement("a"), { href: url, download: "demand-map.csv" });
    a.click();
    URL.revokeObjectURL(url);
  });
})();
</script>
</body>
</html>