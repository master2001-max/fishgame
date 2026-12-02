<?php
/**
 * Hunter Profile, Statistics & Account Security View
 * File: frontend/profile.php
 * 
 * Demonstrates:
 * - Unified Vertical Sidebar Lobby Shell.
 * - Houses Best Score, Total Catches, Games Played & Rank Progress (keeping Hub uncluttered).
 * - Clean Single-Column Accordion Dropdowns for Changing Name and Password.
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
$pageTitle = 'Profile & Stats - Fish Catcher';
$activeNav = 'profile';
require_once __DIR__ . '/includes/header.php';
?>

<article class="glass-panel animate-modal-enter lobby-shell">
    <div class="top-glow-line"></div>

    <?php require_once __DIR__ . '/includes/nav.php'; ?>

    <div class="lobby-content">
        <header class="shell-page-header">
            <div class="shell-title-group">
                <div class="profile-avatar-badge font-display">
                    <?= htmlspecialchars(strtoupper(substr($user['name'], 0, 2))) ?>
                </div>
                <div>
                    <p class="auth-badge"><?= htmlspecialchars($rankInfo['title']) ?></p>
                    <h1 id="profileTitleName" class="shell-page-title"><?= htmlspecialchars($user['name']) ?></h1>
                </div>
            </div>
            <div class="hud-pill"><?= htmlspecialchars($user['email']) ?></div>
        </header>

        <!-- Moved Owner Stats & Rank Progress Cleanly Here -->
        <div class="profile-stats-bar">
            <div class="hub-stat-tile">
                <div class="hub-stat-label">Best Score</div>
                <div class="hub-stat-value is-cyan font-mono tabular-nums"><?= number_format((int)$user['score']) ?></div>
            </div>
            <div class="hub-stat-tile">
                <div class="hub-stat-label">Total Catches</div>
                <div class="hub-stat-value is-emerald font-mono tabular-nums"><?= number_format((int)$user['total_catches']) ?></div>
            </div>
            <div class="hub-stat-tile">
                <div class="hub-stat-label">Games Played</div>
                <div class="hub-stat-value font-mono tabular-nums"><?= number_format((int)$user['games_played']) ?></div>
            </div>
        </div>

        <div class="rank-progress-wrap">
            <div class="rank-progress-top">
                <span>Hunter Rank: <strong><?= htmlspecialchars($rankInfo['title']) ?></strong></span>
                <span><?= $rankInfo['next'] !== null ? number_format((int)$user['score']) . ' / ' . number_format($rankInfo['next']) . ' pts' : 'MAX RANK' ?></span>
            </div>
            <div class="progress-bar-track">
                <div id="rankProgressFill" class="progress-bar-fill"></div>
            </div>
        </div>

        <!-- Single-Column Dropdown Accordions for Name & Password -->
        <div class="accordion-stack">
            <!-- Dropdown 1: Change Hunter Name -->
            <details class="accordion-card" open>
                <summary class="accordion-summary">
                    <div class="accordion-title-wrap">
                        <div class="hero-feature-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="icon-md">
                                <path d="M12 20h9" />
                                <path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z" />
                            </svg>
                        </div>
                        <div>
                            <div class="accordion-title">Change Hunter Name</div>
                            <div class="accordion-subtitle">Updates your Virtual Identity &amp; Leaderboard display name</div>
                        </div>
                    </div>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="accordion-chevron">
                        <polyline points="6 9 12 15 18 9" />
                    </svg>
                </summary>

                <div class="accordion-body">
                    <div id="nameAlert" class="profile-alert"></div>
                    <form id="nameForm" class="auth-form">
                        <div class="form-group">
                            <label for="hunterNameInput" class="form-label">New Hunter Name</label>
                            <div class="input-wrapper">
                                <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                    <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2" />
                                    <circle cx="12" cy="7" r="4" />
                                </svg>
                                <input id="hunterNameInput" type="text" value="<?= htmlspecialchars($user['name']) ?>" minlength="2" maxlength="32" required class="glass-input">
                            </div>
                        </div>
                        <button type="submit" class="btn-ocean-primary profile-submit-btn">
                            <span>Save New Name</span>
                        </button>
                    </form>
                </div>
            </details>

            <!-- Dropdown 2: Change Password -->
            <details class="accordion-card">
                <summary class="accordion-summary">
                    <div class="accordion-title-wrap">
                        <div class="hero-feature-icon is-amber">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="icon-md">
                                <rect width="18" height="11" x="3" y="11" rx="2" ry="2" />
                                <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                            </svg>
                        </div>
                        <div>
                            <div class="accordion-title">Change Account Password</div>
                            <div class="accordion-subtitle">Secured with bcrypt encryption via PHP PDO</div>
                        </div>
                    </div>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="accordion-chevron">
                        <polyline points="6 9 12 15 18 9" />
                    </svg>
                </summary>

                <div class="accordion-body">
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

                        <button type="submit" class="btn-ocean-primary profile-submit-btn">
                            <span>Update Password</span>
                        </button>
                    </form>
                </div>
            </details>
        </div>
    </div>
</article>

<script src="js/accordion.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const rankFill = document.getElementById('rankProgressFill');
    if (rankFill) rankFill.style.width = '<?= (int)$rankInfo['percent'] ?>%';

    const showFeedback = (el, message, isSuccess) => {
        el.style.display = 'block';
        el.className = `profile-alert ${isSuccess ? 'alert-success' : 'alert-error'}`;
        el.textContent = message;
    };

    const nameForm = document.getElementById('nameForm');
    const nameAlert = document.getElementById('nameAlert');
    const avatarBadge = document.querySelector('.profile-avatar-badge');
    const titleName = document.getElementById('profileTitleName');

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
                if (titleName) titleName.textContent = data.name;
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
