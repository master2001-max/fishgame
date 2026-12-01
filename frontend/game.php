<?php
/**
 * Game Arena View
 * File: frontend/game.php
 * 
 * Demonstrates:
 * - HTML5 Canvas 60 FPS deep sea arcade simulation (via game_renderer.js + game.js).
 * - Pre-Match Mission Briefing: Displays target marks, live marine telemetry, species points, and controls.
 * - Theme B (Event-Driven Programming): Keyboard & Mouse events for boat steering, hook casting, pause.
 * - Theme C (Interoperability):
 *     1) Dr. Marc Conrad Fish API (fish.php) on catching Golden Oracle fish.
 *     2) Open-Meteo Marine Weather API (ocean_weather.php) for live waves & tide bonuses.
 * - Theme A (Low Coupling): Presentation controlled 100% by css/style.css (Zero inline CSS).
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

$zones = getOceanZones();
$activeZone = $settings['zone'] ?? 'reef';
if (!isset($zones[$activeZone])) {
    $activeZone = 'reef';
}
$settings['zone'] = $activeZone;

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

$pageTitle = "Mission Lv. {$level} ({$activeDifficulty}) - Fish Catcher";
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

        <!-- Telemetry & Target HUD Bar -->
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

                <button type="button" id="fieldGuideBtn" class="btn-ocean-secondary hud-icon-btn" title="Open Mission Briefing &amp; Fish Marks">
                    <span>Guide</span>
                </button>
            </div>

            <div class="hud-center">
                <div class="glass-subcard hud-pill">
                    <?= $activeDifficulty ?> · Lv. <?= $level ?>/6
                </div>

                <div id="hudTideBadge" class="hud-tide-pill">
                    <?= htmlspecialchars($zones[$activeZone]['name']) ?> · Syncing API...
                </div>

                <div id="hudCombo" class="hud-combo-pill">READY</div>

                <div class="glass-subcard target-progress-box">
                    <div class="target-progress-header">
                        <span class="target-label">Target (<span id="hudCatches">0</span> caught)</span>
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
                Target: <?= number_format($targetMarks) ?> marks · Steer with mouse or A/D · Click or Space to drop hook
            </div>
        </div>

        <!-- ========================================================
             MODAL 0: PRE-MATCH MISSION BRIEFING & FIELD GUIDE
             ======================================================== -->
        <div id="briefingModal" class="modal-overlay">
            <div class="modal-card briefing-modal-card animate-modal-enter">
                <div class="top-glow-line"></div>

                <header class="briefing-header">
                    <div>
                        <p class="auth-badge">Pre-Match Mission Briefing</p>
                        <h2 class="briefing-title">
                            Level <?= $level ?> · <?= htmlspecialchars($activeDifficulty) ?> Current
                        </h2>
                    </div>
                    <span id="briefingApiBadge" class="telemetry-source-pill is-cached">LIVE WEATHER...</span>
                </header>

                <div id="briefingResumeNote" class="briefing-resume-note"></div>

                <!-- Match Target & Time Objectives -->
                <div class="briefing-objective-bar">
                    <div class="briefing-obj-tile is-target">
                        <div class="telemetry-metric-label">Marks Goal</div>
                        <div class="telemetry-metric-val font-mono"><?= number_format($targetMarks) ?> Marks</div>
                    </div>
                    <div class="briefing-obj-tile">
                        <div class="telemetry-metric-label">Mission Timer</div>
                        <div class="telemetry-metric-val font-mono"><?= $durationSec ?> Seconds</div>
                    </div>
                    <div class="briefing-obj-tile">
                        <div class="telemetry-metric-label">Live Tide Bonus</div>
                        <div class="telemetry-metric-val">
                            <span id="briefingBonusPill" class="tide-bonus-pill tide-calm">Syncing...</span>
                        </div>
                    </div>
                </div>

                <!-- Live Open-Meteo Marine Conditions & Zone Selector -->
                <div class="briefing-section-label">Expedition Sea Zone (Open-Meteo Marine API)</div>
                <div class="zone-chip-row">
                    <?php foreach ($zones as $zKey => $zMeta): ?>
                        <button
                            type="button"
                            class="briefing-zone-pill <?= $activeZone === $zKey ? 'active' : '' ?>"
                            data-zone="<?= htmlspecialchars($zKey) ?>"
                        >
                            <span><?= htmlspecialchars($zMeta['name']) ?></span>
                            <span class="zone-chip-sub"><?= htmlspecialchars($zMeta['region']) ?></span>
                        </button>
                    <?php endforeach; ?>
                </div>

                <div class="telemetry-grid">
                    <div class="telemetry-metric">
                        <div class="telemetry-metric-label">Zone</div>
                        <div id="briefingZoneName" class="telemetry-metric-val"><?= htmlspecialchars($zones[$activeZone]['name']) ?></div>
                    </div>
                    <div class="telemetry-metric">
                        <div class="telemetry-metric-label">Wave Height</div>
                        <div id="briefingWave" class="telemetry-metric-val font-mono">-- m</div>
                    </div>
                    <div class="telemetry-metric">
                        <div class="telemetry-metric-label">Sea Temp</div>
                        <div id="briefingTemp" class="telemetry-metric-val font-mono">-- °C</div>
                    </div>
                    <div class="telemetry-metric">
                        <div class="telemetry-metric-label">Current / Tide</div>
                        <div id="briefingTide" class="telemetry-metric-val">
                            <span id="briefingCurrent">--</span>
                        </div>
                    </div>
                </div>
                <p id="briefingAdvisory" class="telemetry-advisory">Fetching live sea conditions...</p>

                <!-- Dynamic Fish Marks Field Guide -->
                <div class="briefing-section-label">Marine Field Guide &amp; Special Targets</div>
                <div id="briefingFishList" class="briefing-fish-grid"></div>

                <!-- Controls & Hazards Strip -->
                <div class="briefing-controls-strip">
                    <span><span class="kbd-chip">Mouse</span> or <span class="kbd-chip">A / D</span> Steer</span>
                    <span><span class="kbd-chip">Click</span> or <span class="kbd-chip">Space</span> Drop Hook</span>
                    <span><span class="kbd-chip">P / Esc</span> Pause</span>
                    <span>Avoid red Jellyfish (-Zap marks) · Catch Sunken Pearls (+5s Time)</span>
                </div>

                <button type="button" id="startMissionBtn" class="btn-ocean-primary briefing-start-btn">
                    <svg viewBox="0 0 24 24" fill="currentColor" class="icon-lg">
                        <polygon points="5 3 19 12 5 21 5 3" />
                    </svg>
                    <span id="startMissionBtnText">Deploy Hook · Start Level <?= $level ?></span>
                </button>
            </div>
        </div>

        <!-- ========================================================
             MODAL 1: IN-GAME PAUSE MODAL
             ======================================================== -->
        <div id="pauseModal" class="modal-overlay">
            <div class="modal-card animate-modal-enter">
                <div class="top-glow-line"></div>

                <div class="modal-icon-circle modal-icon-pause">
                    <svg viewBox="0 0 24 24" fill="currentColor" class="icon-xl">
                        <rect x="6" y="4" width="4.5" height="16" rx="1.5" />
                        <rect x="13.5" y="4" width="4.5" height="16" rx="1.5" />
                    </svg>
                </div>

                <h2 class="modal-title">Mission Paused</h2>
                <p class="modal-subtitle">
                    Take a breather or adjust your rig before diving back in.
                </p>

                <div class="modal-btn-stack">
                    <button type="button" id="resumeMissionBtn" class="btn-ocean-primary hub-btn-nav">
                        <svg viewBox="0 0 24 24" fill="currentColor" class="icon-md">
                            <path d="M7.5 5.6a1.4 1.4 0 0 1 2.13-1.19l10.2 6.4a1.4 1.4 0 0 1 0 2.38l-10.2 6.4A1.4 1.4 0 0 1 7.5 18.4V5.6Z" />
                        </svg>
                        <span>Resume Mission</span>
                    </button>

                    <button type="button" id="restartMissionBtn" class="btn-ocean-secondary hub-btn-nav">
                        <span>Restart Level</span>
                    </button>

                    <a href="gear.php" class="btn-ocean-secondary hub-btn-nav">
                        <span>Hunter's Gear</span>
                    </a>

                    <button type="button" id="saveAndExitBtn" class="btn-danger hub-btn-nav">
                        <span>Save &amp; Return to Hub</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- ========================================================
             MODAL 2: MARC CONRAD FISH API ORACLE PUZZLE MODAL
             ======================================================== -->
        <div id="oracleModal" class="modal-overlay">
            <div class="modal-card oracle-modal-card animate-modal-enter">
                <div class="top-glow-amber"></div>

                <div class="modal-header-row">
                    <div class="oracle-badge-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon-lg icon-amber">
                            <path d="m12 3-1.9 5.8a2 2 0 0 1-1.3 1.3L3 12l5.8 1.9a2 2 0 0 1 1.3 1.3L12 21l1.9-5.8a2 2 0 0 1 1.3-1.3L21 12l-5.8-1.9a2 2 0 0 1-1.3-1.3Z" />
                        </svg>
                    </div>
                    <h2 class="oracle-modal-title">Golden Oracle Challenge</h2>
                </div>

                <p class="oracle-modal-subtitle">
                    Count the fish in the picture to claim <strong>+200 Bonus Marks</strong> from Dr. Marc Conrad's API!
                </p>

                <div id="oracleLoading" class="oracle-loading-box">
                    <div class="animate-spin oracle-spinner"></div>
                    <span class="oracle-loading-text">
                        Summoning Oracle Riddle from Marc Conrad API...
                    </span>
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
                            How many fish are in the picture? (0 - 9)
                        </label>
                        <div class="oracle-input-row">
                            <input
                                id="oracleAnswerInput"
                                type="number"
                                min="0"
                                max="9"
                                step="1"
                                required
                                placeholder="Count"
                                autocomplete="off"
                            >
                            <button type="submit" id="oracleSubmitBtn" class="oracle-submit-btn">
                                Submit
                            </button>
                        </div>
                    </form>
                </div>

                <div class="oracle-footer-btn-row">
                    <button type="button" id="closeOracleBtn" class="btn-ocean-secondary hub-logout-btn">
                        Continue Fishing
                    </button>
                </div>
            </div>
        </div>

        <!-- ========================================================
             MODAL 3: LEVEL COMPLETE / TIME'S UP OUTCOME MODAL
             ======================================================== -->
        <div id="outcomeModal" class="modal-overlay">
            <div class="modal-card animate-modal-enter">
                <div class="top-glow-line"></div>

                <div id="highScorePill" class="high-score-pill">
                    <span>New Personal Best!</span>
                </div>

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
                        <svg viewBox="0 0 24 24" fill="currentColor" class="icon-md">
                            <path d="M7.5 5.6a1.4 1.4 0 0 1 2.13-1.19l10.2 6.4a1.4 1.4 0 0 1 0 2.38l-10.2 6.4A1.4 1.4 0 0 1 7.5 18.4V5.6Z" />
                        </svg>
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
    </section>
</div>

<!-- Modular High-Cohesion Scripts -->
<script src="js/sound.js"></script>
<script src="js/fish_config.js"></script>
<script src="js/marine_service.js"></script>
<script src="js/game_renderer.js"></script>
<script src="js/game.js"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
