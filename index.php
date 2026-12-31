<?php
define('DOCKET', true);
require_once __DIR__ . '/includes/bootstrap.php';
$me = currentUser();
$stats = public_stats();
$cats = db_all("SELECT c.id, c.name, c.accent, (SELECT COUNT(*) FROM jobs j WHERE j.category_id = c.id AND j.status = 'open') AS open_jobs
                FROM categories c WHERE c.is_active = 1 ORDER BY c.sort_order, c.name");
$recent = db_all("SELECT j.id, j.title, j.budget_type, j.budget_max, j.created_at, j.location_type,
        (SELECT COUNT(*) FROM job_applications a WHERE a.job_id = j.id AND a.status <> 'withdrawn') AS proposals
    FROM jobs j WHERE j.status = 'open' ORDER BY j.created_at DESC, j.id DESC LIMIT 8");
$marquee = [];
foreach ($recent as $r) { $marquee[] = ['title' => $r['title'], 'price' => fmt_money($r['budget_max']) . ($r['budget_type'] === 'hourly' ? '/hr' : ' fixed')]; }
if (!$marquee) { $marquee[] = ['title' => 'Be the first to post a job', 'price' => 'free']; }
$first = $recent[0] ?? null;
$ticket = $first ? ['id' => $first['id'], 'title' => $first['title'], 'budget' => fmt_money($first['budget_max']) . ($first['budget_type'] === 'hourly' ? '/hr' : ''),
    'type' => $first['budget_type'] === 'fixed' ? 'Fixed price' : 'Hourly', 'proposals' => $first['proposals'], 'ago' => time_ago($first['created_at']), 'loc' => ucfirst($first['location_type'])]
    : ['id' => 1, 'title' => 'Your first job could be here', 'budget' => '$—', 'type' => 'Fixed price', 'proposals' => 0, 'ago' => 'soon', 'loc' => 'Remote'];
$talent = db_all("SELECT u.id, u.name, u.id_verified, up.title, up.bio, up.hourly_rate,
        COALESCE((SELECT AVG(r.rating) FROM reviews r WHERE r.reviewee_id = u.id),0) AS rating,
        (SELECT COUNT(*) FROM contracts c WHERE c.freelancer_id = u.id AND c.status = 'completed') AS jobs
    FROM users u JOIN user_profiles up ON up.user_id = u.id
    WHERE u.role = 'freelancer' AND u.status = 'active' AND u.onboarded = 1 ORDER BY rating DESC, u.id ASC LIMIT 8");
foreach ($talent as &$t) { $p = preg_split('/\s+/', trim($t['name'])); $t['short'] = mb_substr($p[0], 0, 1) . '. ' . ($p[1] ?? ''); } unset($t);
$siteName = setting('site_name', 'Docket');
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($siteName) ?> — Work, sorted.</title>
<link rel="canonical" href="<?= e(abs_url('')) ?>">
<meta property="og:title" content="<?= e($siteName) ?> — Work, sorted."><meta property="og:type" content="website"><meta property="og:url" content="<?= e(abs_url('')) ?>">
<meta name="description" content="Docket connects people who need work done with people who do it well. Post a job or send a proposal.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700;800&family=Inter:wght@400;500;600;700&family=IBM+Plex+Mono:wght@500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(url('assets/css/docket.css')) ?>">
<link rel="stylesheet" href="<?= e(url('assets/css/extra.css')) ?>">
</head>
<body data-active-role="hiring">
<?php if (setting('maintenance_notice', '') !== ''): ?><div class="site-notice"><?= e(setting('maintenance_notice')) ?></div><?php endif; ?>
<div id="site">
<header>
  <div class="wrap nav-row">
    <a href="<?= e(url("index.php")) ?>" class="logo" aria-label="Docket home">
      <svg class="logo-mark" viewBox="0 0 26 26" fill="none" xmlns="http://www.w3.org/2000/svg">
        <rect x="2" y="4" width="22" height="18" rx="3" fill="#12203A"/>
        <path d="M2 9H24" stroke="#EDEFE6" stroke-width="1.4" stroke-dasharray="2 2"/>
        <circle cx="2" cy="9" r="2.4" fill="#EDEFE6"/>
        <circle cx="24" cy="9" r="2.4" fill="#EDEFE6"/>
        <rect x="6" y="13" width="8" height="1.8" rx="0.9" fill="#E8A93A"/>
        <rect x="6" y="17" width="12" height="1.8" rx="0.9" fill="#EDEFE6"/>
      </svg>
      Docket
    </a>

    <nav class="nav-links" aria-label="Primary">
      <a href="#how">How it works</a>
      <a href="#categories">Browse work</a>
      <a href="#freelancers">Find talent</a>
      <a href="#pricing">Pricing</a>
    </nav>

    <div class="nav-actions">
      <?php if ($me): ?>
        <a class="btn btn-ghost" href="<?= e(url('api/auth/logout.php')) ?>" data-logout>Log out</a>
        <a class="btn btn-primary" href="<?= e(url(dashboard_url($me))) ?>">Dashboard</a>
      <?php else: ?>
        <a class="btn btn-ghost" href="<?= e(url('login.php')) ?>">Log in</a>
        <a class="btn btn-primary" href="<?= e(url('register.php')) ?>">Join free</a>
      <?php endif; ?>
    </div>

    <div class="nav-actions-mobile">
      <button class="hamburger" id="hamburgerBtn" aria-label="Open menu" aria-expanded="false">
        <span></span><span></span><span></span>
      </button>
    </div>
  </div>

  <div class="mobile-menu" id="mobileMenu">
    <a href="#how">How it works</a>
    <a href="#categories">Browse work</a>
    <a href="#freelancers">Find talent</a>
    <a href="#pricing">Pricing</a>
    <div class="menu-cta">
      <?php if ($me): ?>
        <a class="btn btn-primary btn-block" href="<?= e(url(dashboard_url($me))) ?>">Dashboard</a>
      <?php else: ?>
        <a class="btn btn-outline btn-block" href="<?= e(url('login.php')) ?>">Log in</a>
        <a class="btn btn-primary btn-block" href="<?= e(url('register.php')) ?>">Join free</a>
      <?php endif; ?>
    </div>
  </div>
</header>

<main id="top">

  <!-- ================= HERO ================= -->
  <section class="hero" id="heroSection">
    <span class="blob blob-1"></span>
    <span class="blob blob-2"></span>
    <span class="blob blob-3" aria-hidden="true"></span>
    <span class="hero-spotlight" aria-hidden="true"></span>
    <span class="hero-particles" aria-hidden="true">
      <span class="p p1"></span><span class="p p2"></span><span class="p p3"></span>
      <span class="p p4"></span><span class="p p5"></span><span class="p p6"></span>
    </span>
    <div class="wrap hero-grid">
      <div class="hero-anim">
        <span class="eyebrow">No noise. Just work.</span>
        <h1>Post it. Pitch it.<br><span class="grad-text">Get it done.</span></h1>
        <p class="sub">Docket connects people who need work done with people who do it well. Post a job or send a proposal — you're working within minutes, not weeks.</p>

        <div class="role-toggle" role="group" aria-label="Choose how you want to use Docket">
          <button type="button" data-set-role="hiring" class="active">I'm hiring</button>
          <button type="button" data-set-role="freelancing">I'm freelancing</button>
        </div>

        <div class="hero-cta">
          <a class="btn btn-coral" data-role="hiring" href="<?= e(url("pages/post-job.php")) ?>">Post a job — it's free</a>
          <a class="btn btn-coral" data-role="freelancing" href="<?= e(url("browse-jobs.php")) ?>">Browse open work</a>
          <button class="see-how" data-scroll="how">See how it works ↓</button>
        </div>
      </div>

      <div class="hero-visual">
        <div class="ticket">
          <div class="ticket-top">
            <div>
              <span class="ticket-no mono">DOCKET Nº <?= e(str_pad((string) $ticket["id"], 5, "0", STR_PAD_LEFT)) ?></span>
              <h4><?= e($ticket["title"]) ?></h4>
            </div>
            <span class="stamp">VERIFIED<br>CLIENT</span>
          </div>
          <div class="ticket-notch"></div>
          <div class="ticket-meta">
            <span>BUDGET<br><b><?= e($ticket["budget"]) ?></b></span>
            <span>TYPE<br><b><?= e($ticket["type"]) ?></b></span>
            <span>PROPOSALS<br><b><?= (int) $ticket["proposals"] ?></b></span>
          </div>
          <div class="ticket-foot">
            <span>Posted <?= e($ticket["ago"]) ?></span>
            <span>Remote</span>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- ================= MARQUEE ================= -->
  <div class="marquee">
    <div class="marquee-track" id="marqueeTrack">
      <?php foreach ([1, 2] as $_loop): foreach ($marquee as $mj): ?>
      <span class="marquee-item"><span class="marquee-dot"></span>New: <b><?= e($mj['title']) ?></b> — <?= e($mj['price']) ?></span>
      <?php endforeach; endforeach; ?>
    </div>
  </div>

  <!-- ================= STATS ================= -->
  <section class="dark-section" style="padding:48px 0;">
    <div class="wrap">
      <div class="stat-grid">
        <div class="reveal"><div class="stat-num" data-count="<?= (int) $stats["freelancers"] ?>">0</div><div class="stat-label">FREELANCERS ON DOCKET</div></div>
        <div class="reveal"><div class="stat-num" data-count="<?= (int) $stats["jobsCompleted"] ?>">0</div><div class="stat-label">CONTRACTS COMPLETED</div></div>
        <div class="reveal"><div class="stat-num" data-count="<?= (float) $stats["paidOut"] ?>" data-prefix="$">0</div><div class="stat-label">PAID OUT TO FREELANCERS</div></div>
      </div>
    </div>
  </section>

  <!-- ================= HOW IT WORKS ================= -->
  <section id="how">
    <div class="wrap">
      <div class="section-head reveal">
        <span class="eyebrow">The process</span>
        <h2>Three steps. No detours.</h2>
        <p>Whether you're posting work or picking it up, Docket keeps the path short.</p>
      </div>

      <div class="how-tabs" role="group" aria-label="Choose how it works view">
        <button type="button" data-set-role="hiring" class="active">For hiring</button>
        <button type="button" data-set-role="freelancing">For freelancing</button>
      </div>

      <div class="steps" data-role="hiring">
        <div class="step reveal">
          <span class="step-num mono">01</span>
          <div><h3>Post the job</h3><p>Describe the work and set a budget. It takes about two minutes, and it's free to post.</p></div>
        </div>
        <div class="step reveal">
          <span class="step-num mono">02</span>
          <div><h3>Compare proposals</h3><p>Freelancers pitch you directly. Read their past work, rates, and client reviews before you decide.</p></div>
        </div>
        <div class="step reveal">
          <span class="step-num mono">03</span>
          <div><h3>Hire and pay safely</h3><p>Your payment sits in escrow until you approve the finished work. No risk, no chasing refunds.</p></div>
        </div>
      </div>

      <div class="steps" data-role="freelancing">
        <div class="step reveal">
          <span class="step-num mono">01</span>
          <div><h3>Build your docket</h3><p>List your skills, rate, and past work. There's no approval wait — your profile goes live right away.</p></div>
        </div>
        <div class="step reveal">
          <span class="step-num mono">02</span>
          <div><h3>Send proposals</h3><p>Pitch the jobs that fit you. No bidding wars, and it costs nothing to send a proposal.</p></div>
        </div>
        <div class="step reveal">
          <span class="step-num mono">03</span>
          <div><h3>Get paid on release</h3><p>Once a client approves your milestone, funds clear to your account within 48 hours.</p></div>
        </div>
      </div>
    </div>
  </section>

  <!-- ================= CATEGORIES ================= -->
  <section id="categories">
    <div class="wrap">
      <div class="section-head reveal">
        <span class="eyebrow">Browse work</span>
        <h2>Find your lane</h2>
        <p>Broad categories, real open jobs. Tap one to see what's available right now.</p>
      </div>
      <div class="cat-grid">
        <?php foreach ($cats as $c): ?>
        <a class="cat-card reveal" style="--accent:<?= e($c['accent']) ?>;" href="<?= e(url('browse-jobs.php?category=' . (int) $c['id'])) ?>"><h3><?= e($c['name']) ?></h3><span class="cat-count mono"><?= number_format((int) $c['open_jobs']) ?> open</span></a>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- ================= FREELANCERS ================= -->
  <section id="freelancers">
    <div class="wrap">
      <div class="section-head reveal">
        <span class="eyebrow">Top talent</span>
        <h2>Ready to start this week</h2>
        <p>Freelancers currently on Docket. <a class="link-btn" href="<?= e(url("talent.php")) ?>">Browse all talent →</a></p>
      </div>
      <div class="fl-scroll">
        <?php $colors = ['var(--teal)','var(--blue)','var(--coral)','var(--violet)','var(--gold-dark)']; foreach ($talent as $i => $t): ?>
        <a class="fl-card reveal" href="<?= e(url('freelancer.php?id=' . (int) $t['id'])) ?>">
          <div class="fl-top"><div class="fl-avatar" style="background:<?= $colors[$i % 5] ?>;"><?= e(initials($t['name'])) ?></div><?php if ($t['id_verified']): ?><span class="verified-tag mono">ID VERIFIED</span><?php endif; ?></div>
          <div class="fl-name"><?= e($t['short']) ?></div>
          <div class="fl-role"><?= e($t['title']) ?></div>
          <p class="fl-bio"><?= e(mb_strimwidth((string) $t['bio'], 0, 70, '…')) ?></p>
          <div class="fl-meta"><span class="fl-rate mono"><?= $t['hourly_rate'] ? '$' . (int) $t['hourly_rate'] . '/hr' : '' ?></span><span><?= $t['rating'] > 0 ? '★ ' . number_format($t['rating'], 1) . ' · ' : 'New · ' ?><?= (int) $t['jobs'] ?> jobs</span></div>
        </a>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- ================= TRUST / VALUE ================= -->
  <section class="dark-section">
    <div class="wrap">
      <div class="section-head reveal">
        <span class="eyebrow" style="color:#E8C688;">Why Docket</span>
        <h2>Built so nobody gets stiffed</h2>
        <p>The protections that matter, on by default — not an upsell.</p>
      </div>
      <div class="value-grid">
        <div class="value-card reveal"><h3>Escrow protection</h3><p>Funds are held safely until you approve the work. No chasing invoices, no risk of walking away empty-handed.</p></div>
        <div class="value-card reveal"><h3>Verified identities</h3><p>Every profile is checked against ID and payment details before it ever goes live on the platform.</p></div>
        <div class="value-card reveal"><h3>Milestone tracking</h3><p>Break big jobs into stages. Approve and release payment stage by stage, not all at once.</p></div>
        <div class="value-card reveal"><h3>Real support, 24/7</h3><p>A human reviews every dispute within one business day. No ticket queues that go quiet.</p></div>
      </div>
    </div>
  </section>

  <!-- ================= PRICING ================= -->
  <section id="pricing">
    <div class="wrap">
      <div class="section-head reveal">
        <span class="eyebrow">Pricing</span>
        <h2>What it costs, in full</h2>
        <p>No hidden listing fees, no surprise deductions.</p>
      </div>
      <div class="price-grid">
        <div class="price-card reveal">
          <h3>For clients</h3>
          <div class="big">Free</div>
          <p style="color:var(--ink-soft);">Posting a job, messaging freelancers, and reviewing proposals costs nothing. You only pay the price you agree with your freelancer.</p>
        </div>
        <div class="price-card reveal">
          <h3>For freelancers</h3>
          <p style="color:var(--ink-soft);margin-top:8px;">A sliding service fee applies per client — the more you work together, the less Docket takes.</p>
          <div class="fee-table">
            <div class="fee-row"><span class="mono">First $500 billed to a client</span><b>15%</b></div>
            <div class="fee-row"><span class="mono">$500.01 – $10,000</span><b>10%</b></div>
            <div class="fee-row"><span class="mono">Over $10,000</span><b>5%</b></div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- ================= TESTIMONIALS ================= -->
  <section>
    <div class="wrap">
      <div class="section-head reveal">
        <span class="eyebrow">From the docket</span>
        <h2>What people say once the job's done</h2>
      </div>
      <div class="quote-grid">
        <div class="quote-card reveal"><p class="quote-text">"Posted a job on Tuesday, had my new site live by Friday."</p><div class="quote-attr mono">PRIYA N. — CLIENT</div></div>
        <div class="quote-card reveal"><p class="quote-text">"I replaced my agency retainer with three Docket contracts."</p><div class="quote-attr mono">MARCUS T. — CLIENT</div></div>
        <div class="quote-card reveal"><p class="quote-text">"First platform where I keep 90% of what I bill past $500."</p><div class="quote-attr mono">AISHA R. — FREELANCER</div></div>
      </div>
    </div>
  </section>

  <!-- ================= FAQ ================= -->
  <section>
    <div class="wrap">
      <div class="section-head reveal">
        <span class="eyebrow">Questions</span>
        <h2>Before you start</h2>
      </div>
      <div id="faqList">
        <div class="faq-item reveal">
          <button class="faq-q">Is it free to join?<span class="plus">+</span></button>
          <div class="faq-a"><p>Yes, for everyone. Clients never pay to post a job or message freelancers. Freelancers pay a sliding service fee only when they get paid — never upfront.</p></div>
        </div>
        <div class="faq-item reveal">
          <button class="faq-q">How do I know a freelancer is legit?<span class="plus">+</span></button>
          <div class="faq-a"><p>Every profile is ID-verified before it goes live. You can see full work history, client ratings, and any past disputes before you hire.</p></div>
        </div>
        <div class="faq-item reveal">
          <button class="faq-q">What if the finished work isn't right?<span class="plus">+</span></button>
          <div class="faq-a"><p>Funds stay in escrow until you approve the milestone. If you and the freelancer can't agree, our support team reviews the case within one business day.</p></div>
        </div>
        <div class="faq-item reveal">
          <button class="faq-q">How fast can I get paid?<span class="plus">+</span></button>
          <div class="faq-a"><p>Once a client releases a milestone, funds clear to your account within 48 hours.</p></div>
        </div>
        <div class="faq-item reveal">
          <button class="faq-q">Can I use Docket for long-term work?<span class="plus">+</span></button>
          <div class="faq-a"><p>Yes. Set up an hourly or fixed-price contract with recurring milestones for ongoing relationships, not just one-off jobs.</p></div>
        </div>
      </div>
    </div>
  </section>

  <!-- ================= FINAL CTA ================= -->
  <section>
    <div class="wrap">
      <div class="final-cta reveal">
        <h2>Your next job is two minutes away.</h2>
        <p data-role="hiring">Post it now — proposals usually start coming in within the hour.</p>
        <p data-role="freelancing">Browse open work now — most jobs get their first proposal within the hour.</p>
        <div class="hero-cta">
          <a class="btn btn-primary" data-role="hiring" href="<?= e(url("pages/post-job.php")) ?>">Post a job — it's free</a>
          <a class="btn btn-primary" data-role="freelancing" href="<?= e(url("browse-jobs.php")) ?>">Browse open work</a>
        </div>
      </div>
    </div>
  </section>

</main>

<footer>
  <div class="wrap">
    <div class="foot-grid">
      <div class="foot-col"><h4>Company</h4><a href="<?= e(url("pages/legal.php?page=community")) ?>">Community guidelines</a><a href="<?= e(url("pages/help.php")) ?>">Help center</a></div>
      <div class="foot-col"><h4>For clients</h4><a href="#how">How to hire</a><a href="<?= e(url("talent.php")) ?>">Find talent</a><a href="<?= e(url("pages/legal.php?page=payments")) ?>">Payment policy</a></div>
      <div class="foot-col"><h4>For freelancers</h4><a href="<?= e(url("browse-jobs.php")) ?>">Find work</a><a href="#pricing">Fee schedule</a></div>
      <div class="foot-col"><h4>Legal</h4><a href="<?= e(url("pages/legal.php?page=terms")) ?>">Terms of service</a><a href="<?= e(url("pages/legal.php?page=privacy")) ?>">Privacy</a><a href="<?= e(url("pages/legal.php?page=disputes")) ?>">Dispute resolution</a></div>
    </div>
    <div class="foot-bottom">
      <span>© 2026 Docket. All rights reserved.</span>
      <span>Made for people who'd rather be working than scrolling.</span>
    </div>
  </div>
</footer>
</div><!-- /#site -->
<div class="toast-container" id="toastContainer"></div>
<script>window.DOCKET = <?= json_encode(['base' => base_url(), 'csrf' => csrf_token()], JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
<script src="<?= e(url("assets/js/polish.js")) ?>"></script>
<script src="<?= e(url("assets/js/landing.js")) ?>"></script>
</body>
</html>
