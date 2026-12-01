<?php
/**
 * Hunter Registration View (Next-Level Hero Showcase + Virtual Identity Enrollment)
 * File: frontend/register.php
 * 
 * Demonstrates:
 * - Theme D (Virtual Identity): Secure enrollment with bcrypt password hashing.
 * - Theme A (Low Coupling): Styled via css/style.css & shared auth_ui.js.
 */

require_once __DIR__ . '/../backend/config/database.php';

if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$pageTitle = 'Enlist as Hunter - Fish Catcher Arcade';
$error = $_GET['error'] ?? '';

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
                    <p class="auth-badge">Enlist Today</p>
                    <h1 class="auth-title">Become a Hunter</h1>
                </div>
            </header>

            <h2 class="auth-hero-tagline">
                Chart Your Own Oceanic Legacy.
            </h2>
            <p class="auth-hero-copy">
                Create your personal Virtual Identity to track high scores, unlock levels 1 through 6, customize glowing lures, and climb the Top Hunters leaderboard.
            </p>
        </div>

        <div class="hero-feature-list">
            <div class="hero-feature-item">
                <div class="hero-feature-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="icon-md">
                        <rect width="18" height="11" x="3" y="11" rx="2" ry="2" />
                        <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                    </svg>
                </div>
                <div>
                    <div class="hero-feature-title">Bcrypt Encrypted Identity</div>
                    <div class="hero-feature-desc">Your credentials are protected with PHP password_hash() &amp; prepared PDO SQL.</div>
                </div>
            </div>

            <div class="hero-feature-item">
                <div class="hero-feature-icon is-emerald">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="icon-md">
                        <circle cx="12" cy="12" r="10" />
                        <path d="m9 12 2 2 4-4" />
                    </svg>
                </div>
                <div>
                    <div class="hero-feature-title">Cloud-Safe Progress &amp; Gear</div>
                    <div class="hero-feature-desc">Save mid-game runs automatically and customize lures &amp; marine zones.</div>
                </div>
            </div>
        </div>
    </aside>

    <!-- Right Registration Form Panel -->
    <div class="auth-form-pane">
        <h2 class="auth-form-heading">Create Hunter Profile</h2>
        <p class="auth-subtitle">
            Register to save progress and compete worldwide.
        </p>

        <?php if (!empty($error)): ?>
            <div class="alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form action="../backend/actions/register_action.php" method="POST" id="registerForm" class="auth-form">
            <div class="form-group">
                <label for="register-username" class="form-label">Hunter Name</label>
                <div class="input-wrapper">
                    <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2" />
                        <circle cx="12" cy="7" r="4" />
                    </svg>
                    <input
                        id="register-username"
                        name="name"
                        type="text"
                        placeholder="Choose a unique hunter name"
                        required
                        minlength="2"
                        maxlength="32"
                        class="glass-input"
                    >
                </div>
            </div>

            <div class="form-group">
                <label for="register-email" class="form-label">Email Address</label>
                <div class="input-wrapper">
                    <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <rect width="20" height="16" x="2" y="4" rx="2" />
                        <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7" />
                    </svg>
                    <input
                        id="register-email"
                        name="email"
                        type="email"
                        placeholder="hunter@example.com"
                        required
                        class="glass-input"
                    >
                </div>
            </div>

            <div class="form-group">
                <label for="register-password" class="form-label">Password</label>
                <div class="input-wrapper">
                    <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <rect width="18" height="11" x="3" y="11" rx="2" ry="2" />
                        <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                    </svg>
                    <input
                        id="register-password"
                        name="password"
                        type="password"
                        placeholder="Minimum 6 characters"
                        required
                        minlength="6"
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
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon-md">
                    <path d="m12 3-1.9 5.8a2 2 0 0 1-1.3 1.3L3 12l5.8 1.9a2 2 0 0 1 1.3 1.3L12 21l1.9-5.8a2 2 0 0 1 1.3-1.3L21 12l-5.8-1.9a2 2 0 0 1-1.3-1.3Z" />
                </svg>
                <span>Join the Hunt</span>
            </button>
        </form>

        <footer class="auth-footer-text">
            Already registered?
            <a href="login.php" class="auth-link">Sign In</a>
        </footer>
    </div>
</section>

<script src="js/auth_ui.js"></script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
