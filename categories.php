<?php // Admin: add / delete service categories
require "config.php";
need("admin");
if (isset($_POST["add"]) && trim($_POST["add"]) !== "") {
    $pdo->prepare("INSERT IGNORE INTO categories(name)VALUES(?)")->execute([
        trim($_POST["add"]),
    ]);
}
if (isset($_POST["del"])) {
    $pdo->prepare("DELETE FROM categories WHERE name=?")->execute([
        $_POST["del"],
    ]);
}
if ($_POST) {
    header("Location: categories.php");
    exit();
}
head("Categories");
echo d_top("categories.php");
?>
<style>
.ct { --blue:#2563eb; --ink:#1e293b; --mut:#64748b; --line:#e5e9f2; --card:#fff; --soft:#f1f5f9; }
body.dark .ct { --ink:#e2e8f0; --mut:#94a3b8; --line:#2e3350; --card:#1f2233; --soft:#2a2e47; }
.ct h2.ct-title { display:flex; align-items:center; gap:10px; margin:0 0 18px; padding:20px 24px; border:0; border-radius:16px;
  background:var(--blue); color:#fff; font-size:1.35rem; box-shadow:0 10px 24px -12px rgba(37,99,235,.7); animation:ctUp .5s ease both; }
.ct-title .material-icons { color:#fff; }
.ct-title small { margin-left:auto; padding:4px 12px; border-radius:999px; background:rgba(255,255,255,.2); font-size:.85rem; }
.ct .ct-bar { display:flex; flex-wrap:wrap; gap:10px; margin:0 0 6px; padding:0; background:none; border:0; box-shadow:none; max-width:none; }
.ct input { flex:1; min-width:200px; width:auto; margin:0; padding:12px 14px; border:1px solid var(--line); border-radius:11px; background:var(--card); color:var(--ink); }
.ct input:focus { outline:0; border-color:var(--blue); box-shadow:0 0 0 3px rgba(37,99,235,.2); }
.ct button { display:inline-flex; align-items:center; justify-content:center; gap:6px; width:auto; margin:0; padding:10px 18px; border:0; border-radius:11px;
  background:var(--blue); color:#fff; font:inherit; font-weight:700; cursor:pointer; box-shadow:none; transition:transform .2s, background .2s, color .2s; }
.ct button:hover { transform:translateY(-1px); }
.ct button:focus-visible { outline:3px solid rgba(37,99,235,.4); outline-offset:2px; }
.ct button .material-icons { font-size:18px; color:inherit; }
.ct-hint { min-height:1.3em; margin:0 0 12px; font-size:.85rem; color:#d97706; }
.ct .ct-search { width:100%; box-sizing:border-box; margin-bottom:14px; }
.ct-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(210px,1fr)); gap:14px; }
.ct-item { display:flex; align-items:center; gap:12px; padding:14px; background:var(--card); border:1px solid var(--line); border-radius:16px; color:var(--ink);
  animation:ctUp .45s ease both; transition:transform .2s, border-color .2s; }
.ct-item:hover { transform:translateY(-3px); border-color:var(--blue); }
.ct-av { flex:none; width:42px; height:42px; display:grid; place-items:center; border-radius:12px; background:rgba(37,99,235,.13); color:var(--blue); font-weight:800; font-size:1.15rem; }
.ct-name { flex:1; font-weight:700; overflow-wrap:anywhere; }
.ct-item form { margin:0; padding:0; background:none; border:0; box-shadow:none; }
.ct .ct-item button { padding:8px 10px; background:rgba(220,38,38,.12); color:#dc2626; font-size:.85rem; }
.ct .ct-item button.sure { background:#dc2626; color:#fff; }
.ct-empty { padding:30px; text-align:center; color:var(--mut); }
.ct [hidden] { display:none !important; }
@keyframes ctUp { from{opacity:0; transform:translateY(14px)} to{opacity:1; transform:none} }
@media (prefers-reduced-motion:reduce) { .ct * { animation:none !important; transition:none !important; } }
/* category cards: name on its own line so nothing can squeeze it */
html body .ct .ct-grid { display:grid !important; grid-template-columns:repeat(auto-fill,minmax(190px,1fr)) !important; gap:16px; }
html body .ct .ct-item { display:flex !important; flex-direction:column !important; align-items:center !important; gap:12px; padding:22px 14px 16px; text-align:center; border-top:4px solid var(--blue); }
html body .ct .ct-av { width:56px; height:56px; font-size:1.5rem; border-radius:16px; background:linear-gradient(135deg,#2563eb,#6366f1); color:#fff !important; }
html body .ct .ct-name { display:block !important; flex:none !important; width:100%; font-size:1.1rem !important; line-height:1.35; font-weight:700;
  color:var(--ink) !important; -webkit-text-fill-color:var(--ink) !important; visibility:visible !important; opacity:1 !important; }
html body .ct .ct-item form { display:block !important; width:100% !important; margin:auto 0 0 !important; padding:0 !important; }
html body .ct .ct-item button { width:100% !important; }
html body .ct .ct-item { padding:0 0 16px; overflow:hidden; border-top:0; }
html body .ct .ct-item form { padding:0 14px !important; box-sizing:border-box; }
.ct-pic { position:relative; width:100%; height:130px; display:grid; place-items:center; overflow:hidden; background:linear-gradient(135deg,#2563eb,#6366f1); }
.ct-pic .material-icons { font-size:54px; color:#fff; }
.ct-pic img { position:absolute; inset:0; width:100%; height:100%; margin:0; object-fit:cover; transition:transform .35s; }
.ct-pic img[hidden] { display:none; }
.ct-item:hover .ct-pic img { transform:scale(1.07); }
.ct-name { padding:0 12px; box-sizing:border-box; }
.ct-credit { margin:14px 0 0; font-size:.8rem; color:var(--mut); }
</style>

<div class="ct">
<h2 class="ct-title"><span class="material-icons">handyman</span> Service Categories <small><?= count($CATS) ?> total</small></h2>
<form method="post" class="ct-bar">
  <input name="add" id="ctAdd" placeholder="New service (e.g. Welder)" aria-label="New service name" required>
  <button><span class="material-icons">add</span>Add</button>
</form>
<p class="ct-hint" id="ctHint" aria-live="polite"></p>
<input class="ct-search" id="ctSearch" type="search" placeholder="Search categories" aria-label="Search categories">
<div class="ct-grid">
<?php foreach (array_values($CATS) as $i => $c) {
    // icon shown until the photo loads (or if no photo is found)
    $icon = "work";
    foreach ([
        "electric" => "electrical_services", "plumb" => "plumbing", "carpent|wood" => "carpenter", "paint" => "format_paint",
        "clean|maid" => "cleaning_services", "driv" => "directions_car", "mechanic|repair" => "build", "\\bac\\b|cool" => "ac_unit",
        "cook|chef" => "restaurant", "garden" => "yard", "tutor|teach" => "school", "secur|guard" => "security",
        "weld|mason|construct" => "construction", "pest" => "pest_control", "photo" => "photo_camera", "beaut|salon|barber|tailor" => "content_cut",
    ] as $k => $v) {
        if (preg_match("/" . $k . "/i", $c)) {
            $icon = $v;
            break;
        }
    }
    // your own picture (images/categories/name.jpg) is used first
    $file = "images/categories/" . trim(preg_replace("/[^a-z0-9]+/", "-", strtolower($c)), "-") . ".jpg";
    $own = is_file(__DIR__ . "/" . $file) ? $file : "";
    echo '<div class="ct-item" data-name="' . e($c) . '" style="animation-delay:' . min($i * 0.04, 0.8) . 's">' .
        '<div class="ct-pic" data-job="' . e($c) . '"><span class="material-icons">' . $icon . '</span><img alt="" ' . ($own ? 'src="' . e($own) . '"' : "hidden") . '></div><span class="ct-name">' . e($c) . '</span>' .
        '<form method="post"><input type="hidden" name="del" value="' . e($c) .
        '"><button class="ct-del" aria-label="Remove ' . e($c) . '"><span class="material-icons">delete</span><span>Remove</span></button></form></div>';
} ?>
</div>
<p class="ct-credit">Photos are looked up on Wikipedia. Click a photo to see its source.</p>
<p class="ct-empty" id="ctNone" hidden>No category matches your search.</p>
</div>

<script>
(function () {
  var items = [].slice.call(document.querySelectorAll(".ct-item"));
  var search = document.getElementById("ctSearch"), add = document.getElementById("ctAdd");
  function low(s) { return s.trim().toLowerCase(); }
  search.addEventListener("input", function () {
    var q = low(search.value), shown = 0;
    items.forEach(function (el) {
      el.hidden = low(el.dataset.name).indexOf(q) === -1;
      if (!el.hidden) shown++;
    });
    document.getElementById("ctNone").hidden = shown > 0;
  });
  add.addEventListener("input", function () {
    var v = low(add.value);
    var found = items.some(function (el) { return low(el.dataset.name) === v; });
    document.getElementById("ctHint").textContent = found ? "This category is already in the list." : "";
  });
  // job photos: looked up by the category name, then remembered in this browser
  var titles = { "ac technician": "Air conditioning", "driver": "Chauffeur", "cleaner": "Cleaner", "mechanic": "Auto mechanic", "painter": "House painter and decorator" };
  function showPhoto(box, data) {
    var img = box.querySelector("img");
    img.onload = function () { img.hidden = false; };
    img.src = data.src;
    box.style.cursor = "pointer";
    box.title = "Photo source: Wikipedia";
    box.onclick = function () { window.open(data.page, "_blank", "noopener"); };
  }
  document.querySelectorAll(".ct-pic").forEach(function (box) {
    if (box.querySelector("img").hasAttribute("src")) return; // your own picture
    var name = low(box.dataset.job), key = "jobpic:" + name;
    try { var saved = JSON.parse(localStorage.getItem(key)); if (saved) { showPhoto(box, saved); return; } } catch (e) {}
    fetch("https://en.wikipedia.org/w/api.php?action=query&format=json&origin=*&generator=search&gsrlimit=5&prop=pageimages|info&inprop=url&piprop=thumbnail&pithumbsize=500&gsrsearch=" +
        encodeURIComponent(titles[name] || box.dataset.job))
      .then(function (r) { return r.json(); })
      .then(function (j) {
        var all = (j.query || {}).pages || {};
        var hit = Object.keys(all).map(function (k) { return all[k]; })
          .sort(function (a, b) { return a.index - b.index; })
          .filter(function (p) { return p.thumbnail; })[0];
        if (!hit) return;
        var data = { src: hit.thumbnail.source, page: hit.fullurl };
        try { localStorage.setItem(key, JSON.stringify(data)); } catch (e) {}
        showPhoto(box, data);
      })
      .catch(function () {}); // offline: the icon stays
  });

  // first click asks, second click removes
  document.querySelectorAll(".ct-del").forEach(function (b) {
    var label = b.lastElementChild, timer;
    b.addEventListener("click", function (e) {
      if (b.classList.contains("sure")) return;
      e.preventDefault();
      b.classList.add("sure");
      label.textContent = "Confirm";
      timer = setTimeout(function () { b.classList.remove("sure"); label.textContent = "Remove"; }, 3000);
    });
  });
})();
</script>
<?php foot();