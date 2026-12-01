/**
 * Fish Catcher - Main Game Controller & Physics Simulation
 * File: frontend/js/game.js
 * 
 * Demonstrates ALL FOUR Assignment Themes:
 * - Theme A (Low Coupling & High Cohesion):
 *     Config lives in fish_config.js, audio in sound.js, weather API in marine_service.js,
 *     canvas drawing in game_renderer.js, and this controller coordinates state & physics.
 * - Theme B (Event-Driven Programming):
 *     Clean DOM & Canvas addEventListener() bindings for steering, casting, briefing,
 *     pause menu, audio toggle, zone selector, and riddle submission.
 * - Theme C (Interoperability):
 *     1) Dr. Marc Conrad Fish API via backend/api/fish.php (on catching Special Oracle Fish).
 *     2) Open-Meteo Marine Telemetry API via backend/api/ocean_weather.php (dynamic waves & tide bonus).
 * - Theme D (Virtual Identity):
 *     User session configuration, lure rig, difficulty progression, and score saving.
 */

const LOGICAL_W = 880;
const LOGICAL_H = 460;
const WATER_SURFACE_Y = 78;

const LURE_STYLES = {
    steel: {
        name: 'Forged Steel',
        lineColor: 'rgba(226, 232, 240, 0.85)',
        hookColor: '#cbd5e1',
        glowColor: 'rgba(148, 163, 184, 0.45)',
    },
    biolum: {
        name: 'Biolume Cyan',
        lineColor: 'rgba(103, 232, 249, 0.92)',
        hookColor: '#22d3ee',
        glowColor: 'rgba(34, 211, 238, 0.85)',
    },
    solar: {
        name: 'Solar Gold',
        lineColor: 'rgba(253, 224, 71, 0.92)',
        hookColor: '#fbbf24',
        glowColor: 'rgba(251, 191, 36, 0.85)',
    },
};

// ========================================================
// ENTITY FACTORY HELPERS
// ========================================================
function getSpeciesCatalog() {
    return (typeof window !== 'undefined' && Array.isArray(window.FISH_SPECIES) && window.FISH_SPECIES.length > 0)
        ? window.FISH_SPECIES
        : [];
}

function getDiffTable() {
    return (typeof window !== 'undefined' && window.DIFFICULTY_CONFIG)
        ? window.DIFFICULTY_CONFIG
        : {
            Easy:   { duration: 90, speedMultiplier: 0.65, scoreMultiplier: 0.5, jellyfishCount: 0, zapPenalty: 0,   dropSpeed: 7.4, retractSpeed: 9.2,  fishCount: 9 },
            Normal: { duration: 60, speedMultiplier: 1.0,  scoreMultiplier: 1.0, jellyfishCount: 1, zapPenalty: 120, dropSpeed: 8.6, retractSpeed: 10.4, fishCount: 11 },
            Hard:   { duration: 30, speedMultiplier: 1.45, scoreMultiplier: 2.0, jellyfishCount: 2, zapPenalty: 280, dropSpeed: 9.8, retractSpeed: 11.6, fishCount: 13 }
        };
}

function createFishEntity(species, startOffscreen = false) {
    const dir = Math.random() > 0.5 ? 1 : -1;
    const x = startOffscreen
        ? (dir > 0 ? -70 - Math.random() * 60 : LOGICAL_W + 70 + Math.random() * 60)
        : 70 + Math.random() * (LOGICAL_W - 140);
    const y = species.minDepth + Math.random() * (species.maxDepth - species.minDepth);

    return {
        kind: 'fish',
        species,
        x,
        y,
        baseY: y,
        dir,
        speed: species.speedBase * (0.9 + Math.random() * 0.22),
        phase: Math.random() * Math.PI * 2,
        bobAmp: 3 + Math.random() * 5,
    };
}

function createJellyfishEntity(index) {
    const dir = index % 2 === 0 ? 1 : -1;
    return {
        kind: 'jellyfish',
        x: dir > 0 ? 120 + index * 240 : LOGICAL_W - 140 - index * 200,
        y: 195 + index * 95,
        baseY: 195 + index * 95,
        dir,
        speed: 0.85 + Math.random() * 0.3,
        phase: Math.random() * Math.PI * 2,
    };
}

function createPearlEntity() {
    return {
        kind: 'pearl',
        x: 110 + Math.random() * (LOGICAL_W - 220),
        y: 355 + Math.random() * 45,
        phase: Math.random() * Math.PI * 2,
        life: 14,
    };
}

function pickNextSpecies(level) {
    const species = getSpeciesCatalog();
    if (!species.length) return null;

    const oracleFish = species.find((f) => f.isSpecial || f.id === 'oracle');
    if (oracleFish && Math.random() < 0.25) {
        return oracleFish;
    }

    const normal = species.filter((f) => !f.isSpecial && f.id !== 'oracle');
    if (!normal.length) return species[0];

    const levelBias = Math.min(1.0, (level - 1) / 5);
    const roll = Math.random();
    const index = Math.min(normal.length - 1, Math.floor(Math.pow(roll, 1 - levelBias * 0.45) * normal.length));
    return normal[index];
}

// ========================================================
// MAIN GAME CONTROLLER CLASS
// ========================================================
class FishCatcherGame {
    constructor() {
        const boot = window.GAME_BOOTSTRAP || {};
        this.difficulty = boot.difficulty || 'Easy';
        this.level = boot.level || 1;
        this.targetMarks = boot.targetMarks || 500;
        this.resumeSession = boot.resumeSession || null;
        this.settings = boot.settings || { music: true, sfx: true, difficulty: 'Easy', lureStyle: 'biolum', zone: 'reef' };
        if (!this.settings.zone) this.settings.zone = 'reef';

        const diffTable = getDiffTable();
        this.diffConf = diffTable[this.difficulty] || diffTable.Easy;

        // Live Open-Meteo Marine Telemetry state (populated via PHP proxy)
        this.marine = {
            zoneId: this.settings.zone,
            tideLabel: 'Calm Tide',
            tideLevel: 'calm',
            bonusMultiplier: 1.0,
            bonusPercent: 0,
            waveScale: 1.0,
            fishSpeedBoost: 1.0,
        };

        // Match State ('briefing' | 'playing' | 'won' | 'lost')
        this.score = this.resumeSession ? this.resumeSession.score : 0;
        this.catches = this.resumeSession ? this.resumeSession.catches : 0;
        this.timeLeft = this.resumeSession ? this.resumeSession.timeLeft : this.diffConf.duration;
        this.comboCount = 0;
        this.lastCatchAt = 0;
        this.isPaused = false;
        this.isOracleOpen = false;
        this.missionStatus = 'briefing'; // Show Mission Briefing before countdown begins

        // Canvas Context
        this.canvas = document.getElementById('gameCanvas');
        this.ctx = this.canvas.getContext('2d');
        this.dpr = Math.min(window.devicePixelRatio || 1, 2);
        this.canvas.width = LOGICAL_W * this.dpr;
        this.canvas.height = LOGICAL_H * this.dpr;

        // HUD & Modal Elements
        this.hudScore = document.getElementById('hudScore');
        this.hudCatches = document.getElementById('hudCatches');
        this.hudCombo = document.getElementById('hudCombo');
        this.hudProgressBar = document.getElementById('hudProgressBar');
        this.hudTimer = document.getElementById('hudTimer');
        this.hudTideBadge = document.getElementById('hudTideBadge');
        this.catchBanner = document.getElementById('catchBanner');
        this.briefingModal = document.getElementById('briefingModal');
        this.pauseModal = document.getElementById('pauseModal');
        this.oracleModal = document.getElementById('oracleModal');
        this.outcomeModal = document.getElementById('outcomeModal');

        // Simulation State
        this.sim = {
            time: 0,
            boatX: LOGICAL_W / 2,
            targetBoatX: LOGICAL_W / 2,
            hookY: WATER_SURFACE_Y + 14,
            hookState: 'idle',
            caughtEntity: null,
            fishes: [],
            jellyfishes: [],
            pearl: Math.random() < 0.65 ? createPearlEntity() : null,
            pearlCooldown: 6,
            bubbles: Array.from({ length: 26 }, () => ({
                x: Math.random() * LOGICAL_W,
                y: WATER_SURFACE_Y + Math.random() * (LOGICAL_H - WATER_SURFACE_Y),
                r: 1.2 + Math.random() * 3.2,
                speed: 0.35 + Math.random() * 0.9,
                wobble: Math.random() * Math.PI * 2,
            })),
            kelp: Array.from({ length: 16 }, (_, i) => ({
                x: 35 + i * 56 + (Math.random() * 20 - 10),
                height: 40 + Math.random() * 55,
                phase: Math.random() * Math.PI * 2,
                hue: i % 3 === 0 ? '#0f766e' : '#065f46',
            })),
            particles: [],
            popups: [],
            keys: { left: false, right: false },
            shakeTime: 0,
            wasSubmerged: false,
            lastTime: performance.now(),
        };

        this.initFishes();
        this.initEventListeners();
        this.updateSoundUI();
        this.populateBriefingGuide();
        this.loadMarineTelemetry(this.settings.zone);
        this.showBriefingModal(Boolean(this.resumeSession));
        this.startCountdown();
        this.startAutoSave();
        this.updateHUD();

        this.animationId = requestAnimationFrame((now) => this.render(now));
    }

    initFishes() {
        const species = getSpeciesCatalog();
        const count = this.diffConf.fishCount || 10;
        const initial = [];
        const oracle = species.find((f) => f.isSpecial || f.id === 'oracle');

        if (oracle && Math.random() < 0.40) {
            initial.push(oracle);
        }
        while (initial.length < count) {
            const next = pickNextSpecies(this.level);
            if (next) initial.push(next);
            else break;
        }
        this.sim.fishes = initial.map((sp) => createFishEntity(sp, false));
        this.sim.jellyfishes = Array.from({ length: this.diffConf.jellyfishCount }, (_, i) =>
            createJellyfishEntity(i)
        );
    }

    // ========================================================
    // INTEROPERABILITY #2: OPEN-METEO MARINE TELEMETRY
    // ========================================================
    async loadMarineTelemetry(zoneId) {
        if (!window.MarineService) return;
        try {
            const data = await window.MarineService.fetchCondition(zoneId);
            this.marine = {
                zoneId: data.zone.id,
                tideLabel: data.gameplay.tideLabel,
                tideLevel: data.gameplay.tideLevel,
                bonusMultiplier: data.gameplay.bonusMultiplier,
                bonusPercent: data.gameplay.bonusPercent,
                waveScale: data.gameplay.waveScale,
                fishSpeedBoost: data.gameplay.fishSpeedBoost,
            };

            window.MarineService.renderTelemetryWidget(data, {
                zoneTitle: document.getElementById('briefingZoneName'),
                zoneRegion: document.getElementById('briefingZoneRegion'),
                waveHeight: document.getElementById('briefingWave'),
                seaTemp: document.getElementById('briefingTemp'),
                currentVel: document.getElementById('briefingCurrent'),
                tideLabel: document.getElementById('briefingTide'),
                advisory: document.getElementById('briefingAdvisory'),
                sourceBadge: document.getElementById('briefingApiBadge'),
                bonusPill: document.getElementById('briefingBonusPill'),
            });

            if (this.hudTideBadge) {
                const bonusStr = data.gameplay.bonusPercent > 0 ? `+${data.gameplay.bonusPercent}%` : 'Normal';
                this.hudTideBadge.textContent = `${data.zone.name} · ${data.telemetry.waveHeight}m (${bonusStr})`;
            }

            // Re-render species point values in briefing with live tide multiplier
            this.populateBriefingGuide();
        } catch (err) {
            console.warn('Marine API fallback active:', err);
        }
    }

    populateBriefingGuide() {
        const listEl = document.getElementById('briefingFishList');
        if (!listEl) return;

        const species = getSpeciesCatalog();
        const totalMult = (this.diffConf.scoreMultiplier || 1) * (this.marine.bonusMultiplier || 1);

        listEl.innerHTML = '';
        species.forEach((sp) => {
            const actualPts = Math.round(sp.points * totalMult);
            const isSpecial = Boolean(sp.isSpecial || sp.id === 'oracle');

            const card = document.createElement('div');
            card.className = `briefing-fish-chip ${isSpecial ? 'is-special' : ''}`;

            const swatch = document.createElement('span');
            swatch.className = 'briefing-fish-dot';
            swatch.style.backgroundColor = sp.color;

            const info = document.createElement('div');
            info.className = 'briefing-fish-info';

            const nameEl = document.createElement('div');
            nameEl.className = 'briefing-fish-name';
            nameEl.textContent = isSpecial ? `★ ${sp.name}` : sp.name;

            const metaEl = document.createElement('div');
            metaEl.className = 'briefing-fish-meta';
            metaEl.textContent = isSpecial
                ? `${actualPts} pts + Marc Conrad API (+200)`
                : `${sp.rarity} · +${actualPts} marks`;

            info.appendChild(nameEl);
            info.appendChild(metaEl);
            card.appendChild(swatch);
            card.appendChild(info);
            listEl.appendChild(card);
        });
    }

    showBriefingModal(isResume = false) {
        this.missionStatus = 'briefing';
        if (window.soundEngine) window.soundEngine.stopBGM();

        const startBtnText = document.getElementById('startMissionBtnText');
        const resumeBadge = document.getElementById('briefingResumeNote');

        if (startBtnText) {
            startBtnText.textContent = isResume ? 'Resume Expedition' : `Deploy Hook · Start Level ${this.level}`;
        }
        if (resumeBadge) {
            resumeBadge.style.display = isResume ? 'block' : 'none';
            if (isResume) {
                resumeBadge.textContent = `Resuming saved progress: ${this.score.toLocaleString()} marks · ${this.timeLeft}s remaining`;
            }
        }

        if (this.briefingModal) {
            this.briefingModal.style.display = 'flex';
        }
    }

    startMissionFromBriefing() {
        if (this.briefingModal) {
            this.briefingModal.style.display = 'none';
        }
        this.missionStatus = 'playing';
        this.isPaused = false;

        if (window.soundEngine) {
            window.soundEngine.ensureContext();
            window.soundEngine.setSfxEnabled(this.settings.sfx);
            window.soundEngine.setMusicEnabled(this.settings.music);
            window.soundEngine.playCast();
            if (this.settings.music) {
                window.soundEngine.startBGM();
            }
        }
        this.updateSoundUI();
        this.updateHUD();
    }

    updateSoundUI() {
        const btn = document.getElementById('muteBtn');
        const iconWrap = document.getElementById('muteIconWrap');
        const label = document.getElementById('muteLabel');
        if (!btn) return;

        const isAudioActive = Boolean(this.settings.sfx || this.settings.music);
        btn.classList.toggle('sound-active', isAudioActive);
        btn.classList.toggle('sound-muted', !isAudioActive);
        btn.title = isAudioActive ? 'Audio ON (Click to Mute)' : 'Audio MUTED (Click to Enable)';

        if (label) label.textContent = isAudioActive ? 'Audio: ON' : 'Audio: MUTED';
        if (iconWrap) {
            iconWrap.innerHTML = isAudioActive
                ? '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"></polygon><path d="M19.07 4.93a10 10 0 0 1 0 14.14M15.54 8.46a5 5 0 0 1 0 7.07"></path></svg>'
                : '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"></polygon><line x1="23" y1="9" x2="17" y2="15"></line><line x1="17" y1="9" x2="23" y2="15"></line></svg>';
        }
    }

    // ========================================================
    // EVENT LISTENERS (THEME B: EVENT-DRIVEN PROGRAMMING)
    // ========================================================
    initEventListeners() {
        const getCanvasX = (clientX) => {
            const rect = this.canvas.getBoundingClientRect();
            const scaleX = LOGICAL_W / rect.width;
            return Math.max(85, Math.min(LOGICAL_W - 85, (clientX - rect.left) * scaleX));
        };

        this.canvas.addEventListener('pointermove', (e) => {
            if (this.isPaused || this.missionStatus !== 'playing') return;
            this.sim.targetBoatX = getCanvasX(e.clientX);
        });

        this.canvas.addEventListener('pointerdown', (e) => {
            if (this.isPaused || this.missionStatus !== 'playing') return;
            const x = getCanvasX(e.clientX);
            this.sim.targetBoatX = x;
            if (e.pointerType === 'touch' && this.sim.hookState === 'idle') {
                this.sim.boatX = x;
            }
            this.triggerDrop();
        });

        window.addEventListener('keydown', (e) => {
            if (this.missionStatus === 'briefing' && (e.key === 'Enter' || e.key === ' ')) {
                e.preventDefault();
                this.startMissionFromBriefing();
                return;
            }

            if (e.key === 'Escape' || e.key.toLowerCase() === 'p') {
                if (this.missionStatus === 'playing') {
                    e.preventDefault();
                    this.togglePause();
                }
                return;
            }

            if (this.isPaused || this.missionStatus !== 'playing') return;

            if (e.key === 'ArrowLeft' || e.key.toLowerCase() === 'a') {
                this.sim.keys.left = true;
            } else if (e.key === 'ArrowRight' || e.key.toLowerCase() === 'd') {
                this.sim.keys.right = true;
            } else if (e.key === ' ' || e.key === 'ArrowDown') {
                e.preventDefault();
                this.triggerDrop();
            }
        });

        window.addEventListener('keyup', (e) => {
            if (e.key === 'ArrowLeft' || e.key.toLowerCase() === 'a') {
                this.sim.keys.left = false;
            } else if (e.key === 'ArrowRight' || e.key.toLowerCase() === 'd') {
                this.sim.keys.right = false;
            }
        });

        // Mission Briefing Start Button
        document.getElementById('startMissionBtn')?.addEventListener('click', () => {
            this.startMissionFromBriefing();
        });

        // Briefing Zone Switcher Buttons (live Open-Meteo API reload)
        document.querySelectorAll('.briefing-zone-pill').forEach((btn) => {
            btn.addEventListener('click', () => {
                if (window.soundEngine) {
                    window.soundEngine.ensureContext();
                    window.soundEngine.playClick();
                }
                const zoneId = btn.getAttribute('data-zone');
                document.querySelectorAll('.briefing-zone-pill').forEach((b) => b.classList.remove('active'));
                btn.classList.add('active');
                this.settings.zone = zoneId;
                this.loadMarineTelemetry(zoneId);
                fetch('../backend/actions/update_settings.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ zone: zoneId })
                }).catch(() => {});
            });
        });

        // Mid-match Field Guide / Briefing button
        document.getElementById('fieldGuideBtn')?.addEventListener('click', () => {
            if (window.soundEngine) window.soundEngine.playClick();
            if (this.missionStatus === 'playing') {
                this.showBriefingModal(true);
            }
        });

        document.getElementById('pauseBtn')?.addEventListener('click', () => {
            if (window.soundEngine) window.soundEngine.playClick();
            this.togglePause();
        });

        document.getElementById('muteBtn')?.addEventListener('click', () => {
            if (window.soundEngine) window.soundEngine.ensureContext();
            const newActiveState = (!this.settings.sfx && !this.settings.music);
            this.settings.sfx = newActiveState;
            this.settings.music = newActiveState;

            if (window.soundEngine) {
                window.soundEngine.setSfxEnabled(this.settings.sfx);
                window.soundEngine.setMusicEnabled(this.settings.music);
                if (newActiveState) {
                    window.soundEngine.playClick();
                    if (this.missionStatus === 'playing' && !this.isPaused) {
                        window.soundEngine.startBGM();
                    }
                } else {
                    window.soundEngine.stopBGM();
                }
            }
            this.updateSoundUI();
            if (this.catchBanner) {
                this.catchBanner.textContent = newActiveState
                    ? 'Audio & Energetic Arcade BGM Enabled!'
                    : 'Audio Muted (Silent Mode)';
            }

            fetch('../backend/actions/update_settings.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ music: this.settings.music, sfx: this.settings.sfx })
            }).catch(() => {});
        });

        document.getElementById('resumeMissionBtn')?.addEventListener('click', () => {
            if (window.soundEngine) window.soundEngine.playClick();
            this.togglePause();
        });

        document.getElementById('restartMissionBtn')?.addEventListener('click', () => {
            if (window.soundEngine) window.soundEngine.playClick();
            this.restartMission();
        });

        document.getElementById('saveAndExitBtn')?.addEventListener('click', async () => {
            if (window.soundEngine) window.soundEngine.playClick();
            await this.saveSessionSnapshot();
            window.location.href = 'dashboard.php';
        });

        document.getElementById('oracleForm')?.addEventListener('submit', (e) => {
            e.preventDefault();
            this.handleOracleSubmit();
        });

        document.getElementById('closeOracleBtn')?.addEventListener('click', () => {
            if (window.soundEngine) window.soundEngine.playClick();
            this.closeOracleModal();
        });

        document.getElementById('replayLevelBtn')?.addEventListener('click', () => {
            if (window.soundEngine) window.soundEngine.playClick();
            this.restartMission();
        });

        document.getElementById('primaryOutcomeBtn')?.addEventListener('click', () => {
            if (window.soundEngine) window.soundEngine.playClick();
            if (this.missionStatus === 'won') {
                this.advanceToNextStage();
            } else {
                this.restartMission();
            }
        });
    }

    triggerDrop() {
        if (this.sim.hookState === 'idle') {
            this.sim.hookState = 'dropping';
            if (window.soundEngine) window.soundEngine.playCast();
        }
    }

    togglePause() {
        if (this.missionStatus !== 'playing') return;
        this.isPaused = !this.isPaused;
        this.pauseModal.style.display = this.isPaused ? 'flex' : 'none';
        if (window.soundEngine) {
            if (this.isPaused) window.soundEngine.stopBGM();
            else if (this.settings.music) window.soundEngine.startBGM();
        }
    }

    startCountdown() {
        this.timerInterval = setInterval(() => {
            if (this.missionStatus === 'playing' && !this.isPaused && !this.isOracleOpen) {
                if (this.timeLeft > 0) {
                    this.timeLeft -= 1;
                    this.updateHUD();
                }
                if (this.timeLeft <= 0) {
                    this.handleMissionOutcome();
                }
            }
        }, 1000);
    }

    startAutoSave() {
        this.autoSaveInterval = setInterval(() => {
            if (this.missionStatus === 'playing' && this.timeLeft > 0 && !this.isPaused) {
                this.saveSessionSnapshot();
            }
        }, 4000);

        window.addEventListener('beforeunload', () => {
            if (this.missionStatus === 'playing' && this.timeLeft > 0) {
                navigator.sendBeacon(
                    '../backend/actions/save_session.php',
                    JSON.stringify({
                        difficulty: this.difficulty,
                        level: this.level,
                        score: this.score,
                        catches: this.catches,
                        timeLeft: this.timeLeft
                    })
                );
            }
        });
    }

    async saveSessionSnapshot() {
        try {
            await fetch('../backend/actions/save_session.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    difficulty: this.difficulty,
                    level: this.level,
                    score: this.score,
                    catches: this.catches,
                    timeLeft: this.timeLeft
                })
            });
        } catch (e) {}
    }

    updateHUD() {
        if (this.hudScore) this.hudScore.textContent = this.score.toLocaleString();
        if (this.hudCatches) this.hudCatches.textContent = this.catches;
        if (this.hudCombo) {
            this.hudCombo.textContent = this.comboCount > 1 ? `x${this.comboCount} STREAK` : 'READY';
            this.hudCombo.classList.toggle('is-hot', this.comboCount > 1);
        }

        const pct = Math.min(100, Math.round((this.score / this.targetMarks) * 100));
        if (this.hudProgressBar) this.hudProgressBar.style.width = `${pct}%`;

        if (this.hudTimer) {
            const mins = Math.floor(this.timeLeft / 60);
            const secs = this.timeLeft % 60;
            this.hudTimer.textContent = `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;

            this.hudTimer.classList.remove('timer-warning', 'timer-danger');
            if (this.timeLeft <= 8) this.hudTimer.classList.add('timer-danger');
            else if (this.timeLeft <= 15) this.hudTimer.classList.add('timer-warning');
        }
    }

    // ========================================================
    // INTEROPERABILITY #1: DR. MARC CONRAD FISH API RIDDLE
    // ========================================================
    async openOracleChallenge() {
        this.isPaused = true;
        this.isOracleOpen = true;
        this.oracleModal.style.display = 'flex';
        if (window.soundEngine) window.soundEngine.stopBGM();

        const loading = document.getElementById('oracleLoading');
        const content = document.getElementById('oracleContent');
        const banner = document.getElementById('oracleResultBanner');
        const img = document.getElementById('oracleImage');
        const input = document.getElementById('oracleAnswerInput');
        const submitBtn = document.getElementById('oracleSubmitBtn');

        loading.style.display = 'flex';
        content.style.display = 'none';
        banner.style.display = 'none';
        banner.classList.remove('banner-correct', 'banner-wrong');
        input.value = '';
        input.disabled = false;
        submitBtn.disabled = false;

        try {
            const res = await fetch('../backend/api/fish.php?action=challenge');
            const data = await res.json();

            if (data.success) {
                this.currentPuzzleId = data.puzzleId;
                const reveal = () => {
                    loading.style.display = 'none';
                    content.style.display = 'flex';
                    input.focus();
                };
                img.onload = reveal;
                img.src = data.imageUrl;
                if (img.complete) reveal();
            } else {
                throw new Error(data.error || 'Failed to summon riddle.');
            }
        } catch (err) {
            loading.style.display = 'none';
            content.style.display = 'flex';
            banner.style.display = 'block';
            banner.classList.add('banner-wrong');
            document.getElementById('oracleResultTitle').textContent = 'Oracle Connection Timeout';
            document.getElementById('oracleResultMessage').textContent = 'Please close and continue hunting.';
        }
    }

    async handleOracleSubmit() {
        const input = document.getElementById('oracleAnswerInput');
        const submitBtn = document.getElementById('oracleSubmitBtn');
        const banner = document.getElementById('oracleResultBanner');
        const title = document.getElementById('oracleResultTitle');
        const msg = document.getElementById('oracleResultMessage');

        const answer = parseInt(input.value, 10);
        if (isNaN(answer) || !this.currentPuzzleId) return;

        submitBtn.disabled = true;
        input.disabled = true;

        try {
            if (window.soundEngine) window.soundEngine.playClick();

            const res = await fetch('../backend/api/fish.php?action=verify', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ puzzleId: this.currentPuzzleId, answer })
            });

            const result = await res.json();
            banner.style.display = 'block';
            banner.classList.remove('banner-correct', 'banner-wrong');

            if (result.correct) {
                banner.classList.add('banner-correct');
                title.textContent = 'Riddle Solved!';
                msg.textContent = result.message;

                this.score += result.bonusMarks;
                this.updateHUD();
                if (window.soundEngine) window.soundEngine.playLevelUp();
                this.catchBanner.textContent = `Oracle Solved! +${result.bonusMarks} Bonus Marks!`;
            } else {
                banner.classList.add('banner-wrong');
                title.textContent = 'Incorrect Guess!';
                msg.textContent = result.message;

                this.score = Math.max(0, this.score - (result.penaltyMarks || 50));
                this.updateHUD();
                if (window.soundEngine) window.soundEngine.playZap();
                this.catchBanner.textContent = `Wrong Oracle Guess! -${result.penaltyMarks || 50} Penalty Deducted.`;
            }
        } catch (err) {
            console.error('Verification error:', err);
        }
    }

    closeOracleModal() {
        this.oracleModal.style.display = 'none';
        this.isOracleOpen = false;
        this.isPaused = false;
        if (window.soundEngine && this.settings.music && this.missionStatus === 'playing') {
            window.soundEngine.startBGM();
        }
        this.updateHUD();

        if (this.score >= this.targetMarks && this.missionStatus === 'playing') {
            this.handleMissionOutcome();
        }
    }

    // ========================================================
    // MISSION OUTCOME & ANTI-CHEAT SUBMISSION
    // ========================================================
    async handleMissionOutcome() {
        if (this.missionStatus !== 'playing') return;
        if (window.soundEngine) window.soundEngine.stopBGM();

        const won = (this.score >= this.targetMarks);
        this.missionStatus = won ? 'won' : 'lost';

        if (window.soundEngine) {
            if (won) window.soundEngine.playLevelUp();
            else window.soundEngine.playMissionFailed();
        }

        try {
            const res = await fetch('../backend/actions/save_score.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    difficulty: this.difficulty,
                    level: this.level,
                    score: this.score,
                    catches: this.catches,
                    won
                })
            });
            const data = await res.json();
            this.showOutcomeModal(won, data.isNewHighScore);
        } catch (e) {
            this.showOutcomeModal(won, false);
        }
    }

    showOutcomeModal(won, isNewHighScore) {
        this.outcomeModal.style.display = 'flex';

        const title = document.getElementById('outcomeTitle');
        const subtitle = document.getElementById('outcomeSubtitle');
        const iconCircle = document.getElementById('outcomeIconCircle');
        const scoreVal = document.getElementById('outcomeScoreVal');
        const timeLeftVal = document.getElementById('outcomeTimeLeftVal');
        const catchesVal = document.getElementById('outcomeCatchesVal');
        const shortfallMsg = document.getElementById('outcomeShortfallMsg');
        const highScorePill = document.getElementById('highScorePill');
        const primaryBtnText = document.getElementById('primaryOutcomeBtnText');

        scoreVal.textContent = this.score.toLocaleString();
        catchesVal.textContent = this.catches;

        const mins = Math.floor(this.timeLeft / 60);
        const secs = this.timeLeft % 60;
        timeLeftVal.textContent = `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;

        highScorePill.style.display = isNewHighScore ? 'inline-flex' : 'none';
        iconCircle.classList.remove('outcome-won', 'outcome-lost');

        if (won) {
            iconCircle.classList.add('outcome-won');
            iconCircle.textContent = '★';
            title.textContent = (this.level === 6) ? `${this.difficulty} Mode Cleared!` : `Level ${this.level} Complete!`;
            subtitle.textContent = `Target reached under ${this.marine.tideLabel} conditions!`;
            shortfallMsg.style.display = 'none';
            primaryBtnText.textContent = (this.level === 6) ? 'Conquer Next Difficulty' : `Next Level (Lv. ${this.level + 1})`;
        } else {
            iconCircle.classList.add('outcome-lost');
            iconCircle.textContent = '⚓';
            title.textContent = "Time's Up!";
            subtitle.textContent = `Collect ${this.targetMarks.toLocaleString()} marks before the clock hits zero.`;
            shortfallMsg.style.display = 'block';
            shortfallMsg.textContent = `Short by ${(this.targetMarks - this.score).toLocaleString()} marks`;
            primaryBtnText.textContent = `Retry Level ${this.level}`;
        }
    }

    advanceToNextStage() {
        if (this.level < 6) {
            window.location.href = 'game.php?fresh=1';
        } else {
            let nextDiff = 'Normal';
            if (this.difficulty === 'Normal') nextDiff = 'Hard';
            if (this.difficulty === 'Hard') nextDiff = 'Easy';

            fetch('../backend/actions/update_settings.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ difficulty: nextDiff })
            }).then(() => {
                window.location.href = 'game.php?fresh=1';
            });
        }
    }

    restartMission() {
        this.score = 0;
        this.catches = 0;
        this.comboCount = 0;
        this.timeLeft = this.diffConf.duration;
        this.missionStatus = 'playing';
        this.isPaused = false;
        this.pauseModal.style.display = 'none';
        this.outcomeModal.style.display = 'none';
        this.catchBanner.textContent = `Target: ${this.targetMarks.toLocaleString()} marks · Steer with mouse or A/D · Click or Space to drop hook`;
        if (window.soundEngine && this.settings.music) {
            window.soundEngine.startBGM();
        }
        this.initFishes();
        this.updateHUD();
    }

    // ========================================================
    // SIMULATION PHYSICS & RENDER ORCHESTRATION
    // ========================================================
    render(now) {
        const dt = Math.min((now - this.sim.lastTime) / 1000, 0.05);
        this.sim.lastTime = now;

        const waveAmp = 3.5 * (this.marine.waveScale || 1.0);
        const getWaveHeight = (x, t) =>
            WATER_SURFACE_Y +
            Math.sin(x * 0.018 + t * 2.1) * waveAmp +
            Math.cos(x * 0.032 - t * 1.6) * (2 * (this.marine.waveScale || 1.0));

        if (!this.isPaused && !this.isOracleOpen && this.missionStatus === 'playing') {
            this.updatePhysics(dt, getWaveHeight);
        } else {
            // Subtle idle ocean breathing animation during briefing
            this.sim.time += dt * 0.5;
        }

        const ctx = this.ctx;
        ctx.setTransform(this.dpr, 0, 0, this.dpr, 0, 0);
        ctx.clearRect(0, 0, LOGICAL_W, LOGICAL_H);

        const zoneThemes = window.OCEAN_ZONE_THEMES || {};
        const zoneTheme = zoneThemes[this.marine.zoneId] || zoneThemes.reef || {
            skyTop: '#04142c', skyBottom: '#164e78', waterTop: '#0369a1', waterMid: '#074674', waterDeep: '#021024', rayColor: 'rgba(125,211,252,0.14)'
        };

        if (window.OceanRenderer) {
            window.OceanRenderer.drawScene(ctx, {
                logicalW: LOGICAL_W,
                logicalH: LOGICAL_H,
                waterSurfaceY: WATER_SURFACE_Y,
                sim: this.sim,
                zoneTheme,
                marineGameplay: this.marine,
                activeLure: LURE_STYLES[this.settings.lureStyle] || LURE_STYLES.biolum,
                missionStatus: this.missionStatus,
                getWaveHeight
            });
        }

        this.animationId = requestAnimationFrame((n) => this.render(n));
    }

    updatePhysics(dt, getWaveHeight) {
        this.sim.time += dt;

        if (this.sim.keys.left) this.sim.targetBoatX -= 320 * dt;
        if (this.sim.keys.right) this.sim.targetBoatX += 320 * dt;
        this.sim.targetBoatX = Math.max(85, Math.min(LOGICAL_W - 85, this.sim.targetBoatX));

        const followRate = this.sim.hookState === 'idle' ? 0.14 : 0.04;
        this.sim.boatX += (this.sim.targetBoatX - this.sim.boatX) * followRate;

        const hookX = this.sim.boatX + 34;
        const levelSpeedBoost = 1 + (this.level - 1) * 0.06;
        const marineBoost = this.marine.fishSpeedBoost || 1.0;

        this.sim.fishes.forEach((fish) => {
            fish.x += fish.dir * fish.speed * this.diffConf.speedMultiplier * levelSpeedBoost * marineBoost * 60 * dt;
            fish.y = fish.baseY + Math.sin(this.sim.time * 2.4 + fish.phase) * fish.bobAmp;
            if (fish.dir > 0 && fish.x > LOGICAL_W + 75) fish.x = -75;
            if (fish.dir < 0 && fish.x < -75) fish.x = LOGICAL_W + 75;
        });

        this.sim.jellyfishes.forEach((j) => {
            j.x += j.dir * j.speed * 60 * dt;
            j.y = j.baseY + Math.sin(this.sim.time * 2 + j.phase) * 14;
            if (j.dir > 0 && j.x > LOGICAL_W + 50) j.x = -50;
            if (j.dir < 0 && j.x < -50) j.x = LOGICAL_W + 50;
        });

        if (this.sim.pearl) {
            this.sim.pearl.life -= dt;
            if (this.sim.pearl.life <= 0) {
                this.sim.pearl = null;
                this.sim.pearlCooldown = 7;
            }
        } else {
            this.sim.pearlCooldown -= dt;
            if (this.sim.pearlCooldown <= 0) {
                this.sim.pearl = createPearlEntity();
            }
        }

        const restHookY = getWaveHeight(hookX, this.sim.time) + 12;

        if (this.sim.hookState === 'idle') {
            this.sim.hookY = restHookY;
        } else if (this.sim.hookState === 'dropping') {
            this.sim.hookY += this.diffConf.dropSpeed * 60 * dt;

            if (!this.sim.wasSubmerged && this.sim.hookY > WATER_SURFACE_Y + 6) {
                this.sim.wasSubmerged = true;
                this.spawnParticles(hookX, WATER_SURFACE_Y + 2, '#bae6fd', 10, 2.4);
            }

            // Jellyfish Hazard Check
            for (const jelly of this.sim.jellyfishes) {
                if (Math.hypot(hookX - jelly.x, this.sim.hookY - jelly.y) < 26) {
                    this.sim.hookState = 'retracting';
                    const penalty = this.diffConf.zapPenalty || 75;
                    this.score = Math.max(0, this.score - penalty);
                    this.comboCount = 0;
                    this.sim.shakeTime = 0.25;
                    this.updateHUD();
                    this.catchBanner.textContent = `Zapped by Jellyfish! -${penalty} marks`;
                    this.spawnParticles(jelly.x, jelly.y, '#fb7185', 18, 3.6);
                    this.spawnPopup(jelly.x, jelly.y - 16, `-${penalty} ZAP!`, '#fb7185', 16);
                    if (window.soundEngine) window.soundEngine.playZap();
                    break;
                }
            }

            // Pearl Oyster Check
            if (this.sim.hookState === 'dropping' && this.sim.pearl) {
                if (Math.hypot(hookX - this.sim.pearl.x, this.sim.hookY - this.sim.pearl.y) < 26) {
                    this.sim.caughtEntity = { ...this.sim.pearl };
                    this.sim.pearl = null;
                    this.sim.pearlCooldown = 11;
                    this.sim.hookState = 'retracting';
                    this.spawnParticles(hookX, this.sim.hookY, '#fde047', 16, 3.2);
                    if (window.soundEngine) window.soundEngine.playCatch(true);
                }
            }

            // Fish Catch Check
            if (this.sim.hookState === 'dropping') {
                for (let i = 0; i < this.sim.fishes.length; i++) {
                    const fish = this.sim.fishes[i];
                    if (Math.hypot(hookX - fish.x, this.sim.hookY - fish.y) < fish.species.sizeX * 0.72) {
                        this.sim.caughtEntity = fish;
                        this.sim.fishes[i] = createFishEntity(pickNextSpecies(this.level), true);
                        this.sim.hookState = 'retracting';
                        this.spawnParticles(hookX, this.sim.hookY, fish.species.color, 14, 2.8);
                        if (window.soundEngine) {
                            window.soundEngine.playCatch(fish.species.rarity === 'Rare' || fish.species.rarity === 'Legendary');
                        }
                        if (fish.species.isSpecial || fish.species.id === 'oracle') {
                            this.catchBanner.textContent = 'Hooked Golden Oracle Fish! Marc Conrad API Challenge Activated!';
                            this.openOracleChallenge();
                        }
                        break;
                    }
                }
            }

            if (this.sim.hookState === 'dropping' && this.sim.hookY >= LOGICAL_H - 28) {
                this.sim.hookState = 'retracting';
                this.comboCount = 0;
                if (window.soundEngine) window.soundEngine.playMiss();
            }
        } else if (this.sim.hookState === 'retracting') {
            const weightFactor = this.sim.caughtEntity ? 0.85 : 1.1;
            this.sim.hookY -= this.diffConf.retractSpeed * weightFactor * 60 * dt;

            if (this.sim.caughtEntity) {
                this.sim.caughtEntity.x = hookX;
                this.sim.caughtEntity.y = this.sim.hookY + 14;
            }

            if (this.sim.hookY <= restHookY) {
                this.sim.hookY = restHookY;
                this.sim.hookState = 'idle';
                this.sim.wasSubmerged = false;

                if (this.sim.caughtEntity) {
                    this.spawnParticles(hookX, WATER_SURFACE_Y, '#e0f2fe', 12, 2.8);

                    if (this.sim.caughtEntity.kind === 'pearl') {
                        const bonusMarks = Math.round(250 * this.diffConf.scoreMultiplier * this.marine.bonusMultiplier);
                        this.score += bonusMarks;
                        this.timeLeft += 5;
                        this.updateHUD();
                        this.spawnPopup(hookX, WATER_SURFACE_Y - 10, `+${bonusMarks} & +5s!`, '#fde047', 17);
                        this.catchBanner.textContent = `Sunken Pearl! +${bonusMarks} marks & +5s Time`;
                    } else {
                        const nowSec = performance.now() / 1000;
                        this.comboCount = (nowSec - this.lastCatchAt <= 6) ? this.comboCount + 1 : 1;
                        this.lastCatchAt = nowSec;

                        const sp = this.sim.caughtEntity.species;
                        const earned = Math.round(sp.points * this.diffConf.scoreMultiplier * this.marine.bonusMultiplier);
                        this.score += earned;
                        this.catches += 1;
                        this.updateHUD();

                        const label = this.comboCount > 1 ? `+${earned} (x${this.comboCount})` : `+${earned}`;
                        this.spawnPopup(hookX, WATER_SURFACE_Y - 8, label, sp.color, 17);
                        this.catchBanner.textContent = `Caught ${sp.name} · +${earned} marks${this.marine.bonusPercent > 0 ? ` (${this.marine.tideLabel})` : ''}`;
                    }

                    this.sim.caughtEntity = null;
                    if (this.score >= this.targetMarks && !this.isOracleOpen) {
                        this.handleMissionOutcome();
                    }
                }
            }
        }

        this.sim.bubbles.forEach((b) => {
            b.y -= b.speed * 60 * dt;
            b.x += Math.sin(this.sim.time * 2 + b.wobble) * 0.22;
            if (b.y < WATER_SURFACE_Y + 6) {
                b.y = LOGICAL_H - 18;
                b.x = Math.random() * LOGICAL_W;
            }
        });

        for (let i = this.sim.particles.length - 1; i >= 0; i--) {
            const p = this.sim.particles[i];
            p.x += p.vx * 60 * dt;
            p.y += p.vy * 60 * dt;
            p.life -= p.decay * 60 * dt;
            if (p.life <= 0) this.sim.particles.splice(i, 1);
        }

        for (let i = this.sim.popups.length - 1; i >= 0; i--) {
            const pop = this.sim.popups[i];
            pop.y -= 34 * dt;
            pop.life -= 0.8 * dt;
            if (pop.life <= 0) this.sim.popups.splice(i, 1);
        }

        if (this.sim.shakeTime > 0) {
            this.sim.shakeTime = Math.max(0, this.sim.shakeTime - dt);
        }
    }

    spawnParticles(x, y, color, count = 12, speed = 2.6) {
        for (let i = 0; i < count; i++) {
            const angle = Math.random() * Math.PI * 2;
            const mag = (0.4 + Math.random() * 0.9) * speed;
            this.sim.particles.push({
                x, y,
                vx: Math.cos(angle) * mag,
                vy: Math.sin(angle) * mag - 0.6,
                r: 1.5 + Math.random() * 2.8,
                life: 1,
                decay: 0.02 + Math.random() * 0.02,
                color,
            });
        }
    }

    spawnPopup(x, y, text, color = '#67e8f9', size = 16) {
        this.sim.popups.push({
            x: Math.max(75, Math.min(LOGICAL_W - 75, x)),
            y, text, color, size, life: 1,
        });
    }
}

document.addEventListener('DOMContentLoaded', () => {
    window.gameApp = new FishCatcherGame();
});
