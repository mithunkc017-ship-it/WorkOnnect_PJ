/* Workonnect homepage - motion layer. Safe to load after landing.js; every block checks that its element exists. */
(function () {
  "use strict";
  var reduce = window.matchMedia && matchMedia("(prefers-reduced-motion: reduce)").matches;
  var fine = window.matchMedia && matchMedia("(hover: hover) and (pointer: fine)").matches;
  var saver = navigator.connection && navigator.connection.saveData;
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  function store(k, v) { try { if (v === undefined) return sessionStorage.getItem(k); sessionStorage.setItem(k, v); } catch (e) {} return null; }

  /* toast (small confirmation message) */
  var toastT;
  function toast(msg) {
    var t = $(".wm-toast"); if (!t) return;
    t.textContent = msg; t.classList.add("is-on");
    clearTimeout(toastT); toastT = setTimeout(function () { t.classList.remove("is-on"); }, 2600);
  }

  /* 1. Scroll progress bar */
  var pb = $(".wm-progress");
  if (pb) {
    var tick = false;
    var upd = function () {
      var h = document.documentElement.scrollHeight - innerHeight;
      pb.style.transform = "scaleX(" + (h > 0 ? Math.min(1, scrollY / h) : 0) + ")";
      tick = false;
    };
    addEventListener("scroll", function () { if (!tick) { tick = true; requestAnimationFrame(upd); } }, { passive: true });
    upd();
  }

  /* 2. Hero background video playlist (two players cross-fade through every clip in media/videos) */
  var wrap = $(".wm-vwrap"), ctl = $(".wm-vctl");
  if (wrap) {
    var vids = $$(".wm-video", wrap), list = [];
    try { list = JSON.parse(wrap.getAttribute("data-list") || "[]"); } catch (e) {}
    if (reduce || saver || !list.length) {
      wrap.remove(); if (ctl) ctl.remove();
    } else {
      var cur = 0, idx = 0, switching = false, userPaused = false, fails = 0, MAXSEC = 11;
      vids.forEach(function (v) { v.loop = list.length === 1; });
      var start = vids[0];
      start.addEventListener("playing", function once() { start.classList.add("is-on"); start.removeEventListener("playing", once); });
      start.addEventListener("error", function () { wrap.remove(); if (ctl) ctl.remove(); });
      start.src = list[0]; start.load();
      var p0 = start.play(); if (p0 && p0.catch) p0.catch(function () {});

      var advance = function () {
        if (list.length < 2 || switching || userPaused) return;
        switching = true;
        var a = vids[cur], b = vids[1 - cur];
        idx = (idx + 1) % list.length;
        b.onplaying = function () {
          b.onplaying = null; b.onerror = null; fails = 0;
          b.classList.add("is-on"); a.classList.remove("is-on");
          setTimeout(function () { a.pause(); }, 1800);
          cur = 1 - cur; switching = false;
        };
        b.onerror = function () {
          b.onerror = null; b.onplaying = null; switching = false;
          if (++fails < list.length) advance();
        };
        b.src = list[idx]; b.load();
        var p = b.play(); if (p && p.catch) p.catch(function () { switching = false; });
      };
      vids.forEach(function (v) {
        v.addEventListener("ended", function () { if (v === vids[cur]) advance(); });
        v.addEventListener("timeupdate", function () { if (v === vids[cur] && v.currentTime > MAXSEC) advance(); });
      });
      if (ctl) {
        ctl.addEventListener("click", function () {
          var label = $("span", ctl), a = vids[cur];
          if (a.paused) { userPaused = false; a.play(); ctl.classList.remove("is-paused"); ctl.setAttribute("aria-pressed", "false"); if (label) label.textContent = "Pause video"; }
          else { userPaused = true; a.pause(); ctl.classList.add("is-paused"); ctl.setAttribute("aria-pressed", "true"); if (label) label.textContent = "Play video"; }
        });
      }
      document.addEventListener("visibilitychange", function () {
        var a = vids[cur];
        if (document.hidden) a.pause(); else if (!userPaused) { var p = a.play(); if (p && p.catch) p.catch(function () {}); }
      });
    }
  }

  /* 2b. Photo fallback for the hero (Ken Burns slideshow) */
  var kb = $$(".wm-kbs img");
  if (kb.length) {
    var ki = 0;
    kb[0].classList.add("is-on");
    if (kb.length > 1 && !reduce) setInterval(function () {
      kb[ki].classList.remove("is-on"); ki = (ki + 1) % kb.length; kb[ki].classList.add("is-on");
    }, 6000);
  }

  /* 3. Typing rotor */
  var rot = $(".wm-rotor em");
  if (rot) {
    var words = (rot.getAttribute("data-words") || "").split("|").filter(Boolean);
    if (words.length && !reduce) {
      var wi = 0, ci = 0, del = false;
      (function type() {
        var w = words[wi];
        rot.textContent = w.slice(0, ci);
        var d = del ? 45 : 95;
        if (!del && ci === w.length) { del = true; d = 1400; }
        else if (del && ci === 0) { del = false; wi = (wi + 1) % words.length; d = 350; }
        else ci += del ? -1 : 1;
        setTimeout(type, d);
      })();
    } else if (words.length) rot.textContent = words[0];
  }

  /* 4. Poster slider */
  $$("[data-wm-slider]").forEach(function (box) {
    var slides = $$(".wm-slide", box), dots = $$(".wm-dots button", box), bar = $(".wm-bar", box);
    if (slides.length < 2) return;
    var i = 0, T = 5200, t0 = performance.now(), paused = false;
    function show(n) {
      i = (n + slides.length) % slides.length;
      slides.forEach(function (s, k) { s.classList.toggle("is-active", k === i); });
      dots.forEach(function (d, k) { d.classList.toggle("is-active", k === i); d.setAttribute("aria-current", k === i ? "true" : "false"); });
      t0 = performance.now();
    }
    var elapsed = 0, last = performance.now();
    function loop(now) {
      var dt = now - last; last = now;
      if (!paused && !document.hidden && !reduce) {
        elapsed += dt;
        if (bar) bar.style.transform = "scaleX(" + Math.min(1, elapsed / T) + ")";
        if (elapsed >= T) { elapsed = 0; show(i + 1); }
      }
      requestAnimationFrame(loop);
    }
    dots.forEach(function (d, k) { d.addEventListener("click", function () { elapsed = 0; show(k); }); });
    var pv = $(".wm-prev", box), nx = $(".wm-next", box);
    if (pv) pv.addEventListener("click", function () { elapsed = 0; show(i - 1); });
    if (nx) nx.addEventListener("click", function () { elapsed = 0; show(i + 1); });
    box.addEventListener("mouseenter", function () { paused = true; });
    box.addEventListener("mouseleave", function () { paused = false; });
    box.addEventListener("focusin", function () { paused = true; });
    box.addEventListener("focusout", function () { paused = false; });
    var sx = null;
    box.addEventListener("touchstart", function (e) { sx = e.touches[0].clientX; }, { passive: true });
    box.addEventListener("touchend", function (e) {
      if (sx === null) return;
      var dx = e.changedTouches[0].clientX - sx;
      if (Math.abs(dx) > 40) { elapsed = 0; show(i + (dx < 0 ? 1 : -1)); }
      sx = null;
    });
    show(0);
    requestAnimationFrame(loop);
  });

  /* 5. Featured reel: plays only while on screen */
  $$("[data-wm-reel]").forEach(function (box) {
    var v = $(".wm-reel", box);
    if (!v) return;
    if (reduce || saver) { box.remove(); return; }
    var loaded = false;
    function play() {
      if (!loaded) { v.src = v.getAttribute("data-src"); v.load(); loaded = true; }
      var p = v.play(); if (p && p.catch) p.catch(function () {});
    }
    v.addEventListener("error", function () { var s = box.closest("section"); (s || box).remove(); });
    if ("IntersectionObserver" in window) {
      new IntersectionObserver(function (en) { if (en[0].isIntersecting) play(); else v.pause(); }, { threshold: 0.45 }).observe(box);
    } else play();
    box.addEventListener("click", function (e) {
      var b = e.target.closest("button[data-act]");
      if (!b) return;
      if (b.dataset.act === "snd") { v.muted = !v.muted; b.textContent = v.muted ? "Sound off" : "Sound on"; }
      else if (b.dataset.act === "fs") {
        var f = box.requestFullscreen || box.webkitRequestFullscreen;
        if (f) f.call(box);
      }
    });
  });

  /* 6. Photo gallery lightbox */
  var lb = $(".wm-lb");
  var orig = $$(".wm-ph[data-o]");
  if (lb && orig.length) {
    var li = 0, lim = $("img", lb), lcap = $("figcaption", lb);
    var open = function (n) {
      li = (n + orig.length) % orig.length;
      lim.src = orig[li].getAttribute("data-src");
      lim.alt = lcap.textContent = orig[li].getAttribute("data-cap") || "";
      lb.hidden = false; document.body.style.overflow = "hidden";
    };
    var close = function () { lb.hidden = true; document.body.style.overflow = ""; lim.removeAttribute("src"); };
    $$(".wm-ph").forEach(function (f) {
      var go = function () {
        var s = f.getAttribute("data-src"), n = 0;
        orig.forEach(function (o, k) { if (o.getAttribute("data-src") === s) n = k; });
        open(n);
      };
      f.addEventListener("click", go);
      f.addEventListener("keydown", function (e) { if (e.key === "Enter" || e.key === " ") { e.preventDefault(); go(); } });
    });
    $(".wm-lbx", lb).addEventListener("click", close);
    $(".wm-lbp", lb).addEventListener("click", function () { open(li - 1); });
    $(".wm-lbn", lb).addEventListener("click", function () { open(li + 1); });
    lb.addEventListener("click", function (e) { if (e.target === lb) close(); });
    document.addEventListener("keydown", function (e) {
      if (lb.hidden) return;
      if (e.key === "Escape") close();
      else if (e.key === "ArrowLeft") open(li - 1);
      else if (e.key === "ArrowRight") open(li + 1);
    });
  }

  /* 7. Sticky call-to-action for new visitors (appears after some scrolling, stays dismissed for the session) */
  var sk = $(".wm-sticky");
  if (sk) {
    if (store("wm-sticky") === "x") sk.remove();
    else {
      var shown = false;
      var chk = function () {
        var on = scrollY > innerHeight * 0.8;
        if (on !== shown) { shown = on; sk.classList.toggle("is-on", on); }
      };
      addEventListener("scroll", chk, { passive: true }); chk();
      $(".wm-sclose", sk).addEventListener("click", function () { store("wm-sticky", "x"); sk.classList.remove("is-on"); setTimeout(function () { sk.remove(); }, 800); });
    }
  }

  /* 8. Hero spotlight + chip parallax */
  var hero = $(".wk-hero");
  if (hero && fine && !reduce) {
    var chips = $$(".wk-chip", hero);
    hero.addEventListener("pointermove", function (e) {
      var r = hero.getBoundingClientRect(), x = (e.clientX - r.left) / r.width, y = (e.clientY - r.top) / r.height;
      hero.style.setProperty("--mx", (x * 100).toFixed(1) + "%");
      hero.style.setProperty("--my", (y * 100).toFixed(1) + "%");
      chips.forEach(function (c, k) {
        var s = (k % 3 + 1) * 8;
        c.style.translate = ((x - 0.5) * s).toFixed(1) + "px " + ((y - 0.5) * s).toFixed(1) + "px";
      });
    });
  }

  /* 9. Card tilt + glow */
  if (fine && !reduce) {
    $$(".wk-svc, .wk-feat, .wk-voice").forEach(function (c) {
      c.addEventListener("pointermove", function (e) {
        var r = c.getBoundingClientRect(), x = (e.clientX - r.left) / r.width, y = (e.clientY - r.top) / r.height;
        c.style.setProperty("--gx", (x * 100) + "%");
        c.style.setProperty("--gy", (y * 100) + "%");
        c.style.transform = "perspective(700px) rotateX(" + ((0.5 - y) * 8).toFixed(2) + "deg) rotateY(" + ((x - 0.5) * 10).toFixed(2) + "deg) translateY(-4px)";
      });
      c.addEventListener("pointerleave", function () { c.style.transform = ""; });
    });
  }

  /* 10. Button ripple */
  document.addEventListener("pointerdown", function (e) {
    var b = e.target.closest && e.target.closest(".wk-btn, .wm-ad, .wm-fab, .wm-pick, .wm-share > *, .wm-linkbox button, .wm-nav, .wm-fnav, .wm-recent button");
    if (!b || reduce) return;
    var r = b.getBoundingClientRect(), s = Math.max(r.width, r.height), d = document.createElement("span");
    d.className = "wm-rip";
    d.style.cssText = "width:" + s + "px;height:" + s + "px;left:" + (e.clientX - r.left - s / 2) + "px;top:" + (e.clientY - r.top - s / 2) + "px";
    b.appendChild(d);
    setTimeout(function () { d.remove(); }, 750);
  });

  /* 13. Pop-ups: join the family, refer and share */
  var lastFocus = null;
  function ls(k, v) { try { if (v === undefined) return localStorage.getItem(k); localStorage.setItem(k, v); } catch (e) {} return null; }
  function anyOpen() { return $$(".wm-modal").some(function (m) { return !m.hidden; }) || ($(".wm-lb") && !$(".wm-lb").hidden); }
  function confetti() {
    if (reduce) return;
    var c = ["#22d3ee", "#a78bfa", "#f472b6", "#fbbf24", "#34d399"];
    for (var i = 0; i < 36; i++) {
      var s = document.createElement("span");
      s.className = "wm-cf";
      s.style.cssText = "left:" + (Math.random() * 100) + "vw;background:" + c[i % 5] + ";--dx:" + ((Math.random() - .5) * 240) + "px;--r:" + (Math.random() * 720) + "deg;animation-delay:" + (Math.random() * .5) + "s;animation-duration:" + (2 + Math.random() * 1.5) + "s";
      document.body.appendChild(s);
      setTimeout(function (el) { el.remove(); }.bind(null, s), 4200);
    }
  }
  function openModal(id) {
    var m = document.getElementById("wm-" + id);
    if (!m) return;
    $$(".wm-modal").forEach(function (x) { x.hidden = true; });
    lastFocus = document.activeElement;
    m.hidden = false; document.body.style.overflow = "hidden";
    var nd = $(".wm-nudge"); if (nd) nd.hidden = true;
    var f = $("[data-close],a,button", m); if (f) setTimeout(function () { f.focus(); }, 60);
    if (id === "join") { confetti(); ls("wm-join", String(Date.now())); }
    if (id === "refer") fillShare();
  }
  function closeModals() {
    $$(".wm-modal").forEach(function (x) { x.hidden = true; });
    document.body.style.overflow = "";
    if (lastFocus && lastFocus.focus) try { lastFocus.focus(); } catch (e) {}
  }
  function pageUrl() { return location.origin + location.pathname.replace(/index\.php$/, ""); }
  function fillShare() {
    var url = pageUrl(), msg = "Find trusted local workers near you, or join as a skilled worker, on Workonnect: " + url;
    var inp = $("[data-wm-link]"); if (inp) inp.value = url;
    var wa = $("[data-wm-wa]"); if (wa) wa.href = "https://wa.me/?text=" + encodeURIComponent(msg);
    var tg = $("[data-wm-tg]"); if (tg) tg.href = "https://t.me/share/url?url=" + encodeURIComponent(url) + "&text=" + encodeURIComponent("Find trusted local workers near you on Workonnect");
    var sm = $("[data-wm-sms]"); if (sm) sm.href = "sms:?&body=" + encodeURIComponent(msg);
    var nb = $("[data-wm-native]");
    if (nb && navigator.share) {
      nb.hidden = false;
      nb.onclick = function () { navigator.share({ title: "Workonnect", text: "Find trusted local workers near you on Workonnect", url: url }).catch(function () {}); };
    }
  }
  document.addEventListener("click", function (e) {
    var o = e.target.closest && e.target.closest("[data-open]");
    if (o) { e.preventDefault(); openModal(o.getAttribute("data-open")); return; }
    if (e.target.closest && e.target.closest("[data-close]")) { closeModals(); return; }
    if (e.target.classList && e.target.classList.contains("wm-modal")) closeModals();
    var cp = e.target.closest && e.target.closest("[data-wm-copy]");
    if (cp) {
      var inp = $("[data-wm-link]");
      var done = function () { toast("Link copied. Share it with family and friends."); cp.textContent = "Copied!"; cp.classList.add("ok"); setTimeout(function () { cp.textContent = "Copy link"; cp.classList.remove("ok"); }, 2000); };
      if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(inp.value).then(done, function () { inp.select(); document.execCommand("copy"); done(); });
      else { inp.select(); try { document.execCommand("copy"); } catch (x) {} done(); }
    }
  });
  document.addEventListener("keydown", function (e) { if (e.key === "Escape" && $$(".wm-modal").some(function (m) { return !m.hidden; })) closeModals(); });
  var nx = $(".wm-nx");
  if (nx) nx.addEventListener("click", function () { $(".wm-nudge").hidden = true; });

  // Auto pop-ups (gentle): join invite for new visitors, share nudge for everyone. Never more than once a day, never over another pop-up.
  var isGuest = !!$(".wm-sticky") || !!$(".wm-modal#wm-join .wm-choice") && !document.querySelector("a[href='logout.php']");
 
    var FIRST = 8000;           // first show after 8 seconds
  var GAP = 10 * 60 * 1000;   // then not again for 10 minutes
  if (isGuest) {
    var tryJoin = function () {
      var typing = /^(input|select|textarea)$/i.test((document.activeElement || {}).tagName || "");
      var news = $("#wa-modal");
      if (document.hidden || typing || anyOpen() || (news && !news.hidden)) return;
      if (Date.now() - (+ls("wm-join") || 0) < GAP) return;
      openModal("join");
    };
    setTimeout(function () { tryJoin(); setInterval(tryJoin, 30000); }, FIRST);
    
    document.addEventListener("mouseout", function (e) { if (fine && !e.relatedTarget && e.clientY <= 0 && scrollY > 300) tryJoin(); });
  }
  var nd = $(".wm-nudge");
  if (nd && ls("wm-nudge") !== "1" && !reduce) {
    setTimeout(function () {
      if (anyOpen()) return;
      nd.hidden = false; ls("wm-nudge", "1");
      setTimeout(function () { nd.hidden = true; }, 9000);
    }, 38000);
  }

  /* 14. Counters when the trusted-profile card scrolls into view */
  $$("[data-wm-count]").forEach(function (el) {
    var end = +el.getAttribute("data-wm-count"), done = false;
    var go = function () {
      if (done) return; done = true;
      var t0 = null;
      (function step(t) { t0 = t0 || t; var p = Math.min((t - t0) / 1800, 1); el.textContent = Math.round(end * (1 - Math.pow(1 - p, 3))) + "%"; if (p < 1) requestAnimationFrame(step); })(performance.now());
    };
    if ("IntersectionObserver" in window && !reduce) new IntersectionObserver(function (en, ob) { if (en[0].isIntersecting) { setTimeout(go, 300); ob.disconnect(); } }, { threshold: .5 }).observe(el);
    else { el.textContent = end + "%"; }
  });

  /* 15. Search: loading state, recent searches, "/" shortcut */
  var sf = $("[data-wm-search]");
  if (sf) {
    var sel = $("select[name=cat]", sf), area = $("input[name=ar]", sf), sbtn = $("button[type=submit]", sf);
    var RK = "wm-recent";
    var getR = function () { try { var a = JSON.parse(ls(RK) || "[]"); return Array.isArray(a) ? a : []; } catch (e) { return []; } };
    var rbox = $("[data-wm-recent]"), rlist = rbox && $(".wm-rc-list", rbox);
    var renderR = function () {
      if (!rbox) return;
      var a = getR();
      rlist.textContent = "";
      a.forEach(function (r) {
        var b = document.createElement("button");
        b.type = "button"; b.className = "wm-rc";
        b.textContent = (r.c || "All services") + (r.a ? " · " + r.a : "");
        b.addEventListener("click", function () {
          if (sel) sel.value = r.c || ""; if (area) area.value = r.a || "";
          if (sf.requestSubmit) sf.requestSubmit(); else sf.submit();
        });
        rlist.appendChild(b);
      });
      rbox.hidden = !a.length;
    };
    renderR();
    if (rbox) $(".wm-rc-x", rbox).addEventListener("click", function () { ls(RK, "[]"); renderR(); toast("Recent searches cleared"); });
    sf.addEventListener("submit", function () {
      var c = sel ? sel.value : "", a = area ? area.value.trim() : "";
      if (c || a) {
        var list = getR().filter(function (r) { return !(r.c === c && r.a === a); });
        list.unshift({ c: c, a: a });
        ls(RK, JSON.stringify(list.slice(0, 4)));
      }
      if (sbtn) { sbtn.classList.add("is-loading"); sbtn.setAttribute("aria-busy", "true"); }
    });
    addEventListener("pageshow", function () { if (sbtn) { sbtn.classList.remove("is-loading"); sbtn.removeAttribute("aria-busy"); } renderR(); });
    document.addEventListener("keydown", function (e) {
      if (e.key !== "/" || e.ctrlKey || e.metaKey || e.altKey) return;
      var t = e.target;
      if (t && (/^(input|textarea|select)$/i.test(t.tagName) || t.isContentEditable)) return;
      if (area) { e.preventDefault(); scrollTo({ top: 0, behavior: reduce ? "auto" : "smooth" }); setTimeout(function () { area.focus(); }, reduce ? 0 : 350); }
    });
  }

  /* 16. Facts and tips carousel */
  $$("[data-wm-facts]").forEach(function (box) {
    var items = $$(".wm-fact", box), dots = $$(".wm-fdots button", box), bar = $(".wm-fbar", box), cnt = $(".wm-fcount", box);
    if (!items.length) return;
    var i = 0, T = 7000, el = 0, last = performance.now(), paused = false, vis = true;
    function show(n) {
      i = (n + items.length) % items.length; el = 0;
      items.forEach(function (s, k) { s.classList.toggle("is-active", k === i); s.setAttribute("aria-hidden", k === i ? "false" : "true"); });
      dots.forEach(function (d, k) { d.classList.toggle("is-active", k === i); });
      if (cnt) cnt.textContent = (i + 1) + " / " + items.length;
    }
    $$("[data-f]", box).forEach(function (b) { b.addEventListener("click", function () { show(i + (b.getAttribute("data-f") === "next" ? 1 : -1)); }); });
    dots.forEach(function (d, k) { d.addEventListener("click", function () { show(k); }); });
    box.addEventListener("mouseenter", function () { paused = true; });
    box.addEventListener("mouseleave", function () { paused = false; });
    box.addEventListener("focusin", function () { paused = true; });
    box.addEventListener("focusout", function () { paused = false; });
    var sx = null;
    box.addEventListener("touchstart", function (e) { sx = e.touches[0].clientX; }, { passive: true });
    box.addEventListener("touchend", function (e) { if (sx === null) return; var dx = e.changedTouches[0].clientX - sx; if (Math.abs(dx) > 40) show(i + (dx < 0 ? 1 : -1)); sx = null; });
    if ("IntersectionObserver" in window) new IntersectionObserver(function (en) { vis = en[0].isIntersecting; }, { threshold: .2 }).observe(box);
    show(0);
    if (items.length > 1 && !reduce) (function loop(now) {
      var dt = now - last; last = now;
      if (!paused && vis && !document.hidden) {
        el += dt;
        if (bar) bar.style.transform = "scaleX(" + Math.min(1, el / T) + ")";
        if (el >= T) show(i + 1);
      }
      requestAnimationFrame(loop);
    })(performance.now());
  });

  /* 17. Magnetic primary buttons */
  if (fine && !reduce) {
    $$(".wk-btn-accent, .wm-cta").forEach(function (b) {
      b.addEventListener("pointermove", function (e) {
        var r = b.getBoundingClientRect();
        b.style.translate = ((e.clientX - r.left - r.width / 2) * .14).toFixed(1) + "px " + ((e.clientY - r.top - r.height / 2) * .24).toFixed(1) + "px";
      });
      b.addEventListener("pointerleave", function () { b.style.translate = ""; });
    });
  }

 /* 18a. Upgrade the register button in the top navigation (Login keeps its old design) */
  $$('header a[href^="register.php"], nav a[href^="register.php"], .wk-nav a[href^="register.php"]').forEach(function (a) {
    if (a.classList.contains("wm-cta") || a.closest(".wm-sticky, .wm-modal, section")) return;
    a.style.setProperty("--bg", "#1a5ee6"); a.style.setProperty("--fg", "#fff");
    var label = a.textContent.replace(/\s+/g, " ").trim() || "Register";
    a.textContent = "";
    a.classList.add("wm-cta", "wm-cta--nav");
    var t = document.createElement("span"); t.className = "wm-cta-t"; t.innerHTML = '<svg class="wk-i wm-cta-u" aria-hidden="true" focusable="false"><use href="#i-user"/></svg>'; t.appendChild(document.createTextNode(label));
    var ic = document.createElement("span"); ic.className = "wm-cta-ic"; ic.setAttribute("aria-hidden", "true");
    ic.innerHTML = '<svg class="wk-i arr" aria-hidden="true" focusable="false"><use href="#i-arrow"/></svg><svg class="wm-cta-ck" viewBox="0 0 24 24" focusable="false"><path pathLength="1" d="M5 12.5l4.5 4.5L19 7.5"/></svg>';
    a.appendChild(t); a.appendChild(ic);
  });

  /* 18. Login / Register click: fill sweeps across, dots bounce, tick draws, then the page opens */
  $$(".wm-cta").forEach(function (b) {
    var href = b.getAttribute("href"), busy = false, t1, t2;
    var go = document.createElement("span");
    go.className = "wm-go"; go.setAttribute("aria-hidden", "true");
    go.innerHTML = '<i></i><i></i><i></i><svg viewBox="0 0 24 24" focusable="false"><path pathLength="1" d="M5 12.5l4.5 4.5L19 7.5"/></svg>';
    b.appendChild(go);
    function reset() {
      clearTimeout(t1); clearTimeout(t2); busy = false;
      b.classList.remove("is-go", "is-ok"); b.removeAttribute("aria-busy");
    }
    b.addEventListener("click", function (e) {
      if (e.defaultPrevented || e.button || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || b.target === "_blank") return;
      if (busy) { e.preventDefault(); return; }
      if (reduce) return;
      e.preventDefault(); busy = true;
      b.classList.add("is-go"); b.setAttribute("aria-busy", "true");
      t1 = setTimeout(function () { b.classList.add("is-ok"); confetti(); }, 950);
      t2 = setTimeout(function () { location.href = href; }, 1800);
    });
    addEventListener("pageshow", reset);
  });

  /* 11. Fallback reveal: if landing.js did not reveal a block, do it here */
  if ("IntersectionObserver" in window) {
    var io = new IntersectionObserver(function (en) {
      en.forEach(function (x) {
        if (x.isIntersecting) { x.target.classList.add("is-in", "in", "is-visible", "wk-in"); io.unobserve(x.target); }
      });
    }, { threshold: 0.12 });
    $$(".wk-reveal").forEach(function (el) { io.observe(el); });
  } else {
    $$(".wk-reveal").forEach(function (el) { el.classList.add("is-in", "in", "is-visible", "wk-in"); });
  }
})();


/* Sun / moon dark mode switch: restyles the existing toggle. Its own click code is not touched. */
(function () {
  "use strict";
  var html = document.documentElement, body = document.body;
  var found = Array.prototype.filter.call(
    document.querySelectorAll("header a, header button, nav a, nav button, [class*='wk-nav'] a, [class*='wk-nav'] button"),
    function (el) {
      var hints = [el.id, el.className, el.getAttribute("onclick"), el.getAttribute("title"), el.getAttribute("aria-label")].join(" ");
      var text = el.textContent.trim();
      var href = el.getAttribute("href");
      if (href && href.charAt(0) !== "#" && !/^javascript:/i.test(href)) return false; /* real page link */
      return /dark|theme|night/i.test(hints) || /^(🌙|🌞|☀️?|🌓|dark_mode|light_mode|brightness_[0-9])/.test(text);
    }
  );
  if (!found.length) return;

  function isDark() {
    var cls = html.className + " " + body.className;
    var data = [html.getAttribute("data-theme"), body.getAttribute("data-theme"), html.getAttribute("data-bs-theme")];
    return /(^|\s)(dark|dark-mode|darkmode|dark-theme)(\s|$)/i.test(cls) || data.indexOf("dark") > -1;
  }
  function sync() {
    var on = isDark();
    found.forEach(function (el) {
      el.classList.toggle("wm-is-dark", on);
      /* the old script may rewrite the button text, so restore the night layer if needed */
      if (!el.querySelector(".wm-theme-night")) {
        var s = document.createElement("span");
        s.className = "wm-theme-night";
        s.setAttribute("aria-hidden", "true");
        el.appendChild(s);
      }
    });
  }
  found.forEach(function (el) {
    el.classList.add("wm-theme");
    if (!el.getAttribute("aria-label")) el.setAttribute("aria-label", "Toggle dark mode");
    el.addEventListener("click", function () { setTimeout(sync, 0); });
  });
  var mo = new MutationObserver(sync);
  [html, body].forEach(function (n) { mo.observe(n, { attributes: true, attributeFilter: ["class", "data-theme", "data-bs-theme"] }); });
  sync();
})();





/* Poster showcase v2: extra animation for "What do you need done today?" (only touches [data-wm-slider]) */
(function () {
  "use strict";
  var stage = document.querySelector("[data-wm-slider]");
  if (!stage) return;
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var reduce = window.matchMedia && matchMedia("(prefers-reduced-motion: reduce)").matches;
  var fine = window.matchMedia && matchMedia("(hover: hover) and (pointer: fine)").matches;
  var slides = $$(".wm-slide", stage), n = slides.length;
  if (!n) return;
  function rnd(a, b) { return a + Math.random() * (b - a); }

  /* headline: split into words so each one can slide up on its own */
  slides.forEach(function (s) {
    var h = $("h3", s);
    if (!h || h.querySelector(".wm-ps-w")) return;
    var words = h.textContent.trim().split(/\s+/);
    h.setAttribute("aria-label", words.join(" "));
    h.textContent = "";
    words.forEach(function (w, i) {
      var o = document.createElement("span"), inner = document.createElement("span");
      o.className = "wm-ps-w"; o.setAttribute("aria-hidden", "true");
      inner.style.setProperty("--i", i); inner.textContent = w;
      o.appendChild(inner); h.appendChild(o);
      if (i < words.length - 1) h.appendChild(document.createTextNode(" "));
    });
  });

  /* real photos behind the posters: uses photos from media/photos when the gallery exists.
     A photo whose file name contains the service name (electrician-1.jpg) is used for that poster. */
  var photos = $$(".wm-ph[data-o]").map(function (f) { return f.getAttribute("data-src"); }).filter(Boolean);
  function norm(t) { try { t = decodeURIComponent(t); } catch (e) {} return t.toLowerCase().replace(/[^a-z0-9]/g, ""); }
  var names = slides.map(function (s) { var t = $(".wm-tag", s); return t ? t.textContent.trim() : ""; });
  var matched = names.map(function (nm) {
    var key = norm(nm); if (!key) return null;
    return photos.filter(function (p) { return norm(p.split("/").pop()).indexOf(key) > -1; })[0] || null;
  });
  var anyMatch = matched.some(Boolean);

  function addPhoto(s, src, nm) {
    var im = new Image();
    im.className = "wm-ps-photo"; im.alt = ""; im.decoding = "async"; im.src = src;
    s.insertBefore(im, s.firstChild);
    var art = s.querySelector(".wm-art");
    if (art) {
      var fr = document.createElement("div");
      fr.className = "wm-ps-pic"; fr.setAttribute("aria-hidden", "true");
      var i2 = new Image(); i2.alt = ""; i2.src = src;
      fr.appendChild(i2);
      art.appendChild(fr);
    }
    s.classList.add("has-pic");
  }

  slides.forEach(function (s, idx) {
    var ghost = document.createElement("span");
    ghost.className = "wm-ps-ghost"; ghost.setAttribute("aria-hidden", "true"); ghost.textContent = names[idx];
    s.appendChild(ghost);

    /* real photo: looks for media/services/<service>.jpg (or .jpeg .webp .png), then media/photos/<service>.*,
       then a gallery photo whose name contains the service. Example: media/services/electrician.jpg */
    var slug = names[idx].toLowerCase().replace(/[^a-z0-9]+/g, "-").replace(/^-|-$/g, "");
    var cands = [];
    ["media/services/", "media/photos/"].forEach(function (d) {
      ["jpg", "jpeg", "webp", "png"].forEach(function (x) { cands.push(d + slug + "." + x); });
    });
    if (matched[idx]) cands.unshift(matched[idx]);
    if (!anyMatch && photos.length) cands.push(photos[idx % photos.length]);
    (function tryNext(k) {
      if (k >= cands.length || !slug) return;
      var t = new Image();
      t.onload = function () { addPhoto(s, cands[k], names[idx]); };
      t.onerror = function () { tryNext(k + 1); };
      t.src = cands[k];
    })(0);

    if (reduce) return;
    var fx = document.createElement("div"), h = "";
    fx.className = "wm-ps-fx"; fx.setAttribute("aria-hidden", "true");
    for (var k = 0; k < 10; k++) {
      h += '<i class="p" style="--x:' + rnd(3, 96).toFixed(1) + '%;--s:' + rnd(4, 9).toFixed(1) + 'px;--t:' + rnd(7, 13).toFixed(1) + 's;--d:-' + rnd(0, 12).toFixed(1) + 's;--dx:' + rnd(-50, 50).toFixed(0) + 'px"></i>';
    }
    fx.innerHTML = h + '<i class="b b1"></i><i class="b b2"></i>';
    s.appendChild(fx);

    /* small service icons orbiting the big one (icons of the other posters) */
    var art = $(".wm-art", s);
    if (art && n > 1) {
      var orbit = document.createElement("div"), cnt = Math.min(3, n - 1), oh = "";
      orbit.className = "wm-ps-orbit"; orbit.setAttribute("aria-hidden", "true");
      for (var j = 1; j <= cnt; j++) {
        var u = $(".wm-big use", slides[(idx + j) % n]);
        var href = u && (u.getAttribute("href") || u.getAttribute("xlink:href"));
        if (!href) continue;
        oh += '<b style="--a:' + Math.round((360 / cnt) * (j - 1) + 30) + 'deg"><span><svg class="wk-i" aria-hidden="true" focusable="false"><use href="' + href + '"/></svg></span></b>';
      }
      orbit.innerHTML = oh;
      art.insertBefore(orbit, art.firstChild);
    }
  });

  /* counter 01 / 06 */
  var count = document.createElement("div");
  count.className = "wm-ps-count"; count.setAttribute("aria-hidden", "true");
  count.innerHTML = "<b>01</b><span>/ " + (n < 10 ? "0" + n : n) + "</span>";
  stage.appendChild(count);
  var cb = $("b", count);
  function setCount(i) {
    cb.textContent = (i + 1 < 10 ? "0" : "") + (i + 1);
    cb.classList.remove("tick"); void cb.offsetWidth; cb.classList.add("tick");
  }

  /* slide changes: fly the old one out, the new one in, in the direction of travel */
  var last = -1;
  slides.forEach(function (s, i) { if (s.classList.contains("is-active")) last = i; });
  if (last > -1) cb.textContent = (last + 1 < 10 ? "0" : "") + (last + 1);
  var mo = new MutationObserver(function (list) {
    list.forEach(function (m) {
      var s = m.target, was = (m.oldValue || "").split(/\s+/).indexOf("is-active") > -1, is = s.classList.contains("is-active");
      if (was && !is) {
        s.classList.add("is-leaving");
        setTimeout(function () { s.classList.remove("is-leaving"); }, 1000);
      } else if (!was && is) {
        s.classList.remove("is-leaving");
        var i = slides.indexOf(s), dir = 1;
        if (last > -1 && i !== last) {
          dir = i > last ? 1 : -1;
          if (last === n - 1 && i === 0) dir = 1;
          if (last === 0 && i === n - 1) dir = -1;
        }
        stage.style.setProperty("--dir", dir);
        last = i; setCount(i);
      }
    });
  });
  slides.forEach(function (s) { mo.observe(s, { attributes: true, attributeFilter: ["class"], attributeOldValue: true }); });

  /* mouse parallax + 3D tilt (smoothly follows the pointer, settles when it leaves) */
  if (fine && !reduce) {
    var tx = 0, ty = 0, cx = 0, cy = 0, run = false;
    var loop = function () {
      cx += (tx - cx) * 0.09; cy += (ty - cy) * 0.09;
      stage.style.setProperty("--px", cx.toFixed(3));
      stage.style.setProperty("--py", cy.toFixed(3));
      if (Math.abs(tx - cx) > 0.002 || Math.abs(ty - cy) > 0.002) requestAnimationFrame(loop); else run = false;
    };
    var kick = function () { if (!run) { run = true; requestAnimationFrame(loop); } };
    stage.addEventListener("pointermove", function (e) {
      var r = stage.getBoundingClientRect();
      tx = ((e.clientX - r.left) / r.width - 0.5) * 2;
      ty = ((e.clientY - r.top) / r.height - 0.5) * 2;
      kick();
    });
    stage.addEventListener("pointerleave", function () { tx = 0; ty = 0; kick(); });
  }
})();


/* Footer: reveal, and a back-to-top button that always goes to the very start of the page */
(function () {
  "use strict";
  var ft = document.querySelector("footer");
  if (!ft) return;
  var reduce = window.matchMedia && matchMedia("(prefers-reduced-motion: reduce)").matches;

  var line = document.createElement("i");
  line.className = "wm-fline"; line.setAttribute("aria-hidden", "true");
  ft.insertBefore(line, ft.firstChild);

  /* mark the footer columns (the siblings of the first heading's column) so they can rise in one by one */
  var h = ft.querySelector("h2,h3,h4");
  var col = h && h.parentElement;
  var grid = col && col !== ft && col.parentElement && col.parentElement !== ft && ft.contains(col.parentElement) ? col.parentElement : null;
  var cols = grid ? Array.prototype.slice.call(grid.children) : Array.prototype.slice.call(ft.querySelectorAll("h2,h3,h4")).map(function (x) { return x.parentElement === ft ? x : x.parentElement; });
  cols.forEach(function (c, i) { if (c && c.nodeType === 1) { c.classList.add("wm-fcol"); c.style.setProperty("--i", i); } });
  if ("IntersectionObserver" in window && !reduce) {
    var io = new IntersectionObserver(function (en) {
      if (en[0].isIntersecting) { ft.classList.add("wm-fin"); io.disconnect(); }
    }, { threshold: 0.15 });
    io.observe(ft);
  } else ft.classList.add("wm-fin");

  /* the round arrow button */
  var SEL = '[aria-label*="top" i],[title*="top" i],[data-top],[data-totop],.wk-top,.wk-totop,.wk-backtop,.to-top,.back-to-top,#toTop,#totop,#backToTop,a[href="#top"],a[href="#"]';
  function findTop() {
    var list = document.querySelectorAll(SEL);
    for (var i = 0; i < list.length; i++) {
      var el = list[i];
      if (ft.contains(el) && el.tagName === "A" && !/top/i.test((el.getAttribute("aria-label") || "") + el.className)) continue;
      if (el.querySelector("svg") && !(el.textContent || "").trim()) return el;
    }
    return null;
  }
  var btn = findTop();
  if (!btn) return;
  btn.classList.add("wm-top");

  var busy = false;
  btn.addEventListener("click", function (e) {
    /* capture first: stop any other handler so the page always goes to the very start (top of the landing page) */
    e.preventDefault(); e.stopImmediatePropagation();
    if (busy) return; busy = true;
    btn.classList.add("wm-going");
    window.scrollTo({ top: 0, left: 0, behavior: reduce ? "auto" : "smooth" });
    if (location.hash) { try { history.replaceState(null, "", location.pathname + location.search); } catch (x) {} }
    setTimeout(function () { btn.classList.remove("wm-going"); busy = false; }, 900);
  }, true);

  var ticking = false;
  function prog() {
    ticking = false;
    var max = document.documentElement.scrollHeight - innerHeight;
    btn.style.setProperty("--p", max > 0 ? Math.min(100, Math.round(scrollY / max * 100)) : 0);
  }
  addEventListener("scroll", function () { if (!ticking) { ticking = true; requestAnimationFrame(prog); } }, { passive: true });
  prog();
})();


/* Refer & share button: not always on screen. It slides in for a few seconds, hides, and comes back now and then.
   It stays while the mouse or keyboard is on it, and hides near the footer. Clicking it still opens the same pop-up. */
(function () {
  "use strict";
  var fab = document.querySelector(".wm-fab");
  if (!fab) return;
  var hover = false, timer = 0, inFoot = false;
  function set(on) {
    fab.classList.toggle("wm-fab-off", !on);
    fab.setAttribute("aria-hidden", on ? "false" : "true");
    fab.tabIndex = on ? 0 : -1;
  }
  function loop(waitFirst) {
    set(false);
    timer = setTimeout(function show() {
      if (inFoot || document.querySelector("#wm-refer.is-open,#wm-join.is-open")) { timer = setTimeout(show, 4000); return; }
      set(true);
      timer = setTimeout(function hide() {
        if (hover || fab.contains(document.activeElement)) { timer = setTimeout(hide, 3000); return; }
        set(false);
        timer = setTimeout(show, 30000 + Math.random() * 15000);
      }, 8000);
    }, waitFirst);
  }
  fab.addEventListener("mouseenter", function () { hover = true; });
  fab.addEventListener("mouseleave", function () { hover = false; });
  var ft = document.querySelector("footer");
  if (ft && "IntersectionObserver" in window) {
    new IntersectionObserver(function (en) { inFoot = en[0].isIntersecting; if (inFoot) set(false); }, { threshold: 0.05 }).observe(ft);
  }
  fab.addEventListener("click", function () { clearTimeout(timer); timer = setTimeout(function () { set(false); loop(45000); }, 1500); });
  loop(7000);
})();


/* Dark mode torch: while dark mode is on, the page is dimmed and the mouse pointer lights up a soft circle like a torch.
   Only an overlay that ignores clicks is added, so nothing on the page changes or stops working. */
(function () {
  "use strict";
  if (!(window.matchMedia && matchMedia("(hover: hover) and (pointer: fine)").matches)) return;
  if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;
  var html = document.documentElement, body = document.body;
  var t = document.createElement("div");
  t.className = "wm-torch"; t.setAttribute("aria-hidden", "true");
  body.appendChild(t);
  var tx = innerWidth / 2, ty = innerHeight / 2, cx = tx, cy = ty, run = false, seen = false;
  function isDark() {
    var cls = html.className + " " + body.className;
    var data = [html.getAttribute("data-theme"), body.getAttribute("data-theme"), html.getAttribute("data-bs-theme")];
    return /(^|\s)(dark|dark-mode|darkmode|dark-theme)(\s|$)/i.test(cls) || data.indexOf("dark") > -1;
  }
  function paint() { t.style.setProperty("--tx", cx.toFixed(1) + "px"); t.style.setProperty("--ty", cy.toFixed(1) + "px"); }
  function loop() {
    cx += (tx - cx) * 0.2; cy += (ty - cy) * 0.2; paint();
    if (Math.abs(tx - cx) > 0.4 || Math.abs(ty - cy) > 0.4) requestAnimationFrame(loop); else run = false;
  }
  function kick() { if (!run) { run = true; requestAnimationFrame(loop); } }
  function sync() { t.classList.toggle("is-on", isDark() && seen); }
  addEventListener("pointermove", function (e) {
    if (e.pointerType && e.pointerType !== "mouse" && e.pointerType !== "pen") return;
    tx = e.clientX; ty = e.clientY;
    if (!seen) { seen = true; cx = tx; cy = ty; paint(); sync(); }
    t.classList.remove("is-out"); kick();
  }, { passive: true });
  document.addEventListener("mouseleave", function () { t.classList.add("is-out"); });
  document.addEventListener("mouseenter", function () { t.classList.remove("is-out"); });
  var mo = new MutationObserver(sync);
  [html, body].forEach(function (n) { mo.observe(n, { attributes: true, attributeFilter: ["class", "data-theme", "data-bs-theme"] }); });
  sync();
})();