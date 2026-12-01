<?php
/**
 * Main Menu Dashboard View (Clean Modern Hunter's Hub)
 * File: frontend/dashboard.php
 * 
 * Demonstrates:
 * - Theme D (Virtual Identity): Personal stats, rank progress, sequential levels 1-6.
 * - Theme C (Interoperability): Fishpedia Encyclopedia modal powered by Wikipedia REST API.
 * - Theme B (Event-Driven Programming): Difficulty switcher & Fishpedia button listeners.
 * - Theme A (Low Coupling): Zero inline CSS; shared nav.php & fishpedia_modal.php includes.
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
    'Easy'   => ['time' => '1.5m', 'speed' => 'Slow',    'desc' => 'Calm reef, zero jellyfish, friendly targets.'],
    'Normal' => ['time' => '1m',   'speed' => 'Average', 'desc' => 'Balanced speed with 1 electric jellyfish.'],
    'Hard'   => ['time' => '30s',  'speed' => 'Fast',    'desc' => '2x score multiplier & 2 jellyfish hazards.'],
];

$pageTitle = 'Hunter’s Hub - Fish Catcher';
$activeNav = 'dashboard';
require_once __DIR__ . '/includes/header.php';
?>

<article class="glass-panel animate-modal-enter hub-card">
    <div class="top-glow-line"></div>

    <?php require_once __DIR__ . '/includes/nav.php'; ?>

    <!-- Virtual Identity & Rank Header -->
    <header class="hub-header">
        <div class="hub-user-wrapper">
            <svg viewBox="0 0 64 64" fill="none" class="hub-crest-svg" aria-hidden="true">
                <defs>
                    <linearGradient id="hubRing" x1="8" y1="8" x2="56" y2="56" gradientUnits="userSpaceOnUse">
                        <stop offset="0%" stop-color="#67e8f9" />
                        <stop offset="50%" stop-color="#0ea5e9" />
                        <stop offset="100%" stop-color="#2dd4bf" />
                    </linearGradient>
                    <linearGradient id="hubFish" x1="16" y1="24" x2="48" y2="44" gradientUnits="userSpaceOnUse">
                        <stop offset="0%" stop-color="#38bdf8" />
                        <stop offset="60%" stop-color="#06b6d4" />
                        <stop offset="100%" stop-color="#5eead4" />
                    </linearGradient>
                </defs>
                <rect x="4" y="4" width="56" height="56" rx="16" fill="rgba(4, 20, 42, 0.85)" stroke="url(#hubRing)" stroke-width="2" />
                <path d="M15 37c5.5-9.5 17.5-12 27.5-6l9-6.5-3 12.5 3 12.5-9-6.5c-10 6-22 3.5-27.5-6Z" fill="url(#hubFish)" />
                <circle cx="23.5" cy="35.5" r="2.3" fill="#031526" />
                <circle cx="24.2" cy="34.8" r="0.8" fill="#ffffff" />
            </svg>
            <div class="hub-user-meta">
                <h1 class="hub-username"><?= htmlspecialchars($user['name']) ?></h1>
                <p class="hub-user-stats">
                    <?= htmlspecialchars($rankInfo['title']) ?> · Lure: <?= htmlspecialchars(ucfirst($settings['lureStyle'] ?? 'biolum')) ?>
                </p>
            </div>
        </div>

        <button type="button" id="hubFishpediaBtn" class="btn-ocean-secondary hub-logout-btn">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="icon-sm icon-amber">
                <circle cx="12" cy="12" r="10" />
                <line x1="12" y1="16" x2="12" y2="12" />
                <line x1="12" y1="8" x2="12.01" y2="8" />
            </svg>
            <span>Fishpedia API</span>
        </button>
    </header>

    <!-- Player Stat Summary Tiles -->
    <div class="hub-stat-strip">
        <div class="hub-stat-tile">
            <div class="hub-stat-label">Best Score</div>
            <div class="hub-stat-value is-cyan font-mono tabular-nums"><?= number_format((int)$user['score']) ?></div>
        </div>
        <div class="hub-stat-tile">
            <div class="hub-stat-label">Total Catches</div>
            <div class="hub-stat-value is-emerald font-mono tabular-nums"><?= number_format((int)$user['total_catches']) ?></div>
        </div>
        <div class="hub-stat-tile">
            <div class="hub-stat-label">Games Run</div>
            <div class="hub-stat-value font-mono tabular-nums"><?= number_format((int)$user['games_played']) ?></div>
        </div>
        <div class="hub-stat-tile">
            <div class="hub-stat-label">Level Goal</div>
            <div class="hub-stat-value is-amber font-mono tabular-nums"><?= number_format($currentTargetMarks) ?></div>
        </div>
    </div>

    <!-- Rank Progress Bar -->
    <div class="rank-progress-wrap">
        <div class="rank-progress-top">
            <span>Rank: <strong><?= htmlspecialchars($rankInfo['title']) ?></strong></span>
            <span>
                <?= $rankInfo['next'] !== null ? number_format((int)$user['score']) . ' / ' . number_format($rankInfo['next']) . ' pts' : 'MAX RANK' ?>
            </span>
        </div>
        <div class="progress-bar-track">
            <div id="rankProgressFill" class="progress-bar-fill"></div>
        </div>
    </div>

    <!-- Difficulty Current Selection -->
    <section class="hub-section">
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
                    <div class="diff-badge">Speed: <?= $meta['speed'] ?></div>
                    <p class="diff-desc"><?= $meta['desc'] ?></p>
                </button>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Sequential Level Track (Levels 1 - 6) -->
    <section class="glass-subcard hub-progress-card">
        <div class="hub-progress-header">
            <span class="hub-progress-title"><?= $activeDifficulty ?> Levels (1 – 6)</span>
            <span class="hub-progress-target tabular-nums">
                Target: <?= number_format($currentTargetMarks) ?> marks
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
                        <span>✓ Lv.<?= $lvl ?></span>
                    <?php elseif ($isLocked): ?>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="icon-sm">
                            <rect width="18" height="11" x="3" y="11" rx="2" ry="2" />
                            <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                        </svg>
                        <span><?= $lvl ?></span>
                    <?php else: ?>
                        <span>Lv. <?= $lvl ?></span>
                    <?php endif; ?>
                </div>
            <?php endfor; ?>
        </div>

        <p class="hub-progress-desc">
            <?php if ($allCleared): ?>
                Master Rank Achieved! All 6 levels cleared on <?= $activeDifficulty ?>!
            <?php else: ?>
                Catch fish and hit the glowing Golden Special Fish to unlock +200 Quiz Marks!
            <?php endif; ?>
        </p>
    </section>

    <!-- Launch Actions -->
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
                    <?= number_format((int)$savedGame['score']) ?> marks · <?= (int)$savedGame['timeLeft'] ?>s remaining
                </span>
            </a>

            <a href="game.php?fresh=1" id="startFreshBtn" class="btn-ocean-secondary hub-btn-restart">
                <span>Restart Fresh Level <?= $currentLevel ?></span>
            </a>
        <?php else: ?>
            <a href="game.php" id="startMissionBtn" class="btn-ocean-primary hub-btn-start">
                <svg viewBox="0 0 24 24" fill="currentColor" class="icon-lg">
                    <polygon points="5 3 19 12 5 21 5 3" />
                </svg>
                <span>Start Mission · Level <?= $currentLevel ?> (<?= $activeDifficulty ?>)</span>
            </a>
        <?php endif; ?>
    </nav>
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
