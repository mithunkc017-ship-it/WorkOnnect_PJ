<?php
// Quick answers
// Standalone page: head() / foot() are intentionally NOT called, so the top bar
// (logout, menu) and the bottom chat assistant do not appear here.
require "config.php";
$home    = "index.php";
$help    = "help.php";
$privacy = "privacy.php";
$why     = "why.php";

// category => [label, [[question, answer paragraphs, optional list]]]
$faqs = [
  "customers" => ["Customers", [
    ["How do I post a job?",
      ["Register or sign in as a customer, choose Post Job, and enter the service and the job details. Workers can then respond with offers."],
      ["Describe the work clearly: what needs doing, where, and when.", "Add any details a worker would need to give you a fair offer.", "Check your offers on the job page and accept the one you prefer."]],
    ["Can I choose a specific worker?",
      ["Yes. Browse worker profiles and use the Hire option on a profile to send a request to that worker."],
      ["Look at skills, work photos and reviews first.", "Look for the verified badge on the profile."]],
    ["Can I compare offers before accepting?",
      ["Yes. Offers from workers appear on your job, and nothing is accepted until you choose it. Take your time to read profiles and reviews before you decide."],
      []],
  ]],
  "workers" => ["Workers", [
    ["How do I become a verified worker?",
      ["Create a worker account, open Get Verified, and submit your ID for admin review. The verified badge appears after approval."],
      ["Your ID is used only to check who you are.", "Only verification admins can open it, and customers never see it.", "Use a clear, readable photo of the document."]],
    ["What does the verified badge mean?",
      ["It shows that the worker's submitted ID was reviewed and approved. It helps customers know who they are dealing with, but it is not a guarantee of the work, so reviews and offers still matter."],
      []],
  ]],
  "payments" => ["Payments", [
    ["How do payments work?",
      ["Review the payment options and the amount shown on the job's payment page. Payment methods can vary by job and configuration."],
      ["Check the amount before you pay.", "Keep the job page open so the payment is tied to the right job."]],
    ["Are my card or UPI details stored?",
      ["No. Card and UPI details are handled by your payment app or provider and are not stored on our server. We keep only a record of the amount, date and status so problems can be resolved."],
      []],
  ]],
  "privacy" => ["Privacy", [
    ["Who can see my phone number and address?",
      ["Only the other person on a job, and only what is needed to finish it. Workers see your area first, and the full address is shared once you confirm a booking."],
      []],
    ["Can customers see my ID proof?",
      ["No. ID proof is opened only by verification admins. Customers see just the verification badge."],
      []],
    ["Do you sell my data?",
      ["No. We do not sell your data to advertisers or data brokers."],
      []],
    ["How do I delete my account?",
      ["You can edit your profile at any time and ask us to delete your account through the Help page. We may keep limited records, such as payment history, where the law requires it."],
      ["Full details are in the privacy policy."]],
  ]],
  "support" => ["Support", [
    ["How can I report a problem with a job?",
      ["Open the job page and use Report a problem, or contact the team from the Help page."],
      ["Say what happened and when.", "Keep your messages on the job page, since they help the team understand the problem."]],
    ["Where can I get more help?",
      ["Visit the Help page for common questions and ways to contact the team."],
      []],
  ]],
];
function qa_esc($s){return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Quick answers</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,700;12..96,800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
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
html{scroll-behavior:smooth}
body{margin:0;background:var(--bg);color:var(--ink);font:400 1rem/1.75 var(--body);-webkit-font-smoothing:antialiased}
a{color:var(--blue)}
:focus-visible{outline:3px solid var(--blue);outline-offset:3px;border-radius:8px}
.hidden{display:none!important}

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

.wrap{max-width:860px;margin:0 auto;padding:20px 20px 70px}
.topline{display:flex;justify-content:space-between;align-items:center;padding:6px 0 18px}
.logo{font:800 1.25rem var(--head);letter-spacing:-.02em;color:var(--ink);text-decoration:none}
.logo span{color:var(--blue)}

/* hero */
.hero{position:relative;overflow:hidden;border-radius:28px;padding:50px 36px 40px;border:1px solid var(--line);box-shadow:var(--shadow);text-align:center;
  background:radial-gradient(900px 320px at 50% -20%,var(--blue-soft),transparent 65%),var(--surface)}
.hero h1{margin:0 0 12px;font:800 clamp(2.1rem,5vw,3.2rem)/1.08 var(--head);letter-spacing:-.03em}
.hero p.lead{margin:0 auto 26px;max-width:50ch;color:var(--muted);font-size:1.06rem}
.in{animation:rise .8s cubic-bezier(.2,.7,.2,1) both}.d2{animation-delay:.12s}.d3{animation-delay:.24s}
@keyframes rise{from{opacity:0;transform:translateY(20px)}to{opacity:1;transform:none}}

/* the one memorable moment: a question bubble that types an answer */
.bubbles{display:flex;flex-direction:column;gap:8px;max-width:380px;margin:0 auto 26px;text-align:left}
.bub{padding:10px 16px;border-radius:18px;font-size:.93rem;max-width:88%;opacity:0;animation:pop .5s cubic-bezier(.3,1.5,.5,1) both}
.bub.q{align-self:flex-end;background:var(--blue);color:#fff;border-bottom-right-radius:5px;animation-delay:.5s}
.bub.a{align-self:flex-start;background:var(--bg);border:1px solid var(--line);color:var(--ink);border-bottom-left-radius:5px;animation-delay:1.3s}
@keyframes pop{from{opacity:0;transform:translateY(10px) scale(.92)}to{opacity:1;transform:none}}

.search{position:relative;max-width:520px;margin:0 auto}
.search input{width:100%;padding:15px 20px 15px 48px;border:1px solid var(--line);border-radius:999px;background:var(--bg);color:var(--ink);font:inherit;font-size:1rem;transition:border-color .2s,box-shadow .2s}
.search input:focus{outline:0;border-color:var(--blue);box-shadow:0 0 0 4px var(--blue-soft)}
.search svg{position:absolute;left:18px;top:50%;transform:translateY(-50%);color:var(--muted)}

/* controls */
.controls{display:flex;flex-wrap:wrap;gap:8px;align-items:center;justify-content:space-between;margin:28px 0 18px}
.chips{display:flex;flex-wrap:wrap;gap:8px}
.chip{padding:8px 16px;border:1px solid var(--line);border-radius:999px;background:var(--surface);color:var(--muted);font:600 .9rem var(--body);cursor:pointer;transition:all .2s}
.chip:hover{border-color:var(--blue);color:var(--blue)}
.chip[aria-pressed="true"]{background:var(--blue);border-color:var(--blue);color:#fff}

/* accordion */
.group{margin:26px 0 8px;font:700 1.05rem var(--head);color:var(--muted)}
details{margin:10px 0;border:1px solid var(--line);border-radius:16px;background:var(--surface);overflow:hidden;
  transition:border-color .25s,box-shadow .25s;animation:rise .6s cubic-bezier(.2,.7,.2,1) both}
details:hover{border-color:var(--blue)}
details[open]{border-color:var(--blue);box-shadow:var(--shadow)}
summary{cursor:pointer;list-style:none;padding:18px 20px;font:600 1.05rem var(--body);display:flex;justify-content:space-between;gap:14px;align-items:center}
summary::-webkit-details-marker{display:none}
summary::after{content:"+";flex:none;width:30px;height:30px;display:grid;place-items:center;border-radius:50%;border:1.5px solid var(--blue);
  color:var(--blue);font:400 1.4rem/1 var(--body);transition:transform .3s,background .2s,color .2s}
details[open] summary{color:var(--blue)}
details[open] summary::after{transform:rotate(135deg);background:var(--blue);color:#fff}
.ans{padding:0 20px 20px;color:var(--muted);animation:fade .35s ease both}
.ans p{margin:0 0 10px;max-width:64ch}
.ans ul{margin:0 0 12px;padding-left:20px;max-width:64ch}
.ans li{margin:5px 0}
@keyframes fade{from{opacity:0;transform:translateY(-6px)}to{opacity:1;transform:none}}
.helpful{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-top:14px;padding-top:14px;border-top:1px solid var(--line);font-size:.9rem}
.helpful .done{color:var(--teal);font-weight:600}

.none{padding:34px;text-align:center;color:var(--muted);border:1px dashed var(--line);border-radius:16px}

/* privacy strip */
.pstrip{display:flex;gap:18px;align-items:center;margin-top:40px;padding:24px 26px;border:1px solid var(--line);border-radius:20px;background:var(--surface);box-shadow:var(--shadow)}
.pstrip .ic{flex:none;width:56px;height:56px;border-radius:16px;display:grid;place-items:center;background:var(--blue);color:#fff;animation:breathe 3.2s ease-in-out infinite}
@keyframes breathe{0%,100%{box-shadow:0 0 0 0 rgba(29,78,216,.45)}60%{box-shadow:0 0 0 16px rgba(29,78,216,0)}}
.pstrip b{display:block;font:700 1.1rem var(--head)}
.pstrip span{color:var(--muted);font-size:.94rem}
.pstrip .btn{margin-left:auto;flex:none}

.cta{margin-top:30px;padding:44px 28px;text-align:center;border-radius:26px;background:var(--blue);color:#fff}
.cta h2{margin:0 0 8px;font:800 clamp(1.4rem,3vw,1.9rem) var(--head);letter-spacing:-.02em}
.cta p{margin:0 auto 20px;max-width:46ch;color:rgba(255,255,255,.85)}
.cta .btn{background:#fff;color:var(--blue-dark)}
.cta .btn:hover{background:#e7eefc}
.foot{margin-top:24px;text-align:center;font-size:.88rem;color:var(--muted)}
.foot a{margin:0 8px}

.toast{position:fixed;left:50%;bottom:26px;transform:translate(-50%,30px);opacity:0;padding:12px 20px;border-radius:999px;background:var(--blue);color:#fff;font-weight:600;font-size:.92rem;transition:all .3s;z-index:60;pointer-events:none}
.toast.show{transform:translate(-50%,0);opacity:1}
.totop{position:fixed;right:22px;bottom:22px;width:46px;height:46px;padding:0;justify-content:center;opacity:0;pointer-events:none;transition:opacity .25s,background .15s,transform .15s}
.totop.show{opacity:1;pointer-events:auto}

@media (max-width:620px){
  .hero{padding:34px 20px 28px}
  .pstrip{flex-direction:column;align-items:flex-start}
  .pstrip .btn{margin-left:0}
  summary{padding:15px 16px;font-size:1rem}
  .ans{padding:0 16px 18px}
}
@media (prefers-reduced-motion:reduce){
  *{animation:none!important;transition:none!important}
  .bub{opacity:1}
  html{scroll-behavior:auto}
}
</style>
</head>
<body>
<div class="progress" aria-hidden="true"><i id="bar"></i></div>

<div class="wrap">

  <div class="topline">
    <a class="logo" href="<?php echo qa_esc($home); ?>">Work<span>onnect</span></a>
    <a class="btn small" id="backBtn" href="<?php echo qa_esc($home); ?>" aria-label="Go back">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
      Back
    </a>
  </div>

  <header class="hero">
    <h1 class="in">Quick answers</h1>
    <p class="lead in d2">Helpful details about finding a worker, arranging a job, getting paid and keeping your data safe.</p>
    <div class="bubbles" aria-hidden="true">
      <div class="bub q">How do I post a job?</div>
      <div class="bub a">Sign in, choose Post Job and add the details. Workers will send you offers.</div>
    </div>
    <div class="search in d3">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/></svg>
      <input id="q" type="search" placeholder="Search for an answer" aria-label="Search answers" autocomplete="off">
    </div>
  </header>

  <div class="controls">
    <div class="chips" id="chips" role="group" aria-label="Filter by topic">
      <button class="chip" type="button" data-cat="all" aria-pressed="true">All</button>
      <?php foreach ($faqs as $key => $grp): ?>
        <button class="chip" type="button" data-cat="<?php echo qa_esc($key); ?>" aria-pressed="false"><?php echo qa_esc($grp[0]); ?></button>
      <?php endforeach; ?>
    </div>
    <button class="btn ghost small" type="button" id="expand">Open all</button>
  </div>

  <main id="list">
    <?php foreach ($faqs as $key => $grp): ?>
      <div class="cat" data-cat="<?php echo qa_esc($key); ?>">
        <h2 class="group"><?php echo qa_esc($grp[0]); ?></h2>
        <?php foreach ($grp[1] as $i => $f): ?>
          <details style="animation-delay:<?php echo number_format(0.15 + $i * 0.07, 2); ?>s">
            <summary><?php echo qa_esc($f[0]); ?></summary>
            <div class="ans">
              <?php foreach ($f[1] as $p): ?><p><?php echo qa_esc($p); ?></p><?php endforeach; ?>
              <?php if (!empty($f[2])): ?><ul><?php foreach ($f[2] as $li): ?><li><?php echo qa_esc($li); ?></li><?php endforeach; ?></ul><?php endif; ?>
              <div class="helpful">
                <span>Was this helpful?</span>
                <button class="btn ghost small vote" type="button">Yes</button>
                <button class="btn ghost small vote" type="button">Not really</button>
              </div>
            </div>
          </details>
        <?php endforeach; ?>
      </div>
    <?php endforeach; ?>
    <div class="none hidden" id="none">No answers match your search. Try a different word, or visit Help.</div>
  </main>

  <aside class="pstrip">
    <div class="ic" aria-hidden="true">
      <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4"/></svg>
    </div>
    <div><b>Your privacy comes first</b><span>We never sell your data, ID proof stays private, and you can delete your account when you like.</span></div>
    <a class="btn" href="<?php echo qa_esc($privacy); ?>">Privacy policy</a>
  </aside>

  <section class="cta">
    <h2>Still need help?</h2>
    <p>Our team can help with anything these answers do not cover.</p>
    <a class="btn" href="<?php echo qa_esc($help); ?>">More help and contact options</a>
  </section>

  <p class="foot"><a href="<?php echo qa_esc($why); ?>">Why Workonnect</a><a href="<?php echo qa_esc($privacy); ?>">Privacy policy</a></p>
</div>

<button class="btn totop" id="totop" type="button" aria-label="Back to top">
  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 19V5M5 12l7-7 7 7"/></svg>
</button>
<div class="toast" id="toast" role="status" aria-live="polite"></div>

<script>
(function(){
  var $=function(s){return document.querySelector(s)};
  var $$=function(s,c){return Array.prototype.slice.call((c||document).querySelectorAll(s))};

  // back button: previous page on this site, otherwise the home page
  $('#backBtn').addEventListener('click',function(e){
    var same=false;
    try{same=document.referrer&&new URL(document.referrer).origin===location.origin}catch(x){}
    if(same&&history.length>1){e.preventDefault();history.back()}
  });

  // progress + back to top
  var bar=$('#bar'), top=$('#totop');
  function onScroll(){
    var h=document.documentElement, max=h.scrollHeight-h.clientHeight;
    bar.style.width=(max>0?(h.scrollTop/max)*100:0)+'%';
    top.classList.toggle('show',h.scrollTop>500);
  }
  window.addEventListener('scroll',onScroll,{passive:true}); onScroll();
  top.addEventListener('click',function(){window.scrollTo({top:0})});

  // search + topic filter
  var q=$('#q'), none=$('#none'), cat='all';
  function apply(){
    var t=q.value.trim().toLowerCase(), total=0;
    $$('.cat').forEach(function(c){
      var any=0;
      $$('details',c).forEach(function(d){
        var ok=(cat==='all'||c.dataset.cat===cat)&&(!t||d.textContent.toLowerCase().indexOf(t)>-1);
        d.classList.toggle('hidden',!ok);
        if(ok){any++;total++;if(t&&!d.open)d.open=true}
      });
      c.classList.toggle('hidden',!any);
    });
    none.classList.toggle('hidden',total>0);
  }
  q.addEventListener('input',apply);
  $$('.chip').forEach(function(b){
    b.addEventListener('click',function(){
      cat=b.dataset.cat;
      $$('.chip').forEach(function(x){x.setAttribute('aria-pressed',x===b)});
      apply();
    });
  });

  // open / close all
  var open=false, ex=$('#expand');
  ex.addEventListener('click',function(){
    open=!open;
    $$('details').forEach(function(d){if(!d.classList.contains('hidden'))d.open=open});
    ex.textContent=open?'Close all':'Open all';
  });

  // helpful votes
  var toast=$('#toast'),tm;
  function say(m){toast.textContent=m;toast.classList.add('show');clearTimeout(tm);tm=setTimeout(function(){toast.classList.remove('show')},2200)}
  $$('.vote').forEach(function(b){
    b.addEventListener('click',function(){
      var box=b.parentNode;
      box.innerHTML='<span class="done">Thanks for your feedback</span>';
      say('Thanks for your feedback');
    });
  });
})();
</script>
</body>
</html>