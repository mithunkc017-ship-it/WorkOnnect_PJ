<?php
// Privacy policy (sample text for the project)
// Standalone page: head() / foot() are intentionally NOT called, so the top bar
// (logout, menu) and the bottom chat assistant do not appear here.
require "config.php";
$updated = "12 December 2026";
$home    = "index.php";   // change if your home page has another name
$profile = "profile.php"; // change to your profile/edit page
$help    = "help.php";    // change to your Help page
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Privacy Policy</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,700;12..96,800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
<style>
:root{
  --bg:#f5f7fb; --surface:#ffffff; --ink:#0d1b36; --muted:#51607a; --line:#dfe5ef;
  --blue:#1d4ed8; --blue-dark:#1639a8; --blue-soft:#e7eefc;
  --teal:#0f766e; --teal-soft:#dff3f0;
  --amber:#fff6dc; --amber-line:#efd48a; --amber-ink:#6a4b00;
  --shadow:0 1px 2px rgba(13,27,54,.05),0 10px 30px -12px rgba(13,27,54,.18);
  --head:"Bricolage Grotesque","Inter",system-ui,sans-serif;
  --body:"Inter",system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;
}
@media (prefers-color-scheme:dark){
  :root{
    --bg:#0a1324; --surface:#111d33; --ink:#e8eefb; --muted:#a2b1cb; --line:#22324f;
    --blue:#3b82f6; --blue-dark:#2563eb; --blue-soft:#142a52;
    --teal:#5eead4; --teal-soft:#0f2f2c;
    --amber:#2b2410; --amber-line:#6b5718; --amber-ink:#f1d98a;
    --shadow:0 1px 2px rgba(0,0,0,.4),0 12px 34px -14px rgba(0,0,0,.6);
  }
}
*{box-sizing:border-box}
html{scroll-behavior:smooth;scroll-padding-top:84px}
body{margin:0;background:var(--bg);color:var(--ink);font:400 1rem/1.75 var(--body);-webkit-font-smoothing:antialiased}
a{color:var(--blue)}
:focus-visible{outline:3px solid var(--blue);outline-offset:3px;border-radius:6px}

/* reading progress */
.progress{position:fixed;inset:0 0 auto 0;height:4px;z-index:50;background:transparent}
.progress i{display:block;height:100%;width:0;background:var(--blue);transition:width .1s linear}

/* buttons: always blue */
.btn{display:inline-flex;align-items:center;gap:8px;padding:11px 20px;border:0;border-radius:999px;
  background:var(--blue);color:#fff;font:600 .95rem var(--body);text-decoration:none;cursor:pointer;
  transition:background .15s,transform .15s,box-shadow .15s}
.btn:hover{background:var(--blue-dark);transform:translateY(-1px);box-shadow:0 8px 18px -8px var(--blue)}
.btn:active{transform:translateY(0)}
.btn.ghost{background:var(--blue-soft);color:var(--blue)}
.btn.ghost:hover{background:var(--blue);color:#fff}
.btn.small{padding:8px 14px;font-size:.85rem}

.wrap{max-width:1120px;margin:0 auto;padding:20px 20px 80px}
.topline{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:6px 0 18px}
.topline .name{font:800 1.15rem var(--head);letter-spacing:-.01em}

/* HERO — the one animated moment */
.hero{position:relative;overflow:hidden;border-radius:28px;padding:56px 44px;background:
  radial-gradient(1200px 400px at 90% -10%,var(--blue-soft),transparent 60%),var(--surface);
  border:1px solid var(--line);box-shadow:var(--shadow);display:grid;grid-template-columns:1.1fr .9fr;gap:30px;align-items:center}
.hero h1{margin:0 0 14px;font:800 clamp(2.2rem,5vw,3.6rem)/1.05 var(--head);letter-spacing:-.03em}
.hero p.lead{margin:0 0 22px;max-width:48ch;color:var(--muted);font-size:1.08rem}
.hero .meta{display:flex;flex-wrap:wrap;gap:10px;margin-top:20px;color:var(--muted);font-size:.9rem}
.hero .meta span{padding:6px 12px;border:1px solid var(--line);border-radius:999px;background:var(--bg)}
.hero-in{animation:rise .8s cubic-bezier(.2,.7,.2,1) both}
.hero-in.d2{animation-delay:.12s}.hero-in.d3{animation-delay:.24s}
@keyframes rise{from{opacity:0;transform:translateY(22px)}to{opacity:1;transform:none}}

.orbit{position:relative;width:min(340px,80vw);aspect-ratio:1;margin:0 auto}
.orbit .ring{position:absolute;inset:0;border:1.5px dashed var(--line);border-radius:50%;animation:spin 40s linear infinite}
.orbit .ring.r2{inset:15%;animation-duration:28s;animation-direction:reverse}
.orbit .ring.r3{inset:30%;animation-duration:20s}
.orbit .core{position:absolute;inset:36%;border-radius:50%;background:var(--blue);display:grid;place-items:center;color:#fff;
  box-shadow:0 0 0 0 rgba(29,78,216,.5);animation:pulse 2.8s ease-out infinite}
.orbit .chip{position:absolute;top:50%;left:50%;padding:6px 12px;border-radius:999px;background:var(--surface);border:1px solid var(--line);
  font:600 .78rem var(--body);box-shadow:var(--shadow);white-space:nowrap;
  animation:fly 7s cubic-bezier(.5,0,.3,1) infinite;animation-delay:var(--t)}
@keyframes spin{to{transform:rotate(360deg)}}
@keyframes pulse{70%{box-shadow:0 0 0 26px rgba(29,78,216,0)}100%{box-shadow:0 0 0 0 rgba(29,78,216,0)}}
@keyframes fly{
  0%{transform:translate(var(--x),var(--y)) translate(-50%,-50%);opacity:0}
  15%{opacity:1}
  70%{opacity:1}
  100%{transform:translate(0,0) translate(-50%,-50%) scale(.2);opacity:0}}

/* at a glance */
.glance{display:grid;grid-template-columns:repeat(3,1fr);gap:0;margin:26px 0;border:1px solid var(--line);border-radius:20px;background:var(--surface);overflow:hidden}
.glance div{padding:22px 24px}
.glance div+div{border-left:1px solid var(--line)}
.glance b{display:block;font:700 1.1rem var(--head);margin-bottom:4px}
.glance span{color:var(--muted);font-size:.93rem}

.layout{display:grid;grid-template-columns:250px minmax(0,1fr);gap:40px;align-items:start}
.rail{position:sticky;top:20px;display:flex;flex-direction:column;gap:14px}
.search{width:100%;padding:11px 14px;border:1px solid var(--line);border-radius:12px;background:var(--surface);color:var(--ink);font:inherit;font-size:.92rem}
.toc{display:flex;flex-direction:column;border-left:2px solid var(--line)}
.toc a{padding:7px 14px;margin-left:-2px;border-left:2px solid transparent;color:var(--muted);text-decoration:none;font-size:.92rem;transition:color .15s,border-color .15s}
.toc a:hover{color:var(--ink)}
.toc a.active{color:var(--blue);border-left-color:var(--blue);font-weight:600}
.rail .tools{display:flex;gap:8px;flex-wrap:wrap}

/* content: editorial sections, divided by lines (no card pile) */
.doc section{padding:8px 0 44px;border-bottom:1px solid var(--line);margin-bottom:40px}
.doc section:last-child{border-bottom:0}
.doc h2{margin:0 0 12px;font:800 clamp(1.5rem,3vw,2rem)/1.2 var(--head);letter-spacing:-.02em}
.doc h3{margin:24px 0 6px;font:700 1.1rem var(--head)}
.doc p{margin:0 0 14px;max-width:70ch;color:var(--muted)}
.doc p strong,.doc li strong{color:var(--ink)}
.doc ul{margin:0 0 14px;padding-left:20px;max-width:70ch;color:var(--muted)}
.doc li{margin:6px 0}
.note{display:flex;gap:10px;max-width:70ch;margin:16px 0;padding:14px 16px;border:1px solid var(--amber-line);border-radius:14px;background:var(--amber);color:var(--amber-ink);font-size:.92rem}
.hidden{display:none!important}

/* tabs */
.tabs{display:flex;gap:6px;margin:14px 0 0;flex-wrap:wrap}
.tabs button{padding:9px 16px;border:1px solid var(--line);border-radius:999px;background:var(--surface);color:var(--muted);font:600 .9rem var(--body);cursor:pointer;transition:all .15s}
.tabs button[aria-selected="true"]{background:var(--blue);border-color:var(--blue);color:#fff}
.panel{margin-top:14px;padding:20px 22px;border:1px solid var(--line);border-radius:16px;background:var(--surface);animation:fade .35s ease both}
.panel ul{margin:0;color:var(--muted)}
@keyframes fade{from{opacity:0;transform:translateY(6px)}to{opacity:1;transform:none}}

/* tables */
.tablewrap{overflow-x:auto;margin:14px 0;border:1px solid var(--line);border-radius:16px;background:var(--surface)}
table{width:100%;border-collapse:collapse;font-size:.92rem;min-width:560px}
th,td{padding:12px 16px;text-align:left;border-bottom:1px solid var(--line);color:var(--muted)}
th{color:var(--ink);font:700 .9rem var(--head);background:var(--bg)}
tr:last-child td{border-bottom:0}
td.y{color:var(--teal);font-weight:600}
td.n{color:var(--muted);opacity:.7}

/* accordion */
details{max-width:70ch;border:1px solid var(--line);border-radius:14px;background:var(--surface);margin:10px 0;transition:border-color .2s}
details[open]{border-color:var(--blue)}
summary{cursor:pointer;list-style:none;padding:15px 18px;font:600 1rem var(--body);color:var(--ink);display:flex;justify-content:space-between;gap:12px;align-items:center}
summary::-webkit-details-marker{display:none}
summary::after{content:"+";font:500 1.4rem/1 var(--body);color:var(--blue);transition:transform .25s}
details[open] summary::after{transform:rotate(45deg)}
details .ans{padding:0 18px 16px;color:var(--muted);animation:fade .3s ease both}

/* preferences */
.prefs{max-width:70ch;border:1px solid var(--line);border-radius:18px;background:var(--surface);padding:6px 20px}
.pref{display:flex;justify-content:space-between;align-items:center;gap:16px;padding:16px 0;border-bottom:1px solid var(--line)}
.pref:last-of-type{border-bottom:0}
.pref b{display:block;color:var(--ink)}
.pref small{color:var(--muted)}
.switch{position:relative;flex:none;width:48px;height:28px}
.switch input{position:absolute;inset:0;opacity:0;cursor:pointer;margin:0}
.switch span{position:absolute;inset:0;border-radius:999px;background:var(--line);transition:background .2s}
.switch span::after{content:"";position:absolute;top:3px;left:3px;width:22px;height:22px;border-radius:50%;background:#fff;transition:transform .2s;box-shadow:0 1px 3px rgba(0,0,0,.3)}
.switch input:checked+span{background:var(--blue)}
.switch input:checked+span::after{transform:translateX(20px)}
.switch input:focus-visible+span{outline:3px solid var(--blue);outline-offset:3px}
.actions{display:flex;flex-wrap:wrap;gap:10px;margin:18px 0}

.toast{position:fixed;left:50%;bottom:26px;transform:translate(-50%,30px);opacity:0;padding:12px 20px;border-radius:999px;background:var(--blue);color:#fff;font-weight:600;font-size:.92rem;transition:all .3s;z-index:60;pointer-events:none}
.toast.show{transform:translate(-50%,0);opacity:1}
.totop{position:fixed;right:22px;bottom:22px;width:46px;height:46px;padding:0;justify-content:center;opacity:0;pointer-events:none;transition:opacity .25s,background .15s,transform .15s}
.totop.show{opacity:1;pointer-events:auto}
.empty{padding:30px;text-align:center;color:var(--muted)}
.foot{margin-top:10px;text-align:center;color:var(--muted);font-size:.88rem}

@media (max-width:900px){
  .hero{grid-template-columns:1fr;padding:34px 24px}
  .layout{grid-template-columns:1fr}
  .rail{position:static}
  .toc{flex-direction:row;flex-wrap:wrap;gap:6px;border:0}
  .toc a{border:1px solid var(--line);border-radius:999px;margin:0;padding:6px 12px}
  .toc a.active{border-color:var(--blue)}
  .glance{grid-template-columns:1fr}
  .glance div+div{border-left:0;border-top:1px solid var(--line)}
}
@media (prefers-reduced-motion:reduce){
  *{animation:none!important;transition:none!important}
  html{scroll-behavior:auto}
}
@media print{
  .rail,.progress,.totop,.topline .btn,.actions,.prefs,.toast{display:none!important}
  .layout{grid-template-columns:1fr}.hero{box-shadow:none}
  details{border-color:#999}details>*{display:block!important}
}
</style>
</head>
<body>
<div class="progress" aria-hidden="true"><i id="bar"></i></div>

<div class="wrap">

  <div class="topline">
    <span class="name">WorkOnnect</span>
    <a class="btn small" id="backBtn" href="<?php echo htmlspecialchars($home); ?>" aria-label="Go back">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
      Back
    </a>
  </div>

  <header class="hero">
    <div>
      <h1 class="hero-in">Your data stays yours.</h1>
      <p class="lead hero-in d2">Here is exactly what we collect, why we need it, who can see it, how long we keep it, and how you can change your mind at any time.</p>
      <div class="hero-in d3">
        <a class="btn" href="#choices">Manage my privacy</a>
        <a class="btn ghost" href="#collect">Read the details</a>
      </div>
      <div class="meta hero-in d3">
        <span>Updated <?php echo $updated; ?></span>
        <span>About 6 minutes to read</span>
      </div>
    </div>
    <div class="orbit" aria-hidden="true">
      <div class="ring"></div><div class="ring r2"></div><div class="ring r3"></div>
      <div class="core">
        <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
      </div>
      <span class="chip" style="--x:-150px;--y:-110px;--t:0s">Name</span>
      <span class="chip" style="--x:140px;--y:-90px;--t:1.2s">Phone</span>
      <span class="chip" style="--x:-140px;--y:90px;--t:2.4s">Location</span>
      <span class="chip" style="--x:150px;--y:110px;--t:3.6s">ID proof</span>
      <span class="chip" style="--x:0px;--y:-160px;--t:4.8s">Photos</span>
    </div>
  </header>

  <div class="glance">
    <div><b>We never sell your data</b><span>Not to advertisers, not to data brokers, not ever.</span></div>
    <div><b>ID proof is admin-only</b><span>Only verification admins can open it. Customers never see it.</span></div>
    <div><b>You can delete everything</b><span>Ask from the Help page and we erase your account.</span></div>
  </div>

  <div class="layout">
    <aside class="rail">
      <input class="search" id="q" type="search" placeholder="Search this policy" aria-label="Search this policy">
      <nav class="toc" id="toc" aria-label="Policy sections">
        <a href="#collect">What we collect</a>
        <a href="#use">How we use it</a>
        <a href="#see">Who can see it</a>
        <a href="#location">Location</a>
        <a href="#payments">Payments</a>
        <a href="#cookies">Cookies and storage</a>
        <a href="#security">Security</a>
        <a href="#retention">How long we keep it</a>
        <a href="#choices">Your choices</a>
        <a href="#children">Children</a>
        <a href="#faq">Questions</a>
        <a href="#contact">Changes and contact</a>
      </nav>
      <div class="tools">
        <button class="btn ghost small" type="button" id="expand">Open all answers</button>
        <button class="btn ghost small" type="button" onclick="window.print()">Print</button>
      </div>
    </aside>

    <main class="doc" id="doc">

      <section id="collect">
        <h2>What we collect</h2>
        <p>We only ask for what the service needs to connect customers with local workers. What you share depends on how you use WorkOnnect.</p>
        <div class="tabs" role="tablist" aria-label="Types of data">
          <button role="tab" aria-selected="true" data-tab="t1">From everyone</button>
          <button role="tab" aria-selected="false" data-tab="t2">From workers</button>
          <button role="tab" aria-selected="false" data-tab="t3">Automatically</button>
        </div>
        <div class="panel" id="t1"><ul>
          <li><strong>Account details:</strong> name, email address, phone number and a password (stored only as a hash).</li>
          <li><strong>Job details:</strong> the work you post or accept, dates, address or area, and notes you add.</li>
          <li><strong>Messages and reviews:</strong> what you send to other users and the ratings you give or receive.</li>
          <li><strong>Support requests:</strong> anything you send us through the Help page.</li>
        </ul></div>
        <div class="panel hidden" id="t2"><ul>
          <li><strong>Profile photo and work photos:</strong> shown to customers so they can choose a worker.</li>
          <li><strong>Skills and service area:</strong> the trades you offer and where you work.</li>
          <li><strong>ID proof:</strong> used once to verify you are a real person. It is kept private and is not shown on your profile.</li>
          <li><strong>Payment details for payouts:</strong> only what is needed to pay you, such as a UPI ID.</li>
        </ul></div>
        <div class="panel hidden" id="t3"><ul>
          <li><strong>Approximate or precise location,</strong> only if you allow it in your browser or phone.</li>
          <li><strong>Device and browser basics:</strong> browser type, screen size and language so the site works properly.</li>
          <li><strong>Security logs:</strong> sign-in times and failed attempts, to spot fraud and stolen accounts.</li>
        </ul></div>
      </section>

      <section id="use">
        <h2>How we use it</h2>
        <p>Every use of your data has a clear purpose. If we want to use it for something new, we will tell you first.</p>
        <ul>
          <li><strong>Run your account:</strong> sign you in, keep your profile and show your history.</li>
          <li><strong>Match jobs:</strong> suggest nearby workers to customers and relevant jobs to workers.</li>
          <li><strong>Process payments:</strong> confirm what is owed, record the commission and release payouts.</li>
          <li><strong>Send alerts:</strong> job updates, verification codes and important account notices.</li>
          <li><strong>Prevent fraud and abuse:</strong> check ID proof, flag fake accounts and review unsafe behaviour.</li>
          <li><strong>Handle complaints:</strong> review messages and job records when there is a dispute.</li>
          <li><strong>Improve the service:</strong> look at combined, non-personal numbers, such as which services are most requested.</li>
        </ul>
        <p>We do not make decisions about you using fully automated profiling, and we do not use your messages to show you ads.</p>
      </section>

      <section id="see">
        <h2>Who can see it</h2>
        <p>Each person sees only what they need to finish a job. Here is the full picture.</p>
        <div class="tablewrap"><table>
          <thead><tr><th>Information</th><th>Customer</th><th>Worker</th><th>Admin</th></tr></thead>
          <tbody>
            <tr><td>Name and profile photo</td><td class="y">Yes</td><td class="y">Yes</td><td class="y">Yes</td></tr>
            <tr><td>Phone number</td><td class="y">After booking</td><td class="y">After booking</td><td class="y">Yes</td></tr>
            <tr><td>Job address and location</td><td class="n">Own only</td><td class="y">Accepted jobs</td><td class="y">Yes</td></tr>
            <tr><td>Reviews and ratings</td><td class="y">Yes</td><td class="y">Yes</td><td class="y">Yes</td></tr>
            <tr><td>ID proof</td><td class="n">No</td><td class="n">Own only</td><td class="y">Verification admins</td></tr>
            <tr><td>Password</td><td class="n">No</td><td class="n">No</td><td class="n">No (hash only)</td></tr>
          </tbody>
        </table></div>
        <h3>Sharing with others</h3>
        <p>We do not sell your data. We share it only with service providers who help us run WorkOnnect (for example SMS or email delivery), and only what they need. We may also share information if the law requires it or to protect someone's safety.</p>
      </section>

      <section id="location">
        <h2>Location</h2>
        <p>We ask before using your location, and the site works without it. When you allow it, we use it to show workers or jobs close to you.</p>
        <ul>
          <li>Location is used while you browse, not to track you in the background.</li>
          <li>You can switch it off at any time in your browser settings or in the preferences below.</li>
          <li>Workers choose a service area. Customers see the area, not a worker's home address.</li>
        </ul>
      </section>

      <section id="payments">
        <h2>Payments</h2>
        <p>You can pay before work, after work or in cash. When you pay online, the payment is handled by a payment provider or UPI app.</p>
        <ul>
          <li>We do <strong>not</strong> store card numbers, CVV or UPI PINs on our server.</li>
          <li>We keep a record of the amount, date, status and the commission charged, so both sides can resolve problems.</li>
          <li>Cash jobs are recorded only as a job record, with no bank details involved.</li>
        </ul>
      </section>

      <section id="cookies">
        <h2>Cookies and storage</h2>
        <p>We use a small number of cookies and browser storage items. They are there to make the site work, not to follow you around the web.</p>
        <div class="tablewrap"><table>
          <thead><tr><th>Item</th><th>Purpose</th><th>Lasts</th></tr></thead>
          <tbody>
            <tr><td>Session cookie</td><td>Keeps you signed in</td><td>Until you sign out or close the browser</td></tr>
            <tr><td>Language setting</td><td>Remembers English, Kannada or Hindi</td><td>Up to 1 year</td></tr>
            <tr><td>Privacy preferences</td><td>Remembers the choices you make on this page</td><td>Until you clear your browser data</td></tr>
          </tbody>
        </table></div>
        <p>We do not use advertising cookies.</p>
      </section>

      <section id="security">
        <h2>Security</h2>
        <ul>
          <li>Passwords are stored as one-way hashes. Even we cannot read them.</li>
          <li>Sensitive files such as ID proof are kept away from public pages and open only to verification admins.</li>
          <li>Access to admin tools is limited and logged.</li>
          <li>Card and UPI details never touch our server.</li>
        </ul>
        <div class="note"><span>No system is perfectly secure. Use a strong, unique password, never share your verification codes, and tell us quickly if you notice anything strange on your account.</span></div>
      </section>

      <section id="retention">
        <h2>How long we keep it</h2>
        <p>We keep data only as long as we need it for the reasons above.</p>
        <div class="tablewrap"><table>
          <thead><tr><th>Data</th><th>Kept for</th></tr></thead>
          <tbody>
            <tr><td>Account and profile</td><td>While your account is active, then deleted after you ask us to close it</td></tr>
            <tr><td>ID proof</td><td>Until verification is complete, then removed or locked away based on safety needs</td></tr>
            <tr><td>Messages and job records</td><td>Up to 12 months after the job, longer if a complaint is open</td></tr>
            <tr><td>Payment records</td><td>As long as accounting and tax rules require</td></tr>
            <tr><td>Security logs</td><td>Up to 90 days</td></tr>
          </tbody>
        </table></div>
      </section>

      <section id="choices">
        <h2>Your choices</h2>
        <p>You are in control. Edit your details, switch features off, or ask us to remove your account.</p>
        <div class="prefs" id="prefs">
          <div class="pref"><div><b>Use my location</b><small>Show workers and jobs near me</small></div>
            <label class="switch"><input type="checkbox" id="p-loc" aria-label="Use my location"><span></span></label></div>
          <div class="pref"><div><b>Job alerts</b><small>Updates about bookings and payments</small></div>
            <label class="switch"><input type="checkbox" id="p-alert" aria-label="Job alerts" checked><span></span></label></div>
          <div class="pref"><div><b>Tips and news</b><small>Occasional product updates</small></div>
            <label class="switch"><input type="checkbox" id="p-news" aria-label="Tips and news"><span></span></label></div>
        </div>
        <div class="actions">
          <button class="btn" type="button" id="save">Save preferences</button>
          <a class="btn ghost" href="<?php echo htmlspecialchars($profile); ?>">Edit my profile</a>
          <a class="btn ghost" href="<?php echo htmlspecialchars($help); ?>">Delete my account</a>
        </div>
        <h3>Your rights</h3>
        <ul>
          <li><strong>Access:</strong> ask what we hold about you.</li>
          <li><strong>Correct:</strong> fix anything that is wrong.</li>
          <li><strong>Delete:</strong> ask us to erase your account and data, except records we must keep by law.</li>
          <li><strong>Object:</strong> say no to optional uses such as tips and news.</li>
        </ul>
        <p>Preferences above are saved on this device.</p>
      </section>

      <section id="children">
        <h2>Children</h2>
        <p>WorkOnnect is for adults who can legally work and enter agreements. We do not knowingly collect data from children. If you believe a child has created an account, tell us through the Help page and we will remove it.</p>
      </section>

      <section id="faq">
        <h2>Common questions</h2>
        <details><summary>Does a worker see my address before I book?</summary><div class="ans">No. Workers see your area first. The full address is shared only after you confirm a booking.</div></details>
        <details><summary>Can customers see my ID proof?</summary><div class="ans">Never. ID proof is used to verify workers and is opened only by verification admins.</div></details>
        <details><summary>What happens when I delete my account?</summary><div class="ans">Your profile, photos and personal details are removed. We may keep limited records, such as payment history, where the law requires it.</div></details>
        <details><summary>Do you read my messages?</summary><div class="ans">No one reads them routinely. An admin may review a conversation only to investigate a complaint or a safety report.</div></details>
        <details><summary>What if there is a data breach?</summary><div class="ans">We would investigate right away, secure the system and tell affected users without unnecessary delay, including what happened and what you should do.</div></details>
      </section>

      <section id="contact">
        <h2>Changes and contact</h2>
        <p>If we change this policy in a way that matters, we will update the date at the top and show a notice in the app. Small wording fixes will only change the date.</p>
        <p>Questions or requests? Use the Help page and choose "Privacy". We aim to reply within 7 days.</p>
        <div class="actions"><a class="btn" href="<?php echo htmlspecialchars($help); ?>">Contact us about privacy</a></div>
        <div class="note"><span>Sample policy prepared for a student project. Get legal advice before using it for a real business.</span></div>
      </section>

      <p class="empty hidden" id="none">Nothing matches your search. Try a different word.</p>
    </main>
  </div>

  <p class="foot">Last updated <?php echo $updated; ?></p>
</div>

<button class="btn totop" id="totop" type="button" aria-label="Back to top">
  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 19V5M5 12l7-7 7 7"/></svg>
</button>
<div class="toast" id="toast" role="status" aria-live="polite"></div>

<script>
(function(){
  var $=function(s,c){return (c||document).querySelector(s)};
  var $$=function(s,c){return Array.prototype.slice.call((c||document).querySelectorAll(s))};

  // back button: go to the previous page on this site, otherwise to the home page
  var back=$('#backBtn');
  back.addEventListener('click',function(e){
    var same=false;
    try{same=document.referrer&&new URL(document.referrer).origin===location.origin}catch(x){}
    if(same&&history.length>1){e.preventDefault();history.back()}
  });

  // reading progress + back to top
  var bar=$('#bar'), top=$('#totop');
  function onScroll(){
    var h=document.documentElement, max=h.scrollHeight-h.clientHeight;
    bar.style.width=(max>0?(h.scrollTop/max)*100:0)+'%';
    top.classList.toggle('show',h.scrollTop>500);
  }
  window.addEventListener('scroll',onScroll,{passive:true}); onScroll();
  top.addEventListener('click',function(){window.scrollTo({top:0})});

  // table of contents highlight
  var links=$$('#toc a'), secs=$$('.doc section[id]');
  if('IntersectionObserver' in window){
    var io=new IntersectionObserver(function(es){
      es.forEach(function(e){
        if(e.isIntersecting){links.forEach(function(a){a.classList.toggle('active',a.getAttribute('href')==='#'+e.target.id)})}
      });
    },{rootMargin:'-20% 0px -70% 0px'});
    secs.forEach(function(s){io.observe(s)});
  }

  // tabs
  $$('.tabs button').forEach(function(b){
    b.addEventListener('click',function(){
      $$('.tabs button').forEach(function(x){x.setAttribute('aria-selected',x===b)});
      ['t1','t2','t3'].forEach(function(id){$('#'+id).classList.toggle('hidden',id!==b.dataset.tab)});
    });
  });

  // expand / collapse all answers
  var open=false, ex=$('#expand');
  ex.addEventListener('click',function(){
    open=!open;
    $$('details').forEach(function(d){d.open=open});
    ex.textContent=open?'Close all answers':'Open all answers';
  });

  // search
  var q=$('#q'), none=$('#none');
  q.addEventListener('input',function(){
    var t=q.value.trim().toLowerCase(), shown=0;
    secs.forEach(function(s){
      var ok=!t||s.textContent.toLowerCase().indexOf(t)>-1;
      s.classList.toggle('hidden',!ok);
      if(ok)shown++;
    });
    links.forEach(function(a){
      var s=$(a.getAttribute('href'));
      a.classList.toggle('hidden',s.classList.contains('hidden'));
    });
    none.classList.toggle('hidden',shown>0);
  });

  // preferences (saved on this device)
  var ids=['p-loc','p-alert','p-news'], KEY='wk_privacy_prefs';
  try{
    var saved=JSON.parse(localStorage.getItem(KEY)||'null');
    if(saved){ids.forEach(function(id){if(id in saved)$('#'+id).checked=!!saved[id]})}
  }catch(e){}
  var toast=$('#toast'),tm;
  function say(m){toast.textContent=m;toast.classList.add('show');clearTimeout(tm);tm=setTimeout(function(){toast.classList.remove('show')},2200)}
  $('#save').addEventListener('click',function(){
    var o={};ids.forEach(function(id){o[id]=$('#'+id).checked});
    try{localStorage.setItem(KEY,JSON.stringify(o));say('Preferences saved')}
    catch(e){say('Could not save on this device')}
  });
})();
</script>
</body>
</html>