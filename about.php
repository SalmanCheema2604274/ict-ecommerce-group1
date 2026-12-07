<?php
$page_title  = 'About Us & Team — Karigar Loom';
$active_page = 'about';

$team_members = [
    [
        'name'  => 'Salman Cheema',
        'role'  => 'Project Lead & DevOps',
        'photo' => 'assets/images/team/salman.jpg',
        'focus' => 'GitHub repository management, branch integration, XAMPP server setup, database configuration, and deployment.',
    ],
    [
        'name'  => 'Dua Fatima',
        'role'  => 'UI/UX Designer',
        'photo' => 'assets/images/team/dua.jpg',
        'focus' => 'Common header and footer architecture, chalk-indigo color palette, typography, wireframes, and responsive layout.',
    ],
    [
        'name'  => 'Abeer Fatima',
        'role'  => 'Front-end Developer',
        'photo' => 'assets/images/team/abeer.jpg',
        'focus' => 'About Us and Contact Us pages, client-side JavaScript form validation, and Air University E-9 campus map.',
    ],
    [
        'name'  => 'Hashim Manzoor',
        'role'  => 'JavaScript Developer',
        'photo' => 'assets/images/team/hashim.jpg',
        'focus' => 'Shop catalog grid, category filtering, live product search, shopping cart quantities, and grand total math.',
    ],
    [
        'name'  => 'Zaki Faiz',
        'role'  => 'Back-end Developer (PHP)',
        'photo' => 'assets/images/team/zaki.jpg',
        'focus' => 'User registration, PHP session login/logout authentication, login-gated checkout, and order persistence.',
    ],
    [
        'name'  => 'Adil Bin Fazal',
        'role'  => 'Database Administrator',
        'photo' => 'assets/images/team/adil.jpg',
        'focus' => 'MySQL relational schema design, ER diagramming, catalog data management, and password-protected Admin Console.',
    ],
    [
        'name'  => 'Mehmood Ul Hassan',
        'role'  => 'Content & QA Lead',
        'photo' => 'assets/images/team/mehmood.jpg',
        'focus' => 'Editorial Lookbook Blog posts, detail lightbox testing, site-wide QA test cases, and user documentation.',
    ],
];

require_once __DIR__ . '/includes/header.php';
?>

<section class="section section-bordered">
  <div class="container">
    <div class="grid-2" style="align-items:start;">
      <div>
        <p class="eyebrow">Our Story · Air University Sector E-9</p>
        <h1 class="section-title" style="font-size:clamp(2rem,3.5vw,2.75rem);">
          Reimagining local cotton craft through heavyweight streetwear.
        </h1>
      </div>
      <div style="display:flex;flex-direction:column;gap:1rem;color:var(--ink-muted);font-size:0.98rem;line-height:1.72;">
        <p>
          Karigar Loom began at Air University, Sector E-9, Islamabad with a straightforward goal: Pakistan grows world-class long-staple cotton and employs master chain-stitch embroiderers, yet everyday winter hoodies were dominated by thin synthetic blends.
        </p>
        <p>
          We partner directly with family-owned knitting mills and natural vat dye houses to produce 480–520gsm French terry hoodies cut in balanced boxy silhouettes—combining artisanal surface texture with durable everyday construction.
        </p>
      </div>
    </div>
  </div>
</section>

<section class="section section-bordered">
  <div class="container">
    <div class="grid-2">
      <div class="panel-card">
        <p class="eyebrow">01. Our Mission</p>
        <h2 style="margin-top:0.5rem;font-size:1.5rem;">Honest Fabrics &amp; Fair Craft Wages</h2>
        <p class="muted-text" style="margin-top:0.75rem;line-height:1.7;">
          To engineer small-batch artisanal hoodies from unblended local cotton while guaranteeing fair compensation and recognition to the pattern cutters, vat dyers, and chain-stitch specialists behind every garment.
        </p>
      </div>

      <div class="panel-card">
        <p class="eyebrow">02. Our Vision</p>
        <h2 style="margin-top:0.5rem;font-size:1.5rem;">Slow Apparel Built for Generations</h2>
        <p class="muted-text" style="margin-top:0.75rem;line-height:1.7;">
          To establish an enduring Pakistani textile label proving that campus essentials can be environmentally responsible, transparently sourced, and crafted to improve with every wash.
        </p>
      </div>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-header">
      <div>
        <p class="eyebrow">The Studio Collective</p>
        <h2 class="section-title">Meet the 7-Member Karigar Loom Team</h2>
      </div>
      <p class="muted-text">Design, Craft &amp; Engineering &middot; Islamabad</p>
    </div>

    <div class="team-grid">
      <?php foreach ($team_members as $m): ?>
        <article class="team-card">
          <div class="team-photo">
            <img src="<?= e($m['photo']) ?>" alt="<?= e($m['name']) ?> — <?= e($m['role']) ?>">
          </div>
          <div class="team-info">
            <h3 class="team-name"><?= e($m['name']) ?></h3>
            <p class="team-role"><?= e($m['role']) ?></p>
            <p class="team-focus"><?= e($m['focus']) ?></p>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
