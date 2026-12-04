<?php
/**
 * AgriAssist - FieldTech Editorial Homepage
 */

declare(strict_types=1);

require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Home';
$pageDescription = 'Expert knowledge, shared agricultural machinery, and better farming decisions — connected through one platform.';

require_once __DIR__ . '/includes/header.php';

$steps = [
    ['num' => '01', 'title' => 'Register', 'desc' => 'Create an account tailored to your role as a Farmer, Agricultural Expert, or Equipment Owner.'],
    ['num' => '02', 'title' => 'Submit or Discover', 'desc' => 'Document crop symptoms for diagnosis or browse verified agricultural machinery nearby.'],
    ['num' => '03', 'title' => 'Connect and Confirm', 'desc' => 'Receive expert treatment plans or confirm equipment rental dates with clear payment records.'],
    ['num' => '04', 'title' => 'Grow and Review', 'desc' => 'Apply field recommendations, review completed rentals, and share knowledge with peers.'],
];

$roles = [
    [
        'icon'  => 'bi-person-workspace',
        'title' => 'Farmer',
        'desc'  => 'Report crop issues, consult verified experts, and rent machinery on demand.',
        'items' => ['Crop problem reporting & photo upload', 'Equipment booking & manual payment tracking', 'Community forum & inquiry support'],
        'link'  => 'farmer/dashboard.php',
    ],
    [
        'icon'  => 'bi-mortarboard',
        'title' => 'Agricultural Expert',
        'desc'  => 'Provide timely field diagnoses and publish evidence-based agricultural guides.',
        'items' => ['Assigned crop case diagnosis', 'Private farmer inquiry responses', 'Editorial blog authoring'],
        'link'  => 'expert/dashboard.php',
    ],
    [
        'icon'  => 'bi-gear-wide-connected',
        'title' => 'Equipment Owner',
        'desc'  => 'Monetize idle farm machinery with structured availability and booking control.',
        'items' => ['Machinery listing & photo gallery', 'Unavailable date range management', 'Booking approvals & earnings logs'],
        'link'  => 'owner/dashboard.php',
    ],
    [
        'icon'  => 'bi-shield-lock',
        'title' => 'Administrator',
        'desc'  => 'Govern platform quality, approvals, case routing, and manual payment verification.',
        'items' => ['User & equipment approval workflows', 'Case & inquiry expert assignment', 'Manual payment & refund verification'],
        'link'  => 'admin/dashboard.php',
    ],
];

$featuredEquipment = [
    [
        'name'     => 'John Deere 5050D Tractor',
        'category' => 'Tractor',
        'location' => 'Anand District',
        'price'    => '₹1,800 / day (Demo)',
        'status'   => 'Available',
        'image'    => asset('images/equipment-tractor.jpg'),
        'alt'      => 'Modern green agricultural tractor in a sunlit field',
    ],
    [
        'name'     => 'Class Combine Grain Harvester',
        'category' => 'Combine Harvester',
        'location' => 'Mehsana District',
        'price'    => '₹4,500 / day (Demo)',
        'status'   => 'Available',
        'image'    => asset('images/equipment-harvester.jpg'),
        'alt'      => 'Combine grain harvester working in a wheat field',
    ],
    [
        'name'     => 'High-Clearance Boom Sprayer',
        'category' => 'Sprayer',
        'location' => 'Rajkot District',
        'price'    => '₹1,100 / day (Demo)',
        'status'   => 'Available',
        'image'    => asset('images/equipment-sprayer.jpg'),
        'alt'      => 'Precision agricultural boom sprayer operating over crop rows',
    ],
    [
        'name'     => 'Heavy-Duty 6ft Soil Rotavator',
        'category' => 'Rotavator',
        'location' => 'Kheda District',
        'price'    => '₹1,250 / day (Demo)',
        'status'   => 'Available',
        'image'    => asset('images/equipment-rotavator.jpg'),
        'alt'      => 'Tractor pulling a soil rotavator tilling farmland',
    ],
];

$articles = [
    [
        'category' => 'Crop Protection',
        'title'    => 'Early Detection of Foliar Fungal Diseases in Wheat',
        'desc'     => 'Practical field scouting methods to identify rust and blight symptoms before yield loss occurs.',
        'image'    => asset('images/hero-field.jpg'),
        'alt'      => 'Healthy green wheat rows at golden hour',
    ],
    [
        'category' => 'Irrigation',
        'title'    => 'Precision Drip & Micro-Sprinkler Scheduling',
        'desc'     => 'Optimizing water delivery across vegetative and flowering stages to conserve groundwater.',
        'image'    => asset('images/blog-irrigation.jpg'),
        'alt'      => 'Drip and micro-sprinkler irrigation in golden sunlight',
    ],
    [
        'category' => 'Soil Health',
        'title'    => 'Building Organic Matter for Resilient Seedbeds',
        'desc'     => 'How balanced residue management and soil testing improve root vigor and nutrient uptake.',
        'image'    => asset('images/blog-soil.jpg'),
        'alt'      => 'Rich fertile soil with young green crop seedlings',
    ],
    [
        'category' => 'Farm Machinery Maintenance',
        'title'    => 'Pre-Season Tractor & Implement Inspection Guide',
        'desc'     => 'Essential hydraulic, filter, and PTO checks to prevent downtime during peak sowing weeks.',
        'image'    => asset('images/equipment-tractor.jpg'),
        'alt'      => 'Modern agricultural tractor in the field',
    ],
];
?>

<main>
    <!-- Section B: Cinematic Hero -->
    <section class="ft-hero">
        <div class="container">
            <span class="ft-kicker">Agriculture / Technology / Community</span>
            <h1 class="hero-heading mb-4" style="max-width: 820px;">Agriculture meets technology. Farming moves forward.</h1>
            <p class="ft-hero-sub mb-4">
                Connect with agricultural experts, access shared machinery, and make better farming decisions through one platform.
            </p>
            <div class="d-flex flex-wrap gap-3 pt-2">
                <a href="<?= e(url('auth/register.php')) ?>" class="btn btn-agri-lime btn-lg px-4">
                    Explore AgriAssist
                </a>
                <a href="<?= e(url('index.php#equipment')) ?>" class="btn btn-outline-light btn-lg px-4 fw-semibold">
                    Discover Equipment
                </a>
            </div>
        </div>
    </section>

    <!-- Section C: Platform Data Strip -->
    <section class="ft-data-strip" aria-label="Platform Scope Overview">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center pt-3 pb-1 border-bottom">
                <span class="ft-eyebrow mb-0">Platform Scope Overview (Architecture Metrics, Not Live Usage)</span>
            </div>
            <div class="row g-0">
                <div class="col-6 col-lg-3 ft-data-cell">
                    <div class="ft-data-num">04</div>
                    <div class="ft-data-label">Connected user roles</div>
                </div>
                <div class="col-6 col-lg-3 ft-data-cell">
                    <div class="ft-data-num">07</div>
                    <div class="ft-data-label">Core functional areas</div>
                </div>
                <div class="col-6 col-lg-3 ft-data-cell">
                    <div class="ft-data-num">01</div>
                    <div class="ft-data-label">Unified platform</div>
                </div>
                <div class="col-6 col-lg-3 ft-data-cell">
                    <div class="ft-data-num">100%</div>
                    <div class="ft-data-label">Web-based access</div>
                </div>
            </div>
        </div>
    </section>

    <!-- Section D: Asymmetric About Section -->
    <section id="about" class="ft-section ft-section-stone">
        <div class="container">
            <div class="row align-items-center g-5">
                <div class="col-lg-6">
                    <div class="ft-photo-frame">
                        <img src="<?= e(asset('images/about-farming.jpg')) ?>"
                             alt="Agricultural expert and farmer inspecting green crops in the field">
                    </div>
                </div>
                <div class="col-lg-6">
                    <span class="ft-eyebrow">About AgriAssist</span>
                    <h2 class="section-heading mb-3">Technology rooted in the real world.</h2>
                    <p class="mb-4">
                        Modern agriculture demands fast, trustworthy decisions. AgriAssist replaces fragmented phone calls and guesswork with a structured digital workspace built specifically for rural operations—connecting field growers, verified agronomists, and machinery owners.
                    </p>
                    <div class="d-grid gap-3 pt-2">
                        <div class="d-flex align-items-start gap-3 p-3 bg-white rounded-3 border">
                            <span class="icon-box" aria-hidden="true"><i class="bi bi-person-check"></i></span>
                            <div>
                                <div class="fw-bold" style="color: var(--ft-ink);">Expert agricultural guidance</div>
                                <div class="text-muted small">Structured crop case reviews with symptom tracking and photo evidence.</div>
                            </div>
                        </div>
                        <div class="d-flex align-items-start gap-3 p-3 bg-white rounded-3 border">
                            <span class="icon-box" aria-hidden="true"><i class="bi bi-truck-front"></i></span>
                            <div>
                                <div class="fw-bold" style="color: var(--ft-ink);">Access to shared machinery</div>
                                <div class="text-muted small">Transparent daily rental rates, date availability, and verified listings.</div>
                            </div>
                        </div>
                        <div class="d-flex align-items-start gap-3 p-3 bg-white rounded-3 border">
                            <span class="icon-box" aria-hidden="true"><i class="bi bi-people"></i></span>
                            <div>
                                <div class="fw-bold" style="color: var(--ft-ink);">Connected farmer community</div>
                                <div class="text-muted small">Peer discussions, accepted solutions, and curated seasonal field guides.</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Section E: Asymmetric Six-Feature Grid -->
    <section id="platform" class="ft-section ft-section-white">
        <div class="container">
            <div class="row align-items-end mb-5 g-3">
                <div class="col-lg-7">
                    <span class="ft-eyebrow">Platform Capabilities</span>
                    <h2 class="section-heading mb-0">Six integrated systems for every season.</h2>
                </div>
                <div class="col-lg-5">
                    <p class="text-muted mb-0">
                        Built to handle field diagnostics, equipment sharing, manual payment verification, and community knowledge without external complexity.
                    </p>
                </div>
            </div>

            <!-- Asymmetric Row 1: Large Deep-Ink Lead Panel + 2 Feature Panels -->
            <div class="row g-4 mb-4">
                <div class="col-lg-6">
                    <div class="ft-feature-lead">
                        <div>
                            <span class="agri-badge mb-3" style="background: rgba(185,231,105,0.2); color: var(--brand-accent);">01 / Core Advisory</span>
                            <h3 class="subheading mb-3">Crop Assistance</h3>
                            <p class="mb-4">
                                Farmers submit structured crop cases with crop variety, growth stage, affected area, symptoms, and field photos. Cases are routed to verified experts for clear diagnosis and treatment plans.
                            </p>
                        </div>
                        <div class="pt-3 border-top border-white border-opacity-25 d-flex justify-content-between align-items-center">
                            <span class="small" style="color: #DCE5DF;">Supports multi-response &amp; similarity tracking</span>
                            <i class="bi bi-arrow-up-right fs-5" style="color: var(--ft-lime);"></i>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="ft-feature-panel">
                        <div class="icon-box mb-3"><i class="bi bi-mortarboard"></i></div>
                        <h3 class="mb-2">Expert Guidance</h3>
                        <p class="text-muted small mb-0">
                            Verified agricultural specialists review assigned cases and provide actionable prevention and treatment advice.
                        </p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="ft-feature-panel">
                        <div class="icon-box mb-3"><i class="bi bi-calendar2-check"></i></div>
                        <h3 class="mb-2">Equipment Rental</h3>
                        <p class="text-muted small mb-0">
                            Browse tractors, harvesters, sprayers, and rotavators with date-conflict protection and manual payment tracking.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Asymmetric Row 2: 3 Varied Panels -->
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="ft-feature-panel">
                        <div class="icon-box mb-3"><i class="bi bi-chat-dots"></i></div>
                        <h3 class="mb-2">Farmer Community</h3>
                        <p class="text-muted small mb-0">
                            Ask questions, share local remedies, upvote helpful posts, and mark accepted answers in the forum.
                        </p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="ft-feature-panel">
                        <div class="icon-box mb-3"><i class="bi bi-journal-richtext"></i></div>
                        <h3 class="mb-2">Agricultural Knowledge</h3>
                        <p class="text-muted small mb-0">
                            Read admin-approved field articles on crop protection, irrigation, soil health, and machinery care.
                        </p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="ft-feature-panel" style="background-color: var(--ft-stone);">
                        <div class="icon-box mb-3" style="background-color: var(--ft-white);"><i class="bi bi-envelope-paper"></i></div>
                        <h3 class="mb-2">Private Inquiries</h3>
                        <p class="text-muted small mb-0">
                            Submit confidential inquiries directly to administrators and assigned experts with threaded replies.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Section F: Horizontal Four-Step Timeline -->
    <section id="how-it-works" class="ft-section ft-section-stone">
        <div class="container">
            <div class="mb-5">
                <span class="ft-eyebrow">Workflow</span>
                <h2 class="section-heading">How AgriAssist Works</h2>
            </div>

            <div class="row g-4">
                <?php foreach ($steps as $step): ?>
                    <div class="col-md-6 col-lg-3">
                        <div class="ft-step-item">
                            <div class="ft-step-num"><?= e($step['num']) ?></div>
                            <h3 class="h4 mb-2"><?= e($step['title']) ?></h3>
                            <p class="text-muted mb-0"><?= e($step['desc']) ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Section G: User Roles -->
    <section id="roles" class="ft-section ft-section-white">
        <div class="container">
            <div class="mb-5">
                <span class="ft-eyebrow">Role Architecture</span>
                <h2 class="section-heading">Four Distinct Portals</h2>
            </div>

            <div class="row g-4">
                <?php foreach ($roles as $role): ?>
                    <div class="col-md-6 col-lg-3">
                        <div class="ft-role-panel">
                            <div class="icon-box mb-3"><i class="bi <?= e($role['icon']) ?>"></i></div>
                            <h3 class="mb-2"><?= e($role['title']) ?></h3>
                            <p class="text-muted small mb-3"><?= e($role['desc']) ?></p>
                            <ul class="list-unstyled small d-grid gap-2 mb-4 flex-grow-1">
                                <?php foreach ($role['items'] as $item): ?>
                                    <li class="d-flex align-items-start gap-2">
                                        <i class="bi bi-check2 text-success fw-bold"></i>
                                        <span><?= e($item) ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                            <a href="<?= e(url($role['link'])) ?>" class="btn btn-agri-outline w-100">
                                Preview Portal &rarr;
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Section H: Featured Equipment Marketplace Preview -->
    <section id="equipment" class="ft-section ft-section-stone">
        <div class="container">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-5">
                <div>
                    <span class="ft-eyebrow">Machinery Marketplace</span>
                    <h2 class="section-heading mb-1">Featured Agricultural Equipment</h2>
                    <p class="text-muted mb-0">Demonstration listings showing real machinery categories and transparent daily rates.</p>
                </div>
                <a href="<?= e(url('auth/register.php')) ?>" class="btn btn-agri px-4">List or Rent Machinery</a>
            </div>

            <div class="row g-4">
                <?php foreach ($featuredEquipment as $item): ?>
                    <div class="col-md-6 col-lg-3">
                        <div class="equipment-card h-100 overflow-hidden d-flex flex-column">
                            <div class="media-ratio-16x10">
                                <img src="<?= e($item['image']) ?>" alt="<?= e($item['alt']) ?>">
                            </div>
                            <div class="p-3 d-flex flex-column flex-grow-1">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="agri-badge agri-badge-neutral"><?= e($item['category']) ?></span>
                                    <span class="agri-badge agri-badge-success"><?= e($item['status']) ?></span>
                                </div>
                                <h3 class="card-heading mb-1"><?= e($item['name']) ?></h3>
                                <p class="text-muted small mb-3">
                                    <i class="bi bi-geo-alt me-1"></i><?= e($item['location']) ?>
                                </p>
                                <div class="mt-auto pt-3 border-top d-flex justify-content-between align-items-center">
                                    <span class="fw-bold" style="color: var(--brand-primary);"><?= e($item['price']) ?></span>
                                    <a href="<?= e(url('auth/login.php')) ?>" class="fw-bold small text-decoration-none">View Details &rarr;</a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Section I: Agricultural Knowledge -->
    <section id="knowledge" class="ft-section ft-section-white">
        <div class="container">
            <div class="mb-5">
                <span class="ft-eyebrow">Editorial Knowledge</span>
                <h2 class="section-heading">Agricultural Knowledge &amp; Field Guides</h2>
            </div>

            <div class="row g-4">
                <?php foreach ($articles as $article): ?>
                    <div class="col-md-6 col-lg-3">
                        <article class="article-card h-100 overflow-hidden d-flex flex-column">
                            <div class="media-ratio-16x10">
                                <img src="<?= e($article['image']) ?>" alt="<?= e($article['alt']) ?>">
                            </div>
                            <div class="p-3 d-flex flex-column flex-grow-1">
                                <span class="agri-badge agri-badge-warning align-self-start mb-2"><?= e($article['category']) ?></span>
                                <h3 class="card-heading mb-2"><?= e($article['title']) ?></h3>
                                <p class="text-muted small mb-3 flex-grow-1"><?= e($article['desc']) ?></p>
                                <a href="<?= e(url('auth/login.php')) ?>" class="fw-bold small text-decoration-none pt-2 border-top">
                                    Read Article &rarr;
                                </a>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Section J: Contact CTA -->
    <section id="contact" class="ft-section ft-section-ink">
        <div class="container">
            <div class="row align-items-center g-4">
                <div class="col-lg-8">
                    <span class="ft-eyebrow ft-eyebrow-accent">Partner &amp; Support</span>
                    <h2 class="section-heading mb-3">Let's grow a stronger agricultural community.</h2>
                    <p class="mb-0" style="color: var(--brand-on-dark); max-width: 620px;">
                        Have questions about onboarding as an agricultural expert, listing farm machinery, or supporting local farmers? Reach out to our team.
                    </p>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <a href="mailto:support@agriassist.local" class="btn btn-agri-lime btn-lg px-4">
                        Contact Support
                    </a>
                </div>
            </div>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
