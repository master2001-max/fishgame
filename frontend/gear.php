<?php
/**
 * Hunter's Gear & Preferences View (Unified 880px Two-Column Layout)
 * File: frontend/gear.php
 * 
 * Demonstrates:
 * - Theme D (Virtual Identity): Configures player audio, difficulty, and visual lure rig.
 * - Theme A (Low Coupling): Styled within unified 880px .unified-shell (Zero inline CSS).
 * - Theme B (Event-Driven Programming): Instant updates + Live Visual Lure Preview.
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

$settings = json_decode($user['settings'], true) ?? getDefaultSettings();
$currentDiff = $settings['difficulty'] ?? ($user['difficulty'] ?? 'Easy');
$currentLure = $settings['lureStyle'] ?? 'biolum';
$musicOn = (bool)($settings['music'] ?? true);
$sfxOn   = (bool)($settings['sfx'] ?? true);

$lureStyles = [
    'steel'  => ['name' => 'Forged Steel',   'class' => 'steel'],
    'biolum' => ['name' => 'Bioluminescent', 'class' => 'biolum'],
    'solar'  => ['name' => 'Solar Gold',     'class' => 'solar'],
];

$pageTitle = 'Hunter’s Gear - Fish Catcher';
$activeNav = 'gear';
require_once __DIR__ . '/includes/header.php';
?>

<article class="glass-panel animate-modal-enter unified-shell gear-container">
    <div class="top-glow-line"></div>

    <?php require_once __DIR__ . '/includes/nav.php'; ?>

    <header class="shell-page-header">
        <div class="shell-title-group">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="icon-xl icon-cyan">
                <line x1="4" x2="20" y1="6" y2="6" />
                <line x1="4" x2="20" y1="12" y2="12" />
                <line x1="4" x2="20" y1="18" y2="18" />
                <circle cx="9" cy="6" r="2" fill="currentColor" />
                <circle cx="15" cy="12" r="2" fill="currentColor" />
                <circle cx="10" cy="18" r="2" fill="currentColor" />
            </svg>
            <div>
                <p class="auth-badge">Loadout &amp; Settings</p>
                <h1 class="shell-page-title">Hunter's Gear</h1>
            </div>
        </div>

        <a href="game.php" class="btn-ocean-primary hub-logout-btn">
            <span>Test Rig in Ocean</span>
        </a>
    </header>

    <div class="gear-two-col">
        <!-- LEFT COLUMN: AUDIO + DIFFICULTY -->
        <div class="gear-col">
            <section class="glass-subcard gear-section-card">
                <h2 class="gear-section-title">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="icon-md">
                        <polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5" />
                        <path d="M19.07 4.93a10 10 0 0 1 0 14.14M15.54 8.46a5 5 0 0 1 0 7.07" />
                    </svg>
                    <span>Audio &amp; Arcade Sound</span>
                </h2>

                <div class="toggle-row">
                    <div>
                        <h3 class="gear-toggle-title">Energetic Arcade BGM</h3>
                        <p class="gear-toggle-desc">126 BPM ocean synth soundtrack</p>
                    </div>
                    <label class="switch">
                        <input type="checkbox" id="musicToggle" <?= $musicOn ? 'checked' : '' ?>>
                        <span class="slider"></span>
                    </label>
                </div>

                <div class="toggle-row">
                    <div>
                        <h3 class="gear-toggle-title">Sound Effects</h3>
                        <p class="gear-toggle-desc">Casts, splashes, catches &amp; quiz chimes</p>
                    </div>
                    <label class="switch">
                        <input type="checkbox" id="sfxToggle" <?= $sfxOn ? 'checked' : '' ?>>
                        <span class="slider"></span>
                    </label>
                </div>

                <button type="button" id="testAudioBtn" class="btn-ocean-secondary intro-fishpedia-btn">
                    <span>Preview Catch Chime</span>
                </button>
            </section>

            <section class="glass-subcard gear-section-card">
                <h2 class="gear-section-title">Default Difficulty</h2>
                <div class="difficulty-grid">
                    <?php
                    $diffs = [
                        'Easy'   => ['badge' => '1.5m', 'desc' => 'Slow speed'],
                        'Normal' => ['badge' => '1m',   'desc' => 'Balanced'],
                        'Hard'   => ['badge' => '30s',  'desc' => '2x marks'],
                    ];
                    foreach ($diffs as $dKey => $dMeta):
                        $isActive = ($currentDiff === $dKey);
                    ?>
                        <button
                            type="button"
                            class="diff-select-btn diff-card <?= $isActive ? 'selected active-' . $dKey : '' ?>"
                            data-difficulty="<?= $dKey ?>"
                        >
                            <div class="diff-header">
                                <span class="diff-name"><?= $dKey ?></span>
                                <span class="diff-time"><?= $dMeta['badge'] ?></span>
                            </div>
                            <p class="diff-desc"><?= $dMeta['desc'] ?></p>
                        </button>
                    <?php endforeach; ?>
                </div>
            </section>
        </div>

        <!-- RIGHT COLUMN: HOOK & LURE RIG WITH LIVE PREVIEW -->
        <div class="gear-col">
            <section class="glass-subcard gear-section-card">
                <h2 class="gear-section-title">Hook &amp; Lure Rig</h2>

                <!-- Live Visual Lure Preview -->
                <div class="lure-preview-stage">
                    <div class="lure-preview-visual">
                        <span class="lure-preview-hook">
                            <span id="lurePreviewDot" class="lure-dot lure-dot-<?= htmlspecialchars($currentLure) ?>"></span>
                        </span>
                        <div>
                            <div id="lurePreviewTitle" class="lure-name">
                                <?= htmlspecialchars($lureStyles[$currentLure]['name'] ?? 'Bioluminescent') ?>
                            </div>
                            <div class="lure-status">Active Underwater Lure Glow</div>
                        </div>
                    </div>
                    <span class="telemetry-source-pill is-live">EQUIPPED</span>
                </div>

                <div class="modal-btn-stack">
                    <?php foreach ($lureStyles as $lKey => $lMeta):
                        $isActiveLure = ($currentLure === $lKey);
                    ?>
                        <button
                            type="button"
                            class="lure-select-btn lure-card <?= $isActiveLure ? 'active' : '' ?>"
                            data-lure="<?= $lKey ?>"
                            data-lure-name="<?= htmlspecialchars($lMeta['name']) ?>"
                        >
                            <span class="lure-icon-frame">
                                <span class="lure-dot lure-dot-<?= $lMeta['class'] ?>"></span>
                            </span>
                            <div>
                                <div class="lure-name"><?= $lMeta['name'] ?></div>
                                <div class="lure-status">
                                    <?= $isActiveLure ? 'Currently Equipped' : 'Click to Equip' ?>
                                </div>
                            </div>
                        </button>
                    <?php endforeach; ?>
                </div>
            </section>
        </div>
    </div>
</article>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const musicToggle = document.getElementById('musicToggle');
    const sfxToggle = document.getElementById('sfxToggle');
    const diffButtons = document.querySelectorAll('.diff-select-btn');
    const lureButtons = document.querySelectorAll('.lure-select-btn');
    const previewDot = document.getElementById('lurePreviewDot');
    const previewTitle = document.getElementById('lurePreviewTitle');

    let currentSettings = {
        music: <?= $musicOn ? 'true' : 'false' ?>,
        sfx: <?= $sfxOn ? 'true' : 'false' ?>,
        difficulty: '<?= $currentDiff ?>',
        lureStyle: '<?= $currentLure ?>'
    };

    const saveSettings = async () => {
        try {
            await fetch('../backend/actions/update_settings.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(currentSettings)
            });
        } catch (e) {
            console.error('Settings save failed', e);
        }
    };

    document.getElementById('testAudioBtn')?.addEventListener('click', () => {
        if (window.soundEngine) {
            window.soundEngine.ensureContext();
            window.soundEngine.playCatch(true);
        }
    });

    musicToggle.addEventListener('change', (e) => {
        if (window.soundEngine) {
            window.soundEngine.ensureContext();
            window.soundEngine.playClick();
            window.soundEngine.setMusicEnabled(e.target.checked);
        }
        currentSettings.music = e.target.checked;
        saveSettings();
    });

    sfxToggle.addEventListener('change', (e) => {
        if (window.soundEngine) {
            window.soundEngine.ensureContext();
            window.soundEngine.playClick();
            window.soundEngine.setSfxEnabled(e.target.checked);
        }
        currentSettings.sfx = e.target.checked;
        saveSettings();
    });

    diffButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            if (window.soundEngine) window.soundEngine.playClick();
            diffButtons.forEach(b => b.classList.remove('selected', 'active-Easy', 'active-Normal', 'active-Hard'));
            const d = btn.getAttribute('data-difficulty');
            btn.classList.add('selected', 'active-' + d);
            currentSettings.difficulty = d;
            saveSettings();
        });
    });

    lureButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            if (window.soundEngine) window.soundEngine.playClick();
            lureButtons.forEach(b => {
                b.classList.remove('active');
                b.querySelector('.lure-status').textContent = 'Click to Equip';
            });
            btn.classList.add('active');
            btn.querySelector('.lure-status').textContent = 'Currently Equipped';

            const lureId = btn.getAttribute('data-lure');
            const lureName = btn.getAttribute('data-lure-name');
            currentSettings.lureStyle = lureId;

            if (previewDot) previewDot.className = `lure-dot lure-dot-${lureId}`;
            if (previewTitle) previewTitle.textContent = lureName;

            saveSettings();
        });
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
