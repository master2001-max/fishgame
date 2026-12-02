<?php
/**
 * Hunter's Gear & Preferences View (Single-Column Accordion Dropdowns)
 * File: frontend/gear.php
 * 
 * Demonstrates:
 * - Vertical Sidebar Shell matching Hunter's Hub, Leaderboard & Profile.
 * - Clean Accordion Dropdowns for Audio, Hook & Lure Rig, and Difficulty (no split columns).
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

<article class="glass-panel animate-modal-enter lobby-shell">
    <div class="top-glow-line"></div>

    <?php require_once __DIR__ . '/includes/nav.php'; ?>

    <div class="lobby-content">
        <header class="shell-page-header">
            <div class="shell-title-group">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="icon-xl icon-cyan">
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
        </header>

        <!-- Single-Column Accordion Dropdown Stack -->
        <div class="accordion-stack">
            <!-- Dropdown 1: Audio & Sound -->
            <details class="accordion-card" open>
                <summary class="accordion-summary">
                    <div class="accordion-title-wrap">
                        <div class="hero-feature-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="icon-md">
                                <polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5" />
                                <path d="M19.07 4.93a10 10 0 0 1 0 14.14M15.54 8.46a5 5 0 0 1 0 7.07" />
                            </svg>
                        </div>
                        <div>
                            <div class="accordion-title">Audio &amp; Sound Settings</div>
                            <div class="accordion-subtitle">Toggle background arcade music and sound effects</div>
                        </div>
                    </div>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="accordion-chevron">
                        <polyline points="6 9 12 15 18 9" />
                    </svg>
                </summary>

                <div class="accordion-body">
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
                            <h3 class="gear-toggle-title">Arcade Sound Effects</h3>
                            <p class="gear-toggle-desc">Hook casts, splashes, catches &amp; quiz chimes</p>
                        </div>
                        <label class="switch">
                            <input type="checkbox" id="sfxToggle" <?= $sfxOn ? 'checked' : '' ?>>
                            <span class="slider"></span>
                        </label>
                    </div>

                    <button type="button" id="testAudioBtn" class="btn-ocean-secondary intro-fishpedia-btn">
                        <span>Preview Catch Chime</span>
                    </button>
                </div>
            </details>

            <!-- Dropdown 2: Hook & Lure Rig -->
            <details class="accordion-card">
                <summary class="accordion-summary">
                    <div class="accordion-title-wrap">
                        <div class="hero-feature-icon is-amber">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="icon-md">
                                <path d="M12 2v12a4 4 0 1 1-8 0" />
                                <circle cx="12" cy="2" r="1.5" fill="currentColor" />
                            </svg>
                        </div>
                        <div>
                            <div class="accordion-title">Hook &amp; Lure Rig</div>
                            <div class="accordion-subtitle">Currently Equipped: <strong id="lureSummaryLabel"><?= htmlspecialchars($lureStyles[$currentLure]['name'] ?? 'Bioluminescent') ?></strong></div>
                        </div>
                    </div>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="accordion-chevron">
                        <polyline points="6 9 12 15 18 9" />
                    </svg>
                </summary>

                <div class="accordion-body">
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

                    <div class="difficulty-grid">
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
                                    <div class="lure-status"><?= $isActiveLure ? 'Equipped' : 'Select' ?></div>
                                </div>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>
            </details>

            <!-- Dropdown 3: Default Difficulty -->
            <details class="accordion-card">
                <summary class="accordion-summary">
                    <div class="accordion-title-wrap">
                        <div class="hero-feature-icon is-emerald">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="icon-md">
                                <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2" />
                            </svg>
                        </div>
                        <div>
                            <div class="accordion-title">Default Difficulty Current</div>
                            <div class="accordion-subtitle">Active Current: <strong><?= htmlspecialchars($currentDiff) ?></strong></div>
                        </div>
                    </div>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="accordion-chevron">
                        <polyline points="6 9 12 15 18 9" />
                    </svg>
                </summary>

                <div class="accordion-body">
                    <div class="difficulty-grid">
                        <?php
                        $diffs = [
                            'Easy'   => ['badge' => '1.5m', 'desc' => 'Calm waters'],
                            'Normal' => ['badge' => '1m',   'desc' => 'Balanced + 1 jelly'],
                            'Hard'   => ['badge' => '30s',  'desc' => '2x marks + 2 jellies'],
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
                </div>
            </details>
        </div>

        <a href="game.php" class="btn-ocean-primary gear-single-cta">
            <span>Test Rig in Ocean</span>
        </a>
    </div>
</article>

<script src="js/accordion.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const musicToggle = document.getElementById('musicToggle');
    const sfxToggle = document.getElementById('sfxToggle');
    const diffButtons = document.querySelectorAll('.diff-select-btn');
    const lureButtons = document.querySelectorAll('.lure-select-btn');
    const previewDot = document.getElementById('lurePreviewDot');
    const previewTitle = document.getElementById('lurePreviewTitle');
    const lureSummaryLabel = document.getElementById('lureSummaryLabel');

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
                b.querySelector('.lure-status').textContent = 'Select';
            });
            btn.classList.add('active');
            btn.querySelector('.lure-status').textContent = 'Equipped';

            const lureId = btn.getAttribute('data-lure');
            const lureName = btn.getAttribute('data-lure-name');
            currentSettings.lureStyle = lureId;

            if (previewDot) previewDot.className = `lure-dot lure-dot-${lureId}`;
            if (previewTitle) previewTitle.textContent = lureName;
            if (lureSummaryLabel) lureSummaryLabel.textContent = lureName;

            saveSettings();
        });
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
