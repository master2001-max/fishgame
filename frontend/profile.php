<?php
/**
 * Hunter Profile & Account Security View
 * File: frontend/profile.php
 * 
 * Demonstrates:
 * - Theme D (Virtual Identity): Allows the logged-in player to rename their Hunter Identity
 *   and rotate their password securely with bcrypt verification.
 * - Theme B (Event-Driven Programming): Async fetch() form listeners with instant UI feedback.
 * - Theme A (Low Coupling): Styled within the unified 880px shell using style.css (Zero inline CSS).
 */

require_once __DIR__ . '/../backend/config/database.php';
requireAuth();

$userId = (int)$_SESSION['user_id'];
$pdo = getDBConnection();

$stmt = $pdo->prepare("SELECT id, name, email, score, total_catches, games_played, created_at FROM users WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $userId]);
$user = $stmt->fetch();

if (!$user) {
    header('Location: logout.php');
    exit;
}

$rankInfo = getHunterRankInfo((int)$user['score']);
$pageTitle = 'Profile & Security - Fish Catcher';
$activeNav = 'profile';
require_once __DIR__ . '/includes/header.php';
?>

<article class="glass-panel animate-modal-enter unified-shell">
    <div class="top-glow-line"></div>

    <?php require_once __DIR__ . '/includes/nav.php'; ?>

    <header class="shell-page-header">
        <div class="shell-title-group">
            <div class="profile-avatar-badge font-display">
                <?= htmlspecialchars(strtoupper(substr($user['name'], 0, 2))) ?>
            </div>
            <div>
                <p class="auth-badge">Virtual Identity</p>
                <h1 class="shell-page-title">Profile &amp; Security</h1>
            </div>
        </div>

        <div class="hud-pill">
            <?= htmlspecialchars($rankInfo['title']) ?> · <?= htmlspecialchars($user['email']) ?>
        </div>
    </header>

    <div class="profile-two-col">
        <!-- Card 1: Change Hunter Name -->
        <section class="glass-subcard profile-card">
            <div class="profile-card-head">
                <div class="hero-feature-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="icon-md">
                        <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2" />
                        <circle cx="12" cy="7" r="4" />
                    </svg>
                </div>
                <div>
                    <h2 class="profile-card-title">Hunter Identity Name</h2>
                    <p class="profile-card-sub">Displayed on the Hub and Top Hunters Leaderboard.</p>
                </div>
            </div>

            <div id="nameAlert" class="profile-alert"></div>

            <form id="nameForm" class="auth-form">
                <div class="form-group">
                    <label for="hunterNameInput" class="form-label">New Hunter Name</label>
                    <div class="input-wrapper">
                        <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path d="M12 20h9" />
                            <path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z" />
                        </svg>
                        <input
                            id="hunterNameInput"
                            type="text"
                            value="<?= htmlspecialchars($user['name']) ?>"
                            minlength="2"
                            maxlength="32"
                            required
                            class="glass-input"
                        >
                    </div>
                </div>

                <div class="form-group">
                    <label for="emailReadonly" class="form-label">Registered Email</label>
                    <div class="input-wrapper">
                        <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <rect width="20" height="16" x="2" y="4" rx="2" />
                            <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7" />
                        </svg>
                        <input id="emailReadonly" type="email" value="<?= htmlspecialchars($user['email']) ?>" disabled class="glass-input input-disabled">
                    </div>
                </div>

                <button type="submit" id="saveNameBtn" class="btn-ocean-primary profile-submit-btn">
                    <span>Save Hunter Name</span>
                </button>
            </form>
        </section>

        <!-- Card 2: Change Password -->
        <section class="glass-subcard profile-card">
            <div class="profile-card-head">
                <div class="hero-feature-icon is-amber">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="icon-md">
                        <rect width="18" height="11" x="3" y="11" rx="2" ry="2" />
                        <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                    </svg>
                </div>
                <div>
                    <h2 class="profile-card-title">Update Password</h2>
                    <p class="profile-card-sub">Encrypted using bcrypt hashing via PHP PDO.</p>
                </div>
            </div>

            <div id="passAlert" class="profile-alert"></div>

            <form id="passwordForm" class="auth-form">
                <div class="form-group">
                    <label for="currentPasswordInput" class="form-label">Current Password</label>
                    <div class="input-wrapper">
                        <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <rect width="18" height="11" x="3" y="11" rx="2" ry="2" />
                            <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                        </svg>
                        <input id="currentPasswordInput" type="password" placeholder="Enter current password" required class="glass-input">
                    </div>
                </div>

                <div class="form-group">
                    <label for="newPasswordInput" class="form-label">New Password</label>
                    <div class="input-wrapper">
                        <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.778 7.778 5.5 5.5 0 0 1 7.777-7.777zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4" />
                        </svg>
                        <input id="newPasswordInput" type="password" placeholder="Minimum 6 characters" minlength="6" required class="glass-input">
                    </div>
                </div>

                <div class="form-group">
                    <label for="confirmPasswordInput" class="form-label">Confirm New Password</label>
                    <div class="input-wrapper">
                        <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <polyline points="20 6 9 17 4 12" />
                        </svg>
                        <input id="confirmPasswordInput" type="password" placeholder="Re-enter new password" minlength="6" required class="glass-input">
                    </div>
                </div>

                <button type="submit" id="savePassBtn" class="btn-ocean-primary profile-submit-btn">
                    <span>Change Password</span>
                </button>
            </form>
        </section>
    </div>
</article>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const showFeedback = (el, message, isSuccess) => {
        el.style.display = 'block';
        el.className = `profile-alert ${isSuccess ? 'alert-success' : 'alert-error'}`;
        el.textContent = message;
    };

    const nameForm = document.getElementById('nameForm');
    const nameAlert = document.getElementById('nameAlert');
    const avatarBadge = document.querySelector('.profile-avatar-badge');

    nameForm?.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (window.soundEngine) window.soundEngine.playClick();
        const newName = document.getElementById('hunterNameInput').value.trim();

        try {
            const res = await fetch('../backend/actions/update_profile.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'update_name', name: newName })
            });
            const data = await res.json();
            if (data.success) {
                showFeedback(nameAlert, data.message, true);
                if (avatarBadge) avatarBadge.textContent = data.name.slice(0, 2).toUpperCase();
            } else {
                showFeedback(nameAlert, data.error || 'Could not update name.', false);
            }
        } catch (err) {
            showFeedback(nameAlert, 'Connection error updating hunter name.', false);
        }
    });

    const passwordForm = document.getElementById('passwordForm');
    const passAlert = document.getElementById('passAlert');

    passwordForm?.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (window.soundEngine) window.soundEngine.playClick();

        const currentPassword = document.getElementById('currentPasswordInput').value;
        const newPassword = document.getElementById('newPasswordInput').value;
        const confirmPassword = document.getElementById('confirmPasswordInput').value;

        try {
            const res = await fetch('../backend/actions/update_profile.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'update_password',
                    currentPassword,
                    newPassword,
                    confirmPassword
                })
            });
            const data = await res.json();
            if (data.success) {
                showFeedback(passAlert, data.message, true);
                passwordForm.reset();
            } else {
                showFeedback(passAlert, data.error || 'Could not change password.', false);
            }
        } catch (err) {
            showFeedback(passAlert, 'Connection error updating password.', false);
        }
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
