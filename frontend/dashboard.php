<?php
/**
 * Main Menu Dashboard View (Catchy Two-Column Command Cockpit)
 * File: frontend/dashboard.php
 * 
 * Demonstrates:
 * - Unified 880px UI Shell matching Leaderboard, Gear & Profile.
 * - Theme D (Virtual Identity): Avatar initials/crest, Rank XP bar, personal stats, & edit shortcut.
 * - Theme C (Interoperability): Fishpedia Encyclopedia modal powered by Wikipedia REST API.
 * - Theme B (Event-Driven Programming): Difficulty switcher & Fishpedia button listeners.
 */

require_once __DIR__ . '/../backend/config/database.php';
requireAuth();

$userId = (int)$_SESSION['user_id'];
$pdo = getDBConnection();

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $userId]);
$user = $stmt->fetch();

if (!$user) {
    header('Location: logout.php');
    exit;
}

$progress  = json_decode($user['progress'], true) ?? getDefaultProgress();
$settings  = json_decode($user['settings'], true) ?? getDefaultSettings();
$savedGame = $user['saved_game'] ? json_decode($user['saved_game'], true) : null;

$activeDifficulty = $settings['difficulty'] ?? ($user['difficulty'] ?? 'Easy');
if (!in_array($activeDifficulty, ['Easy', 'Normal', 'Hard'])) {
    $activeDifficulty = 'Easy';
}

$diffProgress    = $progress[$activeDifficulty] ?? ['currentLevel' => 1, 'completed' => []];
$currentLevel    = (int)$diffProgress['currentLevel'];
$completedLevels = $diffProgress['completed'] ?? [];

$levelTargets = [
    'Easy'   => [350, 500, 650, 850, 1050, 1250],
    'Normal' => [800, 1100, 1400, 1700, 2000, 2300],
    'Hard'   => [1400, 1800, 2150, 2500, 2850, 3200],
];
$currentTargetMarks = $levelTargets[$activeDifficulty][$currentLevel - 1] ?? 500;
$allCleared = (count($completedLevels) >= 6);
$rankInfo = getHunterRankInfo((int)$user['score']);

$difficultyMeta = [
    'Easy'   => ['time' => '1.5m', 'speed' => 'Slow',    'desc' => 'Calm reef, zero jellyfish.'],
    'Normal' => ['time' => '1m',   'speed' => 'Average', 'desc' => 'Balanced + 1 jellyfish.'],
    'Hard'   => ['time' => '30s',  'speed' => 'Fast',    'desc' => '2x score + 2 jellyfish.'],
];

$pageTitle = 'Hunter’s Hub - Fish Catcher';
$activeNav = 'dashboard';
require_once __DIR__ . '/includes/header.php';
?>

<article class="glass-panel animate-modal-enter unified-shell">
    <div class="top-glow-line"></div>

    <?php require_once __DIR__ . '/includes/nav.php'; ?>

    <div class="cockpit-grid">
        <!-- LEFT COLUMN: MISSION COMMAND & LEVEL PATH -->
        <section class="cockpit-col">
            <!-- Catchy Active Stage Banner -->
            <div class="mission-banner-card">
                <div>
                    <p class="mission-banner-eyebrow">Active Expedition</p>
                    <h1 class="mission-banner-title">
                        <?= htmlspecialchars($activeDifficulty) ?> · Level <?= $currentLevel ?> of 6
                    </h1>
                </div>
                <div class="mission-target-pill">
                    <span class="mission-target-label">Level Goal</span>
                    <span class="mission-target-num font-mono tabular-nums"><?= number_format($currentTargetMarks) ?> pts</span>
                </div>
            </div>

            <!-- Difficulty Current Cards -->
            <div>
                <h2 class="hub-section-title">Select Difficulty</h2>
                <div class="difficulty-grid">
                    <?php foreach (['Easy', 'Normal', 'Hard'] as $diff): ?>
                        <?php
                            $isSelected = ($activeDifficulty === $diff);
                            $meta = $difficultyMeta[$diff];
                        ?>
                        <button
                            type="button"
                            class="difficulty-card diff-card <?= $isSelected ? 'selected active-' . $diff : '' ?>"
                            data-difficulty="<?= $diff ?>"
                        >
                            <div class="diff-header">
                                <span class="diff-name"><?= $diff ?></span>
                                <span class="diff-time"><?= $meta['time'] ?></span>
                            </div>
                            <div class="diff-badge"><?= $meta['speed'] ?></div>
                            <p class="diff-desc"><?= $meta['desc'] ?></p>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Sequential Level Progress Track -->
            <div class="glass-subcard hub-progress-card">
                <div class="hub-progress-header">
                    <span class="hub-progress-title"><?= $activeDifficulty ?> Stage Progression</span>
                    <span class="hub-progress-target tabular-nums">
                        <?= count($completedLevels) ?> / 6 Cleared
                    </span>
                </div>

                <div class="level-track">
                    <?php for ($lvl = 1; $lvl <= 6; $lvl++): ?>
                        <?php
                            $isCompleted = in_array($lvl, $completedLevels);
                            $isCurrent   = ($lvl === $currentLevel);
                            $isLocked    = ($lvl > $currentLevel && !$isCompleted);

                            $stepClass = 'locked';
                            if ($isCompleted) $stepClass = 'completed';
                            elseif ($isCurrent) $stepClass = 'current';
                        ?>
                        <div class="level-step <?= $stepClass ?>" title="Level <?= $lvl ?>">
                            <?php if ($isCompleted): ?>
                                <span>✓ <?= $lvl ?></span>
                            <?php elseif ($isLocked): ?>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="icon-sm">
                                    <rect width="18" height="11" x="3" y="11" rx="2" ry="2" />
                                    <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                                </svg>
                                <span><?= $lvl ?></span>
                            <?php else: ?>
                                <span>Lv.<?= $lvl ?></span>
                            <?php endif; ?>
                        </div>
                    <?php endfor; ?>
                </div>

                <p class="hub-progress-desc">
                    <?= $allCleared ? "Master Rank Unlocked! All 6 levels cleared on {$activeDifficulty}!" : "Clear each stage in sequence to advance. Catch the glowing Golden Fish for +200 Quiz marks!" ?>
                </p>
            </div>

            <!-- Launch Mission CTA -->
            <nav class="hub-actions">
                <?php if ($savedGame && ($savedGame['difficulty'] ?? '') === $activeDifficulty): ?>
                    <a href="game.php?resume=1" id="resumeMissionBtn" class="btn-ocean-primary hub-btn-resume">
                        <span class="btn-text-row">
                            <svg viewBox="0 0 24 24" fill="currentColor" class="icon-lg">
                                <polygon points="5 3 19 12 5 21 5 3" />
                            </svg>
                            <span>Resume Level <?= (int)$savedGame['level'] ?></span>
                        </span>
                        <span class="btn-subtext">
                            <?= number_format((int)$savedGame['score']) ?> marks · <?= (int)$savedGame['timeLeft'] ?>s left
                        </span>
                    </a>

                    <a href="game.php?fresh=1" id="startFreshBtn" class="btn-ocean-secondary hub-btn-restart">
                        <span>Start Fresh Level <?= $currentLevel ?></span>
                    </a>
                <?php else: ?>
                    <a href="game.php" id="startMissionBtn" class="btn-ocean-primary hub-btn-start">
                        <svg viewBox="0 0 24 24" fill="currentColor" class="icon-lg">
                            <polygon points="5 3 19 12 5 21 5 3" />
                        </svg>
                        <span>Start Mission · Level <?= $currentLevel ?></span>
                    </a>
                <?php endif; ?>
            </nav>
        </section>

        <!-- RIGHT COLUMN: HUNTER IDENTITY & FISHPEDIA INTEL -->
        <aside class="cockpit-col">
            <!-- Virtual Identity & Rank Card -->
            <div class="hunter-id-card">
                <div class="hunter-id-top">
                    <div class="hub-user-wrapper">
                        <div class="profile-avatar-badge font-display">
                            <?= htmlspecialchars(strtoupper(substr($user['name'], 0, 2))) ?>
                        </div>
                        <div class="hub-user-meta">
                            <div class="hub-username"><?= htmlspecialchars($user['name']) ?></div>
                            <p class="hub-user-stats"><?= htmlspecialchars($rankInfo['title']) ?> · <?= htmlspecialchars(ucfirst($settings['lureStyle'] ?? 'biolum')) ?> Lure</p>
                        </div>
                    </div>
                    <a href="profile.php" class="hunter-edit-link">Edit Profile</a>
                </div>

                <div class="rank-progress-wrap">
                    <div class="rank-progress-top">
                        <span>Rank XP</span>
                        <span><?= $rankInfo['next'] !== null ? number_format((int)$user['score']) . ' / ' . number_format($rankInfo['next']) : 'MAX RANK' ?></span>
                    </div>
                    <div class="progress-bar-track">
                        <div id="rankProgressFill" class="progress-bar-fill"></div>
                    </div>
                </div>

                <div class="hub-stat-grid-2x2">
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
                    <div class="hub-stat-tile">
                        <div class="hub-stat-label">Audio</div>
                        <div class="hub-stat-value is-amber"><?= ($settings['music'] ?? true) ? 'ON' : 'MUTED' ?></div>
                    </div>
                </div>
            </div>

            <!-- Interactive Fishpedia Encyclopedia API Card -->
            <div class="fishpedia-promo-card">
                <div class="fishpedia-promo-head">
                    <div class="hero-feature-icon is-amber">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="icon-md">
                            <circle cx="12" cy="12" r="10" />
                            <line x1="12" y1="16" x2="12" y2="12" />
                            <line x1="12" y1="8" x2="12.01" y2="8" />
                        </svg>
                    </div>
                    <div>
                        <div class="fishpedia-promo-title">Ocean Fishpedia API</div>
                        <span class="telemetry-source-pill is-live">WIKIPEDIA REST API</span>
                    </div>
                </div>
                <p class="fishpedia-promo-desc">
                    Check all 7 ocean species, see their exact mark values, and view real marine photos &amp; facts before you cast your line!
                </p>
                <button type="button" id="hubFishpediaBtn" class="btn-ocean-secondary hub-btn-nav">
                    <span>Open Fishpedia Details</span>
                </button>
            </div>
        </aside>
    </div>
</article>

<?php require_once __DIR__ . '/includes/fishpedia_modal.php'; ?>

<script src="js/fish_config.js"></script>
<script src="js/fishpedia.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const rankFill = document.getElementById('rankProgressFill');
    if (rankFill) {
        rankFill.style.width = '<?= (int)$rankInfo['percent'] ?>%';
    }

    document.getElementById('hubFishpediaBtn')?.addEventListener('click', () => {
        if (window.soundEngine) {
            window.soundEngine.ensureContext();
            window.soundEngine.playClick();
        }
        if (window.FishpediaController) {
            window.FishpediaController.open();
        }
    });

    const diffButtons = document.querySelectorAll('.difficulty-card, .diff-card');
    diffButtons.forEach((btn) => {
        btn.addEventListener('click', async () => {
            if (window.soundEngine) {
                window.soundEngine.ensureContext();
                window.soundEngine.playClick();
            }
            const targetDiff = btn.getAttribute('data-difficulty');
            diffButtons.forEach((b) => b.classList.remove('selected', 'active-Easy', 'active-Normal', 'active-Hard'));
            btn.classList.add('selected', 'active-' + targetDiff);

            try {
                const response = await fetch('../backend/actions/update_settings.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ difficulty: targetDiff })
                });
                const data = await response.json();
                if (data.success) {
                    window.location.reload();
                }
            } catch (err) {
                console.error('Failed to update difficulty:', err);
            }
        });
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
