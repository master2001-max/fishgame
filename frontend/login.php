<?php
/**
 * Hunter Sign In View (Next-Level Hero Showcase + Virtual Identity Gate)
 * File: frontend/login.php
 * 
 * Demonstrates:
 * - Theme D (Virtual Identity): Secure session authentication & bcrypt verification.
 * - Theme A (Low Coupling): Styled purely via css/style.css & shared auth_ui.js.
 * - Semantic HTML5: <section>, <aside>, <header>, <form>, <label>, <input>, <button>, <footer>.
 */

require_once __DIR__ . '/../backend/config/database.php';

if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$pageTitle = 'Sign In - Fish Catcher Arcade';
$error = $_GET['error'] ?? '';
$message = $_GET['message'] ?? '';

require_once __DIR__ . '/includes/header.php';
?>

<section class="glass-panel animate-modal-enter auth-shell">
    <div class="top-glow-line"></div>

    <!-- Left Hero Showcase Panel -->
    <aside class="auth-hero-pane">
        <div>
            <header class="auth-header">
                <svg viewBox="0 0 64 64" fill="none" class="auth-logo-svg" aria-hidden="true">
                    <defs>
                        <linearGradient id="crestRing" x1="8" y1="8" x2="56" y2="56" gradientUnits="userSpaceOnUse">
                            <stop offset="0%" stop-color="#67e8f9" />
                            <stop offset="50%" stop-color="#0ea5e9" />
                            <stop offset="100%" stop-color="#2dd4bf" />
                        </linearGradient>
                        <linearGradient id="crestFish" x1="16" y1="24" x2="48" y2="44" gradientUnits="userSpaceOnUse">
                            <stop offset="0%" stop-color="#38bdf8" />
                            <stop offset="60%" stop-color="#06b6d4" />
                            <stop offset="100%" stop-color="#5eead4" />
                        </linearGradient>
                    </defs>
                    <rect x="4" y="4" width="56" height="56" rx="18" fill="rgba(4, 20, 42, 0.85)" stroke="url(#crestRing)" stroke-width="2" />
                    <path d="M39 11v12a4.5 4.5 0 0 1-9 0" stroke="#fde047" stroke-width="2.4" stroke-linecap="round" />
                    <circle cx="39" cy="11" r="2.2" fill="#fde047" />
                    <path d="M15 37c5.5-9.5 17.5-12 27.5-6l9-6.5-3 12.5 3 12.5-9-6.5c-10 6-22 3.5-27.5-6Z" fill="url(#crestFish)" />
                    <circle cx="23.5" cy="35.5" r="2.3" fill="#031526" />
                    <circle cx="24.2" cy="34.8" r="0.8" fill="#ffffff" />
                </svg>
                <div>
                    <p class="auth-badge">Deep Sea Arcade</p>
                    <h1 class="auth-title">Fish Catcher</h1>
                </div>
            </header>

            <h2 class="auth-hero-tagline">
                Master the Deep. Ride Real Ocean Tides.
            </h2>
            <p class="auth-hero-copy">
                Command your research vessel across real-world marine zones, hook rare abyssal species, and solve live Golden Oracle puzzles.
            </p>
        </div>

        <div class="hero-feature-list">
            <div class="hero-feature-item">
                <div class="hero-feature-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="icon-md">
                        <path d="M2 12c2-2 4-2 6 0s4 2 6 0 4-2 6 0 2 2 2 2" />
                        <path d="M2 17c2-2 4-2 6 0s4 2 6 0 4-2 6 0 2 2 2 2" />
                        <path d="M12 3v5" />
                    </svg>
                </div>
                <div>
                    <div class="hero-feature-title">Live Marine Weather API</div>
                    <div class="hero-feature-desc">Real wave heights &amp; sea currents from Open-Meteo trigger tide bonuses.</div>
                </div>
            </div>

            <div class="hero-feature-item">
                <div class="hero-feature-icon is-amber">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="icon-md">
                        <path d="m12 3-1.9 5.8a2 2 0 0 1-1.3 1.3L3 12l5.8 1.9a2 2 0 0 1 1.3 1.3L12 21l1.9-5.8a2 2 0 0 1 1.3-1.3L21 12l-5.8-1.9a2 2 0 0 1-1.3-1.3Z" />
                    </svg>
                </div>
                <div>
                    <div class="hero-feature-title">Marc Conrad Oracle API</div>
                    <div class="hero-feature-desc">Catch the glowing Golden Oracle fish for live riddle bonus marks.</div>
                </div>
            </div>

            <div class="hero-feature-item">
                <div class="hero-feature-icon is-emerald">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="icon-md">
                        <path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6" />
                        <path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18" />
                        <path d="M4 22h16" />
                        <path d="M18 2H6v7a6 6 0 0 0 12 0V2Z" />
                    </svg>
                </div>
                <div>
                    <div class="hero-feature-title">18 Sequential Stages</div>
                    <div class="hero-feature-desc">Advance across Easy, Normal, and Hard currents with anti-cheat tracking.</div>
                </div>
            </div>
        </div>
    </aside>

    <!-- Right Sign In Form Panel -->
    <div class="auth-form-pane">
        <h2 class="auth-form-heading">Welcome Back, Hunter</h2>
        <p class="auth-subtitle">
            Sign in with your Virtual Identity to resume your expedition.
        </p>

        <?php if (!empty($error)): ?>
            <div class="alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if (!empty($message)): ?>
            <div class="alert-success"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <form action="../backend/actions/login_action.php" method="POST" id="loginForm" class="auth-form">
            <div class="form-group">
                <label for="login-identifier" class="form-label">Username or Email</label>
                <div class="input-wrapper">
                    <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2" />
                        <circle cx="12" cy="7" r="4" />
                    </svg>
                    <input
                        id="login-identifier"
                        name="identifier"
                        type="text"
                        placeholder="Enter hunter name or email"
                        required
                        class="glass-input"
                    >
                </div>
            </div>

            <div class="form-group">
                <label for="login-password" class="form-label">Password</label>
                <div class="input-wrapper">
                    <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <rect width="18" height="11" x="3" y="11" rx="2" ry="2" />
                        <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                    </svg>
                    <input
                        id="login-password"
                        name="password"
                        type="password"
                        placeholder="Enter your password"
                        required
                        class="glass-input"
                    >
                    <button
                        type="button"
                        id="togglePasswordBtn"
                        class="toggle-password-btn"
                        aria-label="Toggle password visibility"
                    >
                        <svg id="eyeIcon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="icon-md">
                            <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z" />
                            <circle cx="12" cy="12" r="3" />
                        </svg>
                    </button>
                </div>
            </div>

            <button type="submit" id="submitBtn" class="btn-ocean-primary auth-submit-btn">
                <svg viewBox="0 0 24 24" fill="currentColor" class="icon-md">
                    <path d="M7.5 5.6a1.4 1.4 0 0 1 2.13-1.19l10.2 6.4a1.4 1.4 0 0 1 0 2.38l-10.2 6.4A1.4 1.4 0 0 1 7.5 18.4V5.6Z" />
                </svg>
                <span>Dive In</span>
            </button>
        </form>

        <footer class="auth-footer-text">
            New to the fleet?
            <a href="register.php" class="auth-link">Create Hunter Profile</a>
        </footer>
    </div>
</section>

<script src="js/auth_ui.js"></script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
