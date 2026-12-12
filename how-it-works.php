<?php
// How it works
// Standalone page: head() / foot() are intentionally NOT called, so the top bar
// (logout, menu) and the bottom chat assistant do not appear here.
// No PHP functions are declared here, so nothing can clash with config.php.
require "config.php";
$home     = "index.php";
$postJob  = "post_job.php";
$register = "register.php";
$workers  = "workers.php";
$help     = "help.php";
$privacy  = "privacy.php";
$answers  = "answers.php";
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>How it works</title>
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
.hidden{display:none!important}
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
.btn[disabled]{opacity:.45;cursor:default;transform:none;box-shadow:none}

.wrap{max-width:1080px;margin:0 auto;padding:20px 20px 70px}
.topline{display:flex;justify-content:space-between;align-items:center;padding:6px 0 18px}
.logo{font:800 1.25rem var(--head);letter-spacing:-.02em;color:var(--ink);text-decoration:none}
.logo span{color:var(--blue)}

/* hero */
.hero{position:relative;overflow:hidden;border-radius:28px;padding:58px 44px;border:1px solid var(--line);box-shadow:var(--shadow);
  background:radial-gradient(1000px 360px at 85% -10%,var(--blue-soft),transparent 60%),var(--surface);
  display:grid;grid-template-columns:1.15fr .85fr;gap:34px;align-items:center}
.hero h1{margin:0 0 14px;font:800 clamp(2.1rem,4.8vw,3.4rem)/1.07 var(--head);letter-spacing:-.03em}
.hero p.lead{margin:0 0 24px;max-width:50ch;color:var(--muted);font-size:1.08rem}
.row{display:flex;flex-wrap:wrap;gap:10px}
.in{animation:rise .8s cubic-bezier(.2,.7,.2,1) both}.d2{animation-delay:.12s}.d3{animation-delay:.24s}
@keyframes rise{from{opacity:0;transform:translateY(22px)}to{opacity:1;transform:none}}

/* hero visual: a job card travelling a track */
.track{position:relative;max-width:340px;margin:0 auto;width:100%;padding:8px 0}
.track::before{content:"";position:absolute;left:27px;top:30px;bottom:30px;width:3px;background:var(--line);border-radius:3px}
.track::after{content:"";position:absolute;left:27px;top:30px;width:3px;height:0;background:var(--blue);border-radius:3px;animation:grow 8s ease-in-out infinite}
@keyframes grow{0%{height:0}15%{height:0}35%{height:33%}60%{height:66%}85%,100%{height:calc(100% - 60px)}}
.node{position:relative;display:flex;align-items:center;gap:16px;padding:12px 0}
.node .dot{position:relative;z-index:1;flex:none;width:56px;height:56px;border-radius:50%;display:grid;place-items:center;
  background:var(--surface);border:2px solid var(--line);color:var(--muted);animation:dot 8s infinite;animation-delay:var(--t)}
.node .dot .material-icons{font-size:26px}
.node b{display:block;font:700 1rem var(--head)}
.node small{color:var(--muted);font-size:.84rem}
@keyframes dot{0%,12%{background:var(--surface);border-color:var(--line);color:var(--muted)}
  18%,100%{background:var(--blue);border-color:var(--blue);color:#fff}}

/* sections */
.block{margin-top:72px}
.block>h2{margin:0 0 10px;font:800 clamp(1.6rem,3.4vw,2.3rem)/1.15 var(--head);letter-spacing:-.025em}
.block>p.sub{margin:0 0 26px;max-width:62ch;color:var(--muted)}
.reveal{opacity:0;transform:translateY(18px);transition:opacity .6s ease,transform .6s cubic-bezier(.2,.7,.2,1)}
.reveal.on{opacity:1;transform:none}

/* role tabs */
.tabs{display:inline-flex;gap:4px;padding:5px;border:1px solid var(--line);border-radius:999px;background:var(--surface);margin-bottom:26px}
.tabs button{padding:9px 20px;border:0;border-radius:999px;background:transparent;color:var(--muted);font:600 .92rem var(--body);cursor:pointer;transition:all .2s}
.tabs button[aria-selected="true"]{background:var(--blue);color:#fff}

/* interactive stepper */
.stepper{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;position:relative}
.stepper::before{content:"";position:absolute;top:26px;left:12.5%;right:12.5%;height:3px;background:var(--line)}
.stepper .fill{position:absolute;top:26px;left:12.5%;height:3px;width:0;background:var(--blue);transition:width .5s cubic-bezier(.2,.7,.2,1)}
.st{position:relative;z-index:1;display:flex;flex-direction:column;align-items:center;gap:10px;padding:0;border:0;background:transparent;color:var(--muted);font:600 .95rem var(--body);cursor:pointer;text-align:center}
.st .n{width:54px;height:54px;border-radius:50%;display:grid;place-items:center;background:var(--surface);border:2px solid var(--line);
  font:800 1.1rem var(--head);color:var(--muted);transition:all .3s cubic-bezier(.3,1.5,.5,1)}
.st:hover .n{border-color:var(--blue);color:var(--blue)}
.st.done .n{background:var(--blue-soft);border-color:var(--blue);color:var(--blue)}
.st.cur .n{background:var(--blue);border-color:var(--blue);color:#fff;transform:scale(1.12)}
.st.cur{color:var(--ink)}
.detail{margin-top:26px;padding:30px;border:1px solid var(--line);border-radius:22px;background:var(--surface);box-shadow:var(--shadow);animation:fade .4s ease both}
.detail h3{margin:0 0 8px;font:800 1.5rem var(--head);letter-spacing:-.02em}
.detail p{margin:0 0 14px;color:var(--muted);max-width:66ch}
.detail ul{margin:0 0 18px;padding-left:20px;color:var(--muted);max-width:66ch}
.detail li{margin:6px 0}
.detail .tip{display:flex;gap:12px;padding:14px 16px;border-radius:14px;background:var(--blue-soft);color:var(--ink);font-size:.93rem;max-width:66ch}
.detail .tip .material-icons{color:var(--blue);flex:none}
.detail .nav{display:flex;justify-content:space-between;gap:10px;margin-top:22px}
@keyframes fade{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:none}}

/* ready checklist */
.ready{display:grid;grid-template-columns:repeat(3,1fr);gap:0;border:1px solid var(--line);border-radius:20px;background:var(--surface);overflow:hidden}
.ready div{padding:22px 24px}
.ready div+div{border-left:1px solid var(--line)}
.ready .material-icons{color:var(--blue);font-size:28px;margin-bottom:8px}
.ready b{display:block;font:700 1.05rem var(--head);margin-bottom:4px}
.ready span.t{color:var(--muted);font-size:.93rem}

/* privacy */
.privacy{display:grid;grid-template-columns:.9fr 1.1fr;gap:34px;padding:42px;border-radius:26px;border:1px solid var(--line);background:var(--surface);box-shadow:var(--shadow);align-items:center}
.privacy h2{margin:0 0 10px;font:800 clamp(1.6rem,3.2vw,2.2rem)/1.15 var(--head);letter-spacing:-.025em}
.privacy p.s{margin:0 0 20px;color:var(--muted);max-width:46ch}
.shield{display:grid;place-items:center;width:104px;height:104px;margin-bottom:20px;border-radius:28px;background:var(--blue);color:#fff;animation:breathe 3.2s ease-in-out infinite}
.shield .material-icons{font-size:52px}
@keyframes breathe{0%,100%{box-shadow:0 0 0 0 rgba(29,78,216,.45)}60%{box-shadow:0 0 0 22px rgba(29,78,216,0)}}
.pv>div{display:flex;gap:14px;padding:15px 0;border-bottom:1px solid var(--line)}
.pv>div:last-child{border-bottom:0}
.pv .material-icons{flex:none;color:var(--teal);background:var(--teal-soft);border-radius:10px;width:38px;height:38px;display:grid;place-items:center;font-size:20px}
.pv b{display:block;font:700 1rem var(--head)}
.pv .t{color:var(--muted);font-size:.93rem}

/* faq */
details{max-width:76ch;border:1px solid var(--line);border-radius:14px;background:var(--surface);margin:10px 0;transition:border-color .2s}
details[open]{border-color:var(--blue)}
summary{cursor:pointer;list-style:none;padding:16px 18px;font:600 1rem var(--body);display:flex;justify-content:space-between;gap:12px;align-items:center}
summary::-webkit-details-marker{display:none}
summary::after{content:"+";font:500 1.4rem/1 var(--body);color:var(--blue);transition:transform .25s}
details[open] summary::after{transform:rotate(45deg)}
details .ans{padding:0 18px 16px;color:var(--muted);animation:fade .3s ease both}

/* cta */
.cta{margin-top:72px;padding:50px 30px;text-align:center;border-radius:26px;background:var(--blue);color:#fff}
.cta h2{margin:0 0 8px;font:800 clamp(1.5rem,3.2vw,2.1rem) var(--head);letter-spacing:-.02em}
.cta p{margin:0 auto 22px;max-width:52ch;color:rgba(255,255,255,.85)}
.cta .btn{background:#fff;color:var(--blue-dark)}
.cta .btn:hover{background:#e7eefc;color:var(--blue-dark)}
.cta .btn.line{background:transparent;color:#fff;box-shadow:inset 0 0 0 2px rgba(255,255,255,.6)}
.cta .btn.line:hover{background:rgba(255,255,255,.15)}
.cta .row{justify-content:center}
.foot{margin-top:26px;text-align:center;color:var(--muted);font-size:.88rem}
.foot a{margin:0 8px}

.totop{position:fixed;right:22px;bottom:22px;width:46px;height:46px;padding:0;justify-content:center;opacity:0;pointer-events:none;transition:opacity .25s,background .15s,transform .15s}
.totop.show{opacity:1;pointer-events:auto}

@media (max-width:900px){
  .hero,.privacy{grid-template-columns:1fr;padding:32px 22px}
  .ready{grid-template-columns:1fr}
  .ready div+div{border-left:0;border-top:1px solid var(--line)}
}
@media (max-width:620px){
  .stepper{grid-template-columns:1fr 1fr;row-gap:18px}
  .stepper::before,.stepper .fill{display:none}
  .detail{padding:22px 18px}
}
@media (prefers-reduced-motion:reduce){
  *{animation:none!important;transition:none!important}
  .reveal{opacity:1;transform:none}
  .node .dot{background:var(--blue);border-color:var(--blue);color:#fff}
  .track::after{height:calc(100% - 60px)}
  html{scroll-behavior:auto}
}
</style>
</head>
<body>
<div class="progress" aria-hidden="true"><i id="bar"></i></div>

<div class="wrap">

  <div class="topline">
    <a class="logo" href="<?php echo htmlspecialchars($home, ENT_QUOTES); ?>">Work<span>onnect</span></a>
    <a class="btn small" id="backBtn" href="<?php echo htmlspecialchars($home, ENT_QUOTES); ?>" aria-label="Go back">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
      Back
    </a>
  </div>

  <header class="hero">
    <div>
      <h1 class="in">A clearer way to get local work done.</h1>
      <p class="lead in d2">Post what you need, compare responses, and keep the job details in one place.</p>
      <div class="row in d3">
        <a class="btn" href="<?php echo htmlspecialchars($postJob, ENT_QUOTES); ?>">Post a job</a>
        <a class="btn ghost" href="<?php echo htmlspecialchars($register, ENT_QUOTES); ?>">Join as worker</a>
      </div>
    </div>
    <div class="track" aria-hidden="true">
      <div class="node"><span class="dot" style="--t:0s"><span class="material-icons">post_add</span></span><div><b>Describe</b><small>Share what you need</small></div></div>
      <div class="node"><span class="dot" style="--t:1.6s"><span class="material-icons">forum</span></span><div><b>Review</b><small>Offers come to you</small></div></div>
      <div class="node"><span class="dot" style="--t:3.2s"><span class="material-icons">handshake</span></span><div><b>Choose</b><small>Accept the best fit</small></div></div>
      <div class="node"><span class="dot" style="--t:4.8s"><span class="material-icons">task_alt</span></span><div><b>Follow</b><small>Track it to the end</small></div></div>
    </div>
  </header>

  <section class="block" id="steps">
    <h2 class="reveal">Follow the job, step by step</h2>
    <p class="sub reveal">Choose your side, then tap a step to see what happens and what to do.</p>
    <div class="tabs reveal" role="tablist" aria-label="Choose your role">
      <button type="button" role="tab" aria-selected="true" data-role="cust">I need work done</button>
      <button type="button" role="tab" aria-selected="false" data-role="work">I offer services</button>
    </div>

    <div class="reveal">
      <div class="stepper" id="stepper">
        <div class="fill" id="fill"></div>
        <button type="button" class="st" data-i="0"><span class="n">1</span><span class="lbl"></span></button>
        <button type="button" class="st" data-i="1"><span class="n">2</span><span class="lbl"></span></button>
        <button type="button" class="st" data-i="2"><span class="n">3</span><span class="lbl"></span></button>
        <button type="button" class="st" data-i="3"><span class="n">4</span><span class="lbl"></span></button>
      </div>
      <div class="detail" id="detail" aria-live="polite"></div>
    </div>
  </section>

  <section class="block" id="ready">
    <h2 class="reveal">Before you start</h2>
    <p class="sub reveal">A few minutes of preparation makes everything smoother.</p>
    <div class="ready reveal">
      <div><span class="material-icons" aria-hidden="true">edit_note</span><b>Customers</b><span class="t">Know the service you need, where it is, and when you would like it done.</span></div>
      <div><span class="material-icons" aria-hidden="true">badge</span><b>Workers</b><span class="t">Add your skills and photos, and have a clear photo of your ID ready for verification.</span></div>
      <div><span class="material-icons" aria-hidden="true">phone_iphone</span><b>Everyone</b><span class="t">Use a working phone number and email, so job updates and codes reach you.</span></div>
    </div>
  </section>

  <section class="block" id="privacy">
    <div class="privacy reveal">
      <div>
        <div class="shield" aria-hidden="true"><span class="material-icons">lock</span></div>
        <h2>Your information, handled with care</h2>
        <p class="s">At every step, we share only what is needed to finish the job, and nothing more.</p>
        <a class="btn" href="<?php echo htmlspecialchars($privacy, ENT_QUOTES); ?>">Read the privacy policy</a>
      </div>
      <div class="pv">
        <div><span class="material-icons" aria-hidden="true">visibility_off</span><div><b>Address shared after you confirm</b><span class="t">Workers see your area first. The full address comes with a confirmed booking.</span></div></div>
        <div><span class="material-icons" aria-hidden="true">badge</span><div><b>ID proof is for admins only</b><span class="t">Customers see the verification badge, never the document.</span></div></div>
        <div><span class="material-icons" aria-hidden="true">block</span><div><b>We never sell your data</b><span class="t">Not to advertisers and not to data brokers.</span></div></div>
        <div><span class="material-icons" aria-hidden="true">payments</span><div><b>No card or UPI details stored</b><span class="t">Payments go through your payment app, not our server.</span></div></div>
        <div><span class="material-icons" aria-hidden="true">delete</span><div><b>Delete when you like</b><span class="t">Edit your profile any time or ask us to remove your account.</span></div></div>
      </div>
    </div>
  </section>

  <section class="block" id="faq">
    <h2 class="reveal">Good to know</h2>
    <p class="sub reveal">Short answers to what people ask most while getting started.</p>
    <details class="reveal"><summary>Do I have to accept an offer?</summary><div class="ans">No. Offers wait for you on the job page, and nothing is accepted until you choose it.</div></details>
    <details class="reveal"><summary>Can I pick a worker myself instead of waiting for offers?</summary><div class="ans">Yes. Browse worker profiles and use the Hire option to send a request to that worker.</div></details>
    <details class="reveal"><summary>How do workers get the verified badge?</summary><div class="ans">Workers open Get Verified and submit their ID for admin review. The badge appears once it is approved.</div></details>
    <details class="reveal"><summary>Where do I pay?</summary><div class="ans">The job's payment page shows the options and amount. Methods can vary by job.</div></details>
    <details class="reveal"><summary>What if there is a problem?</summary><div class="ans">Open the job page and choose Report a problem, or contact the team from the Help page.</div></details>
  </section>

  <section class="cta reveal">
    <h2>Ready when you are</h2>
    <p>Post your first job, or set up your worker profile and start responding to requests.</p>
    <div class="row">
      <a class="btn" href="<?php echo htmlspecialchars($postJob, ENT_QUOTES); ?>">Post a job</a>
      <a class="btn line" href="<?php echo htmlspecialchars($register, ENT_QUOTES); ?>">Join as worker</a>
    </div>
  </section>

  <p class="foot"><a href="<?php echo htmlspecialchars($answers, ENT_QUOTES); ?>">Quick answers</a><a href="<?php echo htmlspecialchars($privacy, ENT_QUOTES); ?>">Privacy policy</a><a href="<?php echo htmlspecialchars($help, ENT_QUOTES); ?>">Help</a></p>
</div>

<button class="btn totop" id="totop" type="button" aria-label="Back to top"><span class="material-icons" aria-hidden="true">arrow_upward</span></button>

<script>
(function(){
  var $=function(s,c){return (c||document).querySelector(s)};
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

  // reveal on scroll
  var items=$$('.reveal');
  if('IntersectionObserver' in window){
    var io=new IntersectionObserver(function(es){
      es.forEach(function(e){if(e.isIntersecting){e.target.classList.add('on');io.unobserve(e.target)}});
    },{threshold:.12});
    items.forEach(function(i){io.observe(i)});
  }else{items.forEach(function(i){i.classList.add('on')})}

  // step content
  var DATA={
    cust:[
      {t:'Describe the job',
       p:'Sign in as a customer and share the service, location, preferred time and the details workers need to respond.',
       l:['Say clearly what needs doing and where.','Add your preferred time so workers can plan.','Include anything that affects the price, such as size or materials.'],
       tip:'The clearer your description, the more useful the offers you receive.'},
      {t:'Review worker offers',
       p:'Workers can respond to your request. Review their profile, experience, rating and offer before deciding.',
       l:['Open a profile to see skills, photos and reviews.','Look for the verified badge, which means their ID was approved.','Compare the offers side by side on your job page.'],
       tip:'You can also pick a worker yourself with the Hire option on their profile.'},
      {t:'Choose the right fit',
       p:'Compare the available offers and accept the one that best matches your needs and schedule.',
       l:['Nothing is accepted until you choose it.','Your full address is shared once the booking is confirmed.','Take your time. There is no pressure to accept the first offer.'],
       tip:'Price is only one part. Experience and reviews matter too.'},
      {t:'Follow the job through',
       p:'Use the job page to follow updates, communicate, and review payment and completion details.',
       l:['Keep messages on the job page so everything stays in one place.','Check the amount and options on the payment page.','Leave a review when the work is done.'],
       tip:'If something goes wrong, choose Report a problem on the job page.'}
    ],
    work:[
      {t:'Create your profile',
       p:'Create a worker account and complete your profile so customers know what you offer.',
       l:['Add your skills and the area where you work.','Upload a clear profile photo and photos of your work.','Keep your phone number and email up to date.'],
       tip:'Complete profiles are easier for customers to trust.'},
      {t:'Get verified',
       p:'Open Get Verified and submit your ID for admin review. The verified badge appears after approval.',
       l:['Use a clear, readable photo of your document.','Only verification admins can open your ID.','Customers see the badge, never the document.'],
       tip:'The badge shows your ID was approved. It is not a guarantee of work quality, so keep earning good reviews.'},
      {t:'Respond to open jobs',
       p:'Browse open jobs and respond to requests that match your skills with a clear offer.',
       l:['Read the job details before you respond.','Make your offer clear and fair.','Customers may also send you a request directly with Hire.'],
       tip:'Reply promptly. Customers compare several offers.'},
      {t:'Complete the work',
       p:'Use the job page to keep customers updated, communicate, and review payment and completion details.',
       l:['Share progress on the job page.','Check the payment details for the job.','Finish well to build reviews for future jobs.'],
       tip:'If there is a problem, use Report a problem or contact the team from the Help page.'}
    ]
  };
  var role='cust', cur=0;
  var steps=$$('.st'), detail=$('#detail'), fill=$('#fill');
  function esc(s){var d=document.createElement('div');d.textContent=s;return d.innerHTML}
  function render(anim){
    var d=DATA[role][cur];
    steps.forEach(function(b,i){
      $('.lbl',b).textContent=DATA[role][i].t;
      b.classList.toggle('cur',i===cur);
      b.classList.toggle('done',i<cur);
      b.setAttribute('aria-current',i===cur?'step':'false');
    });
    fill.style.width=(75*cur/3)+'%';
    detail.innerHTML=
      '<h3>'+esc(d.t)+'</h3><p>'+esc(d.p)+'</p><ul>'+d.l.map(function(x){return '<li>'+esc(x)+'</li>'}).join('')+'</ul>'+
      '<div class="tip"><span class="material-icons" aria-hidden="true">lightbulb</span><span>'+esc(d.tip)+'</span></div>'+
      '<div class="nav"><button type="button" class="btn ghost" id="prev"'+(cur===0?' disabled':'')+'>Previous</button>'+
      '<button type="button" class="btn" id="next"'+(cur===3?' disabled':'')+'>Next step</button></div>';
    if(anim){detail.style.animation='none';void detail.offsetWidth;detail.style.animation=''}
    $('#prev').onclick=function(){go(cur-1)};
    $('#next').onclick=function(){go(cur+1)};
  }
  function go(i){if(i<0||i>3)return;cur=i;render(true)}
  steps.forEach(function(b){b.addEventListener('click',function(){go(+b.dataset.i)})});
  $$('.tabs button').forEach(function(b){
    b.addEventListener('click',function(){
      role=b.dataset.role;cur=0;
      $$('.tabs button').forEach(function(x){x.setAttribute('aria-selected',x===b)});
      render(true);
    });
  });
  render(false);
})();
</script>
</body>
</html>