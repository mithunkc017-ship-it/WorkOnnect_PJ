<?php // WorkOnnect AI widget - offline, no API. Included once from foot().
if (defined("WAI_LOADED")) { return; }
define("WAI_LOADED", 1);
if (!empty($GLOBALS["wk_auth"])) { return; }
$wu = function_exists("me") ? me() : null;
if (!$wu) { return; }
if (empty($_SESSION["ai_csrf"])) { $_SESSION["ai_csrf"] = bin2hex(random_bytes(16)); }
$wr = $wu["role"] == "worker" ? "worker" : ($wu["role"] == "customer" ? "customer" : "admin");
$wfirst = explode(" ", trim((string) $wu["name"]))[0];
?>
<div id="wai" data-csrf="<?= htmlspecialchars($_SESSION["ai_csrf"]) ?>" data-role="<?= $wr ?>" data-name="<?= htmlspecialchars($wfirst) ?>" data-uid="<?= (int) $wu["id"] ?>">
<style>
#wai{--b:#0a63d6;--bh:#0852b3;--b2:#2a9bff;--n:#0b3a8c;--ink:#14213d;--mute:#5f6f8c;--line:#e2e9f4;--soft:#f4f7fc;--ok:#12844a;--red:#d12f2a;
  font:500 14px/1.5 Inter,system-ui,-apple-system,"Segoe UI","Noto Sans Kannada","Noto Sans Devanagari",sans-serif;color:var(--ink)}
:where(#wai) *{box-sizing:border-box;margin:0}
:where(#wai) button{font:inherit;cursor:pointer;border:0;background:none;color:inherit}
#wai button:focus-visible,#wai a:focus-visible,#wai textarea:focus-visible{outline:2px solid var(--b2);outline-offset:2px}
:where(#wai) svg{width:20px;height:20px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;flex:none}
#wai [hidden]{display:none!important}

/* ===== launcher ===== */
#wai .wai-fab{position:fixed;right:20px;bottom:20px;z-index:2147483000;width:56px;height:56px;border-radius:50%;color:#fff;
  display:grid;place-items:center;padding:0;line-height:0;
  background:linear-gradient(135deg,#2a9bff 0%,#0a63d6 55%,#0b3a8c 100%);
  box-shadow:0 8px 22px rgba(10,99,214,.4),inset 0 1px 0 rgba(255,255,255,.35);transition:transform .2s,box-shadow .2s}
#wai .wai-fab:hover{transform:translateY(-2px) scale(1.05);box-shadow:0 12px 28px rgba(10,99,214,.5),inset 0 1px 0 rgba(255,255,255,.35)}
#wai .wai-fab:active{transform:scale(.96)}
#wai .wai-fab svg{width:26px;height:26px;display:block}
#wai .wai-fab .tip{position:absolute;right:68px;bottom:8px;width:max-content;max-width:min(230px,calc(100vw - 110px));display:flex;align-items:center;gap:8px;padding:10px 12px 10px 14px;border-radius:14px 14px 4px 14px;background:#fff;color:var(--ink);border:1px solid var(--line);box-shadow:0 8px 24px rgba(15,31,61,.18);font-size:.84rem;font-weight:600;line-height:1.35;text-align:left;opacity:0;transform:translateY(6px) scale(.96);transform-origin:100% 100%;pointer-events:none;transition:opacity .25s,transform .25s}
#wai .wai-fab .tip.show{opacity:1;transform:none;pointer-events:auto}
#wai .wai-fab .tip b{font-weight:600}
#wai .wai-fab .tip i{font-style:normal;flex:none;width:20px;height:20px;border-radius:50%;display:grid;place-items:center;color:var(--mute);font-size:1rem;line-height:1;cursor:pointer}
#wai .wai-fab .tip i:hover{background:var(--soft);color:var(--ink)}
#wai .wai-fab::after{content:"";position:absolute;inset:0;border-radius:50%;box-shadow:0 0 0 0 rgba(10,99,214,.45);animation:waiPulse 2.4s infinite;pointer-events:none}
#wai.open .wai-fab::after{animation:none}
@keyframes waiPulse{70%{box-shadow:0 0 0 14px rgba(10,99,214,0)}100%{box-shadow:0 0 0 0 rgba(10,99,214,0)}}

/* ===== window ===== */
#wai .wai-win{position:fixed;right:20px;bottom:90px;z-index:2147483001;width:380px;height:min(640px,calc(100vh - 110px));display:none;flex-direction:column;
  background:linear-gradient(180deg,#f2f7ff 0%,#e4efff 100%);border-radius:22px;overflow:hidden;
  box-shadow:0 20px 50px rgba(10,60,160,.28),0 0 0 1px rgba(15,31,61,.06)}
#wai.open .wai-win{display:flex}
#wai .wai-win>*{flex:none}
#wai .wai-win>.wai-msgs{flex:1 1 auto}

/* ===== header (compact) ===== */
#wai .wai-head{display:flex;align-items:center;gap:10px;padding:12px 12px 12px 14px;color:#fff;
  background:radial-gradient(circle at 90% 0%,rgba(80,170,255,.5),transparent 55%),linear-gradient(135deg,#0a43b0 0%,#1b78ee 100%)}
#wai .wai-av{position:relative;width:42px;height:42px;border-radius:50%;flex:none;box-shadow:0 3px 10px rgba(0,0,0,.25);
  background:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 40 40'%3E%3Ccircle cx='20' cy='20' r='20' fill='%23dff0ff'/%3E%3Crect x='8' y='11' width='24' height='19' rx='8' fill='white'/%3E%3Crect x='11' y='15' width='18' height='11' rx='5' fill='%230b2a5c'/%3E%3Ccircle cx='16' cy='20.5' r='2' fill='%2338d9ff'/%3E%3Ccircle cx='24' cy='20.5' r='2' fill='%2338d9ff'/%3E%3Crect x='19' y='6' width='2' height='5' fill='%232a9bff'/%3E%3Ccircle cx='20' cy='6' r='2' fill='%232a9bff'/%3E%3Crect x='5' y='17' width='3' height='7' rx='1.5' fill='%232a9bff'/%3E%3Crect x='32' y='17' width='3' height='7' rx='1.5' fill='%232a9bff'/%3E%3C/svg%3E") center/cover no-repeat}
#wai .wai-av svg{display:none}
#wai .wai-av i{position:absolute;right:0;bottom:0;width:11px;height:11px;border-radius:50%;background:#3ddc84;border:2px solid #0f55c8}
#wai .wai-ht{flex:1;min-width:0;line-height:1.25}
#wai .wai-ht b{display:block;font-size:1.05rem;font-weight:800;letter-spacing:-.01em;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
#wai .wai-ht b::after{content:"Your Smart Assistant ✨";display:block;font-size:.76rem;font-weight:500;opacity:.92;margin-top:1px}
#wai .wai-ht small{display:block;margin-top:2px;font-size:.72rem;opacity:.85;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
#wai .wai-ib{width:32px;height:32px;border-radius:50%;display:grid!important;place-items:center;padding:0!important;line-height:0;color:#fff;
  background:rgba(255,255,255,.16);box-shadow:inset 0 0 0 1px rgba(255,255,255,.18);transition:background .2s,transform .15s}
#wai .wai-ib svg{width:17px;height:17px;display:block;margin:0}
#wai .wai-ib:hover,#wai .wai-ib.on{background:rgba(255,255,255,.3)}
#wai .wai-ib:active{transform:scale(.92)}
#wai .wai-ib[hidden]{display:none!important}

/* ===== language bar (compact, no overlap) ===== */
#wai .wai-bar{display:flex;align-items:center;gap:8px;margin:8px 12px 0;padding:4px 4px 4px 12px;border-radius:14px;background:#fff;
  box-shadow:0 2px 8px rgba(20,80,190,.1);font-size:.8rem;font-weight:600;color:var(--ink)}
#wai .wai-bar #waiBarL{display:flex;align-items:center;gap:6px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;min-width:0;flex:1}
#wai .wai-bar #waiBarL::before{content:"";flex:none;width:16px;height:16px;background:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%230a63d6' stroke-width='1.8' stroke-linecap='round'%3E%3Ccircle cx='12' cy='12' r='9'/%3E%3Cpath d='M3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18'/%3E%3C/svg%3E") center/contain no-repeat}
#wai .wai-bar .lg{margin-left:auto;display:flex;padding:2px;border-radius:99px;background:#f1f6ff;gap:2px;flex:none}
#wai .wai-bar .lg button{padding:5px 12px;border-radius:99px;font-weight:700;font-size:.78rem;color:#33466b}
#wai .wai-bar .lg button:hover{color:var(--b)}
#wai .wai-bar .lg button.on{background:linear-gradient(135deg,#2a9bff,#0a63d6);color:#fff;box-shadow:0 3px 8px rgba(10,99,214,.35)}

/* ===== conversation ===== */
#wai .wai-msgs{overflow-y:auto;padding:12px 12px 8px;display:flex;flex-direction:column;gap:12px;min-height:0}
#wai .wai-msgs::-webkit-scrollbar{width:6px}
#wai .wai-msgs::-webkit-scrollbar-thumb{background:#c4d6f2;border-radius:9px}
#wai .wai-m{display:flex;flex-direction:column;gap:4px;max-width:92%}
#wai .wai-m.u{align-self:flex-end;align-items:flex-end;position:relative;max-width:100%;padding-right:40px}
#wai .wai-m.u::after{content:"";position:absolute;right:0;top:0;width:30px;height:30px;border-radius:50%;
  background:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 40 40'%3E%3Ccircle cx='20' cy='20' r='20' fill='%230a63d6'/%3E%3Ccircle cx='20' cy='15' r='5.5' fill='white'/%3E%3Cpath d='M9 31c1-6 6-8 11-8s10 2 11 8z' fill='white'/%3E%3C/svg%3E") center/cover no-repeat}
#wai .wai-m.a:has(>.wai-b){position:relative;max-width:100%;padding-left:40px;align-items:flex-start}
#wai .wai-m.a:has(>.wai-b)::before{content:"";position:absolute;left:0;top:0;width:30px;height:30px;border-radius:50%;box-shadow:0 2px 8px rgba(10,99,214,.28);
  background:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 40 40'%3E%3Ccircle cx='20' cy='20' r='20' fill='%232a9bff'/%3E%3Crect x='8' y='11' width='24' height='19' rx='8' fill='white'/%3E%3Crect x='11' y='15' width='18' height='11' rx='5' fill='%230b2a5c'/%3E%3Ccircle cx='16' cy='20.5' r='2' fill='%2338d9ff'/%3E%3Ccircle cx='24' cy='20.5' r='2' fill='%2338d9ff'/%3E%3Crect x='19' y='6' width='2' height='5' fill='white'/%3E%3Ccircle cx='20' cy='6' r='2' fill='white'/%3E%3Crect x='5' y='17' width='3' height='7' rx='1.5' fill='white'/%3E%3Crect x='32' y='17' width='3' height='7' rx='1.5' fill='white'/%3E%3C/svg%3E") center/cover no-repeat}
#wai .wai-b{padding:10px 14px;border-radius:16px;line-height:1.55;font-size:.92rem;word-wrap:break-word;white-space:pre-wrap}
#wai .wai-b em{font-style:italic;opacity:.85}
#wai .a .wai-b{background:#fff;color:var(--ink);border:0;border-top-left-radius:6px;box-shadow:0 4px 14px rgba(30,90,200,.1)}
#wai .a .wai-b b{color:var(--n);font-weight:700}
#wai .u .wai-b{background:linear-gradient(135deg,#1f86f5,#0a55c8);color:#fff;border-top-right-radius:6px;box-shadow:0 4px 14px rgba(10,99,214,.28)}
#wai .wai-b.err{color:var(--red);background:#fff;box-shadow:inset 0 0 0 1px #f1c5c3}
#wai .wai-t{font-size:.68rem;color:var(--mute);padding:0 4px}
#wai .u .wai-t::after{content:" ✓✓";color:#1f86f5;font-weight:700}
#wai .wai-acts{display:flex;gap:6px}
#wai .wai-acts button{display:flex;align-items:center;gap:4px;font-size:.72rem;font-weight:600;color:#1b3a6e;padding:4px 10px;border-radius:99px;background:#fff;box-shadow:0 2px 8px rgba(30,90,200,.1)}
#wai .wai-acts button:hover{background:#eef5ff;color:var(--b)}
#wai .wai-acts svg{width:14px;height:14px;color:var(--b)}
#wai .wai-typing{display:flex;gap:5px;padding:14px 16px}
#wai .wai-typing i{width:8px;height:8px;border-radius:50%;background:var(--b)}
#wai .wai-typing i:nth-child(1){opacity:.35}#wai .wai-typing i:nth-child(2){opacity:.6}#wai .wai-typing i:nth-child(3){opacity:.9}

/* welcome + starter tiles */
#wai .wai-hello{text-align:center;padding:6px 6px 0}
#wai .wai-hello .orb{width:52px;height:52px;margin:0 auto 8px;border-radius:16px;display:grid;place-items:center;color:#fff;background:linear-gradient(135deg,#2a9bff,#0a63d6)}
#wai .wai-hello .orb svg{width:26px;height:26px}
#wai .wai-hello h3{font-size:1.15rem;letter-spacing:-.02em}
#wai .wai-hello p{color:var(--mute);font-size:.84rem;margin-top:2px}
#wai .wai-sg{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:2px}
#wai .wai-sg button{display:flex;flex-direction:column;align-items:flex-start;gap:8px;text-align:left;padding:10px;border-radius:14px;background:#fff;border:1px solid var(--line);font-weight:600;font-size:.82rem;line-height:1.3;color:var(--ink)}
#wai .wai-sg button span{width:30px;height:30px;display:grid;place-items:center;border-radius:9px;background:#e8f0fd;font-size:1rem}
#wai .wai-sg button:hover{border-color:var(--b);background:#f7faff}

/* quick replies */
#wai .wai-strip{display:none;align-items:center;gap:8px;padding:6px 12px;overflow-x:auto;white-space:nowrap;scrollbar-width:none}
#wai .wai-strip::-webkit-scrollbar{display:none}
#wai .wai-strip.has{display:flex}
#wai .wai-chip{flex:none;padding:6px 13px;border-radius:99px;background:#fff;color:#1b3a6e;font-weight:600;font-size:.78rem;box-shadow:0 2px 8px rgba(30,90,200,.12)}
#wai .wai-chip:hover{background:linear-gradient(135deg,#2a9bff,#0a63d6);color:#fff}

/* cards */
#wai .wai-card{background:#fff;border:0;border-radius:16px;padding:12px;box-shadow:0 6px 18px rgba(30,90,200,.1)}
#wai .wai-wk{display:flex;gap:12px}
#wai .wai-wk+.wai-wk{margin-top:12px;padding-top:12px;border-top:1px solid var(--line)}
#wai .wai-pic{width:48px;height:48px;border-radius:50%;display:grid;place-items:center;color:#fff;font-weight:800;font-size:1.1rem;background:var(--b);flex:none;overflow:hidden}
#wai .wai-pic img{width:100%;height:100%;object-fit:cover}
#wai .wai-wk b{display:flex;align-items:center;gap:6px}
#wai .wai-vf{color:var(--b);width:16px!important;height:16px!important}
#wai .wai-st{color:#f5a623;font-size:.8rem;font-weight:700}
#wai .wai-st em{color:var(--mute);font-style:normal;font-weight:500}
#wai .wai-tags{display:flex;flex-wrap:wrap;gap:5px;margin:6px 0}
#wai .wai-tags span{padding:2px 9px;border-radius:99px;background:var(--soft);border:1px solid var(--line);font-size:.72rem;font-weight:600}
#wai .wai-tags .ok{background:#e6f6ed;border-color:#c3e8d2;color:var(--ok)}
#wai .wai-btns{display:flex;gap:8px;flex-wrap:wrap}
#wai .wai-card h4{font-size:.92rem;margin-bottom:8px;display:flex;align-items:center;gap:8px;color:var(--n)}
#wai .wai-row{display:flex;justify-content:space-between;gap:12px;padding:6px 0;border-bottom:1px solid var(--line);font-size:.86rem}
#wai .wai-row:last-of-type{border:0}
#wai .wai-row span{color:var(--mute)}
#wai .wai-row b{text-align:right}
#wai .wai-big{font-size:1.5rem;font-weight:800;color:var(--b);letter-spacing:-.03em}
#wai .wai-note{font-size:.74rem;color:var(--mute);margin-top:6px}
#wai .wai-bk{display:flex;justify-content:space-between;align-items:center;gap:10px;padding:9px 0}
#wai .wai-bk+.wai-bk{border-top:1px solid var(--line)}
#wai .wai-pill{padding:3px 10px;border-radius:99px;background:#e3eefc;color:var(--b);font-size:.72rem;font-weight:700;text-transform:capitalize;white-space:nowrap;text-decoration:none}
#wai .wai-pill.completed{background:#e3f5ea;color:var(--ok)}
#wai .wai-pill.cancelled{background:#fdeceb;color:var(--red)}

/* card buttons: always blue */
#wai .wai-btn{padding:8px 14px;border-radius:10px;font-weight:600;font-size:.82rem;text-decoration:none;display:inline-flex;align-items:center;justify-content:center;gap:6px;border:1px solid transparent}
#wai .wai-btn.p{background:var(--b);color:#fff}
#wai .wai-btn.p:hover{background:var(--bh)}
#wai .wai-btn.g,#wai .wai-btn.r{background:#fff;color:var(--b);border-color:#cddcf3}
#wai .wai-btn.g:hover,#wai .wai-btn.r:hover{background:#eef4fd}
#wai .wai-btn:disabled{opacity:.55;cursor:not-allowed}

/* team + clock cards */
#wai .wai-team{display:grid;grid-template-columns:1fr 1fr;gap:16px 10px}
#wai .wai-dev{text-align:center}
#wai .wai-dpic{width:78px;height:78px;margin:0 auto 8px;border-radius:50%;overflow:hidden;display:grid;place-items:center;color:#fff;font-weight:800;font-size:1.7rem;background:var(--b);box-shadow:0 0 0 2px #fff,0 0 0 3px var(--line)}
#wai .wai-dpic img{width:100%;height:100%;object-fit:cover}
#wai .wai-dev b{display:block;font-size:.88rem}
#wai .wai-dev small{color:var(--mute);font-size:.74rem}
#wai .wai-card.wai-clock{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:14px;border:0;color:#fff;background:linear-gradient(135deg,#0a43b0,#1b78ee)}
#wai .wai-clock .wk-l{min-width:0}
#wai .wai-clock .wk-t{font-size:2.1rem;font-weight:800;letter-spacing:-.04em;line-height:1;font-variant-numeric:tabular-nums}
#wai .wai-clock .wk-t small{font-size:.85rem;font-weight:700;opacity:.8;margin-left:5px;letter-spacing:0}
#wai .wai-clock .wk-d{margin-top:7px;font-size:.82rem;font-weight:600;opacity:.95}
#wai .wai-clock .wk-c{display:flex;gap:6px;flex-wrap:wrap;margin-top:10px}
#wai .wai-clock .wk-c span{padding:2px 9px;border-radius:99px;background:rgba(255,255,255,.18);font-size:.72rem;font-weight:600}
#wai .wk-a{flex:none;width:80px;height:80px}
#wai .wk-a svg{width:80px;height:80px;stroke-linecap:round}
#wai .wk-a .wk-f{fill:rgba(255,255,255,.12);stroke:rgba(255,255,255,.5);stroke-width:1.5}
#wai .wk-a .tk{stroke:rgba(255,255,255,.55);stroke-width:1.5}
#wai .wk-a .hh,#wai .wk-a .mh{stroke:#fff}
#wai .wk-a .hh{stroke-width:3.2}#wai .wk-a .mh{stroke-width:2.2}
#wai .wk-a .sh{stroke:#3ddc84;stroke-width:1.3}
#wai .wk-a .dot{fill:#fff;stroke:none}

/* ===== bottom area: voice bar, search/input bar, hint, safety note ===== */
#wai .wai-foot{padding:8px 12px 10px;background:#fff;border-top:1px solid var(--line)}
#wai .wai-vp{display:flex;align-items:center;gap:8px;padding:6px 8px 6px 10px;margin-bottom:8px;border-radius:12px;background:#eef4fd;border:1px solid #cddcf3;font-size:.78rem;color:var(--n)}
#wai .wai-vp span{flex:1;min-width:0}
#wai .wai-vp button{width:28px;height:28px;border-radius:50%;display:grid!important;place-items:center;padding:0!important;line-height:0;color:var(--b);background:#fff;border:1px solid #cddcf3}
#wai .wai-vp button:hover{background:#dfeafb}
#wai .wai-wave{display:flex;align-items:center;gap:3px;height:20px}
#wai .wai-wave i{width:3px;height:6px;border-radius:2px;background:var(--b);animation:waiWave 1s ease-in-out infinite}
#wai .wai-wave i:nth-child(2){animation-delay:.12s}#wai .wai-wave i:nth-child(3){animation-delay:.24s}
#wai .wai-wave i:nth-child(4){animation-delay:.36s}#wai .wai-wave i:nth-child(5){animation-delay:.48s}
#wai .wai-vp:not([data-s=listen]) .wai-wave{display:none}
@keyframes waiWave{0%,100%{height:5px}50%{height:18px}}

#wai .wai-foot{position:relative;padding:4px 10px 0;background:transparent;border:0}
#wai .wai-in{display:flex;align-items:center;gap:6px;padding:5px 6px 5px 8px;border-radius:999px;background:#fff;border:2px solid #2d8cff;
  box-shadow:0 0 0 4px rgba(45,140,255,.12),0 8px 20px rgba(20,80,190,.16);transition:box-shadow .2s}
#wai .wai-in:focus-within{box-shadow:0 0 0 5px rgba(45,140,255,.2),0 8px 20px rgba(20,80,190,.2)}
#wai .wai-in textarea{flex:1;min-width:0;border:0;border-left:1px solid #d6e2f5;outline:0!important;background:none;resize:none;font:inherit;font-size:.95rem;line-height:1.4;max-height:96px;min-height:38px;padding:9px 6px 9px 12px;color:var(--ink)}
#wai .wai-in textarea::placeholder{color:#8a9ab8}
#wai .wai-in button{flex:none;-webkit-appearance:none;appearance:none;border:0!important;outline:0!important;border-radius:50%;display:grid!important;place-items:center;padding:0!important;line-height:0;transition:transform .15s,background .2s}
#wai .wai-in button:focus-visible{box-shadow:0 0 0 2px #fff,0 0 0 4px var(--b2)}
#wai .wai-in button svg{display:block;margin:0}
#wai .wai-in .mic{order:-1;width:40px;height:40px;background:transparent;color:#0a63d6}
#wai .wai-in .mic svg{width:22px;height:22px}
#wai .wai-in .mic:hover{background:#eef4fd}
#wai .wai-in .mic::before,#wai .wai-in .mic::after,#wai .wai-in .send::before,#wai .wai-in .send::after{content:none!important}
#wai .wai-in .mic.rec{background:#e5342d;color:#fff}
@keyframes waiRec{70%{box-shadow:0 0 0 10px rgba(209,47,42,0)}100%{box-shadow:0 0 0 0 rgba(209,47,42,0)}}
#wai .wai-in .send{width:50px;height:50px;margin-left:4px;color:#fff;background:linear-gradient(135deg,#46b0ff 0%,#0a63d6 55%,#0847b0 100%);animation:waiGlow 2.6s ease-in-out infinite}
#wai .wai-in .send svg{width:22px;height:22px;margin:0 1px 0 -1px;transition:transform .25s cubic-bezier(.3,1.6,.5,1)}
#wai .wai-in .send:hover{transform:translateY(-2px) scale(1.06);animation-play-state:paused;box-shadow:0 12px 26px rgba(10,99,214,.6)!important}
#wai .wai-in .send:hover svg{transform:translate(2px,-2px) rotate(8deg)}
#wai .wai-in .send:active{transform:scale(.94)}
#wai .wai-in .send:disabled{animation:none;background:#c9d5e8;box-shadow:none;transform:none;cursor:not-allowed}
#wai .wai-in .send.stop{background:linear-gradient(135deg,#2a3f6b,#14213d);animation:none}
#wai .wai-in .send.fly svg{animation:waiFly .55s ease}
@keyframes waiGlow{0%,100%{transform:scale(1);box-shadow:0 6px 14px rgba(10,99,214,.38),0 0 0 0 rgba(42,155,255,.35)}50%{transform:scale(1.045);box-shadow:0 10px 22px rgba(10,99,214,.55),0 0 0 7px rgba(42,155,255,0)}}
@keyframes waiFly{0%{transform:none;opacity:1}45%{transform:translate(18px,-18px) scale(.7);opacity:0}46%{transform:translate(-18px,18px) scale(.7);opacity:0}100%{transform:none;opacity:1}}
@media(prefers-reduced-motion:reduce){#wai .wai-in .send,#wai .wai-in .send.fly svg{animation:none}}


#wai .wai-hint{display:flex;align-items:center;justify-content:center;gap:8px;width:100%;margin:7px 0 0;padding:0;color:#0a55c8;font-weight:600;font-size:.72rem;line-height:1.3}
#wai .wai-hint::before,#wai .wai-hint::after{content:"";flex:1;height:1px;background:linear-gradient(90deg,transparent,#8dbcf5)}
#wai .wai-hint::after{background:linear-gradient(270deg,transparent,#8dbcf5)}
#wai .wai-hint svg{width:16px;height:16px;stroke-width:2.2}
#wai .wai-hint span{white-space:nowrap}
#wai .wai-hint b{font-weight:600}
#wai .wai-hint:hover span{text-decoration:underline}
#wai .wai-sm{display:flex;align-items:center;justify-content:center;gap:8px;margin:7px -10px 0;padding:8px 14px;
  background:#e4eeff;color:#1b3a6e;font-size:.68rem;font-weight:500;line-height:1.35;text-align:center}
#wai .wai-sm::before{content:"";flex:none;width:20px;height:20px;background:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%230b3a8c' stroke-width='1.6' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z'/%3E%3Cpath d='M8.5 12l2.5 2.5 4.5-5'/%3E%3C/svg%3E") center/contain no-repeat}
/* hard reset so site-wide input/button styles can't add boxes, borders or shadows */
#wai .wai-in textarea,#wai .wai-in textarea:focus,#wai .wai-in textarea:hover,#wai .wai-in textarea:active{-webkit-appearance:none!important;appearance:none!important;background:transparent!important;border:0!important;border-left:1px solid #d6e2f5!important;border-radius:0!important;box-shadow:none!important;outline:0!important;margin:0!important;width:auto;height:auto}
#wai .wai-in .mic,#wai .wai-in .mic:focus,#wai .wai-in .mic:active{background:transparent!important;box-shadow:none!important;border:0!important}
#wai .wai-in .mic:hover{background:#eef4fd!important}
#wai .wai-in .mic.rec{background:#e5342d!important;color:#fff!important}
#wai .wai-in .send,#wai .wai-in .send:focus,#wai .wai-in .send:active{border:0!important}
#wai .wai-hint,#wai .wai-hint:hover,#wai .wai-hint:focus,#wai .wai-hint:active{background:none!important;border:0!important;box-shadow:none!important;outline:0!important;border-radius:0!important;-webkit-appearance:none;appearance:none}

/* ===== extra features: badge, menu, panels, feedback, compare, dark mode, large text ===== */
#wai .wai-badge{position:absolute;top:-3px;right:-3px;min-width:20px;height:20px;padding:0 5px;border-radius:99px;background:#e5342d;color:#fff;font-size:.7rem;font-weight:700;display:grid;place-items:center;border:2px solid #fff;line-height:1}
#wai .wai-menu{position:absolute;top:58px;right:10px;z-index:8;min-width:220px;padding:6px;border-radius:14px;background:#fff;border:1px solid var(--line);box-shadow:0 12px 32px rgba(15,31,61,.28)}
#wai .wai-mi{display:flex;align-items:center;gap:10px;width:100%;padding:9px 10px;border-radius:10px;font-size:.86rem;font-weight:600;color:var(--ink);text-align:left}
#wai .wai-mi:hover{background:#eef4fd}
#wai .wai-mi svg{width:18px;height:18px;color:var(--b)}
#wai .wai-pan{position:absolute;inset:0;z-index:7;display:flex;flex-direction:column;background:linear-gradient(180deg,#f2f7ff,#e4efff)}
#wai .wai-pt{display:flex;align-items:center;gap:10px;padding:12px 14px;color:#fff;background:linear-gradient(135deg,#0a43b0,#1b78ee)}
#wai .wai-pt b{font-size:1rem}
#wai .wai-pb{flex:1;overflow-y:auto;padding:12px;display:flex;flex-direction:column;gap:8px}
#wai .wai-li{display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:14px;background:#fff;box-shadow:0 2px 8px rgba(30,90,200,.1)}
#wai .wai-li .gr{flex:1;min-width:0;text-align:left}
#wai .wai-li .gr b{display:block;font-size:.88rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
#wai .wai-li .gr small{color:var(--mute);font-size:.72rem}
#wai .wai-li .x{width:30px;height:30px;border-radius:50%;display:grid;place-items:center;color:var(--mute);font-size:1.1rem;line-height:1}
#wai .wai-li .x:hover{background:#fdeceb;color:var(--red)}
#wai .wai-empty{text-align:center;color:var(--mute);padding:30px 10px;font-size:.88rem}
#wai .wai-set{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:12px;border-radius:14px;background:#fff;font-weight:600;font-size:.88rem}
#wai .wai-set input[type=checkbox]{-webkit-appearance:none;appearance:none;position:relative;width:44px;height:26px;border-radius:99px;background:#c9d5e8;transition:background .2s;flex:none;cursor:pointer}
#wai .wai-set input[type=checkbox]::after{content:"";position:absolute;top:3px;left:3px;width:20px;height:20px;border-radius:50%;background:#fff;transition:transform .2s;box-shadow:0 1px 3px rgba(0,0,0,.3)}
#wai .wai-set input[type=checkbox]:checked{background:#0a63d6}
#wai .wai-set input[type=checkbox]:checked::after{transform:translateX(18px)}
#wai .wai-seg{display:flex;gap:2px;padding:2px;border-radius:99px;background:#f1f6ff}
#wai .wai-seg button{padding:5px 11px;border-radius:99px;font-weight:700;font-size:.76rem;color:#33466b}
#wai .wai-seg button.on{background:linear-gradient(135deg,#2a9bff,#0a63d6);color:#fff}
#wai .wai-fine{font-size:.74rem;color:var(--mute);text-align:center;padding:6px 8px;line-height:1.5}
#wai .wai-ai{margin-top:6px;font-size:.72rem;color:var(--mute)}
#wai .wai-view{display:flex;align-items:center;justify-content:space-between;gap:8px;padding:8px 12px;border-radius:12px;background:#fff6dc;color:#7a5600;font-size:.78rem;font-weight:600}
#wai .wai-view button{padding:4px 10px;border-radius:99px;background:#fff;color:#7a5600;font-weight:700;font-size:.74rem;box-shadow:0 1px 4px rgba(0,0,0,.12)}
#wai .wai-acts .fb{padding:4px 8px}
#wai .wai-acts .fb.on{background:linear-gradient(135deg,#2a9bff,#0a63d6)}
#wai .wai-acts .fb.on svg{color:#fff}
#wai .wai-acts.ed{margin-top:-2px}
#wai .wai-acts.ed button{padding:3px 7px;opacity:.6}
#wai .wai-acts.ed button:hover{opacity:1}
#wai .wai-acts.ed svg{width:13px;height:13px}
#wai .wai-fav{margin-left:auto;font-size:1.15rem;line-height:1;color:#e5342d;padding:0 2px}
#wai .wai-cmp{display:grid;gap:6px 8px;margin-top:10px;font-size:.76rem;align-items:center}
#wai .wai-cmp .h{font-weight:700;color:var(--n);word-break:break-word}
#wai .wai-cmp .l{color:var(--mute)}
#wai.big .wai-b{font-size:1.08rem}
#wai.big .wai-in textarea{font-size:1.05rem!important}
#wai.big .wai-chip,#wai.big .wai-acts button,#wai.big .wai-sg button,#wai.big .wai-mi{font-size:.92rem}
#wai.dark{--ink:#e8eefc;--mute:#9db0d3;--line:#2b3b60;--soft:#1a2745;--n:#9cc7ff}
#wai.dark .wai-win{background:linear-gradient(180deg,#0e1a33,#0a1226)}
#wai.dark .wai-bar,#wai.dark .wai-card,#wai.dark .wai-sg button,#wai.dark .a .wai-b,#wai.dark .wai-acts button,#wai.dark .wai-chip,#wai.dark .wai-vp,#wai.dark .wai-btn.g,#wai.dark .wai-btn.r,#wai.dark .wai-menu,#wai.dark .wai-li,#wai.dark .wai-set,#wai.dark .wai-emptyx{background:#15223f;color:var(--ink)}
#wai.dark .wai-pan{background:linear-gradient(180deg,#0e1a33,#0a1226)}
#wai.dark .wai-in{background:#15223f}
#wai.dark .wai-sg button,#wai.dark .wai-btn.g,#wai.dark .wai-vp,#wai.dark .wai-menu{border-color:#2b3b60}
#wai.dark .wai-in textarea,#wai.dark .wai-in textarea:focus{color:#e8eefc!important}
#wai.dark .wai-in textarea::placeholder{color:#7f93b8}
#wai.dark .wai-in .mic:hover,#wai.dark .wai-mi:hover{background:#1d2e52!important}
#wai.dark .wai-bar .lg,#wai.dark .wai-seg{background:#0f1a33}
#wai.dark .wai-bar .lg button,#wai.dark .wai-seg button{color:#b9cdf5}
#wai.dark .wai-bar .lg button.on,#wai.dark .wai-seg button.on{color:#fff}
#wai.dark .a .wai-b b{color:#8fc0ff}
#wai.dark .wai-acts button,#wai.dark .wai-chip{color:#cfe0ff}
#wai.dark .wai-sg button span{background:#1d2e52}
#wai.dark .wai-sm{background:#13203d;color:#b9cdf5}
#wai.dark .wai-sm::before{filter:invert(.85)}
#wai.dark .wai-hint{color:#7db7ff!important}
#wai.dark .wai-view{background:#3a3010;color:#ffd770}
#wai.dark .wai-view button{background:#15223f;color:#ffd770}
#wai.dark .wai-pill{background:#1d2e52}

#wai .wai-fbp{display:flex;flex-direction:column;gap:8px;margin-top:6px;padding:10px;border-radius:14px;background:#fff;box-shadow:0 2px 10px rgba(30,90,200,.12);max-width:100%}
#wai .wai-fbp .rs{display:flex;flex-wrap:wrap;gap:6px}
#wai .wai-fbp .rs button{padding:5px 11px;border-radius:99px;background:#eef4fd;color:#1b3a6e;font-weight:600;font-size:.76rem}
#wai .wai-fbp .rs button.on{background:var(--b);color:#fff}
#wai .wai-fbp input,#wai .wai-fbx textarea,#wai .wai-sel{width:100%;padding:9px 12px;border-radius:12px;border:1px solid #cddcf3!important;background:#fff!important;font:inherit;font-size:.86rem;color:var(--ink);outline:0}
#wai .wai-fbx textarea{min-height:90px;resize:vertical}
#wai .wai-stars{display:flex;gap:4px;justify-content:center;padding:4px 0}
#wai .wai-stars button{font-size:2rem;line-height:1;color:#c9d5e8;padding:2px}
#wai .wai-stars button.on{color:#f5a623}
#wai .wai-vrow{display:flex;flex-direction:column;gap:8px;padding:12px;border-radius:14px;background:#fff;font-weight:600;font-size:.88rem}
#wai .wai-vrow .ln{display:flex;gap:8px}
#wai .wai-vrow .ln .wai-sel{flex:1;min-width:0}
#wai.dark .wai-fbp,#wai.dark .wai-vrow{background:#15223f;color:var(--ink)}
#wai.dark .wai-fbp input,#wai.dark .wai-fbx textarea,#wai.dark .wai-sel{background:#0f1a33!important;border-color:#2b3b60!important;color:#e8eefc}
#wai.dark .wai-fbp .rs button{background:#1d2e52;color:#cfe0ff}
#wai .wai-toast{position:absolute;left:50%;top:104px;transform:translate(-50%,-10px);max-width:86%;padding:9px 16px;border-radius:10px;background:#14213d;color:#fff;font-size:.8rem;font-weight:600;text-align:center;opacity:0;pointer-events:none;z-index:5}
#wai .wai-toast.show{opacity:1;transform:translate(-50%,0)}

/* phones */
@media(max-width:560px){#wai .wai-win{inset:0;width:100%;height:100%;border-radius:0}#wai .wai-fab{right:14px;bottom:14px}}

@media(prefers-reduced-motion:reduce){
  #wai .wai-fab::after{animation:none}#wai .wai-fab .tip{transition:none}
  #wai .wai-wave i{animation:none;height:10px}#wai .wai-in .mic.rec{animation:none}}

/* ===== Animated team card ===== */
.wk-team-title{font-weight:700;font-size:13px;margin:6px 0 2px;opacity:0;animation:wkFade .5s .05s forwards}
.wk-team{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin-top:8px}
.wk-member{position:relative;overflow:hidden;text-align:center;padding:14px 8px 12px;border-radius:16px;
  color:#fff;background:linear-gradient(135deg,#6a11cb,#2575fc);
  box-shadow:0 6px 18px rgba(37,117,252,.35);
  opacity:0;transform:translateY(24px) scale(.9);
  animation:wkIn .6s cubic-bezier(.2,.9,.3,1.2) forwards;
  transition:transform .25s, box-shadow .25s}
.wk-member:nth-child(2){background:linear-gradient(135deg,#f7971e,#ff512f)}
.wk-member:nth-child(3){background:linear-gradient(135deg,#11998e,#38ef7d)}
.wk-member:nth-child(4){background:linear-gradient(135deg,#ee0979,#ff6a00)}
.wk-member:hover{transform:translateY(-4px) scale(1.03);box-shadow:0 10px 24px rgba(0,0,0,.28)}
.wk-member::after{content:"";position:absolute;top:0;left:-120%;width:60%;height:100%;
  background:linear-gradient(120deg,transparent,rgba(255,255,255,.38),transparent);
  animation:wkShine 3.2s ease-in-out infinite;animation-delay:1.2s}
.wk-avatar{width:64px;height:64px;border-radius:50%;object-fit:cover;margin:0 auto 8px;
  border:3px solid #fff;display:flex;align-items:center;justify-content:center;
  background:rgba(255,255,255,.2);font-size:26px;font-weight:700;
  animation:wkFloat 3s ease-in-out infinite}
.wk-name{font-weight:700;font-size:14px;line-height:1.2}
.wk-role{display:inline-block;margin-top:6px;padding:3px 10px;border-radius:999px;
  background:rgba(255,255,255,.24);font-size:11px;letter-spacing:.3px}
.wk-foot{grid-column:1/-1;text-align:center;font-size:12px;opacity:0;animation:wkFade .6s .9s forwards}
.wk-heart{display:inline-block;animation:wkBeat 1.2s ease-in-out infinite}
@keyframes wkIn{to{opacity:1;transform:none}}
@keyframes wkFade{to{opacity:1}}
@keyframes wkShine{0%{left:-120%}60%,100%{left:160%}}
@keyframes wkFloat{0%,100%{transform:translateY(0)}50%{transform:translateY(-4px)}}
@keyframes wkBeat{0%,100%{transform:scale(1)}50%{transform:scale(1.25)}}
@media (prefers-reduced-motion:reduce){
  .wk-member,.wk-avatar,.wk-member::after,.wk-heart{animation:none!important;opacity:1;transform:none}
}
</style>

<button class="wai-fab" id="waiFab" aria-label="Open WorkOnnect AI"><span class="tip" id="waiTip" role="status"><b id="waiTipT"></b><i id="waiTipX" role="button" aria-label="Close">×</i></span>
  <span class="wai-badge" id="waiBadge" hidden></span><svg viewBox="0 0 24 24"><path d="M12 3l1.8 4.6L18.5 9l-4.7 1.4L12 15l-1.8-4.6L5.5 9l4.7-1.4zM18 15l.8 2.2L21 18l-2.2.8L18 21l-.8-2.2L15 18l2.2-.8z"/></svg></button>

<section class="wai-win" role="dialog" aria-label="WorkOnnect AI assistant">
  <header class="wai-head">
    <span class="wai-av"><svg viewBox="0 0 24 24"><path d="M12 3l1.8 4.6L18.5 9l-4.7 1.4L12 15l-1.8-4.6L5.5 9l4.7-1.4z"/></svg><i></i></span>
    <div class="wai-ht"><b>WorkOnnect AI</b><small id="waiSub"></small></div>
    <button class="wai-ib" id="waiPause" hidden><svg viewBox="0 0 24 24"><path d="M8 5v14M16 5v14"/></svg></button>
    <button class="wai-ib" id="waiSpk" aria-pressed="false"></button>
    <button class="wai-ib" id="waiMenu" aria-haspopup="true" aria-expanded="false"><svg viewBox="0 0 24 24"><circle cx="12" cy="5" r="1.3" fill="currentColor"/><circle cx="12" cy="12" r="1.3" fill="currentColor"/><circle cx="12" cy="19" r="1.3" fill="currentColor"/></svg></button>
    <button class="wai-ib" id="waiClose"><svg viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
  </header>
  <div class="wai-bar"><span id="waiBarL"></span><div class="lg" role="group"><button data-l="en" class="on">EN</button><button data-l="kn">ಕನ್ನಡ</button><button data-l="hi">हिं</button></div></div>
  <div class="wai-msgs" id="waiMsgs" role="log" aria-live="polite"></div>
  <div class="wai-strip" id="waiStrip"></div>
  <div class="wai-foot">
    <div class="wai-vp" id="waiVp" hidden>
    <div class="wai-wave"><i></i><i></i><i></i><i></i><i></i></div>
    <span id="waiVpT"></span>
    <button id="waiVpRetry" type="button">↻</button>
    <button id="waiVpCancel" type="button">✕</button>
  </div>
    <div class="wai-in">
      <textarea id="waiTx" rows="1" maxlength="600"></textarea>
      <button class="mic" id="waiMic"><svg viewBox="0 0 24 24"><rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3"/></svg></button>
      <button class="send" id="waiSend"></button>
    </div>
    <button type="button" id="waiHint" class="wai-hint"><svg viewBox="0 0 24 24"><path d="M4 10v4M8 6v12M12 3v18M16 7v10M20 10v4"/></svg><span>Tap the mic and speak in Kannada, Hindi or English ›</span></button>
    <div class="wai-sm" id="waiFoot"></div>
  </div>
  <div class="wai-menu" id="waiMenuP" role="menu" hidden>
    <button class="wai-mi" id="waiNew" role="menuitem"><svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg><span></span></button>
    <button class="wai-mi" id="waiHist" role="menuitem"><svg viewBox="0 0 24 24"><path d="M3 12a9 9 0 1 0 3-6.7M3 4v5h5M12 7v5l3 2"/></svg><span></span></button>
    <button class="wai-mi" id="waiFav" role="menuitem"><svg viewBox="0 0 24 24"><path d="M12 20s-7-4.6-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.4-7 10-7 10z"/></svg><span></span></button>
    <button class="wai-mi" id="waiLoc" role="menuitem"><svg viewBox="0 0 24 24"><path d="M12 21s7-6 7-11a7 7 0 0 0-14 0c0 5 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/></svg><span></span></button>
    <button class="wai-mi" id="waiSup" role="menuitem"><svg viewBox="0 0 24 24"><path d="M4 14v-2a8 8 0 0 1 16 0v2M4 14h3v5H5a1 1 0 0 1-1-1zM20 14h-3v5h2a1 1 0 0 0 1-1z"/></svg><span></span></button>
    <button class="wai-mi" id="waiFbk" role="menuitem"><svg viewBox="0 0 24 24"><path d="M4 5h16v11H9l-5 4z"/><path d="M8 9h8M8 12h5"/></svg><span></span></button>
    <button class="wai-mi" id="waiSet" role="menuitem"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M19 12a7 7 0 0 0-.1-1.2l2-1.5-2-3.4-2.3.9a7 7 0 0 0-2-1.2L14.2 3h-4l-.4 2.6a7 7 0 0 0-2 1.2l-2.3-.9-2 3.4 2 1.5A7 7 0 0 0 5 12c0 .4 0 .8.1 1.2l-2 1.5 2 3.4 2.3-.9a7 7 0 0 0 2 1.2l.4 2.6h4l.4-2.6a7 7 0 0 0 2-1.2l2.3.9 2-3.4-2-1.5c.1-.4.1-.8.1-1.2z"/></svg><span></span></button>
  </div>
  <div class="wai-pan" id="waiPan" role="dialog" aria-modal="true" hidden><div class="wai-pt"><button class="wai-ib" id="waiPanBack" type="button"><svg viewBox="0 0 24 24"><path d="M15 5l-7 7 7 7"/></svg></button><b id="waiPanT"></b></div><div class="wai-pb" id="waiPanB"></div></div>
  <div class="wai-toast" id="waiToast" role="status"></div>
 
</section>

<script>
(function(){
var root=document.getElementById("wai"),CSRF=root.dataset.csrf,ROLE=root.dataset.role,NAME=root.dataset.name,KEY="wai_"+root.dataset.uid;
var $=function(i){return document.getElementById(i)},box=$("waiMsgs"),tx=$("waiTx"),send=$("waiSend"),strip=$("waiStrip"),spkB=$("waiSpk"),mic=$("waiMic");
var lang="en",speak=false,busy=false,hist=[],viaVoice=false,lastChips=[],speaking=false,revealing=false,revTimer=null,finishRev=null;
try{lang=localStorage.getItem("wai_lang")||"en";if(!/^(en|kn|hi)$/.test(lang))lang="en";speak=localStorage.getItem("wai_spk")=="1"}catch(e){}
var LC={en:"en-IN",kn:"kn-IN",hi:"hi-IN"};
var SET={dark:false,big:false,sound:true,speed:1,voice:{}},unread=0,viewing=false,lastAsk=null,SUPPORT_URL="",FEEDBACK_URL="ai_chat.php";/* FEEDBACK_URL: where feedback is posted (default: the same ai_chat.php) *//* SUPPORT_URL: set e.g. "contact.php" to open your support page; empty = ask the assistant */
try{var _s=JSON.parse(localStorage.getItem("wai_set")||"{}");for(var _k in _s)if(_k in SET)SET[_k]=_s[_k];if(!SET.voice||typeof SET.voice!="object")SET.voice={}}catch(e){}
function saveSet(){try{localStorage.setItem("wai_set",JSON.stringify(SET))}catch(e){}}
function applySet(){root.classList.toggle("dark",!!SET.dark);root.classList.toggle("big",!!SET.big)}
applySet();


/* ---------- interface text (English / ಕನ್ನಡ / हिन्दी) ---------- */
var UI={
en:{tip:"Hi %s, need help? ✨",sub:"Online",bar:"Language",ph:"Type your message…",hi:"Hi %s 👋",subc:"Find trusted workers, compare prices and book — just ask.",subw:"Manage your jobs, earnings and availability — just ask.",
 foot:"Bookings are made only after you press Confirm. Never share OTPs or card details.",lis:"Listening… please speak",copy:"Copy",copied:"Copied",listen:"Listen",newc:"New conversation",close:"Close",spkon:"Voice replies: on",spkoff:"Voice replies: off",stop:"Stop",
 langset:"Language changed to English",send:"Send",menu:"Menu",fbk:"Send feedback",vc:"Voice",vauto:"Auto (best available)",vnone:"No voice installed for this language on this device — an online voice is used.",prev:"Preview",vsample:"Hello, how can I help you?",fbrate:"How was your experience?",fbplace:"Tell us more (optional)",fbsend:"Send",fbwhy:"What went wrong?",rs1:"Wrong answer",rs2:"Not clear",rs3:"Too slow",rs4:"Other",fbsent:"Feedback sent. Thank you!",pick:"Please choose a rating first.",hist:"Chat history",fav:"Favourite workers",loc:"Share my location",sup:"Talk to support",set:"Settings",good:"Helpful",bad:"Not helpful",thx:"Thanks for your feedback",retry:"Retry",edit:"Edit message",cmp:"Compare workers",dark:"Dark mode",big:"Large text",snd:"Notification sound",spd:"Voice speed",slow:"Slow",norm:"Normal",fast:"Fast",clr:"Clear chat history",clrq:"Delete all saved chats on this device?",cleared:"Chat history cleared",ai:"AI assistant — answers may not always be correct. Chats stay in this browser only. Never share OTPs or card details.",aishort:"🤖 AI assistant · may make mistakes",nohist:"No past chats yet.",nofav:"No favourites yet. Tap ♡ on a worker.",past:"Past chat",backc:"Back to current chat",locing:"Getting your location…",locshared:"Shared my location",locfail:"Couldn't get your location. Please allow location access.",hint:"Tap the mic and speak in Kannada, Hindi or English ›",findsim:"Find similar",viewp:"View profile",voicefail:"Sorry, I couldn't play the voice. Please check your internet connection.",online:"No voice for this language on your device, so I'm using an online voice.",novoice:"A natural English voice isn't installed on this device, so I'll use the default voice.",micoff:"Please allow microphone access in your browser to use voice.",nospeech:"Sorry, I didn't catch that. Please try again.",micnet:"Voice typing needs an internet connection in this browser. You can still type your message.",neterr:"Sorry, there seems to be a network problem. Please check your connection and try again.",nomic:"Voice input isn't supported in this browser."},
kn:{tip:"ನಮಸ್ಕಾರ %s, ಸಹಾಯ ಬೇಕೆ? ✨",sub:"ಆನ್‌ಲೈನ್",bar:"ಭಾಷೆ",ph:"ನಿಮ್ಮ ಸಂದೇಶ ಟೈಪ್ ಮಾಡಿ…",hi:"ನಮಸ್ಕಾರ %s 👋",subc:"ವಿಶ್ವಾಸಾರ್ಹ ಕೆಲಸಗಾರರನ್ನು ಹುಡುಕಿ, ಬೆಲೆ ಹೋಲಿಸಿ, ಬುಕ್ ಮಾಡಿ — ಕೇಳಿ ಸಾಕು.",subw:"ನಿಮ್ಮ ಕೆಲಸ, ಗಳಿಕೆ ಮತ್ತು ಲಭ್ಯತೆ ನಿರ್ವಹಿಸಿ — ಕೇಳಿ ಸಾಕು.",
 foot:"Confirm ಒತ್ತಿದ ನಂತರವೇ ಬುಕಿಂಗ್ ಆಗುತ್ತದೆ. OTP ಅಥವಾ ಕಾರ್ಡ್ ವಿವರ ಯಾರಿಗೂ ಹೇಳಬೇಡಿ.",lis:"ಆಲಿಸುತ್ತಿದ್ದೇನೆ… ದಯವಿಟ್ಟು ಮಾತನಾಡಿ",copy:"ನಕಲಿಸಿ",copied:"ನಕಲಿಸಲಾಗಿದೆ",listen:"ಕೇಳಿ",newc:"ಹೊಸ ಸಂಭಾಷಣೆ",close:"ಮುಚ್ಚಿ",spkon:"ಧ್ವನಿ ಉತ್ತರ: ಆನ್",spkoff:"ಧ್ವನಿ ಉತ್ತರ: ಆಫ್",stop:"ನಿಲ್ಲಿಸಿ",
 langset:"ಭಾಷೆಯನ್ನು ಕನ್ನಡಕ್ಕೆ ಬದಲಾಯಿಸಲಾಗಿದೆ",send:"ಕಳುಹಿಸಿ",menu:"ಮೆನು",fbk:"ಪ್ರತಿಕ್ರಿಯೆ ಕಳುಹಿಸಿ",vc:"ಧ್ವನಿ",vauto:"ಸ್ವಯಂ (ಉತ್ತಮವಾದದ್ದು)",vnone:"ಈ ಸಾಧನದಲ್ಲಿ ಈ ಭಾಷೆಯ ಧ್ವನಿ ಇಲ್ಲ — ಆನ್‌ಲೈನ್ ಧ್ವನಿ ಬಳಸಲಾಗುತ್ತದೆ.",prev:"ಕೇಳಿ ನೋಡಿ",vsample:"ನಮಸ್ಕಾರ, ನಾನು ನಿಮಗೆ ಹೇಗೆ ಸಹಾಯ ಮಾಡಲಿ?",fbrate:"ನಿಮ್ಮ ಅನುಭವ ಹೇಗಿತ್ತು?",fbplace:"ಇನ್ನಷ್ಟು ತಿಳಿಸಿ (ಐಚ್ಛಿಕ)",fbsend:"ಕಳುಹಿಸಿ",fbwhy:"ಏನು ತಪ್ಪಾಯಿತು?",rs1:"ತಪ್ಪು ಉತ್ತರ",rs2:"ಸ್ಪಷ್ಟವಿಲ್ಲ",rs3:"ತುಂಬಾ ನಿಧಾನ",rs4:"ಇತರೆ",fbsent:"ಪ್ರತಿಕ್ರಿಯೆ ಕಳುಹಿಸಲಾಗಿದೆ. ಧನ್ಯವಾದ!",pick:"ದಯವಿಟ್ಟು ಮೊದಲು ರೇಟಿಂಗ್ ಆಯ್ಕೆಮಾಡಿ.",hist:"ಚಾಟ್ ಇತಿಹಾಸ",fav:"ಮೆಚ್ಚಿನ ಕೆಲಸಗಾರರು",loc:"ನನ್ನ ಸ್ಥಳ ಹಂಚಿ",sup:"ಸಹಾಯ ತಂಡದೊಂದಿಗೆ ಮಾತನಾಡಿ",set:"ಸೆಟ್ಟಿಂಗ್‌ಗಳು",good:"ಸಹಾಯಕ",bad:"ಸಹಾಯಕವಲ್ಲ",thx:"ನಿಮ್ಮ ಪ್ರತಿಕ್ರಿಯೆಗೆ ಧನ್ಯವಾದ",retry:"ಮತ್ತೆ ಪ್ರಯತ್ನಿಸಿ",edit:"ಸಂದೇಶ ತಿದ್ದಿ",cmp:"ಕೆಲಸಗಾರರನ್ನು ಹೋಲಿಸಿ",dark:"ಡಾರ್ಕ್ ಮೋಡ್",big:"ದೊಡ್ಡ ಅಕ್ಷರ",snd:"ಅಧಿಸೂಚನೆ ಧ್ವನಿ",spd:"ಧ್ವನಿ ವೇಗ",slow:"ನಿಧಾನ",norm:"ಸಾಮಾನ್ಯ",fast:"ವೇಗ",clr:"ಚಾಟ್ ಇತಿಹಾಸ ಅಳಿಸಿ",clrq:"ಈ ಸಾಧನದಲ್ಲಿ ಉಳಿಸಿದ ಎಲ್ಲಾ ಚಾಟ್‌ಗಳನ್ನು ಅಳಿಸಬೇಕೆ?",cleared:"ಚಾಟ್ ಇತಿಹಾಸ ಅಳಿಸಲಾಗಿದೆ",ai:"AI ಸಹಾಯಕ — ಉತ್ತರಗಳು ಯಾವಾಗಲೂ ಸರಿಯಾಗಿರಬೇಕೆಂದಿಲ್ಲ. ಚಾಟ್‌ಗಳು ಈ ಬ್ರೌಸರ್‌ನಲ್ಲಿ ಮಾತ್ರ ಇರುತ್ತವೆ. OTP ಅಥವಾ ಕಾರ್ಡ್ ವಿವರ ಹಂಚಬೇಡಿ.",aishort:"🤖 AI ಸಹಾಯಕ · ತಪ್ಪುಗಳಾಗಬಹುದು",nohist:"ಇನ್ನೂ ಹಿಂದಿನ ಚಾಟ್‌ಗಳಿಲ್ಲ.",nofav:"ಇನ್ನೂ ಮೆಚ್ಚಿನವರಿಲ್ಲ. ಕೆಲಸಗಾರರ ಮೇಲೆ ♡ ಒತ್ತಿ.",past:"ಹಿಂದಿನ ಚಾಟ್",backc:"ಪ್ರಸ್ತುತ ಚಾಟ್‌ಗೆ ಮರಳಿ",locing:"ನಿಮ್ಮ ಸ್ಥಳ ಪಡೆಯಲಾಗುತ್ತಿದೆ…",locshared:"ನನ್ನ ಸ್ಥಳ ಹಂಚಲಾಗಿದೆ",locfail:"ಸ್ಥಳ ಪಡೆಯಲಾಗಲಿಲ್ಲ. ದಯವಿಟ್ಟು ಸ್ಥಳದ ಅನುಮತಿ ನೀಡಿ.",hint:"ಮೈಕ್ ಒತ್ತಿ ಕನ್ನಡ, ಹಿಂದಿ ಅಥವಾ ಇಂಗ್ಲಿಷ್‌ನಲ್ಲಿ ಮಾತನಾಡಿ ›",findsim:"ಇದೇ ರೀತಿಯವರನ್ನು ಹುಡುಕಿ",viewp:"ಪ್ರೊಫೈಲ್ ನೋಡಿ",voicefail:"ಕ್ಷಮಿಸಿ, ಧ್ವನಿ ಪ್ಲೇ ಮಾಡಲಾಗಲಿಲ್ಲ. ದಯವಿಟ್ಟು ಇಂಟರ್ನೆಟ್ ಪರಿಶೀಲಿಸಿ.",online:"ನಿಮ್ಮ ಸಾಧನದಲ್ಲಿ ಕನ್ನಡ ಧ್ವನಿ ಇಲ್ಲ, ಆದ್ದರಿಂದ ಆನ್‌ಲೈನ್ ಧ್ವನಿ ಬಳಸುತ್ತಿದ್ದೇನೆ.",novoice:"ಈ ಸಾಧನದಲ್ಲಿ ಕನ್ನಡ ಧ್ವನಿ ಇಲ್ಲ, ಆದ್ದರಿಂದ ಡೀಫಾಲ್ಟ್ ಧ್ವನಿ ಬಳಸುತ್ತೇನೆ.",micoff:"ಧ್ವನಿ ಬಳಸಲು ದಯವಿಟ್ಟು ಬ್ರೌಸರ್‌ನಲ್ಲಿ ಮೈಕ್ರೋಫೋನ್ ಅನುಮತಿ ನೀಡಿ.",nospeech:"ಕ್ಷಮಿಸಿ, ಕೇಳಿಸಲಿಲ್ಲ. ದಯವಿಟ್ಟು ಮತ್ತೊಮ್ಮೆ ಪ್ರಯತ್ನಿಸಿ.",micnet:"ಈ ಬ್ರೌಸರ್‌ನಲ್ಲಿ ಧ್ವನಿ ಟೈಪಿಂಗ್‌ಗೆ ಇಂಟರ್ನೆಟ್ ಬೇಕು. ನೀವು ಟೈಪ್ ಮಾಡಬಹುದು.",neterr:"ಕ್ಷಮಿಸಿ, ನೆಟ್‌ವರ್ಕ್ ಸಮಸ್ಯೆ ಇರುವಂತಿದೆ. ದಯವಿಟ್ಟು ಸಂಪರ್ಕ ಪರಿಶೀಲಿಸಿ ಮತ್ತೆ ಪ್ರಯತ್ನಿಸಿ.",nomic:"ಈ ಬ್ರೌಸರ್‌ನಲ್ಲಿ ಧ್ವನಿ ಇನ್‌ಪುಟ್ ಬೆಂಬಲಿತವಿಲ್ಲ."},
hi:{tip:"नमस्ते %s, मदद चाहिए? ✨",sub:"ऑनलाइन",bar:"भाषा",ph:"अपना संदेश लिखें…",hi:"नमस्ते %s 👋",subc:"भरोसेमंद वर्कर खोजें, कीमतें तुलना करें और बुक करें — बस पूछिए।",subw:"अपने जॉब, कमाई और उपलब्धता संभालें — बस पूछिए।",
 foot:"बुकिंग Confirm दबाने के बाद ही होती है। OTP या कार्ड की जानकारी किसी को न बताएँ।",lis:"सुन रहा हूँ… कृपया बोलिए",copy:"कॉपी",copied:"कॉपी हो गया",listen:"सुनें",newc:"नई बातचीत",close:"बंद करें",spkon:"आवाज़ में जवाब: चालू",spkoff:"आवाज़ में जवाब: बंद",stop:"रोकें",
 langset:"भाषा हिन्दी में बदल दी गई है",send:"भेजें",menu:"मेन्यू",fbk:"फ़ीडबैक भेजें",vc:"आवाज़",vauto:"ऑटो (सबसे अच्छी)",vnone:"इस डिवाइस पर इस भाषा की आवाज़ नहीं है — ऑनलाइन आवाज़ इस्तेमाल होगी।",prev:"सुनकर देखें",vsample:"नमस्ते, मैं आपकी कैसे मदद कर सकता हूँ?",fbrate:"आपका अनुभव कैसा रहा?",fbplace:"और बताइए (वैकल्पिक)",fbsend:"भेजें",fbwhy:"क्या गलत हुआ?",rs1:"गलत जवाब",rs2:"साफ़ नहीं",rs3:"बहुत धीमा",rs4:"अन्य",fbsent:"फ़ीडबैक भेज दिया गया। धन्यवाद!",pick:"कृपया पहले रेटिंग चुनें।",hist:"चैट इतिहास",fav:"पसंदीदा वर्कर",loc:"मेरी लोकेशन भेजें",sup:"सपोर्ट से बात करें",set:"सेटिंग्स",good:"काम का",bad:"काम का नहीं",thx:"आपकी प्रतिक्रिया के लिए धन्यवाद",retry:"फिर कोशिश करें",edit:"संदेश बदलें",cmp:"वर्कर की तुलना करें",dark:"डार्क मोड",big:"बड़े अक्षर",snd:"नोटिफ़िकेशन आवाज़",spd:"आवाज़ की गति",slow:"धीमी",norm:"सामान्य",fast:"तेज़",clr:"चैट इतिहास मिटाएँ",clrq:"इस डिवाइस पर सहेजी सभी चैट मिटाएँ?",cleared:"चैट इतिहास मिटा दिया",ai:"AI सहायक — जवाब हमेशा सही हों, ज़रूरी नहीं। चैट सिर्फ़ इसी ब्राउज़र में रहती हैं। OTP या कार्ड की जानकारी साझा न करें।",aishort:"🤖 AI सहायक · गलतियाँ हो सकती हैं",nohist:"अभी कोई पुरानी चैट नहीं।",nofav:"अभी कोई पसंदीदा नहीं। वर्कर पर ♡ दबाएँ।",past:"पुरानी चैट",backc:"मौजूदा चैट पर लौटें",locing:"आपकी लोकेशन ली जा रही है…",locshared:"मेरी लोकेशन भेजी",locfail:"लोकेशन नहीं मिली। कृपया लोकेशन की अनुमति दें।",hint:"माइक दबाएँ और कन्नड़, हिन्दी या अंग्रेज़ी में बोलें ›",findsim:"मिलते-जुलते खोजें",viewp:"प्रोफ़ाइल देखें",voicefail:"क्षमा करें, आवाज़ नहीं चल सकी। कृपया इंटरनेट जाँचें।",online:"इस डिवाइस पर इस भाषा की आवाज़ नहीं है, इसलिए ऑनलाइन आवाज़ इस्तेमाल कर रहा हूँ।",novoice:"इस डिवाइस पर हिन्दी आवाज़ उपलब्ध नहीं है, इसलिए डिफ़ॉल्ट आवाज़ इस्तेमाल करूँगा।",micoff:"आवाज़ का उपयोग करने के लिए कृपया ब्राउज़र में माइक्रोफ़ोन की अनुमति दें।",nospeech:"क्षमा करें, मैं सुन नहीं पाया। कृपया फिर कोशिश करें।",micnet:"इस ब्राउज़र में वॉइस टाइपिंग के लिए इंटरनेट चाहिए। आप टाइप कर सकते हैं।",neterr:"क्षमा करें, नेटवर्क में समस्या लग रही है। कृपया कनेक्शन जाँचें और फिर कोशिश करें।",nomic:"इस ब्राउज़र में वॉइस इनपुट समर्थित नहीं है।"}};
function u(k,a){var s=(UI[lang]&&UI[lang][k])||UI.en[k]||k;return a!=null?s.replace("%s",a):s}

var VX={
 en:{listening:"Listening… tap the mic to stop",review:"Sending in a moment… edit or tap ✕ to cancel.",retry:"Try again",cancel:"Cancel",pause:"Pause",resume:"Resume",nomicdev:"No microphone was found on this device.",nolang:"This browser can't recognize this language by voice. Please type, or try Chrome/Edge.",speaking:"Speaking…"},
 kn:{listening:"ಆಲಿಸುತ್ತಿದ್ದೇನೆ… ನಿಲ್ಲಿಸಲು ಮೈಕ್ ಒತ್ತಿ",review:"ಸ್ವಲ್ಪ ಹೊತ್ತಿನಲ್ಲಿ ಕಳುಹಿಸಲಾಗುತ್ತದೆ… ತಿದ್ದಿ ಅಥವಾ ✕ ಒತ್ತಿ ರದ್ದು ಮಾಡಿ.",retry:"ಮತ್ತೆ ಪ್ರಯತ್ನಿಸಿ",cancel:"ರದ್ದು",pause:"ವಿರಾಮ",resume:"ಮುಂದುವರಿಸಿ",nomicdev:"ಈ ಸಾಧನದಲ್ಲಿ ಮೈಕ್ರೋಫೋನ್ ಸಿಗಲಿಲ್ಲ.",nolang:"ಈ ಬ್ರೌಸರ್ ಈ ಭಾಷೆಯನ್ನು ಧ್ವನಿಯಿಂದ ಗುರುತಿಸಲಾರದು. ಟೈಪ್ ಮಾಡಿ ಅಥವಾ Chrome/Edge ಬಳಸಿ.",speaking:"ಮಾತನಾಡುತ್ತಿದ್ದೇನೆ…"},
 hi:{listening:"सुन रहा हूँ… रोकने के लिए माइक दबाएँ",review:"थोड़ी देर में भेज दिया जाएगा… बदलें या ✕ दबाकर रद्द करें।",retry:"फिर कोशिश करें",cancel:"रद्द करें",pause:"रोकें",resume:"जारी रखें",nomicdev:"इस डिवाइस पर माइक्रोफ़ोन नहीं मिला।",nolang:"यह ब्राउज़र इस भाषा को आवाज़ से नहीं पहचान सकता। कृपया टाइप करें या Chrome/Edge आज़माएँ।",speaking:"बोल रहा हूँ…"}};

function vx(k){return (VX[lang]&&VX[lang][k])||VX.en[k]}
var vpEl=$("waiVp"),vpT=$("waiVpT"),pauseB=$("waiPause");
function vp(s,msg){vpEl.hidden=!s;vpEl.dataset.s=s||"";vpT.textContent=msg||""}

/* labels used inside cards */
var CL={kn:{"Worker":"ಕೆಲಸಗಾರ","Job":"ಕೆಲಸ","When":"ಯಾವಾಗ","Where":"ಎಲ್ಲಿ","Review your booking":"ನಿಮ್ಮ ಬುಕಿಂಗ್ ಪರಿಶೀಲಿಸಿ","Confirm booking":"ಬುಕಿಂಗ್ ದೃಢೀಕರಿಸಿ","Not now":"ಈಗ ಬೇಡ","Booking…":"ಬುಕ್ ಆಗುತ್ತಿದೆ…","Nothing is booked until you press Confirm.":"ನೀವು ದೃಢೀಕರಿಸುವವರೆಗೆ ಏನೂ ಬುಕ್ ಆಗುವುದಿಲ್ಲ.","Available":"ಲಭ್ಯ","Busy":"ಬ್ಯುಸಿ","View profile":"ಪ್ರೊಫೈಲ್ ನೋಡಿ","Book":"ಬುಕ್ ಮಾಡಿ","New":"ಹೊಸ","jobs done":"ಕೆಲಸ ಪೂರ್ಣ","exp":"ಅನುಭವ","Estimated price":"ಅಂದಾಜು ಬೆಲೆ","Typical":"ಸಾಮಾನ್ಯ","based on":"ಆಧಾರ:","past paid WorkOnnect jobs. This is an estimate, not a confirmed quotation.":"ಹಿಂದಿನ ಪಾವತಿಸಿದ WorkOnnect ಕೆಲಸಗಳು. ಇದು ಅಂದಾಜು ಮಾತ್ರ, ಖಚಿತ ಕೊಟೇಶನ್ ಅಲ್ಲ.","Request sent":"ವಿನಂತಿ ಕಳುಹಿಸಲಾಗಿದೆ","Track booking":"ಬುಕಿಂಗ್ ಟ್ರ್ಯಾಕ್ ಮಾಡಿ","Your bookings":"ನಿಮ್ಮ ಬುಕಿಂಗ್‌ಗಳು","Your jobs":"ನಿಮ್ಮ ಕೆಲಸಗಳು","Nothing here yet.":"ಇನ್ನೂ ಏನೂ ಇಲ್ಲ.","Booking":"ಬುಕಿಂಗ್","Cancel":"ರದ್ದು","A cancellation fee of ₹":"ರದ್ದು ಶುಲ್ಕ ₹","applies.":"ಅನ್ವಯಿಸುತ್ತದೆ.","No cancellation fee applies.":"ರದ್ದು ಶುಲ್ಕ ಇಲ್ಲ.","Continue on job page":"ಜಾಬ್ ಪುಟದಲ್ಲಿ ಮುಂದುವರಿಸಿ","Meet the developers":"ಡೆವಲಪರ್‌ಗಳನ್ನು ಭೇಟಿಯಾಗಿ","Developer":"ಡೆವಲಪರ್","Day":"ದಿನ","of":"/",
 "Paid jobs":"ಪಾವತಿಸಿದ ಕೆಲಸ","Net earnings":"ನಿವ್ವಳ ಗಳಿಕೆ","Tips":"ಟಿಪ್ಸ್","Already settled":"ಈಗಾಗಲೇ ಪಾವತಿ","Completed":"ಪೂರ್ಣಗೊಂಡಿದೆ","In progress / upcoming":"ಪ್ರಗತಿಯಲ್ಲಿ / ಮುಂದಿನ","Cancelled":"ರದ್ದುಗೊಂಡಿದೆ","Average rating":"ಸರಾಸರಿ ರೇಟಿಂಗ್","Rating":"ರೇಟಿಂಗ್","Jobs done":"ಪೂರ್ಣ ಕೆಲಸಗಳು","Verified":"ಪರಿಶೀಲಿತ","Missing":"ಬಾಕಿ","Yes":"ಹೌದು","No":"ಇಲ್ಲ","This month":"ಈ ತಿಂಗಳು","Profile strength":"ಪ್ರೊಫೈಲ್ ಬಲ","Earnings":"ಗಳಿಕೆ","Earnings · all time":"ಗಳಿಕೆ · ಒಟ್ಟು","Nothing 🎉":"ಏನೂ ಇಲ್ಲ 🎉",
 "category":"ವಿಭಾಗ","location":"ಸ್ಥಳ","experience":"ಅನುಭವ","photo":"ಫೋಟೋ","rate":"ದರ","hours":"ಸಮಯ","verification":"ಪರಿಶೀಲನೆ","requested":"ವಿನಂತಿ","assigned":"ನಿಯೋಜಿತ","in progress":"ಪ್ರಗತಿಯಲ್ಲಿ","completed":"ಪೂರ್ಣ","cancelled":"ರದ್ದು","open":"ಮುಕ್ತ"},
hi:{"Worker":"वर्कर","Job":"काम","When":"कब","Where":"कहाँ","Review your booking":"अपनी बुकिंग जाँचें","Confirm booking":"बुकिंग पक्की करें","Not now":"अभी नहीं","Booking…":"बुक हो रहा है…","Nothing is booked until you press Confirm.":"जब तक आप Confirm नहीं दबाते, कुछ बुक नहीं होता।","Available":"उपलब्ध","Busy":"व्यस्त","View profile":"प्रोफ़ाइल देखें","Book":"बुक करें","New":"नया","jobs done":"काम पूरे","exp":"अनुभव","Estimated price":"अनुमानित कीमत","Typical":"सामान्य","based on":"आधार:","past paid WorkOnnect jobs. This is an estimate, not a confirmed quotation.":"पहले के भुगतान किए गए WorkOnnect जॉब। यह सिर्फ़ अनुमान है, पक्का कोटेशन नहीं।","Request sent":"अनुरोध भेजा गया","Track booking":"बुकिंग ट्रैक करें","Your bookings":"आपकी बुकिंग","Your jobs":"आपके जॉब","Nothing here yet.":"अभी यहाँ कुछ नहीं है।","Booking":"बुकिंग","Cancel":"रद्द","A cancellation fee of ₹":"रद्द करने का शुल्क ₹","applies.":"लागू होगा।","No cancellation fee applies.":"कोई रद्दीकरण शुल्क नहीं।","Continue on job page":"जॉब पेज पर जारी रखें","Meet the developers":"डेवलपर्स से मिलिए","Developer":"डेवलपर","Day":"दिन","of":"/",
 "Paid jobs":"भुगतान किए गए जॉब","Net earnings":"शुद्ध कमाई","Tips":"टिप","Already settled":"पहले ही चुकता","Completed":"पूरे हुए","In progress / upcoming":"जारी / आने वाले","Cancelled":"रद्द","Average rating":"औसत रेटिंग","Rating":"रेटिंग","Jobs done":"पूरे किए गए काम","Verified":"वेरिफाइड","Missing":"बाकी","Yes":"हाँ","No":"नहीं","This month":"इस महीने","Profile strength":"प्रोफ़ाइल की मजबूती","Earnings":"कमाई","Earnings · all time":"कमाई · कुल","Nothing 🎉":"कुछ नहीं 🎉",
 "category":"श्रेणी","location":"स्थान","experience":"अनुभव","photo":"फ़ोटो","rate":"दर","hours":"समय","verification":"सत्यापन","requested":"अनुरोध","assigned":"सौंपा गया","in progress":"जारी","completed":"पूरा","cancelled":"रद्द","open":"खुला"}};
function tr(s){s=String(s);return lang=="en"?s:((CL[lang]||{})[s]||s)}

/* quick-reply buttons: the server sends English commands, we show them in the chosen language */
var CAT={Electrician:["ಎಲೆಕ್ಟ್ರಿಷಿಯನ್","इलेक्ट्रीशियन"],Plumber:["ಪ್ಲಂಬರ್","प्लंबर"],Painter:["ಪೇಂಟರ್","पेंटर"],Carpenter:["ಕಾರ್ಪೆಂಟರ್","कारपेंटर"],Cleaner:["ಕ್ಲೀನರ್","क्लीनर"],Cleaning:["ಕ್ಲೀನಿಂಗ್","क्लीनिंग"],"AC Technician":["ಎಸಿ ಟೆಕ್ನಿಷಿಯನ್","एसी टेक्नीशियन"],Mechanic:["ಮೆಕ್ಯಾನಿಕ್","मैकेनिक"],Gardener:["ತೋಟಗಾರ","माली"],Cook:["ಅಡುಗೆಯವರು","कुक"],Driver:["ಡ್ರೈವರ್","ड्राइवर"],General:["ಸಾಮಾನ್ಯ","सामान्य"]};
var CH={"Find an electrician near me":["ಹತ್ತಿರದ ಎಲೆಕ್ಟ್ರಿಷಿಯನ್ ಹುಡುಕಿ","पास का इलेक्ट्रीशियन खोजें"],"Estimate a plumbing job":["ಪ್ಲಂಬಿಂಗ್ ಕೆಲಸದ ಬೆಲೆ ಅಂದಾಜು","प्लंबिंग काम का अनुमान"],"Show my bookings":["ನನ್ನ ಬುಕಿಂಗ್‌ಗಳು","मेरी बुकिंग दिखाएँ"],"Find a verified painter":["ಪರಿಶೀಲಿತ ಪೇಂಟರ್ ಹುಡುಕಿ","वेरिफाइड पेंटर खोजें"],
"Show my new job requests":["ನನ್ನ ಹೊಸ ಕೆಲಸದ ವಿನಂತಿಗಳು","मेरे नए जॉब अनुरोध"],"How much did I earn this month?":["ಈ ತಿಂಗಳು ಎಷ್ಟು ಗಳಿಸಿದೆ?","इस महीने कितना कमाया?"],"How am I performing?":["ನನ್ನ ಕಾರ್ಯಕ್ಷಮತೆ ಹೇಗಿದೆ?","मेरा प्रदर्शन कैसा है?"],"Improve my profile":["ಪ್ರೊಫೈಲ್ ಸುಧಾರಿಸಿ","प्रोफ़ाइल सुधारें"],
"Set availability Mon-Sat 9am to 6pm":["ಲಭ್ಯತೆ ಸೋಮ–ಶನಿ 9–6","उपलब्धता सोम–शनि 9–6"],"Mon-Sat 9am to 6pm":["ಸೋಮ–ಶನಿ 9–6","सोम–शनि 9–6"],"Weekdays 10am to 7pm":["ವಾರದ ದಿನಗಳು 10–7","सप्ताह के दिन 10–7"],"Every day 8am to 8pm":["ಪ್ರತಿದಿನ 8–8","हर दिन 8–8"],"Earnings all time":["ಒಟ್ಟು ಗಳಿಕೆ","कुल कमाई"],"Completed jobs":["ಪೂರ್ಣಗೊಂಡ ಕೆಲಸಗಳು","पूरे हुए काम"],
"How does WorkOnnect work?":["WorkOnnect ಹೇಗೆ ಕೆಲಸ ಮಾಡುತ್ತದೆ?","WorkOnnect कैसे काम करता है?"],"How do payments work?":["ಪಾವತಿ ಹೇಗೆ ನಡೆಯುತ್ತದೆ?","भुगतान कैसे होता है?"],"Is it safe?":["ಇದು ಸುರಕ್ಷಿತವೇ?","क्या यह सुरक्षित है?"],
"Today 6 PM":["ಇಂದು ಸಂಜೆ 6","आज शाम 6 बजे"],"Tomorrow 10 AM":["ನಾಳೆ ಬೆಳಿಗ್ಗೆ 10","कल सुबह 10 बजे"],"Tomorrow 5 PM":["ನಾಳೆ ಸಂಜೆ 5","कल शाम 5 बजे"],"Not now":["ಈಗ ಬೇಡ","अभी नहीं"],"Repair work":["ದುರಸ್ತಿ ಕೆಲಸ","मरम्मत का काम"],"Installation":["ಅಳವಡಿಕೆ","इंस्टॉलेशन"]};
function cat(x){return lang=="en"||!CAT[x]?x:CAT[x][lang=="kn"?0:1]}
function chipLabel(v){if(lang=="en")return v;var i=lang=="kn"?0:1,m;if(CH[v])return CH[v][i];
 if(CAT[v])return cat(v);
 if(m=v.match(/^(.+) service$/))return cat(m[1])+(i?" सेवा":" ಸೇವೆ");
 if(m=v.match(/^Find a verified (.+)$/))return i?"वेरिफाइड "+cat(m[1])+" खोजें":"ಪರಿಶೀಲಿತ "+cat(m[1])+" ಹುಡುಕಿ";
 if(m=v.match(/^Find (.+) \(any area\)$/))return i?cat(m[1])+" खोजें (कोई भी क्षेत्र)":cat(m[1])+" ಹುಡುಕಿ (ಯಾವುದೇ ಪ್ರದೇಶ)";
 if(m=v.match(/^Find (.+)$/))return i?cat(m[1])+" खोजें":cat(m[1])+" ಹುಡುಕಿ";
 if(m=v.match(/^Only verified (.+)$/))return i?"सिर्फ़ वेरिफाइड "+cat(m[1]):"ಪರಿಶೀಲಿತ "+cat(m[1])+" ಮಾತ್ರ";
 if(m=v.match(/^Estimate price for (.+)$/))return i?cat(m[1])+" की कीमत का अनुमान":cat(m[1])+" ಬೆಲೆ ಅಂದಾಜು";
 if(m=v.match(/^Book worker #(\d) \((.+)\)$/))return i?"#"+m[1]+" "+m[2]+" को बुक करें":"#"+m[1]+" "+m[2]+" ಅವರನ್ನು ಬುಕ್ ಮಾಡಿ";
 if(m=v.match(/^Show profile #(\d)$/))return i?"#"+m[1]+" की प्रोफ़ाइल देखें":"#"+m[1]+" ಪ್ರೊಫೈಲ್ ನೋಡಿ";
 if(m=v.match(/^Cancel booking #(\d+)$/))return i?"बुकिंग #"+m[1]+" रद्द करें":"ಬುಕಿಂಗ್ #"+m[1]+" ರದ್ದು ಮಾಡಿ";
 return v}
var START={customer:[["⚡","Find an electrician near me"],["🔧","Estimate a plumbing job"],["📅","Show my bookings"],["🎨","Find a verified painter"]],
 worker:[["📋","Show my new job requests"],["💰","How much did I earn this month?"],["📈","How am I performing?"],["✨","Improve my profile"]],
 admin:[["💡","How does WorkOnnect work?"],["💳","How do payments work?"],["🛡️","Is it safe?"]]};

/* ---------- small helpers ---------- */
function h(t,c,x){var e=document.createElement(t);if(c)e.className=c;if(x!=null)e.textContent=x;return e}
function fmt(el,t){String(t).split(/(\*\*[^*]+\*\*|\*[^*\n]+\*)/).forEach(function(p){
 if(/^\*\*[^*]+\*\*$/.test(p))el.appendChild(h("b",0,p.slice(2,-2)));
 else if(/^\*[^*\n]+\*$/.test(p))el.appendChild(h("em",0,p.slice(1,-1)));
 else if(p)el.appendChild(document.createTextNode(p))})}
function down(){box.scrollTop=box.scrollHeight}
function save(){try{sessionStorage.setItem(KEY,JSON.stringify(hist.slice(-30)))}catch(e){}}
function clock(){var n=new Date(),p=function(x){return(x<10?"0":"")+x};return p(n.getHours())+":"+p(n.getMinutes())}
var tt;function toast(m){var t=$("waiToast");t.textContent=m;t.classList.add("show");clearTimeout(tt);tt=setTimeout(function(){t.classList.remove("show")},3600)}
function openChat(o){root.classList.toggle("open",o);if(!o){if(typeof cancelRec=="function")cancelRec();stopSpeak()}if(o){unread=0;setBadge();$("waiTip").classList.remove("show");setTimeout(function(){tx.focus()},300);down()}}
$("waiFab").onclick=function(){openChat(!root.classList.contains("open"))};$("waiClose").onclick=function(){openChat(false)};
document.addEventListener("keydown",function(e){if(e.key!="Escape"||!root.classList.contains("open"))return;if(!$("waiPan").hidden){closePan();return}if(!$("waiMenuP").hidden){closeMenu();return}openChat(false)});

/* ---------- quick replies ---------- */
function chips(list){lastChips=list||[];strip.querySelectorAll(".wai-chip").forEach(function(x){x.remove()});
 lastChips.forEach(function(v){var l=chipLabel(v),b=h("button","wai-chip",l);b.onclick=function(){ask(v,l)};strip.appendChild(b)});strip.scrollLeft=0;strip.classList.toggle("has",lastChips.length>0)}
function welcome(){box.innerHTML="";var w=h("div","wai-hello"),o=h("div","orb");o.innerHTML=$("waiFab").querySelector("svg").outerHTML;
 w.append(o,h("h3",0,u("hi",NAME)),h("p",0,ROLE=="worker"?u("subw"):u("subc")));w.appendChild(h("div","wai-ai",u("aishort")));box.appendChild(w);
 var g=h("div","wai-sg");START[ROLE].forEach(function(s){var l=chipLabel(s[1]),b=h("button");b.append(h("span",0,s[0]),document.createTextNode(l));b.onclick=function(){ask(s[1],l)};g.appendChild(b)});
 var m=h("div","wai-m a");m.style.maxWidth="100%";m.appendChild(g);box.appendChild(m);chips([])}

/* ---------- messages ---------- */
var ICON={copy:'<svg viewBox="0 0 24 24"><rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V5a2 2 0 0 1 2-2h10"/></svg>',lis:'<svg viewBox="0 0 24 24"><path d="M11 5L6 9H3v6h3l5 4zM16 9a4 4 0 0 1 0 6"/></svg>',up:'<svg viewBox="0 0 24 24"><path d="M7 11v9H4v-9zM7 11l4-8a2 2 0 0 1 2 2v4h6a2 2 0 0 1 2 2l-1.5 7a2 2 0 0 1-2 1.6H7"/></svg>',dn:'<svg viewBox="0 0 24 24"><path d="M7 13V4H4v9zM7 13l4 8a2 2 0 0 0 2-2v-4h6a2 2 0 0 0 2-2l-1.5-7A2 2 0 0 0 17.5 4H7"/></svg>',retry:'<svg viewBox="0 0 24 24"><path d="M20 12a8 8 0 1 1-2.5-5.8M20 4v5h-5"/></svg>',edit:'<svg viewBox="0 0 24 24"><path d="M4 20h4L19 9l-4-4L4 16zM13.5 6.5l4 4"/></svg>'};
function bubble(role,text,err,ts){var m=h("div","wai-m "+(role=="user"?"u":"a")),b=h("div","wai-b"+(err?" err":""));fmt(b,text);m.appendChild(b);m.dataset.text=text;
 if(role!="user"&&!err){var a=h("div","wai-acts"),c=h("button"),l=h("button"),up=h("button","fb"),dn=h("button","fb");
  c.innerHTML=ICON.copy+"<span>"+u("copy")+"</span>";l.innerHTML=ICON.lis+"<span>"+u("listen")+"</span>";up.innerHTML=ICON.up;dn.innerHTML=ICON.dn;
  up.title=up.ariaLabel=u("good");dn.title=dn.ariaLabel=u("bad");
  c.onclick=function(){try{navigator.clipboard.writeText(String(m.dataset.text).replace(/\*/g,""));c.lastChild.textContent=u("copied")}catch(e){}};
  l.onclick=function(){say(m.dataset.text,true)};
  up.onclick=function(){feedback(m,up,dn,1)};dn.onclick=function(){feedback(m,dn,up,-1)};
  a.append(l,c,up,dn);m.appendChild(a)}
 if(role!="user"&&err){var a2=h("div","wai-acts"),rt=h("button");rt.innerHTML=ICON.retry+"<span>"+u("retry")+"</span>";
  rt.onclick=function(){if(lastAsk){m.remove();ask(lastAsk.t,lastAsk.label,true)}};a2.appendChild(rt);m.appendChild(a2)}
 if(role=="user"){var a3=h("div","wai-acts ed"),ed=h("button");ed.innerHTML=ICON.edit;ed.title=ed.ariaLabel=u("edit");
  ed.onclick=function(){tx.value=m.dataset.text;grow();tx.focus()};a3.appendChild(ed);m.appendChild(a3)}
 m.appendChild(h("div","wai-t",ts||clock()));box.appendChild(m);down();return m}
function typing(){var m=h("div","wai-m a"),b=h("div","wai-b wai-typing");b.append(h("i"),h("i"),h("i"));m.appendChild(b);box.appendChild(m);down();return m}
function reveal(text,cb){var m=bubble("assistant",""),b=m.querySelector(".wai-b");m.dataset.text=text;b.textContent="";var plain=String(text).replace(/\*/g,""),w=plain.split(" "),i=0;
 var bs=m.querySelectorAll(".wai-acts button");
 if(text.length>500||matchMedia("(prefers-reduced-motion:reduce)").matches){fmt(b,text);cb&&cb();return}
 function done(){clearInterval(revTimer);revTimer=null;revealing=false;finishRev=null;b.textContent="";fmt(b,text);sendUI();down();cb&&cb()}
 revealing=true;finishRev=done;sendUI();
 revTimer=setInterval(function(){b.textContent+=(i?" ":"")+w[i++];down();if(i>=w.length)done()},22)}

/* ---------- cards ---------- */
function card(c){var d=h("div","wai-card");
 if(c.type=="workers"){c.items.forEach(function(w){var r=h("div","wai-wk"),p=h("div","wai-pic");if(w.photo){var im=h("img");im.src=w.photo;im.alt="";p.appendChild(im)}else p.textContent=(w.name||"?")[0].toUpperCase();
  var i=h("div");i.style.flex=1;var n=h("b",0,w.name);if(w.verified){var v=h("span");v.innerHTML='<svg class="wai-vf" viewBox="0 0 24 24"><path d="M12 2l2.4 2 3.1-.3 1 3 2.7 1.6-1 3 1 3-2.7 1.6-1 3-3.1-.3L12 22l-2.4-2-3.1.3-1-3L2.8 15.7l1-3-1-3 2.7-1.6 1-3 3.1.3z" fill="currentColor" stroke="none"/><path d="M8.5 12l2.5 2.5 4.5-5" stroke="#fff"/></svg>';v.style.color="var(--b)";n.appendChild(v)}
  var fv=h("button","wai-fav");fv.type="button";fv.title=fv.ariaLabel=u("fav");fv.textContent=isFav(w.id)?"♥":"♡";fv.onclick=function(){fv.textContent=toggleFav(w)?"♥":"♡"};n.appendChild(fv);
  var s=h("div","wai-st",w.rating==null?tr("New"):"★ "+w.rating);s.appendChild(h("em",0,"  · "+w.jobs_done+" "+tr("jobs done")));var t=h("div","wai-tags");
  [cat(w.category),w.location,w.experience?w.experience+" "+tr("exp"):null,w.rate?"₹"+w.rate:null].forEach(function(x){if(x)t.appendChild(h("span",0,x))});if(w.available!=null)t.appendChild(h("span",w.available?"ok":"",tr(w.available?"Available":"Busy")));
  var bt=h("div","wai-btns"),a=h("a","wai-btn g",tr("View profile"));a.href="worker.php?id="+w.id;var k=h("button","wai-btn p",tr("Book"));
  k.onclick=function(){ask("Book worker #"+w.index,tr("Book")+" · "+w.name)};bt.append(a,k);i.append(n,s,t,bt);r.append(p,i);d.appendChild(r)});if(c.items.length>1){var cb=h("button","wai-btn g",u("cmp"));cb.style.marginTop="10px";cb.onclick=function(){cb.remove();d.appendChild(compareTable(c.items.slice(0,3)))};d.appendChild(cb)}}
 else if(c.type=="estimate"){d.appendChild(h("h4",0,tr("Estimated price")+" · "+cat(c.category)));d.appendChild(h("div","wai-big","₹"+c.low+" – ₹"+c.high));d.appendChild(h("div","wai-note",tr("Typical")+" ₹"+c.avg+" · "+tr("based on")+" "+c.samples+" "+tr("past paid WorkOnnect jobs. This is an estimate, not a confirmed quotation.")))}
 else if(c.type=="confirm"){d.appendChild(h("h4",0,tr("Review your booking")));[[tr("Worker"),c.worker],[tr("Job"),c.title],[tr("When"),String(c.slot).replace("T"," ")],[tr("Where"),c.location||"–"]].forEach(function(r){var x=h("div","wai-row");x.append(h("span",0,r[0]),h("b",0,r[1]));d.appendChild(x)});
  var bt=h("div","wai-btns");bt.style.marginTop="10px";var ok=h("button","wai-btn p",tr("Confirm booking")),no=h("button","wai-btn g",tr("Not now"));
  ok.onclick=function(){ok.disabled=no.disabled=true;ok.textContent=tr("Booking…");post({action:"confirm_booking",token:c.token}).then(function(r){
   if(r.error){ok.disabled=no.disabled=false;ok.textContent=tr("Confirm booking");bubble("assistant",r.error,true);return}
   bt.remove();(r.cards||[]).forEach(function(k){box.appendChild(wrap(card(k)))});reveal(r.reply,function(){chips(r.chips)});hist.push({r:"a",t:r.reply,ts:clock()});save();say(r.reply)})};
  no.onclick=function(){bt.remove();ask("Not now",tr("Not now"))};bt.append(ok,no);d.appendChild(bt);d.appendChild(h("div","wai-note",tr("Nothing is booked until you press Confirm.")))}
 else if(c.type=="done"){d.appendChild(h("h4",0,"✅ "+tr("Request sent")+" · #"+c.job_id));d.appendChild(h("div","wai-note",c.title+" · "+c.worker+" · "+String(c.slot).replace("T"," ")));var a=h("a","wai-btn p",tr("Track booking"));a.href="job.php?id="+c.job_id;a.style.marginTop="8px";d.appendChild(a)}
 else if(c.type=="bookings"){d.appendChild(h("h4",0,tr(c.title)));if(!c.items.length)d.appendChild(h("div","wai-note",tr("Nothing here yet.")));c.items.forEach(function(j){var r=h("div","wai-bk"),l=h("div");l.append(h("b",0,"#"+j.id+" "+j.title),h("div","wai-note",[j.person,j.slot?String(j.slot).replace("T"," "):null,j.price?"₹"+j.price:null].filter(Boolean).join(" · ")));
  var s=h("a","wai-pill "+j.status,tr(String(j.status).replace("_"," ")));s.href="job.php?id="+j.id;r.append(l,s);d.appendChild(r)})}
 else if(c.type=="stats"){d.appendChild(h("h4",0,String(c.title).replace(/^Earnings/,tr("Earnings")).replace(" · all time"," · "+(lang=="en"?"all time":lang=="kn"?"ಒಟ್ಟು":"कुल")).replace(/^Profile strength$|^This month$/,function(x){return tr(x)})));
  c.rows.forEach(function(r){var x=h("div","wai-row"),v=String(r[1]).split(", ").map(tr).join(", ");x.append(h("span",0,tr(r[0])),h("b",0,v));d.appendChild(x)})}
 else if(c.type=="cancel"){d.appendChild(h("h4",0,tr("Cancel")+" #"+c.job_id+" · "+c.title));d.appendChild(h("div","wai-note",c.fee?tr("A cancellation fee of ₹")+c.fee+" "+tr("applies."):tr("No cancellation fee applies.")));var a=h("a","wai-btn p",tr("Continue on job page"));a.href="job.php?id="+c.job_id;a.style.marginTop="8px";d.appendChild(a)}
 else if(c.type=="team"){d.appendChild(h("h4",0,tr("Meet the developers")));var g=h("div","wk-team");
  c.items.forEach(function(q,i){var t=h("div","wk-member"),pc;t.style.animationDelay=(q.delay!=null?q.delay:i*150)+"ms";
   if(q.photo){pc=h("img","wk-avatar");pc.src=q.photo;pc.alt=q.name;pc.onerror=function(){var f=h("div","wk-avatar",q.name[0]);pc.replaceWith(f)}}else pc=h("div","wk-avatar",q.name[0]);
   t.append(pc,h("div","wk-name",q.name),h("div","wk-role",(q.emoji?q.emoji+" ":"")+(q.role||tr("Developer"))));g.appendChild(t)});
  var ft=h("div","wk-foot");ft.innerHTML='Built with <span class="wk-heart">❤️</span> by Team WorkOnnect';g.appendChild(ft);d.appendChild(g)}
 else if(c.type=="clock"){d.className="wai-card wai-clock";var cl=h("div","wk-l"),tm=h("div","wk-t"),dt=h("div","wk-d"),ch=h("div","wk-c");cl.append(tm,dt,ch);
  var ticks="";for(var q=0;q<12;q++)ticks+='<line class="tk" x1="50" y1="6" x2="50" y2="'+(q%3?9:12)+'" transform="rotate('+q*30+' 50 50)"/>';
  var an=h("div","wk-a");an.innerHTML='<svg viewBox="0 0 100 100"><circle class="wk-f" cx="50" cy="50" r="46"/>'+ticks+'<line class="hh" x1="50" y1="50" x2="50" y2="29"/><line class="mh" x1="50" y1="50" x2="50" y2="17"/><line class="sh" x1="50" y1="56" x2="50" y2="12"/><circle class="dot" cx="50" cy="50" r="3"/></svg>';
  d.append(cl,an);var iv;
  function tick(first){if(!first&&!document.body.contains(d)){clearInterval(iv);return}
   var n=new Date(),H=n.getHours(),M=n.getMinutes(),S=n.getSeconds(),p2=function(x){return(x<10?"0":"")+x};
   tm.textContent=(H%12||12)+":"+p2(M);tm.appendChild(h("small",0,p2(S)+" "+(H<12?"AM":"PM")));
   try{dt.textContent=n.toLocaleDateString(LC[lang],{weekday:"long",day:"numeric",month:"long",year:"numeric"})}catch(e){dt.textContent=n.toDateString()}
   if(first){var y=n.getFullYear(),doy=Math.floor((n-new Date(y,0,0))/864e5),leap=(y%4==0&&(y%100!=0||y%400==0)),tz="";try{tz=Intl.DateTimeFormat().resolvedOptions().timeZone}catch(e){}
    if(tz)ch.appendChild(h("span",0,tz.replace("_"," ")));ch.appendChild(h("span",0,tr("Day")+" "+doy+" "+tr("of")+" "+(leap?366:365)))}
   an.querySelector(".hh").setAttribute("transform","rotate("+((H%12+M/60)*30)+" 50 50)");an.querySelector(".mh").setAttribute("transform","rotate("+((M+S/60)*6)+" 50 50)");an.querySelector(".sh").setAttribute("transform","rotate("+(S*6)+" 50 50)")}
  iv=setInterval(tick,1000);tick(true)}
 return d}
function wrap(n){var m=h("div","wai-m a");m.style.maxWidth="100%";m.appendChild(n);return m}

function post(b){return fetch("ai_chat.php",{method:"POST",headers:{"Content-Type":"application/json","X-CSRF":CSRF},body:JSON.stringify(b),credentials:"same-origin"}).then(function(r){return r.json()}).catch(function(){return{error:u("neterr")}})}

/* ---------- voice output: male / natural voice first, online voice if the device has none (needed for Kannada on most PCs) ---------- */
var VOICES=[],warned={},aud=null,spkToken=0;function loadV(){VOICES=window.speechSynthesis?speechSynthesis.getVoices():[]}
if(window.speechSynthesis){loadV();speechSynthesis.onvoiceschanged=loadV}
var EMO=/[\u{1F300}-\u{1FAFF}\u{2600}-\u{27BF}\u{FE0F}\u{200D}\u{20E3}\u{2B50}]/gu;
var MALE=/(prabhat|ravi|madhur|gagan|hemant|rishi|guy|david|mark|james|daniel|alex|male)/i,
    FEM=/(neerja|swara|heera|sapna|kalpana|veena|lekha|priya|aria|jenny|samantha|zira|susan|anu|female)/i,
    NAT=/(natural|online|neural)/i;
function isMale(v){return !!v&&MALE.test(v.name)&&!FEM.test(v.name)}
function voicePool(){var l=LC[lang].toLowerCase(),pre=l.split("-")[0];
 var pool=VOICES.filter(function(v){return v.lang.toLowerCase().replace("_","-")==l});
 if(!pool.length)pool=VOICES.filter(function(v){return v.lang.toLowerCase().indexOf(pre)==0});
 if(!pool.length&&lang=="en")pool=VOICES.filter(function(v){return /^en/i.test(v.lang)});return pool}
function pickVoice(){var want=(SET.voice||{})[lang];if(want){var f=VOICES.filter(function(v){return v.name==want})[0];if(f)return f}
 var l=LC[lang].toLowerCase(),pre=l.split("-")[0];
 var pool=VOICES.filter(function(v){return v.lang.toLowerCase().replace("_","-")==l});
 if(!pool.length)pool=VOICES.filter(function(v){return v.lang.toLowerCase().indexOf(pre)==0});
 if(!pool.length&&lang=="en")pool=VOICES.filter(function(v){return /^en/i.test(v.lang)});
 function sc(v){var s=0;if(NAT.test(v.name))s+=6;if(MALE.test(v.name))s+=8;if(FEM.test(v.name))s-=10;if(/google/i.test(v.name))s+=1;return s}
 return pool.slice().sort(function(a,b){return sc(b)-sc(a)})[0]||null}
function prep(t){var w={en:["rupees","number"],kn:["ರೂಪಾಯಿ","ಸಂಖ್ಯೆ"],hi:["रुपये","नंबर"]}[lang];
 return String(t).replace(/\*/g,"").replace(EMO,"").replace(/•/g,", ").replace(/₹\s?(\d[\d,]*)/g,"$1 "+w[0]).replace(/#(\d+)/g,w[1]+" $1").replace(/\s*\n+\s*/g,". ").replace(/\s+/g," ").trim()}

 function setSpeaking(v){speaking=v;spkB.classList.toggle("on",v||speak);pauseB.hidden=!v;if(!v)setPaused(false);sendUI()}
function setPaused(p){pauseB.classList.toggle("on",p);pauseB.title=pauseB.ariaLabel=p?vx("resume"):vx("pause")}
function stopSpeak(){spkToken++;if(window.speechSynthesis)speechSynthesis.cancel();if(aud){try{aud.pause()}catch(e){}aud=null}setSpeaking(false)}
pauseB.onclick=function(){
 if(aud){if(aud.paused){aud.play();setPaused(false)}else{aud.pause();setPaused(true)}}
 else if(window.speechSynthesis){if(speechSynthesis.paused){speechSynthesis.resume();setPaused(false)}else{speechSynthesis.pause();setPaused(true)}}};
function stopAll(){stopSpeak();if(finishRev)finishRev()}
function chunkText(text,max){var out=[];(text.match(/[^.!?।]+[.!?।]*/g)||[text]).forEach(function(p){p=p.trim();while(p.length>max){var k=p.lastIndexOf(" ",max);if(k<40)k=max;out.push(p.slice(0,k).trim());p=p.slice(k).trim()}if(p)out.push(p)});return out}
function playOnline(text,tok){var q=chunkText(text,170),i=0;setSpeaking(true);
 function fail(){if(tok!=spkToken)return;setSpeaking(false);toast(u("voicefail"))}
 (function next(){if(tok!=spkToken)return;if(i>=q.length){setSpeaking(false);return}
  var a=new Audio("https://translate.google.com/translate_tts?ie=UTF-8&client=tw-ob&tl="+lang+"&q="+encodeURIComponent(q[i++]));aud=a;a.preservesPitch=false;a.mozPreservesPitch=false;a.webkitPreservesPitch=false;a.playbackRate=Math.min(1.5,.88*SET.speed);a.onended=next;a.onerror=fail;
  var p=a.play();if(p&&p.catch)p.catch(fail)})()}
function say(t,force){if(!(speak||force))return;stopSpeak();var text=prep(t);if(!text)return;var tok=spkToken,v=window.speechSynthesis?pickVoice():null;
 if(!v&&lang!="en"){if(!warned[lang]){warned[lang]=1;toast(u("online"))}playOnline(text,tok);return}
 if(!window.speechSynthesis)return;
 var parts=(text.match(/[^.!?।]+[.!?।]*/g)||[text]).map(function(s){return s.trim()}).filter(Boolean);
 parts.forEach(function(p,idx){var x=new SpeechSynthesisUtterance(p);x.lang=v?v.lang:LC[lang];if(v)x.voice=v;x.rate=(lang=="en"?.97:.92)*SET.speed;x.pitch=((SET.voice||{})[lang]&&v&&v.name==SET.voice[lang])?1:(isMale(v)?.95:.78);x.volume=1;
  if(idx==0)x.onstart=function(){if(tok==spkToken)setSpeaking(true)};
  if(idx==parts.length-1)x.onend=x.onerror=function(){if(tok==spkToken)setSpeaking(false)};
  speechSynthesis.speak(x)})}
var ICO_SEND='<svg viewBox="0 0 24 24"><path d="M21 3L3 10.5l7 2.5 2.5 7z" fill="currentColor" stroke="currentColor" stroke-width="1.4" stroke-linejoin="round"/></svg>',
    ICO_STOP='<svg viewBox="0 0 24 24"><rect x="6" y="6" width="12" height="12" rx="2" fill="currentColor" stroke="none"/></svg>';

function sendUI(){var st=speaking||revealing;send.classList.toggle("stop",st);send.innerHTML=st?ICO_STOP:ICO_SEND;send.disabled=busy&&!st;send.title=send.ariaLabel=st?u("stop"):u("send")}
var SPK={on:'<svg viewBox="0 0 24 24"><path d="M11 5L6 9H3v6h3l5 4zM16 9a4 4 0 0 1 0 6M19 6a8 8 0 0 1 0 12"/></svg>',off:'<svg viewBox="0 0 24 24"><path d="M11 5L6 9H3v6h3l5 4zM16 9l5 6M21 9l-5 6"/></svg>'};
function spkUI(){spkB.innerHTML=speak?SPK.on:SPK.off;spkB.classList.toggle("on",speak);spkB.setAttribute("aria-pressed",speak);spkB.title=spkB.ariaLabel=speak?u("spkon"):u("spkoff")}
spkB.onclick=function(){speak=!speak;try{localStorage.setItem("wai_spk",speak?"1":"0")}catch(e){}if(!speak)stopSpeak();spkUI();toast(speak?u("spkon"):u("spkoff"))};

/* ---------- sending ---------- */
function ask(t,label,again){t=(t||"").trim();if(!t||busy)return;if(viewing)exitView();if(!hist.length&&!again)box.innerHTML="";stopAll();clearTimeout(autoT);chips([]);
 var dl=/[\u0C80-\u0CFF]/.test(t)?"kn":/[\u0900-\u097F]/.test(t)?"hi":null;if(dl&&dl!=lang&&!again){lang=dl;try{localStorage.setItem("wai_lang",lang)}catch(e){}applyLang()}
 var shown=label||t,ts=clock();if(!again){lastAsk={t:t,label:label};bubble("user",shown,false,ts);hist.push({r:"u",t:shown,ts:ts})}tx.value="";grow();busy=true;sendUI();var ty=typing(),spoken=viaVoice;
 post({message:t,lang:lang}).then(function(r){ty.remove();busy=false;sendUI();viaVoice=false;
  if(r.error){bubble("assistant",r.error,true);return}
  reveal(r.reply,function(){(r.cards||[]).forEach(function(c){box.appendChild(wrap(card(c)))});chips(r.chips&&r.chips.length?r.chips:fallbackChips());down()});hist.push({r:"a",t:r.reply,ts:clock()});save();if(!root.classList.contains("open")){unread++;setBadge();beep()}
  var extra="";if((r.cards||[]).some(function(c){return c.type=="clock"})){var n=new Date();try{extra=" "+n.toLocaleTimeString(LC[lang],{hour:"numeric",minute:"2-digit",hour12:true})+". "+n.toLocaleDateString(LC[lang],{weekday:"long",day:"numeric",month:"long",year:"numeric"})}catch(e){}}
  say(r.reply+extra,spoken)})}
send.onclick=function(){if(speaking||revealing){stopAll();return}if(tx.value.trim()&&!busy){send.classList.add("fly");setTimeout(function(){send.classList.remove("fly")},600)}ask(tx.value)};tx.onkeydown=function(e){if(e.key=="Enter"&&!e.shiftKey){e.preventDefault();if(!speaking&&!revealing)ask(tx.value)}};
function grow(){tx.style.height="auto";tx.style.height=Math.min(tx.scrollHeight,96)+"px"}tx.oninput=function(){clearTimeout(autoT);viaVoice=false;grow()};
$("waiNew").onclick=function(){closeMenu();stopAll();archive();viewing=false;hist=[];save();post({action:"reset"});welcome()};

/* ---------- voice input (continuous, waits for pauses, English / Kannada / Hindi) ---------- */
var SR=window.SpeechRecognition||window.webkitSpeechRecognition,rec=null,recGot=false,recErr=false,autoT=null,silT=null,maxT=null;
function recTimers(){clearTimeout(silT);clearTimeout(maxT)}
function recStopSoon(ms){clearTimeout(silT);silT=setTimeout(function(){try{rec.stop()}catch(e){}},ms)}
function recDetach(){if(rec){rec.onresult=rec.onend=rec.onerror=rec.onstart=null;try{rec.abort()}catch(e){}}}
function cancelRec(){clearTimeout(autoT);recTimers();recDetach();mic.classList.remove("rec");tx.placeholder=u("ph");vp(null)}
function startRec(){
 stopSpeak();clearTimeout(autoT);recTimers();recDetach();recGot=false;recErr=false;tx.value="";grow();
 var r=rec=new SR();r.lang=LC[lang];r.continuous=true;r.interimResults=true;r.maxAlternatives=3;
 r.onstart=function(){mic.classList.add("rec");tx.placeholder=u("lis");vp("listen",vx("listening"));recStopSoon(9000);maxT=setTimeout(function(){try{r.stop()}catch(e){}},30000)};
 r.onresult=function(e){var s="";
  for(var i=0;i<e.results.length;i++){var x=e.results[i],best=x[0];
   if(x.isFinal)for(var j=1;j<x.length;j++)if(x[j].confidence>best.confidence)best=x[j];s+=best.transcript+" "}
  s=s.replace(/\s+/g," ").trim();if(!s)return;recGot=true;tx.value=s;grow();recStopSoon(1700)};
 r.onend=function(){recTimers();mic.classList.remove("rec");tx.placeholder=u("ph");var t=tx.value.trim();
  if(recGot&&t){viaVoice=true;vp("review",vx("review"));clearTimeout(autoT);autoT=setTimeout(function(){vp(null);if(tx.value.trim()&&!busy)ask(tx.value)},1500)}
  else{vp(null);if(!recErr)toast(u("nospeech"))}};
 r.onerror=function(e){recErr=true;recTimers();mic.classList.remove("rec");tx.placeholder=u("ph");vp(null);
  if(e.error=="not-allowed"||e.error=="service-not-allowed")toast(u("micoff"));
  else if(e.error=="audio-capture")toast(vx("nomicdev"));
  else if(e.error=="language-not-supported")toast(vx("nolang"));
  else if(e.error=="no-speech")toast(u("nospeech"));
  else if(e.error=="network")toast(u("micnet"));
  else if(e.error=="aborted"){}else toast(u("nospeech"))};
 try{r.start()}catch(err){recErr=true;vp(null)}}
if(!SR){mic.onclick=function(){toast(u("nomic"))}}else{
 mic.onclick=function(){if(mic.classList.contains("rec")){try{rec.stop()}catch(e){}return}startRec()};
 $("waiVpRetry").onclick=function(){clearTimeout(autoT);startRec()};
 $("waiVpCancel").onclick=function(){clearTimeout(autoT);tx.value="";grow();cancelRec()};
 /* never keep the mic open in the background */
 document.addEventListener("visibilitychange",function(){if(document.hidden)cancelRec()});
 window.addEventListener("pagehide",cancelRec)}

/* ---------- extra features ---------- */
var menuP=$("waiMenuP"),menuB=$("waiMenu"),pan=$("waiPan"),panT=$("waiPanT"),panB=$("waiPanB");
function uiLabels(){var M={waiNew:"newc",waiHist:"hist",waiFav:"fav",waiLoc:"loc",waiSup:"sup",waiFbk:"fbk",waiSet:"set"};
 for(var k in M){var e=$(k),sp=e&&e.querySelector("span");if(sp)sp.textContent=u(M[k])}
 menuB.title=menuB.ariaLabel=u("menu");$("waiPanBack").title=$("waiPanBack").ariaLabel=u("backc");
 var hs=$("waiHint").querySelector("span");if(hs)hs.textContent=u("hint")}
function setBadge(){var b=$("waiBadge");b.hidden=!unread;b.textContent=unread>9?"9+":unread}
function beep(){if(!SET.sound)return;try{var C=window.AudioContext||window.webkitAudioContext;if(!C)return;var x=beep.c||(beep.c=new C()),o=x.createOscillator(),g=x.createGain(),t=x.currentTime;
 o.type="sine";o.frequency.setValueAtTime(880,t);o.frequency.setValueAtTime(1175,t+.09);g.gain.setValueAtTime(.0001,t);g.gain.exponentialRampToValueAtTime(.12,t+.02);g.gain.exponentialRampToValueAtTime(.0001,t+.26);
 o.connect(g);g.connect(x.destination);o.start(t);o.stop(t+.27)}catch(e){}}
function fallbackChips(){return START[ROLE].map(function(x){return x[1]}).slice(0,3)}

/* menu + full-screen panels */
function closeMenu(){menuP.hidden=true;menuB.setAttribute("aria-expanded","false")}
menuB.onclick=function(e){e.stopPropagation();var o=menuP.hidden;menuP.hidden=!o;menuB.setAttribute("aria-expanded",o)};
document.addEventListener("click",function(e){if(!menuP.hidden&&!menuP.contains(e.target)&&!menuB.contains(e.target))closeMenu()});
function openPan(title,fn){closeMenu();panT.textContent=title;panB.innerHTML="";fn(panB);pan.hidden=false;$("waiPanBack").focus()}
function closePan(){pan.hidden=true;tx.focus()}
$("waiPanBack").onclick=closePan;

/* feedback (kept on this device, and sent to the server as action "feedback" if it supports it) */
/* feedback: kept in a queue on this device and sent to the server (action "feedback"); retried until delivered */
function fbq(){try{return JSON.parse(localStorage.getItem("wai_fbq")||"[]")}catch(e){return[]}}
function fbsave(q){try{localStorage.setItem("wai_fbq",JSON.stringify(q.slice(-50)))}catch(e){}}
var fbBusy=false;
function flushFb(){if(fbBusy)return;var q=fbq();if(!q.length)return;fbBusy=true;var p=q[0];
 fetch(FEEDBACK_URL,{method:"POST",headers:{"Content-Type":"application/json","X-CSRF":CSRF},body:JSON.stringify(Object.assign({action:"feedback"},p)),credentials:"same-origin"})
  .then(function(r){return r.json()}).then(function(j){fbBusy=false;if(!(j&&j.ok))console.warn("WorkOnnect AI: feedback was not saved by the server (it will retry). Check that ai_chat.php includes ai_feedback.php. Server said:",j);if(j&&j.ok){var l=fbq().filter(function(x){return x.fid!=p.fid||x.n!=p.n});fbsave(l);flushFb()}}).catch(function(){fbBusy=false})}
function sendFb(p){p.lang=lang;p.page=location.pathname;p.n=Date.now();var q=fbq().filter(function(x){return !(x.fid==p.fid&&x.n!=p.n&&false)});q.push(p);fbsave(q);flushFb()}
function newFid(){return Date.now().toString(36)+Math.random().toString(36).slice(2,8)}
function prevQuestion(m){var e=m.previousElementSibling;while(e){if(e.classList&&e.classList.contains("u"))return e.dataset.text||"";e=e.previousElementSibling}return""}
function feedback(m,on,off,v){on.classList.add("on");off.classList.remove("on");
 if(!m.dataset.fid)m.dataset.fid=newFid();
 var base={fid:m.dataset.fid,kind:"reply",value:v,question:String(prevQuestion(m)).slice(0,500),reply:String(m.dataset.text||"").slice(0,1500)};
 sendFb(Object.assign({},base));
 var old=m.querySelector(".wai-fbp");if(old)old.remove();
 if(v>0){toast(u("thx"));return}
 /* thumbs-down: ask what went wrong (optional) */
 var pn=h("div","wai-fbp"),rs=h("div","rs"),sel="",inp=h("input"),go=h("button","wai-btn p",u("fbsend"));
 pn.appendChild(h("b",0,u("fbwhy")));
 ["rs1","rs2","rs3","rs4"].forEach(function(k){var b=h("button",0,u(k));b.type="button";b.onclick=function(){rs.querySelectorAll("button").forEach(function(x){x.classList.remove("on")});b.classList.add("on");sel=u(k)};rs.appendChild(b)});
 inp.type="text";inp.maxLength=300;inp.placeholder=u("fbplace");go.type="button";go.onclick=function(){sendFb(Object.assign({},base,{reason:sel,comment:inp.value.trim()}));pn.remove();toast(u("fbsent"))};
 pn.append(rs,inp,go);var t=m.querySelector(".wai-t");m.insertBefore(pn,t)}
$("waiFbk").onclick=function(){openPan(u("fbk"),function(b){var stars=0,wrap=h("div","wai-fbx"),row=h("div","wai-stars"),ta=h("textarea"),go=h("button","wai-btn p",u("fbsend")),fid=newFid();
 wrap.style.cssText="display:flex;flex-direction:column;gap:10px";wrap.appendChild(h("div","wai-fine",u("fbrate")));
 for(var i=1;i<=5;i++)(function(n){var bt=h("button",0,"★");bt.type="button";bt.ariaLabel=n+"/5";bt.onclick=function(){stars=n;row.querySelectorAll("button").forEach(function(x,k){x.classList.toggle("on",k<n)})};row.appendChild(bt)})(i);
 ta.maxLength=1000;ta.placeholder=u("fbplace");go.type="button";
 go.onclick=function(){if(!stars&&!ta.value.trim()){toast(u("pick"));return}sendFb({fid:fid,kind:"general",stars:stars,comment:ta.value.trim()});toast(u("fbsent"));closePan()};
 wrap.append(row,ta,go);b.appendChild(wrap)})};
window.addEventListener("online",flushFb);setTimeout(flushFb,3000);

/* chat history (saved on this device) */
var HK="wai_h_"+root.dataset.uid;
function loadH(){try{return JSON.parse(localStorage.getItem(HK)||"[]")}catch(e){return[]}}
function saveH(a){try{localStorage.setItem(HK,JSON.stringify(a.slice(0,20)))}catch(e){}}
function archive(){if(!hist.length)return;var f=hist.filter(function(m){return m.r=="u"})[0],a=loadH(),d=new Date();
 var when=d.toLocaleDateString(LC[lang],{day:"numeric",month:"short"})+" "+clock();
 a.unshift({id:d.getTime(),when:when,title:String(f?f.t:"Chat").slice(0,48),msgs:hist.slice(-30)});saveH(a)}
function viewPast(e){closePan();stopAll();viewing=true;box.innerHTML="";chips([]);
 var v=h("div","wai-view"),bk=h("button",0,u("backc"));v.append(h("span",0,"📜 "+u("past")+" · "+e.when),bk);bk.onclick=exitView;box.appendChild(v);
 e.msgs.forEach(function(m){bubble(m.r=="u"?"user":"assistant",m.t,false,m.ts||"")});box.scrollTop=0}
function exitView(){if(!viewing)return;viewing=false;box.innerHTML="";if(hist.length)hist.forEach(function(m){bubble(m.r=="u"?"user":"assistant",m.t,false,m.ts||"")});else welcome();chips(lastChips)}
$("waiHist").onclick=function(){openPan(u("hist"),function(b){var a=loadH();
 if(!a.length){b.appendChild(h("div","wai-empty",u("nohist")));return}
 a.forEach(function(e,i){var r=h("div","wai-li"),g=h("button","gr"),x=h("button","x","×");g.append(h("b",0,e.title),h("small",0,e.when+" · "+e.msgs.length));
  g.onclick=function(){viewPast(e)};x.title=x.ariaLabel="Delete";
  x.onclick=function(){var l=loadH();l.splice(i,1);saveH(l);$("waiHist").onclick()};r.append(g,x);b.appendChild(r)})})};

/* favourite workers */
var FK="wai_fav_"+root.dataset.uid;
function favs(){try{return JSON.parse(localStorage.getItem(FK)||"[]")}catch(e){return[]}}
function setFavs(a){try{localStorage.setItem(FK,JSON.stringify(a))}catch(e){}}
function isFav(id){return favs().some(function(x){return x.id==id})}
function toggleFav(w){var a=favs(),i=a.findIndex(function(x){return x.id==w.id});if(i>=0){a.splice(i,1);setFavs(a);return false}
 a.push({id:w.id,name:w.name,category:w.category,photo:w.photo||""});setFavs(a);return true}
$("waiFav").onclick=function(){openPan(u("fav"),function(b){var a=favs();
 if(!a.length){b.appendChild(h("div","wai-empty",u("nofav")));return}
 a.forEach(function(w){var r=h("div","wai-li"),p=h("div","wai-pic");p.style.cssText="width:40px;height:40px;font-size:1rem";
  if(w.photo){var im=h("img");im.src=w.photo;im.alt="";p.appendChild(im)}else p.textContent=(w.name||"?")[0].toUpperCase();
  var g=h("div","gr");g.append(h("b",0,w.name),h("small",0,cat(w.category||"")));
  var v=h("a","wai-btn g",u("viewp"));v.href="worker.php?id="+w.id;v.style.padding="6px 10px";
  var f=h("button","wai-btn p",u("findsim"));f.style.padding="6px 10px";f.onclick=function(){closePan();ask("Find "+w.category,u("findsim")+" · "+cat(w.category))};
  var x=h("button","x","♥");x.style.color="#e5342d";x.onclick=function(){setFavs(favs().filter(function(q){return q.id!=w.id}));$("waiFav").onclick()};
  var bt=h("div","wai-btns");bt.append(v,f);var c=h("div");c.style.flex=1;c.append(g,bt);r.append(p,c,x);b.appendChild(r)})})};

/* compare workers */
function cap(x){x=String(x);return x.charAt(0).toUpperCase()+x.slice(1)}
function compareTable(list){var g=h("div","wai-cmp");g.style.gridTemplateColumns="auto repeat("+list.length+",1fr)";
 g.appendChild(h("div"));list.forEach(function(w){g.appendChild(h("div","h",w.name))});
 [[tr("Rating"),function(w){return w.rating==null?tr("New"):"★ "+w.rating}],[tr("Jobs done"),function(w){return w.jobs_done}],[cap(tr("experience")),function(w){return w.experience||"–"}],[cap(tr("rate")),function(w){return w.rate?"₹"+w.rate:"–"}],[tr("Available"),function(w){return w.available==null?"–":tr(w.available?"Yes":"No")}],[tr("Verified"),function(w){return tr(w.verified?"Yes":"No")}]].forEach(function(r){
  g.appendChild(h("div","l",r[0]));list.forEach(function(w){g.appendChild(h("div",0,String(r[1](w))))})});
 g.appendChild(h("div"));list.forEach(function(w){var a=h("a","wai-btn p",u("viewp"));a.href="worker.php?id="+w.id;a.style.padding="6px 8px";g.appendChild(a)});return g}

/* share location */
$("waiLoc").onclick=function(){closeMenu();if(!navigator.geolocation){toast(u("locfail"));return}toast(u("locing"));
 navigator.geolocation.getCurrentPosition(function(p){var la=p.coords.latitude.toFixed(5),lo=p.coords.longitude.toFixed(5);ask("My location: https://maps.google.com/?q="+la+","+lo,"📍 "+u("locshared"))},function(){toast(u("locfail"))},{enableHighAccuracy:true,timeout:10000,maximumAge:60000})};

/* talk to support */
$("waiSup").onclick=function(){closeMenu();if(SUPPORT_URL)window.open(SUPPORT_URL,"_blank","noopener");else ask("Talk to support",u("sup"))};

/* settings: dark mode, large text, sound, voice speed, clear history, AI notice */
$("waiSet").onclick=function(){openPan(u("set"),function(b){
 function sw(label,key){var r=h("label","wai-set"),i=h("input");i.type="checkbox";i.checked=!!SET[key];i.onchange=function(){SET[key]=i.checked;saveSet();applySet()};r.append(h("span",0,label),i);b.appendChild(r)}
 sw(u("dark"),"dark");sw(u("big"),"big");sw(u("snd"),"sound");
 loadV();var vr=h("div","wai-vrow"),pool=voicePool(),ln=h("div","ln"),sl=h("select","wai-sel"),pv=h("button","wai-btn g","▶ "+u("prev"));
 vr.appendChild(h("span",0,u("vc")));sl.appendChild(new Option(u("vauto"),""));
 pool.forEach(function(v){var g=MALE.test(v.name)&&!FEM.test(v.name)?" ♂":FEM.test(v.name)?" ♀":"";sl.appendChild(new Option(v.name+" ("+v.lang+")"+g,v.name))});
 sl.value=(SET.voice||{})[lang]||"";if(sl.value!==((SET.voice||{})[lang]||""))sl.value="";
 sl.onchange=function(){SET.voice=SET.voice||{};SET.voice[lang]=sl.value;saveSet()};
 pv.type="button";pv.onclick=function(){say(u("vsample"),true)};ln.append(sl,pv);vr.appendChild(ln);
 if(!pool.length){sl.disabled=true;vr.appendChild(h("div","wai-fine",u("vnone")))}
 b.appendChild(vr);
 var r=h("div","wai-set"),sg=h("div","wai-seg");r.appendChild(h("span",0,u("spd")));
 [[.85,"slow"],[1,"norm"],[1.15,"fast"]].forEach(function(o){var bt=h("button",o[0]==SET.speed?"on":"",u(o[1]));bt.type="button";bt.onclick=function(){SET.speed=o[0];saveSet();sg.querySelectorAll("button").forEach(function(x){x.classList.remove("on")});bt.classList.add("on")};sg.appendChild(bt)});
 r.appendChild(sg);b.appendChild(r);
 var cl=h("button","wai-btn g",u("clr"));cl.type="button";cl.style.marginTop="4px";cl.onclick=function(){if(!confirm(u("clrq")))return;try{localStorage.removeItem(HK)}catch(e){}stopAll();viewing=false;hist=[];save();post({action:"reset"});welcome();toast(u("cleared"));closePan()};
 b.appendChild(cl);b.appendChild(h("div","wai-fine",u("ai")))})};

/* ---------- language switch ---------- */
function applyLang(){uiLabels();$("waiTipT").textContent=u("tip",NAME);$("waiSub").textContent=u("sub");$("waiBarL").textContent=u("bar");tx.placeholder=u("ph");$("waiFoot").textContent=u("foot");
 sendUI();$("waiNew").title=$("waiNew").ariaLabel=u("newc");$("waiClose").title=$("waiClose").ariaLabel=u("close");mic.title=mic.ariaLabel=u("lis").replace("…","");spkUI();
 root.querySelectorAll(".lg button").forEach(function(x){x.classList.toggle("on",x.dataset.l==lang)});if(rec)rec.lang=LC[lang]}
root.querySelectorAll(".lg button").forEach(function(b){b.onclick=function(){if(lang==b.dataset.l)return;lang=b.dataset.l;try{localStorage.setItem("wai_lang",lang)}catch(e){}stopSpeak();applyLang();
 if(!hist.length)welcome();else chips(lastChips);toast(u("langset"))}});

/* ---------- attention pop-up beside the logo ---------- */
var tipEl=$("waiTip"),tipT=$("waiTipT"),tipI=0,tipTimer=null;
var TIPS={
 en:["Hi %s, need any help? ✨",ROLE=="worker"?"Questions about jobs or earnings? 💰":"Looking for a trusted worker? 🔧"],
 kn:["ನಮಸ್ಕಾರ %s, ಸಹಾಯ ಬೇಕೆ? ✨",ROLE=="worker"?"ಕೆಲಸ ಅಥವಾ ಗಳಿಕೆ ಬಗ್ಗೆ ಪ್ರಶ್ನೆ ಇದೆಯೇ? 💰":"ವಿಶ್ವಾಸಾರ್ಹ ಕೆಲಸಗಾರ ಬೇಕೆ? 🔧"],
 hi:["नमस्ते %s, मदद चाहिए? ✨",ROLE=="worker"?"जॉब या कमाई के बारे में सवाल? 💰":"भरोसेमंद वर्कर चाहिए? 🔧"]};
function tipText(){var a=TIPS[lang]||TIPS.en;tipT.textContent=a[tipI%a.length].replace("%s",NAME)}
function tipGet(k){try{return sessionStorage.getItem(k)}catch(e){return null}}
function tipSet(k,v){try{sessionStorage.setItem(k,v)}catch(e){}}
function tipHide(){tipEl.classList.remove("show")}
function tipShow(){
 if(root.classList.contains("open")||tipGet("wai_tipoff")=="1")return;
 var n=+tipGet("wai_tipn")||0;if(n>=6)return;      /* max 6 pop-ups per browser session */
 tipSet("wai_tipn",n+1);tipI=n;tipText();tipEl.classList.add("show");
 clearTimeout(tipTimer);tipTimer=setTimeout(tipHide,9000)}
$("waiTipX").onclick=function(e){e.stopPropagation();e.preventDefault();tipSet("wai_tipoff","1");tipHide()};
setTimeout(tipShow,2500);setInterval(tipShow,60000);

/* hide the old floating "Chat" button so this assistant takes its place */
var oldCb=document.getElementById("cb");if(oldCb)oldCb.style.display="none";
applyLang();
tipText();
try{hist=JSON.parse(sessionStorage.getItem(KEY)||"[]")}catch(e){hist=[]}
if(hist.length){box.innerHTML="";hist.forEach(function(m){bubble(m.r=="u"?"user":"assistant",m.t,false,m.ts||"")})}else welcome();
$("waiHint").onclick=function(){mic.click()};
})();

</script>
</div>