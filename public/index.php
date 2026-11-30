<?php
/**
 * Public Landing Page (public/index.php)
 *
 * Welcoming homepage for Django Girls Salone featuring:
 * - Hero section with temporary tagline, CTAs, and transparent Afro Woman Silhouette
 * - About section with placeholders for verified organisation facts
 * - Core services (Events, Resources, Community, Mentorship)
 * - Call-to-action banner for registration & login
 */

$pageTitle = 'Home';
$basePath  = '';

require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/navbar.php';

$publicDir      = __DIR__;
$registerExists = is_file($publicDir . '/register.php');
$loginExists    = is_file($publicDir . '/login.php');
?>

<main>
    <!-- ====================================================================
         Hero Section
         ==================================================================== -->
    <section class="dg-hero">
        <div class="container">
            <div class="row align-items-center g-5">
                <div class="col-lg-7">
                    <div class="dg-tagline-pill mb-3">
                        <span class="dg-tagline-dot" aria-hidden="true"></span>
                        <span>Learn. Build. Grow together.</span>
                    </div>

                    <h1 class="dg-hero-title mb-3">
                        Welcome to <span class="dg-hero-highlight">Django Girls Salone</span> Community Platform
                    </h1>

                    <p class="lead mb-4" style="color: var(--brand-muted); max-width: 600px;">
                        A welcoming space for members, mentors, and organisers to discover workshops,
                        access curated learning materials, track training progress, and build together.
                    </p>

                    <div class="d-flex flex-wrap gap-3 mb-4">
                        <a href="<?= $registerExists ? 'register.php' : '#' ?>"
                           class="btn btn-brand btn-lg"
                           <?= $registerExists ? '' : 'data-placeholder-page="Register"' ?>>
                            <i class="bi bi-person-plus-fill me-2"></i>Register as a Member
                        </a>
                        <a href="<?= $loginExists ? 'login.php' : '#' ?>"
                           class="btn btn-brand-outline btn-lg"
                           <?= $loginExists ? '' : 'data-placeholder-page="Login"' ?>>
                            <i class="bi bi-box-arrow-in-right me-2"></i>Member Login
                        </a>
                    </div>

                    <div class="d-flex flex-wrap gap-4 small fw-semibold" style="color: var(--brand-muted);">
                        <span><i class="bi bi-check-circle-fill me-1" style="color: var(--brand-orange-dark);"></i>Interactive Dashboard</span>
                        <span><i class="bi bi-check-circle-fill me-1" style="color: var(--brand-orange-dark);"></i>Hands-on Workshops</span>
                        <span><i class="bi bi-check-circle-fill me-1" style="color: var(--brand-orange-dark);"></i>Peer Mentorship</span>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="dg-hero-art-card">
                        <img src="assets/img/afro-woman-silhouette.svg"
                             alt="Afro Woman Silhouette Illustration"
                             class="dg-hero-silhouette">
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ====================================================================
         About Section (Placeholders for verified organisation facts)
         ==================================================================== -->
    <section id="about" class="dg-section">
        <div class="container">
            <div class="row align-items-center g-5">
                <div class="col-lg-4">
                    <div class="dg-logo-frame">
                        <img src="assets/img/django-girls-logo.jpg" alt="Django Girls Official Logo">
                    </div>
                </div>

                <div class="col-lg-8">
                    <div class="dg-section-eyebrow">About the Organisation</div>
                    <h2 class="mb-3">About Django Girls Salone</h2>

                    <p class="mb-3" style="color: var(--brand-muted);">
                        <strong>Django Girls Salone</strong> is a welcoming, volunteer-driven tech community in Sierra Leone dedicated to inspiring and empowering women and girls to discover programming, build real web applications, and grow with confidence in technology.
                    </p>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <div class="dg-card p-3">
                                <h5 class="h6 mb-2"><i class="bi bi-bullseye me-2" style="color: var(--brand-orange-dark);"></i>Our Mission</h5>
                                <p class="small mb-0" style="color: var(--brand-muted);">
                                    To empower women and beginners across Sierra Leone with free, beginner-friendly coding workshops, practical learning resources, and supportive peer mentorship that turn curiosity into real software skills.
                                </p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="dg-card p-3">
                                <h5 class="h6 mb-2"><i class="bi bi-stars me-2" style="color: var(--brand-orange-dark);"></i>Our Vision</h5>
                                <p class="small mb-0" style="color: var(--brand-muted);">
                                    A thriving, inclusive technology ecosystem in Sierra Leone where women and underrepresented learners lead, innovate, and build impactful digital solutions together.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="dg-placeholder-note">
                        <i class="bi bi-people-fill me-2" style="color: var(--brand-orange-dark);"></i>
                        <strong>Who Can Join:</strong> Absolute beginners curious about coding, university students, aspiring web developers, and experienced engineers ready to mentor and give back.
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ====================================================================
         Core Services Section (Events, Resources, Community, Mentorship)
         ==================================================================== -->
    <section id="services" class="dg-section dg-section-warm">
        <div class="container">
            <div class="text-center mx-auto mb-5" style="max-width: 680px;">
                <div class="dg-section-eyebrow">Platform Features</div>
                <h2 class="mb-2">Everything You Need to Learn &amp; Connect</h2>
                <p style="color: var(--brand-muted);">
                    Designed to support every step of your journey from your first workshop to mentoring others.
                </p>
            </div>

            <div class="row g-4">
                <div class="col-md-6 col-lg-3">
                    <div class="dg-card">
                        <div class="dg-icon-box"><i class="bi bi-calendar-event"></i></div>
                        <h3 class="h5 mb-2">Events &amp; Workshops</h3>
                        <p class="small mb-3" style="color: var(--brand-muted);">
                            Browse upcoming coding workshops, training sessions, and meetups. Register in one click and track your participation.
                        </p>
                        <a href="<?= is_file($publicDir . '/events.php') ? 'events.php' : '#' ?>"
                           class="fw-bold small"
                           <?= is_file($publicDir . '/events.php') ? '' : 'data-placeholder-page="Events & Workshops"' ?>>
                            Explore Events <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                    </div>
                </div>

                <div class="col-md-6 col-lg-3">
                    <div class="dg-card">
                        <div class="dg-icon-box"><i class="bi bi-book-half"></i></div>
                        <h3 class="h5 mb-2">Learning Resources</h3>
                        <p class="small mb-3" style="color: var(--brand-muted);">
                            Access curated tutorials, guides, videos, community projects, and structured training tracks tailored to your interests.
                        </p>
                        <a href="<?= is_file($publicDir . '/resources.php') ? 'resources.php' : '#' ?>"
                           class="fw-bold small"
                           <?= is_file($publicDir . '/resources.php') ? '' : 'data-placeholder-page="Learning Resources"' ?>>
                            Browse Library <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                    </div>
                </div>

                <div class="col-md-6 col-lg-3">
                    <div class="dg-card">
                        <div class="dg-icon-box"><i class="bi bi-chat-dots"></i></div>
                        <h3 class="h5 mb-2">Community Forum</h3>
                        <p class="small mb-3" style="color: var(--brand-muted);">
                            Ask questions, share your coding milestones, collaborate on projects, and stay updated with organisation announcements.
                        </p>
                        <a href="<?= is_file($publicDir . '/community.php') ? 'community.php' : '#' ?>"
                           class="fw-bold small"
                           <?= is_file($publicDir . '/community.php') ? '' : 'data-placeholder-page="Community Forum"' ?>>
                            Join Discussions <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                    </div>
                </div>

                <div class="col-md-6 col-lg-3">
                    <div class="dg-card">
                        <div class="dg-icon-box"><i class="bi bi-people"></i></div>
                        <h3 class="h5 mb-2">Mentorship</h3>
                        <p class="small mb-3" style="color: var(--brand-muted);">
                            Connect new members with experienced developers for one-on-one guidance, career advice, and hands-on coding support.
                        </p>
                        <a href="<?= is_file($publicDir . '/mentorship.php') ? 'mentorship.php' : '#' ?>"
                           class="fw-bold small"
                           <?= is_file($publicDir . '/mentorship.php') ? '' : 'data-placeholder-page="Mentorship"' ?>>
                            Find a Mentor <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ====================================================================
         QR Codes Section (Live Platform & GitHub Repository)
         ==================================================================== -->
    <section id="qr-access" class="dg-section dg-section-grey">
        <div class="container">
            <div class="text-center mx-auto mb-4" style="max-width: 640px;">
                <div class="dg-section-eyebrow">Quick Mobile Access</div>
                <h2 class="h3 mb-2">Scan to Open the Platform or GitHub</h2>
                <p class="small text-muted mb-0">
                    Scan either QR code with your phone camera to open the live Django Girls Salone platform or view the source code on GitHub.
                </p>
            </div>

            <?php
                $isHttps    = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                           || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
                $scheme     = $isHttps ? 'https' : 'http';
                $host       = $_SERVER['HTTP_HOST'] ?? 'localhost:8000';
                $currentUrl = $scheme . '://' . $host . '/';
                $isLocal    = str_starts_with($host, 'localhost') || str_starts_with($host, '127.0.0.1');
                $liveQrSrc  = 'https://api.qrserver.com/v1/create-qr-code/?size=240x240&margin=12&data=' . rawurlencode($currentUrl);
            ?>

            <div class="row g-4 justify-content-center">
                <div class="col-sm-6 col-md-5 col-lg-4">
                    <div class="dg-card text-center p-4">
                        <h3 class="h6 mb-3"><i class="bi bi-qr-code me-2" style="color: var(--brand-orange-dark);"></i>Live System QR Code</h3>
                        <img src="<?= e($liveQrSrc) ?>"
                             alt="QR Code to Django Girls Salone Live System"
                             class="img-fluid rounded-3 border p-2 bg-white mb-3"
                             style="max-width: 190px;">
                        <div class="small text-muted text-break"><?= e($currentUrl) ?></div>
                        <?php if ($isLocal): ?>
                            <div class="small text-warning-emphasis mt-2">
                                <em>Note: <code>localhost</code> only opens on this PC. Open your live Render URL to scan on smartphones.</em>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="col-sm-6 col-md-5 col-lg-4">
                    <div class="dg-card text-center p-4">
                        <h3 class="h6 mb-3"><i class="bi bi-github me-2" style="color: var(--brand-orange-dark);"></i>GitHub Repository QR Code</h3>
                        <img src="assets/img/qr-github.png"
                             alt="QR Code to Django Girls Salone GitHub Repository"
                             class="img-fluid rounded-3 border p-2 bg-white mb-3"
                             style="max-width: 190px;">
                        <div class="small">
                            <a href="https://github.com/lesliemacauley5-star/django-girls-salone" target="_blank" rel="noopener noreferrer" class="fw-semibold">
                                github.com/lesliemacauley5-star/django-girls-salone
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ====================================================================
         Call-to-Action Banner
         ==================================================================== -->
    <section class="dg-section">
        <div class="container">
            <div class="dg-cta-banner text-center">
                <h2 class="mb-3">Ready to Join Django Girls Salone?</h2>
                <p class="mb-4 mx-auto" style="max-width: 580px; color: #D4D4D8;">
                    Create your free member profile to personalise your dashboard, register for upcoming workshops, and connect with mentors.
                </p>
                <div class="d-flex flex-wrap justify-content-center gap-3">
                    <a href="<?= $registerExists ? 'register.php' : '#' ?>"
                       class="btn btn-brand btn-lg"
                       <?= $registerExists ? '' : 'data-placeholder-page="Register"' ?>>
                        Create Free Account
                    </a>
                    <a href="<?= $loginExists ? 'login.php' : '#' ?>"
                       class="btn btn-outline-light btn-lg"
                       <?= $loginExists ? '' : 'data-placeholder-page="Login"' ?>>
                        Sign In
                    </a>
                </div>
            </div>
        </div>
    </section>
</main>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
