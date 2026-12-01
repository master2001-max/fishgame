<?php
/**
 * Main Menu Dashboard View (Clean, Uncluttered Hunter's Hub)
 * File: frontend/dashboard.php
 * 
 * Demonstrates:
 * - Vertical Lobby Shell matching Leaderboard, Gear & Profile.
 * - Serene first-impression UI: Natural unframed Hunter illustration, Difficulty & Level track,
 *   Start Mission CTA, and "Know About Fish" (Fishpedia API) button.
 *   (Detailed stats moved cleanly to Profile.)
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
$rankTitle = getHunterRankTitle((int)$user['score']);

$difficultyMeta = [
    'Easy'   => ['time' => '1.5m', 'speed' => 'Slow',    'desc' => 'Calm waters, zero jellyfish.'],
    'Normal' => ['time' => '1m',   'speed' => 'Average', 'desc' => 'Balanced + 1 jellyfish.'],
    'Hard'   => ['time' => '30s',  'speed' => 'Fast',    'desc' => '2x score + 2 jellyfish.'],
];

$pageTitle = 'Hunter’s Hub - Fish Catcher';
$activeNav = 'dashboard';
require_once __DIR__ . '/includes/header.php';
?>

<article class="glass-panel animate-modal-enter lobby-shell">
    <div class="top-glow-line"></div>

    <?php require_once __DIR__ . '/includes/nav.php'; ?>

    <div class="lobby-content">
        <!-- Clean Greeting + Natural Unframed Hunter Character Illustration -->
        <header class="hub-hero-row">
            <div>
                <p class="hub-welcome-eyebrow"><?= htmlspecialchars($rankTitle) ?> · Ready to Sail</p>
                <h1 class="hub-welcome-name">Ahoy, <?= htmlspecialchars($user['name']) ?>!</h1>
                <p class="hub-welcome-rank">
                    Level <?= $currentLevel ?> (<?= htmlspecialchars($activeDifficulty) ?>) · Target Goal: <strong><?= number_format($currentTargetMarks) ?> marks</strong>
                </p>
            </div>

            <!-- Transparent, Unframed Stylized Ocean Hunter Character (Zero Box/Circle Frame) -->
            <div class="hunter-character-wrap" aria-hidden="true">
                <svg viewBox="0 0 180 160" fill="none" class="hunter-character-svg">
                    <defs>
                        <linearGradient id="jacketGrad" x1="55" y1="68" x2="105" y2="145" gradientUnits="userSpaceOnUse">
                            <stop offset="0%" stop-color="#0ea5e9" />
                            <stop offset="100%" stop-color="#0369a1" />
                        </linearGradient>
                        <linearGradient id="capGrad" x1="58" y1="16" x2="104" y2="42" gradientUnits="userSpaceOnUse">
                            <stop offset="0%" stop-color="#22d3ee" />
                            <stop offset="100%" stop-color="#0284c7" />
                        </linearGradient>
                        <linearGradient id="skinGrad" x1="65" y1="32" x2="96" y2="66" gradientUnits="userSpaceOnUse">
                            <stop offset="0%" stop-color="#fde68a" />
                            <stop offset="100%" stop-color="#f59e0b" stop-opacity="0.85" />
                        </linearGradient>
                    </defs>

                    <!-- Subtle Ocean Floor Glow Shadow (No box border) -->
                    <ellipse cx="82" cy="148" rx="44" ry="7" fill="rgba(34, 211, 238, 0.18)" />

                    <!-- Fishing Rod Held Diagonally -->
                    <path d="M98 96 Q132 52 156 20" stroke="#e2e8f0" stroke-width="3.2" stroke-linecap="round" />
                    <!-- Fishing Line & Glowing Lure -->
                    <path d="M156 20 L156 68" stroke="rgba(103, 232, 249, 0.8)" stroke-width="1.4" stroke-dasharray="3 2" />
                    <circle cx="156" cy="72" r="5" fill="#fde047" />
                    <circle cx="156" cy="72" r="10" fill="rgba(253, 224, 71, 0.25)" />
                    <path d="M156 76 A4.5 4.5 0 1 1 151 81" stroke="#fde047" stroke-width="2" stroke-linecap="round" />

                    <!-- Sea Boots & Legs -->
                    <path d="M68 122 L64 144 L75 144 L78 122 Z" fill="#0f172a" />
                    <path d="M86 122 L90 144 L101 144 L96 122 Z" fill="#0f172a" />
                    <rect x="61" y="140" width="16" height="6" rx="3" fill="#22d3ee" />
                    <rect x="88" y="140" width="16" height="6" rx="3" fill="#22d3ee" />

                    <!-- Ocean Hunter Jacket & Tactile Belt -->
                    <path d="M56 76 C56 66 108 66 108 76 L104 124 L60 124 Z" fill="url(#jacketGrad)" />
                    <path d="M72 72 L82 94 L92 72" fill="#082f49" />
                    <rect x="60" y="106" width="44" height="6" rx="2" fill="#fbbf24" />
                    <rect x="78" y="105" width="8" height="8" rx="2" fill="#fef08a" />

                    <!-- Arms Holding the Rod -->
                    <path d="M60 78 Q48 94 64 102" stroke="#38bdf8" stroke-width="10" stroke-linecap="round" />
                    <path d="M104 78 Q114 90 100 96" stroke="#38bdf8" stroke-width="10" stroke-linecap="round" />
                    <circle cx="99" cy="96" r="5" fill="#fde68a" />

                    <!-- Head & Friendly Face -->
                    <circle cx="82" cy="48" r="18" fill="url(#skinGrad)" />
                    <circle cx="76" cy="48" r="2.2" fill="#0f172a" />
                    <circle cx="89" cy="48" r="2.2" fill="#0f172a" />
                    <path d="M77 55 Q82 59 88 55" stroke="#78350f" stroke-width="2" stroke-linecap="round" />

                    <!-- Nautical Cap with Beacon Pin -->
                    <path d="M62 40 C62 24 102 24 102 40 Z" fill="url(#capGrad)" />
                    <path d="M58 39 L112 39" stroke="#67e8f9" stroke-width="4.5" stroke-linecap="round" />
                    <circle cx="82" cy="31" r="3" fill="#fde047" />
                </svg>
            </div>
        </header>

        <!-- Clean Difficulty Selection -->
        <section>
            <h2 class="hub-section-title">Choose Difficulty</h2>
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
        </section>

        <!-- Compact Level Progression Bar -->
        <section class="glass-subcard hub-progress-card">
            <div class="hub-progress-header">
                <span class="hub-progress-title"><?= $activeDifficulty ?> Levels (1 – 6)</span>
                <span class="hub-progress-target tabular-nums">
                    <?= count($completedLevels) ?> / 6 Completed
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
        </section>

        <!-- Primary CTA + Know About Fish (Fishpedia API) -->
        <div class="hub-cta-pair">
            <?php if ($savedGame && ($savedGame['difficulty'] ?? '') === $activeDifficulty): ?>
                <a href="game.php?resume=1" id="resumeMissionBtn" class="btn-ocean-primary hub-btn-resume">
                    <span class="btn-text-row">
                        <svg viewBox="0 0 24 24" fill="currentColor" class="icon-lg">
                            <polygon points="5 3 19 12 5 21 5 3" />
                        </svg>
                        <span>Resume Level <?= (int)$savedGame['level'] ?></span>
                    </span>
                    <span class="btn-subtext">
                        <?= number_format((int)$savedGame['score']) ?> pts · <?= (int)$savedGame['timeLeft'] ?>s left
                    </span>
                </a>
            <?php else: ?>
                <a href="game.php" id="startMissionBtn" class="btn-ocean-primary hub-btn-start">
                    <svg viewBox="0 0 24 24" fill="currentColor" class="icon-lg">
                        <polygon points="5 3 19 12 5 21 5 3" />
                    </svg>
                    <span>Start Mission · Level <?= $currentLevel ?></span>
                </a>
            <?php endif; ?>

            <button type="button" id="hubFishpediaBtn" class="btn-ocean-secondary know-fish-btn">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="icon-md icon-amber">
                    <circle cx="12" cy="12" r="10" />
                    <line x1="12" y1="16" x2="12" y2="12" />
                    <line x1="12" y1="8" x2="12.01" y2="8" />
                </svg>
                <span>Know About Fish</span>
            </button>
        </div>
    </div>
</article>

<?php require_once __DIR__ . '/includes/fishpedia_modal.php'; ?>

<script src="js/fish_config.js"></script>
<script src="js/fishpedia.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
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
