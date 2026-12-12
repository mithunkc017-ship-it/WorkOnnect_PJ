<?php // Terms of use (project text - have it reviewed by a lawyer before a real-world launch)
require "config.php";

// Show this page without the top navigation (dashboard, logout etc). Other pages are not affected.
ob_start();
head("Terms");
echo preg_replace('#<nav\b[^>]*>.*?</nav>#s', '', ob_get_clean(), 1);

// title => [plain summary, detailed points]
$sec = [
 "What Workonnect is" => ["We connect you with a worker. The worker does the job.", [
  "Workonnect is an online platform where customers find independent skilled workers such as electricians, plumbers, carpenters, painters, cleaners, drivers, mechanics and AC technicians.",
  "Workers are not our employees or agents. The agreement for the work is between the customer and the worker.",
  "We do not guarantee the quality, safety or timing of any job."]],
 "Your account" => ["One honest account, kept secure by you.", [
  "You must be at least 18 years old.",
  "Give correct name, contact and address details, and keep them up to date.",
  "Verify your email and keep your password private. You are responsible for activity on your account.",
  "Tell us quickly if you think someone else is using it."]],
 "Posting jobs and offers" => ["Describe the work clearly and agree the details first.", [
  "Customers post a job with a description and location. Workers send offers and the customer chooses one.",
  "Before work starts, agree the scope, price, materials and visit time.",
  "Use the in-app chat so both sides have a record. If the work changes, agree the new price before continuing."]],
 "Emergency booking" => ["Faster to request, but not an emergency service.", [
  "We cannot promise that a worker will be available or arrive by a set time.",
  "For fire, gas leak, serious injury or any danger to life, call 112 first."]],
 "Payment and platform fee" => ["Pay after you confirm the work is done.", [
  "Payment is made after the customer confirms completion.",
  "Workonnect keeps a 10% platform fee from the worker’s earnings. On a ₹1,000 job the fee is ₹100 and the worker earns ₹900.",
  "Wallet and coupon use follows the conditions shown in the app."]],
 "Cancellations and refunds" => ["Free until a worker accepts.", [
  "Jobs can be cancelled before work starts. The fee depends on when you cancel, as shown below.",
  "90% of the cancellation fee goes to the worker as compensation.",
  "Refund requests and complaints are reviewed by the admin team and decided case by case."]],
 "Rules for workers" => ["Be skilled, honest and careful.", [
  "Offer only work you are able and legally allowed to do.",
  "Portfolio photos must show your own work.",
  "Arrive as agreed, follow safety practices and respect the customer’s home.",
  "You are responsible for your own tools, licences and taxes."]],
 "Verification and safety" => ["A badge helps, but stay alert.", [
  "Upload genuine ID proof to ask for a verified badge. The badge means the proof was reviewed.",
  "It is not a guarantee of skill, conduct or background.",
  "Check profiles and reviews, and have an adult present during home visits."]],
 "Reviews and behaviour" => ["Be fair and respectful.", [
  "Reviews must be honest and based on a real job.",
  "No false information, fake reviews, harassment, discrimination or illegal work.",
  "We may remove content, or suspend or close accounts that break these terms."]],
 "Your information" => ["Used to run the service.", [
  "We use your details to run your account, match jobs, enable chat and handle complaints.",
  "Use another person’s phone number or address only for the job concerned."]],
 "Responsibility and law" => ["Your legal rights stay with you.", [
  "As far as the law allows, Workonnect is not liable for loss or damage caused by a customer or worker.",
  "Nothing here removes rights you have under Indian consumer law.",
  "These terms are governed by the laws of India."]],
 "Complaints and contact" => ["Tell us, and we will look into it.", [
  "Raise a complaint from your account or contact the grievance officer below.",
  "We aim to acknowledge it within 48 hours and resolve it within one month.",
  "You may also call the National Consumer Helpline on 1915.",
  "Grievance officer: [name] · Email: [email address] · Phone: [phone number] · Address: [business address]"]],
 "Changes to these terms" => ["The date at the top shows the latest version.", [
  "We may update these terms. Using the platform after a change means you accept it."]],
];
$id = fn($n) => "t" . $n;
?>
<style>
.tos{max-width:860px;margin:20px auto;background:#fff;color:#0b1b3a;border-radius:22px;overflow:hidden;box-shadow:0 18px 50px rgba(11,27,58,.14);font:16px/1.7 system-ui,sans-serif;text-align:left}
.tos *{box-sizing:border-box}
.tos-head{background:linear-gradient(135deg,#0b1b3a,#1a5ee6);padding:28px clamp(18px,5vw,52px) 32px;color:#fff}
.tos-head a{color:#fff;font-weight:700;font-size:14px}
.tos-bar{display:flex;justify-content:space-between;align-items:center;gap:12px}
.tos .tos-brand{display:flex;align-items:center;gap:10px;color:#fff;font-size:21px;font-weight:800;text-decoration:none}
.tos-brand img,.tos-brand svg{height:40px;width:auto;max-width:160px}
.tos .tos-back{display:inline-flex;align-items:center;gap:8px;padding:9px 18px 9px 14px;border-radius:30px;background:#fff;color:#1a5ee6;font-weight:700;font-size:14px;text-decoration:none;transition:transform .2s,box-shadow .2s}
.tos .tos-back:hover{transform:translateX(-3px);box-shadow:0 8px 20px rgba(0,0,0,.25)}
.tos .tos-back:focus-visible{outline:3px solid #fbbf24;outline-offset:3px}
.tos-back svg{width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:2.5;stroke-linecap:round;stroke-linejoin:round}
.tos-head h1{margin:18px 0 6px;color:#fff;font-size:clamp(28px,5vw,40px);line-height:1.15}
.tos-head p{margin:0;color:#dbe7ff}
.tos-body{padding:26px clamp(18px,5vw,52px) 32px}
.tos ol.tos-toc{columns:2;column-gap:28px;margin:0 0 10px;padding:16px 16px 16px 38px;background:#f4f8ff;border-radius:14px;font-size:14px}
.tos a.tos-l{color:#1a5ee6;text-decoration:none}.tos a.tos-l:hover{text-decoration:underline}
.tos-s{display:grid;grid-template-columns:40px minmax(0,1fr);gap:14px;padding:24px 0;border-bottom:1px solid #e3eaf6;scroll-margin-top:12px}
.tos-n{width:36px;height:36px;border-radius:50%;display:grid;place-items:center;background:#eaf1ff;color:#1a5ee6;font-weight:800}
.tos-s h2{margin:3px 0 4px;padding:0;color:#0b1b3a;font-size:20px;line-height:1.35}
.tos-s .tos-sum{margin:0 0 8px;color:#1a5ee6;font-weight:600}
.tos-s ul{margin:0;padding-left:18px;color:#3d4d6e}.tos-s li{margin:4px 0}
.tos-scroll{overflow-x:auto;margin-top:12px}.tos table{width:100%;border-collapse:collapse;font-size:14px}
.tos th,.tos td{padding:10px;border:1px solid #e3eaf6;text-align:left;color:#0b1b3a;background:#fff}.tos th{background:#eaf1ff}
.tos-note{margin:20px 0 0;font-size:13px;color:#5b6b8c}
@media(max-width:600px){.tos ol.tos-toc{columns:1}.tos-s{grid-template-columns:1fr;gap:6px}}
@media print{.tos{box-shadow:none;margin:0}.tos-head{background:none;padding-bottom:0}.tos-head h1,.tos-head p{color:#000}.tos .tos-back,.tos ol.tos-toc{display:none}.tos .tos-brand{color:#000}}
</style>
<div class="tos">
    <div class="tos-head">
        <div class="tos-bar">
            <a class="tos-brand" href="index.php">
                <?php $logo = "";
                foreach (["logo.svg", "logo.png", "media/logo.svg", "media/logo.png"] as $f) {
                    if (is_file(__DIR__ . "/" . $f)) { $logo = $f; break; }
                }
                if ($logo) { ?><img src="<?= $logo ?>" alt=""><?php } else { ?>
                    <svg viewBox="0 0 40 40" aria-hidden="true"><rect width="40" height="40" rx="11" fill="#fff"/><path d="M8 13l6 15 6-11 6 11 6-15" fill="none" stroke="#1a5ee6" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/></svg>
                <?php } ?>
                <span>Workonnect</span>
            </a>
            <a class="tos-back" href="index.php" onclick="if(document.referrer.indexOf(location.origin+'/')===0&&history.length>1){history.back();return false}">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5m6-6-6 6 6 6"/></svg>Back
            </a>
        </div>
        <h1>Terms and Conditions</h1>
        <p>For customers and workers. By using Workonnect you agree to these terms. Last updated 12 December 2026.</p>
    </div>
    <div class="tos-body">
        <ol class="tos-toc">
            <?php $n = 0; foreach ($sec as $t => $s) { ?><li><a class="tos-l" href="#<?= $id(++$n) ?>"><?= $t ?></a></li><?php } ?>
        </ol>
        <?php $n = 0; foreach ($sec as $t => $s) { $n++; ?>
            <div class="tos-s" id="<?= $id($n) ?>">
                <span class="tos-n"><?= $n ?></span>
                <div>
                    <h2><?= $t ?></h2>
                    <p class="tos-sum"><?= $s[0] ?></p>
                    <ul><?php foreach ($s[1] as $p) { ?><li><?= $p ?></li><?php } ?></ul>
                    <?php if ($t === "Cancellations and refunds") { ?>
                        <div class="tos-scroll"><table>
                            <tr><th>When you cancel</th><th>Fee</th><th>On a ₹1,000 job</th></tr>
                            <tr><td>Before a worker accepts</td><td>Free</td><td>₹0</td></tr>
                            <tr><td>After a worker accepts</td><td>5%, minimum ₹20</td><td>₹50</td></tr>
                            <tr><td>Visit within 24 hours, or worker on the way</td><td>20%, minimum ₹50</td><td>₹200</td></tr>
                        </table></div>
                    <?php } ?>
                </div>
            </div>
        <?php } ?>
        <p class="tos-note">These terms were prepared for a student project. Get legal advice before using them for a real business.</p>
    </div>
</div>
<?php // foot() is not called, so this page has no chat button or footer
echo "</body></html>";