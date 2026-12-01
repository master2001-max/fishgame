<?php
/**
 * Game Arena View (Clean Modern HUD + Short Pre-Match Intro + Fishpedia API)
 * File: frontend/game.php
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

$settings  = json_decode($user['settings'], true) ?? getDefaultSettings();
$progress  = json_decode($user['progress'], true) ?? getDefaultProgress();
$savedGame = $user['saved_game'] ? json_decode($user['saved_game'], true) : null;

$activeDifficulty = $settings['difficulty'] ?? ($user['difficulty'] ?? 'Easy');
if (!in_array($activeDifficulty, ['Easy', 'Normal', 'Hard'])) {
    $activeDifficulty = 'Easy';
}

$diffProgress = $progress[$activeDifficulty] ?? ['currentLevel' => 1, 'completed' => []];
$level = (int)$diffProgress['currentLevel'];

$isFresh  = isset($_GET['fresh']);
$isResume = isset($_GET['resume']);

$resumeSession = null;
if ($isResume && $savedGame && ($savedGame['difficulty'] ?? '') === $activeDifficulty) {
    $resumeSession = $savedGame;
    $level = (int)$savedGame['level'];
} elseif ($isFresh && $savedGame) {
    $clearStmt = $pdo->prepare("UPDATE users SET saved_game = NULL WHERE id = :id");
    $clearStmt->execute([':id' => $userId]);
}

$levelTargets = [
    'Easy'   => [350, 500, 650, 850, 1050, 1250],
    'Normal' => [800, 1100, 1400, 1700, 2000, 2300],
    'Hard'   => [1400, 1800, 2150, 2500, 2850, 3200],
];
$diffDurations = ['Easy' => 90, 'Normal' => 60, 'Hard' => 30];
$targetMarks = $levelTargets[$activeDifficulty][$level - 1] ?? 500;
$durationSec = $diffDurations[$activeDifficulty] ?? 60;

$pageTitle = "Level {$level} ({$activeDifficulty}) - Fish Catcher";
require_once __DIR__ . '/includes/header.php';
?>

<script>
window.GAME_BOOTSTRAP = {
    difficulty: <?= json_encode($activeDifficulty) ?>,
    level: <?= (int)$level ?>,
    targetMarks: <?= (int)$targetMarks ?>,
    settings: <?= json_encode($settings) ?>,
    user: {
        id: <?= (int)$user['id'] ?>,
        name: <?= json_encode($user['name']) ?>,
        score: <?= (int)$user['score'] ?>
    },
    resumeSession: <?= json_encode($resumeSession) ?>
};
</script>

<div class="game-viewport">
    <section class="glass-panel game-panel">
        <div class="top-glow-line"></div>

        <!-- Clean, Spacious HUD Bar -->
        <header class="game-hud">
            <div class="hud-left">
                <button type="button" id="pauseBtn" class="btn-ocean-secondary hud-icon-btn">
                    <svg viewBox="0 0 24 24" fill="currentColor" class="icon-sm icon-cyan">
                        <rect x="6" y="4" width="4.5" height="16" rx="1.5" />
                        <rect x="13.5" y="4" width="4.5" height="16" rx="1.5" />
                    </svg>
                    <span>Pause</span>
                </button>

                <button type="button" id="muteBtn" class="btn-ocean-secondary hud-sound-btn" aria-label="Toggle Audio">
                    <span id="muteIconWrap"></span>
                    <span id="muteLabel" class="hud-sound-text">Audio: ON</span>
                </button>

                <button type="button" id="fishInfoBtn" class="btn-ocean-secondary hud-icon-btn" title="View Fish Names, Marks &amp; Wikipedia Info">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="icon-sm icon-amber">
                        <circle cx="12" cy="12" r="10" />
                        <line x1="12" y1="16" x2="12" y2="12" />
                        <line x1="12" y1="8" x2="12.01" y2="8" />
                    </svg>
                    <span>Fish Info</span>
                </button>
            </div>

            <div class="hud-center">
                <div class="glass-subcard hud-pill">
                    <?= $activeDifficulty ?> · Lv. <?= $level ?>/6
                </div>

                <div class="glass-subcard target-progress-box">
                    <div class="target-progress-header">
                        <span class="target-label">Target</span>
                        <span class="font-mono tabular-nums">
                            <span id="hudScore" class="target-score-current">0</span>
                            <span class="target-score-max"> / <?= number_format($targetMarks) ?></span>
                        </span>
                    </div>
                    <div class="progress-bar-track">
                        <div id="hudProgressBar" class="progress-bar-fill"></div>
                    </div>
                </div>
            </div>

            <div id="hudTimer" class="timer-box font-mono tabular-nums">
                <?= sprintf('%02d:%02d', intdiv($durationSec, 60), $durationSec % 60) ?>
            </div>
        </header>

        <!-- HTML5 Canvas Ocean Arena -->
        <div class="canvas-wrapper">
            <canvas id="gameCanvas" width="880" height="460"></canvas>
            <div id="catchBanner" class="catch-banner">
                Goal: <?= number_format($targetMarks) ?> marks · Mouse or A/D to steer · Click or Space to cast hook
            </div>
        </div>

        <!-- ========================================================
             MODAL 0: SHORT, CRISP PRE-MATCH INTRO
             ======================================================== -->
        <div id="briefingModal" class="modal-overlay">
            <div class="modal-card short-intro-card animate-modal-enter">
                <div class="top-glow-line"></div>

                <p class="auth-badge">Level <?= $level ?> · <?= htmlspecialchars($activeDifficulty) ?></p>
                <h2 class="modal-title intro-title">Ready to Fish!</h2>

                <div id="briefingResumeNote" class="briefing-resume-note"></div>

                <!-- 2 Clean Goal Tiles -->
                <div class="intro-goal-row">
                    <div class="intro-goal-box is-target">
                        <span class="intro-goal-label">Target Marks</span>
                        <strong class="intro-goal-val font-mono"><?= number_format($targetMarks) ?></strong>
                    </div>
                    <div class="intro-goal-box">
                        <span class="intro-goal-label">Time Limit</span>
                        <strong class="intro-goal-val font-mono"><?= $durationSec ?>s</strong>
                    </div>
                </div>

                <!-- 3 Ultra-Short Rules -->
                <ul class="intro-tips-list">
                    <li>
                        <span class="intro-tip-badge is-cyan">1</span>
                        <span>Steer boat (<strong>Mouse</strong> or <strong>A / D</strong>) and drop hook (<strong>Click</strong> or <strong>Space</strong>).</span>
                    </li>
                    <li class="is-gold">
                        <span class="intro-tip-badge is-gold">★</span>
                        <span>Catch the glowing <strong>Golden Special Fish</strong> for a <strong>+200 API Quiz Bonus!</strong></span>
                    </li>
                    <li>
                        <span class="intro-tip-badge is-rose">!</span>
                        <span>Avoid red <strong>Jellyfish</strong> (-marks) and grab golden <strong>Pearls</strong> (+5s time).</span>
                    </li>
                </ul>

                <div class="intro-actions-col">
                    <button type="button" id="startMissionBtn" class="btn-ocean-primary intro-start-btn">
                        <svg viewBox="0 0 24 24" fill="currentColor" class="icon-lg">
                            <polygon points="5 3 19 12 5 21 5 3" />
                        </svg>
                        <span id="startMissionBtnText">Start Hunt!</span>
                    </button>

                    <button type="button" id="introFishInfoBtn" class="btn-ocean-secondary intro-fishpedia-btn">
                        <span>View Fish Names &amp; Details (Fishpedia API)</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- ========================================================
             MODAL 1: POLISHED IN-GAME PAUSE MENU
             ======================================================== -->
        <div id="pauseModal" class="modal-overlay">
            <div class="modal-card pause-modal-card animate-modal-enter">
                <div class="top-glow-line"></div>
                <div class="modal-icon-circle modal-icon-pause">
                    <svg viewBox="0 0 24 24" fill="currentColor" class="icon-xl">
                        <rect x="6" y="4" width="4.5" height="16" rx="1.5" />
                        <rect x="13.5" y="4" width="4.5" height="16" rx="1.5" />
                    </svg>
                </div>
                <h2 class="modal-title">Expedition Paused</h2>
                <p class="modal-subtitle"><?= htmlspecialchars($activeDifficulty) ?> · Level <?= $level ?>/6</p>

                <!-- Live Mission Snapshot -->
                <div class="pause-stats-strip">
                    <div class="pause-stat-box">
                        <div class="stat-tile-label">Marks</div>
                        <div id="pauseScoreVal" class="font-mono stat-tile-val icon-cyan">0 / <?= number_format($targetMarks) ?></div>
                    </div>
                    <div class="pause-stat-box">
                        <div class="stat-tile-label">Time Left</div>
                        <div id="pauseTimeVal" class="font-mono stat-tile-val">00:00</div>
                    </div>
                    <div class="pause-stat-box">
                        <div class="stat-tile-label">Catches</div>
                        <div id="pauseCatchesVal" class="font-mono stat-tile-val icon-emerald">0</div>
                    </div>
                </div>

                <!-- Quick Audio Switches -->
                <div class="pause-audio-row">
                    <label class="pause-audio-toggle">
                        <span>Music</span>
                        <span class="switch">
                            <input type="checkbox" id="pauseMusicToggle">
                            <span class="slider"></span>
                        </span>
                    </label>
                    <label class="pause-audio-toggle">
                        <span>SFX</span>
                        <span class="switch">
                            <input type="checkbox" id="pauseSfxToggle">
                            <span class="slider"></span>
                        </span>
                    </label>
                </div>

                <div class="modal-btn-stack">
                    <button type="button" id="resumeMissionBtn" class="btn-ocean-primary hub-btn-nav">
                        <svg viewBox="0 0 24 24" fill="currentColor" class="icon-md">
                            <path d="M7.5 5.6a1.4 1.4 0 0 1 2.13-1.19l10.2 6.4a1.4 1.4 0 0 1 0 2.38l-10.2 6.4A1.4 1.4 0 0 1 7.5 18.4V5.6Z" />
                        </svg>
                        <span>Resume Hunt</span>
                    </button>

                    <div class="pause-btn-grid">
                        <button type="button" id="restartMissionBtn" class="btn-ocean-secondary hub-btn-nav">
                            <span>Restart</span>
                        </button>
                        <button type="button" id="pauseFishInfoBtn" class="btn-ocean-secondary hub-btn-nav">
                            <span>Fishpedia</span>
                        </button>
                    </div>

                    <div class="pause-btn-grid">
                        <a href="gear.php" class="btn-ocean-secondary hub-btn-nav">
                            <span>Gear Rig</span>
                        </a>
                        <button type="button" id="saveAndExitBtn" class="btn-danger hub-btn-nav">
                            <span>Save &amp; Hub</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- ========================================================
             MODAL 2: MARC CONRAD FISH API ORACLE QUIZ MODAL
             ======================================================== -->
        <div id="oracleModal" class="modal-overlay">
            <div class="modal-card oracle-modal-card animate-modal-enter">
                <div class="top-glow-amber"></div>
                <div class="modal-header-row">
                    <div class="oracle-badge-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="icon-lg icon-amber">
                            <path d="m12 3-1.9 5.8a2 2 0 0 1-1.3 1.3L3 12l5.8 1.9a2 2 0 0 1 1.3 1.3L12 21l1.9-5.8a2 2 0 0 1 1.3-1.3L21 12l-5.8-1.9a2 2 0 0 1-1.3-1.3Z" />
                        </svg>
                    </div>
                    <h2 class="oracle-modal-title">Special Fish Quiz!</h2>
                </div>
                <p class="oracle-modal-subtitle">
                    Count the fish below to win <strong>+200 Bonus Marks</strong> (Dr. Marc Conrad API)!
                </p>

                <div id="oracleLoading" class="oracle-loading-box">
                    <div class="animate-spin oracle-spinner"></div>
                    <span class="oracle-loading-text">Loading puzzle from Marc Conrad API...</span>
                </div>

                <div id="oracleContent" class="oracle-content-wrapper">
                    <div class="aquarium-frame">
                        <img id="oracleImage" src="" alt="Fish Counting Riddle">
                    </div>

                    <div id="oracleResultBanner" class="oracle-result-banner">
                        <div id="oracleResultTitle" class="oracle-result-title"></div>
                        <div id="oracleResultMessage" class="oracle-result-message"></div>
                    </div>

                    <form id="oracleForm" class="oracle-form-wrapper">
                        <label for="oracleAnswerInput" class="oracle-question-label">
                            How many fish do you see? (0 - 9)
                        </label>
                        <div class="oracle-input-row">
                            <input id="oracleAnswerInput" type="number" min="0" max="9" step="1" required placeholder="0-9" autocomplete="off">
                            <button type="submit" id="oracleSubmitBtn" class="oracle-submit-btn">Submit</button>
                        </div>
                    </form>
                </div>

                <div class="oracle-footer-btn-row">
                    <button type="button" id="closeOracleBtn" class="btn-ocean-secondary hub-logout-btn">Continue Fishing</button>
                </div>
            </div>
        </div>

        <!-- ========================================================
             MODAL 3: LEVEL COMPLETE / TIME'S UP OUTCOME MODAL
             ======================================================== -->
        <div id="outcomeModal" class="modal-overlay">
            <div class="modal-card animate-modal-enter">
                <div class="top-glow-line"></div>
                <div id="highScorePill" class="high-score-pill"><span>New Personal Best!</span></div>
                <div id="outcomeIconCircle" class="modal-icon-circle"></div>
                <h2 id="outcomeTitle" class="modal-title"></h2>
                <p id="outcomeSubtitle" class="modal-subtitle"></p>

                <div class="glass-subcard collected-marks-card">
                    <div class="collected-marks-label">Marks Collected</div>
                    <div class="font-mono tabular-nums collected-marks-val">
                        <span id="outcomeScoreVal">0</span>
                        <span class="collected-marks-target"> / <?= number_format($targetMarks) ?></span>
                    </div>
                    <div id="outcomeShortfallMsg" class="shortfall-msg"></div>
                </div>

                <div class="stats-two-col">
                    <div class="glass-subcard stat-tile">
                        <div class="stat-tile-label">Time Left</div>
                        <div id="outcomeTimeLeftVal" class="font-mono tabular-nums stat-tile-val">00:00</div>
                    </div>
                    <div class="glass-subcard stat-tile">
                        <div class="stat-tile-label">Catches</div>
                        <div id="outcomeCatchesVal" class="font-mono tabular-nums stat-tile-val icon-cyan">0</div>
                    </div>
                </div>

                <div class="modal-btn-stack">
                    <button type="button" id="primaryOutcomeBtn" class="btn-ocean-primary hub-btn-nav">
                        <span id="primaryOutcomeBtnText">Next Level</span>
                    </button>
                    <div class="action-three-col">
                        <button type="button" id="replayLevelBtn" class="btn-ocean-secondary action-flex-btn">Replay</button>
                        <a href="leaderboard.php" class="btn-ocean-secondary action-flex-btn">Leaderboard</a>
                        <a href="dashboard.php" class="btn-ocean-secondary action-flex-btn">Menu</a>
                    </div>
                </div>
            </div>
        </div>

        <!-- ========================================================
             MODAL 4: FISHPEDIA ENCYCLOPEDIA MODAL
             ======================================================== -->
        <?php require_once __DIR__ . '/includes/fishpedia_modal.php'; ?>
    </section>
</div>

<script src="js/sound.js"></script>
<script src="js/fish_config.js"></script>
<script src="js/fishpedia.js"></script>
<script src="js/game_renderer.js"></script>
<script src="js/game.js"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
