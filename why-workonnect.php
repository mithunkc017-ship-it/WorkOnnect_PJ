<?php
// Why Workonnect
// Standalone page: head() / foot() are intentionally NOT called, so the top bar
// (logout, menu) and the bottom chat assistant do not appear here.
require "config.php";
$home    = "index.php";
$workers = "workers.php";
$help    = "help.php";
$privacy = "privacy.php";
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Why Workonnect</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,700;12..96,800&family=Inter:wght@400;500;600&family=Material+Icons&display=swap" rel="stylesheet">
<style>
:root{
  --bg:#f5f7fb; --surface:#ffffff; --ink:#0d1b36; --muted:#51607a; --line:#dfe5ef;
  --blue:#1d4ed8; --blue-dark:#1639a8; --blue-soft:#e7eefc;
  --teal:#0f766e; --teal-soft:#dff3f0;
  --shadow:0 1px 2px rgba(13,27,54,.05),0 10px 30px -12px rgba(13,27,54,.18);
  --head:"Bricolage Grotesque","Inter",system-ui,sans-serif;
  --body:"Inter",system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;
}
@media (prefers-color-scheme:dark){
  :root{
    --bg:#0a1324; --surface:#111d33; --ink:#e8eefb; --muted:#a2b1cb; --line:#22324f;
    --blue:#3b82f6; --blue-dark:#2563eb; --blue-soft:#142a52;
    --teal:#5eead4; --teal-soft:#0f2f2c;
    --shadow:0 1px 2px rgba(0,0,0,.4),0 12px 34px -14px rgba(0,0,0,.6);
  }
}
*{box-sizing:border-box}
html{scroll-behavior:smooth;scroll-padding-top:20px}
body{margin:0;background:var(--bg);color:var(--ink);font:400 1rem/1.75 var(--body);-webkit-font-smoothing:antialiased}
a{color:var(--blue)}
:focus-visible{outline:3px solid var(--blue);outline-offset:3px;border-radius:8px}
.material-icons{font-family:"Material Icons";font-weight:400;font-style:normal;line-height:1;display:inline-block;-webkit-font-feature-settings:"liga";font-feature-settings:"liga"}

.progress{position:fixed;inset:0 0 auto 0;height:4px;z-index:50}
.progress i{display:block;height:100%;width:0;background:var(--blue);transition:width .1s linear}

/* buttons: always blue */
.btn{display:inline-flex;align-items:center;gap:8px;padding:12px 22px;border:0;border-radius:999px;
  background:var(--blue);color:#fff;font:600 .96rem var(--body);text-decoration:none;cursor:pointer;
  transition:background .15s,transform .15s,box-shadow .15s}
.btn:hover{background:var(--blue-dark);transform:translateY(-1px);box-shadow:0 8px 18px -8px var(--blue)}
.btn.ghost{background:var(--blue-soft);color:var(--blue)}
.btn.ghost:hover{background:var(--blue);color:#fff}
.btn.small{padding:8px 16px;font-size:.88rem}

.wrap{max-width:1120px;margin:0 auto;padding:20px 20px 70px}
.topline{display:flex;justify-content:space-between;align-items:center;padding:6px 0 18px}
.logo{font:800 1.25rem var(--head);letter-spacing:-.02em;color:var(--ink);text-decoration:none}
.logo span{color:var(--blue)}

/* hero */
.hero{position:relative;overflow:hidden;border-radius:28px;padding:60px 44px;border:1px solid var(--line);box-shadow:var(--shadow);
  background:radial-gradient(1100px 380px at 90% -10%,var(--blue-soft),transparent 60%),var(--surface);
  display:grid;grid-template-columns:1.1fr .9fr;gap:34px;align-items:center}
.hero h1{margin:0 0 14px;font:800 clamp(2.1rem,4.8vw,3.5rem)/1.06 var(--head);letter-spacing:-.03em}
.hero p.lead{margin:0 0 24px;max-width:50ch;color:var(--muted);font-size:1.08rem}
.hero .row{display:flex;flex-wrap:wrap;gap:10px}
.in{animation:rise .8s cubic-bezier(.2,.7,.2,1) both}.d2{animation-delay:.12s}.d3{animation-delay:.24s}
@keyframes rise{from{opacity:0;transform:translateY(22px)}to{opacity:1;transform:none}}

/* hero visual: a job moving through stages */
.flow{display:flex;flex-direction:column;gap:12px;max-width:360px;margin:0 auto;width:100%}
.stage{display:flex;align-items:center;gap:14px;padding:14px 16px;border:1px solid var(--line);border-radius:16px;background:var(--surface);
  box-shadow:var(--shadow);opacity:.45;transform:scale(.97);animation:lit 10s infinite;animation-delay:var(--t)}
.stage .material-icons{width:40px;height:40px;display:grid;place-items:center;border-radius:12px;background:var(--blue-soft);color:var(--blue);font-size:22px}
.stage b{display:block;font:700 .98rem var(--head)}
.stage small{color:var(--muted);font-size:.82rem}
@keyframes lit{0%{opacity:.45;transform:scale(.97);border-color:var(--line)}
  6%,26%{opacity:1;transform:scale(1);border-color:var(--blue)}
  34%,100%{opacity:.45;transform:scale(.97);border-color:var(--line)}}

/* sections */
.block{margin-top:70px}
.block>h2{margin:0 0 10px;font:800 clamp(1.6rem,3.4vw,2.3rem)/1.15 var(--head);letter-spacing:-.025em}
.block>p.sub{margin:0 0 28px;max-width:62ch;color:var(--muted)}
.reveal{opacity:0;transform:translateY(18px);transition:opacity .6s ease,transform .6s cubic-bezier(.2,.7,.2,1)}
.reveal.on{opacity:1;transform:none}

/* reasons: list rows with detail, not identical cards */
.reasons{display:flex;flex-direction:column;border-top:1px solid var(--line)}
.reason{display:grid;grid-template-columns:64px 1fr;gap:20px;padding:26px 0;border-bottom:1px solid var(--line)}
.reason .material-icons{width:56px;height:56px;display:grid;place-items:center;border-radius:16px;background:var(--blue);color:#fff;font-size:28px;
  transition:transform .35s cubic-bezier(.3,1.6,.5,1)}
.reason:hover .material-icons{transform:rotate(-8deg) scale(1.08)}
.reason h3{margin:2px 0 6px;font:700 1.25rem var(--head)}
.reason p{margin:0 0 10px;max-width:68ch;color:var(--muted)}
.reason ul{margin:0;padding-left:20px;color:var(--muted);max-width:68ch}
.reason li{margin:4px 0}

/* how it works */
.tabs{display:inline-flex;gap:4px;padding:5px;border:1px solid var(--line);border-radius:999px;background:var(--surface);margin-bottom:26px}
.tabs button{padding:9px 20px;border:0;border-radius:999px;background:transparent;color:var(--muted);font:600 .92rem var(--body);cursor:pointer;transition:all .2s}
.tabs button[aria-selected="true"]{background:var(--blue);color:#fff}
.steps{position:relative;display:grid;grid-template-columns:repeat(4,1fr);gap:18px;counter-reset:s}
.steps::before{content:"";position:absolute;top:21px;left:6%;right:6%;height:2px;background:var(--line)}
.steps::after{content:"";position:absolute;top:21px;left:6%;height:2px;width:0;background:var(--blue);transition:width 1.2s ease .2s}
.steps.on::after{width:88%}
.step{position:relative;padding-top:56px;animation:fade .4s ease both}
.step::before{counter-increment:s;content:counter(s);position:absolute;top:0;left:0;width:44px;height:44px;display:grid;place-items:center;
  border-radius:50%;background:var(--surface);border:2px solid var(--blue);color:var(--blue);font:800 1rem var(--head)}
.step b{display:block;margin-bottom:4px;font:700 1.05rem var(--head)}
.step span{color:var(--muted);font-size:.93rem}
@keyframes fade{from{opacity:0;transform:translateY(6px)}to{opacity:1;transform:none}}
.hidden{display:none!important}

/* privacy block */
.privacy{display:grid;grid-template-columns:.9fr 1.1fr;gap:34px;padding:42px;border-radius:26px;border:1px solid var(--line);background:var(--surface);box-shadow:var(--shadow);align-items:center}
.privacy h2{margin:0 0 10px;font:800 clamp(1.6rem,3.2vw,2.2rem)/1.15 var(--head);letter-spacing:-.025em}
.privacy p{margin:0 0 20px;color:var(--muted);max-width:46ch}
.shield{display:grid;place-items:center;width:112px;height:112px;margin-bottom:20px;border-radius:30px;background:var(--blue);color:#fff;animation:breathe 3.2s ease-in-out infinite}
.shield .material-icons{font-size:56px}
@keyframes breathe{0%,100%{box-shadow:0 0 0 0 rgba(29,78,216,.45)}60%{box-shadow:0 0 0 22px rgba(29,78,216,0)}}
.pv{display:flex;flex-direction:column;gap:0}
.pv div{display:flex;gap:14px;padding:16px 0;border-bottom:1px solid var(--line)}
.pv div:last-child{border-bottom:0}
.pv .material-icons{flex:none;color:var(--teal);background:var(--teal-soft);border-radius:10px;width:38px;height:38px;display:grid;place-items:center;font-size:20px}
.pv b{display:block;font:700 1rem var(--head)}
.pv span.t{color:var(--muted);font-size:.93rem}

/* faq */
details{max-width:74ch;border:1px solid var(--line);border-radius:14px;background:var(--surface);margin:10px 0;transition:border-color .2s}
details[open]{border-color:var(--blue)}
summary{cursor:pointer;list-style:none;padding:16px 18px;font:600 1rem var(--body);display:flex;justify-content:space-between;gap:12px;align-items:center}
summary::-webkit-details-marker{display:none}
summary::after{content:"+";font:500 1.4rem/1 var(--body);color:var(--blue);transition:transform .25s}
details[open] summary::after{transform:rotate(45deg)}
details .ans{padding:0 18px 16px;color:var(--muted);animation:fade .3s ease both}

/* cta */
.cta{margin-top:70px;padding:50px 30px;text-align:center;border-radius:26px;background:var(--blue);color:#fff}
.cta h2{margin:0 0 8px;font:800 clamp(1.5rem,3.2vw,2.1rem) var(--head);letter-spacing:-.02em}
.cta p{margin:0 auto 22px;max-width:52ch;color:rgba(255,255,255,.85)}
.cta .btn{background:#fff;color:var(--blue-dark)}
.cta .btn:hover{background:#e7eefc;color:var(--blue-dark)}
.cta .btn.line{background:transparent;color:#fff;box-shadow:inset 0 0 0 2px rgba(255,255,255,.6)}
.cta .btn.line:hover{background:rgba(255,255,255,.15)}
.cta .row{display:flex;gap:12px;justify-content:center;flex-wrap:wrap}
.foot{margin-top:26px;text-align:center;color:var(--muted);font-size:.88rem}
.foot a{margin:0 8px}

.totop{position:fixed;right:22px;bottom:22px;width:46px;height:46px;padding:0;justify-content:center;opacity:0;pointer-events:none;transition:opacity .25s,background .15s,transform .15s}
.totop.show{opacity:1;pointer-events:auto}

@media (max-width:900px){
  .hero,.privacy{grid-template-columns:1fr;padding:32px 22px}
  .steps{grid-template-columns:1fr 1fr;row-gap:30px}
  .steps::before,.steps::after{display:none}
}
@media (max-width:520px){
  .steps{grid-template-columns:1fr}
  .reason{grid-template-columns:1fr;gap:12px}
}
@media (prefers-reduced-motion:reduce){
  *{animation:none!important;transition:none!important}
  .reveal{opacity:1;transform:none}
  .stage{opacity:1;transform:none}
  html{scroll-behavior:auto}
}
</style>
</head>
<body>
<div class="progress" aria-hidden="true"><i id="bar"></i></div>

<div class="wrap">

  <div class="topline">
    <a class="logo" href="<?php echo htmlspecialchars($home); ?>">Work<span>onnect</span></a>
    <a class="btn small" id="backBtn" href="<?php echo htmlspecialchars($home); ?>" aria-label="Go back">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
      Back
    </a>
  </div>

  <header class="hero">
    <div>
      <h1 class="in">Local services, with the details in one place.</h1>
      <p class="lead in d2">Workonnect helps customers find local professionals, and gives workers a place to share their services and respond to jobs.</p>
      <div class="row in d3">
        <a class="btn" href="<?php echo htmlspecialchars($workers); ?>">Find workers</a>
        <a class="btn ghost" href="#how">See how it works</a>
      </div>
    </div>
    <div class="flow" aria-hidden="true">
      <div class="stage" style="--t:0s"><span class="material-icons">manage_search</span><div><b>Find</b><small>Search by service or area</small></div></div>
      <div class="stage" style="--t:2.5s"><span class="material-icons">compare_arrows</span><div><b>Compare</b><small>Review profiles and offers</small></div></div>
      <div class="stage" style="--t:5s"><span class="material-icons">verified_user</span><div><b>Check</b><small>Look for the verified badge</small></div></div>
      <div class="stage" style="--t:7.5s"><span class="material-icons">timeline</span><div><b>Follow</b><small>Track the job to completion</small></div></div>
    </div>
  </header>

  <section class="block" id="why">
    <h2 class="reveal">Why people use Workonnect</h2>
    <p class="sub reveal">Five things we built the service around, and what each one means for you.</p>
    <div class="reasons">

      <article class="reason reveal">
        <span class="material-icons" aria-hidden="true">manage_search</span>
        <div>
          <h3>Find a relevant service</h3>
          <p>Browse skills and worker profiles, then narrow your search by service or area, so you spend time on people who actually do the job you need.</p>
          <ul><li>Filter by the type of work</li><li>Look at workers in your own area</li><li>Open a profile to read about their skills and past work</li></ul>
        </div>
      </article>

      <article class="reason reveal">
        <span class="material-icons" aria-hidden="true">compare_arrows</span>
        <div>
          <h3>Compare before choosing</h3>
          <p>Review worker profiles and the offers you receive before accepting one. You decide who gets the job, and nothing is accepted until you say so.</p>
          <ul><li>See several offers side by side</li><li>Read reviews from earlier customers</li></ul>
        </div>
      </article>

      <article class="reason reveal">
        <span class="material-icons" aria-hidden="true">verified_user</span>
        <div>
          <h3>See verification status</h3>
          <p>A profile shows a verification badge when the worker's submitted ID has been approved. The ID itself stays private. Only admins who check workers can open it.</p>
          <ul><li>Badge means the ID was reviewed and approved</li><li>Customers never see the ID document</li></ul>
        </div>
      </article>

      <article class="reason reveal">
        <span class="material-icons" aria-hidden="true">timeline</span>
        <div>
          <h3>Keep job updates together</h3>
          <p>The job page is where you follow progress, communicate with the other person and review what comes next, so nothing gets lost across different chats.</p>
          <ul><li>Progress and status in one view</li><li>Messages tied to the job they belong to</li></ul>
        </div>
      </article>

      <article class="reason reveal">
        <span class="material-icons" aria-hidden="true">support_agent</span>
        <div>
          <h3>Know where to get help</h3>
          <p>Visit the Help page for common questions, or contact the team if something goes wrong or you need a hand.</p>
          <ul><li>Answers to common questions</li><li>A way to reach the team directly</li></ul>
        </div>
      </article>

    </div>
  </section>

  <section class="block" id="how">
    <h2 class="reveal">How it works</h2>
    <p class="sub reveal">Pick your side to see the steps.</p>
    <div class="tabs reveal" role="tablist" aria-label="Choose your role">
      <button role="tab" aria-selected="true" data-tab="cust">I need work done</button>
      <button role="tab" aria-selected="false" data-tab="work">I offer services</button>
    </div>

    <div class="steps reveal" id="cust">
      <div class="step"><b>Search</b><span>Look for a service or browse workers near you.</span></div>
      <div class="step"><b>Compare</b><span>Read profiles and review the offers you receive.</span></div>
      <div class="step"><b>Accept</b><span>Choose the worker you trust and accept their offer.</span></div>
      <div class="step"><b>Follow</b><span>Track progress on the job page and leave a review.</span></div>
    </div>
    <div class="steps hidden reveal" id="work">
      <div class="step"><b>Create a profile</b><span>Add your skills, photos and the area you work in.</span></div>
      <div class="step"><b>Get verified</b><span>Submit your ID so you can earn the verification badge.</span></div>
      <div class="step"><b>Respond to jobs</b><span>Send an offer on jobs that match your skills.</span></div>
      <div class="step"><b>Complete the work</b><span>Keep updates on the job page and build your reviews.</span></div>
    </div>
  </section>

  <section class="block" id="privacy">
    <div class="privacy reveal">
      <div>
        <div class="shield" aria-hidden="true"><span class="material-icons">lock</span></div>
        <h2>Your privacy comes first</h2>
        <p>We collect only what is needed to connect you with the right person, and you stay in control of it.</p>
        <a class="btn" href="<?php echo htmlspecialchars($privacy); ?>">Read the privacy policy</a>
      </div>
      <div class="pv">
        <div><span class="material-icons" aria-hidden="true">block</span><p style="margin:0"><b>We never sell your data</b><span class="t">Your information is not shared with advertisers or data brokers.</span></p></div>
        <div><span class="material-icons" aria-hidden="true">badge</span><p style="margin:0"><b>ID proof stays private</b><span class="t">Only verification admins can open it. Customers see just the badge.</span></p></div>
        <div><span class="material-icons" aria-hidden="true">share_location</span><p style="margin:0"><b>Location only with permission</b><span class="t">We ask first, and the site works without it.</span></p></div>
        <div><span class="material-icons" aria-hidden="true">payments</span><p style="margin:0"><b>No card or UPI details stored</b><span class="t">Payments are handled by your payment app, not our server.</span></p></div>
        <div><span class="material-icons" aria-hidden="true">delete</span><p style="margin:0"><b>Delete whenever you want</b><span class="t">Edit your profile any time, or ask us to remove your account.</span></p></div>
      </div>
    </div>
  </section>

  <section class="block" id="faq">
    <h2 class="reveal">Common questions</h2>
    <p class="sub reveal">Quick answers before you start.</p>
    <details class="reveal"><summary>Does the verification badge guarantee the work?</summary><div class="ans">No. The badge shows that the worker's submitted ID was approved. It helps you know who you are dealing with, but you should still read the reviews and compare offers.</div></details>
    <details class="reveal"><summary>Can I accept more than one offer?</summary><div class="ans">You choose which offer to accept for a job. Take your time comparing before you decide.</div></details>
    <details class="reveal"><summary>Who can see my phone number and address?</summary><div class="ans">Only the other person on a job, and only what is needed to finish it. Read the privacy policy for the full list.</div></details>
    <details class="reveal"><summary>What if something goes wrong on a job?</summary><div class="ans">Open the Help page and contact the team. Your job page and messages help us understand what happened.</div></details>
    <details class="reveal"><summary>Is it free to browse workers?</summary><div class="ans">Yes. You can look through profiles and services before you decide to post or accept anything.</div></details>
  </section>

  <section class="cta reveal">
    <h2>Ready to get started?</h2>
    <p>Find a worker for your next job, or visit Help if you have questions first.</p>
    <div class="row">
      <a class="btn" href="<?php echo htmlspecialchars($workers); ?>">Find workers</a>
      <a class="btn line" href="<?php echo htmlspecialchars($help); ?>">Visit Help</a>
    </div>
  </section>

  <p class="foot"><a href="<?php echo htmlspecialchars($privacy); ?>">Privacy policy</a><a href="<?php echo htmlspecialchars($help); ?>">Help</a></p>
</div>

<button class="btn totop" id="totop" type="button" aria-label="Back to top"><span class="material-icons" aria-hidden="true">arrow_upward</span></button>

<script>
(function(){
  var $=function(s){return document.querySelector(s)};
  var $$=function(s){return Array.prototype.slice.call(document.querySelectorAll(s))};

  // back button: go to the previous page on this site, otherwise to the home page
  $('#backBtn').addEventListener('click',function(e){
    var same=false;
    try{same=document.referrer&&new URL(document.referrer).origin===location.origin}catch(x){}
    if(same&&history.length>1){e.preventDefault();history.back()}
  });

  var bar=$('#bar'), top=$('#totop');
  function onScroll(){
    var h=document.documentElement, max=h.scrollHeight-h.clientHeight;
    bar.style.width=(max>0?(h.scrollTop/max)*100:0)+'%';
    top.classList.toggle('show',h.scrollTop>500);
  }
  window.addEventListener('scroll',onScroll,{passive:true}); onScroll();
  top.addEventListener('click',function(){window.scrollTo({top:0})});

  // reveal on scroll
  var items=$$('.reveal');
  if('IntersectionObserver' in window){
    var io=new IntersectionObserver(function(es){
      es.forEach(function(e){if(e.isIntersecting){e.target.classList.add('on');io.unobserve(e.target)}});
    },{threshold:.15});
    items.forEach(function(i){io.observe(i)});
  }else{items.forEach(function(i){i.classList.add('on')})}

  // steps: draw the progress line, switch roles
  function lines(){$$('.steps').forEach(function(s){s.classList.remove('on');void s.offsetWidth;if(!s.classList.contains('hidden'))s.classList.add('on')})}
  $$('.tabs button').forEach(function(b){
    b.addEventListener('click',function(){
      $$('.tabs button').forEach(function(x){x.setAttribute('aria-selected',x===b)});
      $('#cust').classList.toggle('hidden',b.dataset.tab!=='cust');
      $('#work').classList.toggle('hidden',b.dataset.tab!=='work');
      lines();
    });
  });
  setTimeout(lines,400);
})();
</script>
</body>
</html>