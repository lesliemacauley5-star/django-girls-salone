<?php
/**
 * Shared Footer & Scripts (includes/footer.php)
 */

$basePath = $basePath ?? '';
$publicDir = dirname(__DIR__) . '/public';
?>
<footer class="dg-footer mt-5">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <img src="<?= htmlspecialchars($basePath, ENT_QUOTES, 'UTF-8') ?>assets/img/django-girls-logo.jpg"
                         alt="Django Girls Logo"
                         style="width: 52px; height: 52px; border-radius: 10px; object-fit: contain;">
                    <div>
                        <h6 class="mb-0">Django Girls Salone</h6>
                        <small style="color: var(--brand-orange);">Learn. Build. Grow together.</small>
                    </div>
                </div>
                <p class="small mb-2" style="color: #D4D4D8;">
                    Empowering women and beginners across Sierra Leone to learn web programming, build real projects, and grow together through workshops and mentorship.
                </p>
                <p class="small mb-0" style="color: #A1A1AA;">
                    <em>Tagline above is temporary for the interface.</em>
                </p>
            </div>

            <div class="col-6 col-lg-2">
                <h6>Platform</h6>
                <ul class="list-unstyled d-grid gap-2 mb-0">
                    <li><a href="<?= htmlspecialchars($basePath, ENT_QUOTES, 'UTF-8') ?>index.php">Home</a></li>
                    <li><a href="<?= is_file($publicDir . '/events.php') ? htmlspecialchars($basePath . 'events.php', ENT_QUOTES, 'UTF-8') : '#' ?>" <?= is_file($publicDir . '/events.php') ? '' : 'data-placeholder-page="Events"' ?>>Events &amp; Workshops</a></li>
                    <li><a href="<?= is_file($publicDir . '/resources.php') ? htmlspecialchars($basePath . 'resources.php', ENT_QUOTES, 'UTF-8') : '#' ?>" <?= is_file($publicDir . '/resources.php') ? '' : 'data-placeholder-page="Resources"' ?>>Resources</a></li>
                    <li><a href="<?= is_file($publicDir . '/projects.php') ? htmlspecialchars($basePath . 'projects.php', ENT_QUOTES, 'UTF-8') : '#' ?>" <?= is_file($publicDir . '/projects.php') ? '' : 'data-placeholder-page="Projects"' ?>>Projects</a></li>
                </ul>
            </div>

            <div class="col-6 col-lg-3">
                <h6>Community</h6>
                <ul class="list-unstyled d-grid gap-2 mb-0">
                    <li><a href="<?= is_file($publicDir . '/community.php') ? htmlspecialchars($basePath . 'community.php', ENT_QUOTES, 'UTF-8') : '#' ?>" <?= is_file($publicDir . '/community.php') ? '' : 'data-placeholder-page="Community Forum"' ?>>Discussion Forum</a></li>
                    <li><a href="<?= is_file($publicDir . '/mentorship.php') ? htmlspecialchars($basePath . 'mentorship.php', ENT_QUOTES, 'UTF-8') : '#' ?>" <?= is_file($publicDir . '/mentorship.php') ? '' : 'data-placeholder-page="Mentorship"' ?>>Mentorship</a></li>
                    <li><a href="<?= is_file($publicDir . '/register.php') ? htmlspecialchars($basePath . 'register.php', ENT_QUOTES, 'UTF-8') : '#' ?>" <?= is_file($publicDir . '/register.php') ? '' : 'data-placeholder-page="Register"' ?>>Join as a Member</a></li>
                    <li><a href="<?= is_file($publicDir . '/login.php') ? htmlspecialchars($basePath . 'login.php', ENT_QUOTES, 'UTF-8') : '#' ?>" <?= is_file($publicDir . '/login.php') ? '' : 'data-placeholder-page="Login"' ?>>Member Login</a></li>
                </ul>
            </div>

            <div class="col-lg-3">
                <h6>Contact</h6>
                <ul class="list-unstyled d-grid gap-2 small mb-0" style="color: #D4D4D8;">
                    <li><i class="bi bi-geo-alt me-2" style="color: var(--brand-orange);"></i>Freetown, Sierra Leone</li>
                    <li><i class="bi bi-envelope me-2" style="color: var(--brand-orange);"></i><a href="mailto:djangogirlssalone@gmail.com">djangogirlssalone@gmail.com</a></li>
                    <li><i class="bi bi-telephone me-2" style="color: var(--brand-orange);"></i><a href="tel:+23274029471">+232 74 029 471</a></li>
                </ul>
            </div>
        </div>

        <hr class="dg-footer-divider my-4">

        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2 small" style="color: #A1A1AA;">
            <div>&copy; <?= date('Y') ?> Django Girls Salone. All rights reserved.</div>
            <div>DCOMP207 Web Programming Final Project</div>
        </div>
    </div>
</footer>

<!-- Bootstrap 5 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- Custom Frontend JS -->
<script src="<?= htmlspecialchars($basePath, ENT_QUOTES, 'UTF-8') ?>assets/js/main.js"></script>
</body>
</html>
