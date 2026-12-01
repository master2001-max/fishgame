/**
 * Fishpedia (Fish Species Encyclopedia & API Details) Controller
 * File: frontend/js/fishpedia.js
 * 
 * Demonstrates:
 * - Theme C (Interoperability): Fetches live species facts & photos from Wikipedia REST API via backend/api/fish_info.php.
 * - Theme B (Event-Driven Programming): Click events select any fish and load its live details.
 * - Theme A (Low Coupling & High Cohesion): Reads fish definitions from fish_config.js and renders cleanly
 *   into #fishpediaModal on both dashboard.php and game.php.
 */

const FishpediaController = {
    isInitialized: false,
    cache: {},
    onCloseCallback: null,

    init(options = {}) {
        if (this.isInitialized) return;
        this.isInitialized = true;
        this.onCloseCallback = options.onClose || null;

        const modal = document.getElementById('fishpediaModal');
        const closeBtn = document.getElementById('closeFishpediaBtn');
        const tabsContainer = document.getElementById('fishpediaTabs');

        if (!modal || !tabsContainer) return;

        const speciesList = window.FISH_SPECIES || [];
        tabsContainer.innerHTML = '';

        speciesList.forEach((sp, idx) => {
            const isSpecial = Boolean(sp.isSpecial || sp.id === 'oracle');
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = `fishpedia-tab-btn ${isSpecial ? 'is-special' : ''} ${idx === 0 ? 'active' : ''}`;
            btn.setAttribute('data-species', sp.id);

            const dot = document.createElement('span');
            dot.className = 'briefing-fish-dot';
            dot.style.backgroundColor = sp.color;

            const labelWrap = document.createElement('div');
            labelWrap.className = 'fishpedia-tab-text';

            const titleEl = document.createElement('div');
            titleEl.className = 'fishpedia-tab-name';
            titleEl.textContent = isSpecial ? `★ ${sp.name}` : sp.name;

            const ptsEl = document.createElement('div');
            ptsEl.className = 'fishpedia-tab-pts';
            ptsEl.textContent = isSpecial ? 'Special API (+200 Quiz)' : `${sp.points} pts · ${sp.rarity}`;

            labelWrap.appendChild(titleEl);
            labelWrap.appendChild(ptsEl);
            btn.appendChild(dot);
            btn.appendChild(labelWrap);

            btn.addEventListener('click', () => {
                if (window.soundEngine) window.soundEngine.playClick();
                this.selectSpecies(sp.id);
            });

            tabsContainer.appendChild(btn);
        });

        if (closeBtn) {
            closeBtn.addEventListener('click', () => {
                if (window.soundEngine) window.soundEngine.playClick();
                this.close();
            });
        }

        // Load first species cleanly
        if (speciesList.length > 0) {
            this.selectSpecies(speciesList[0].id);
        }
    },

    open(speciesId = null) {
        const modal = document.getElementById('fishpediaModal');
        if (!modal) return;
        this.init();
        modal.style.display = 'flex';
        if (speciesId) {
            this.selectSpecies(speciesId);
        }
    },

    close() {
        const modal = document.getElementById('fishpediaModal');
        if (modal) modal.style.display = 'none';
        if (typeof this.onCloseCallback === 'function') {
            this.onCloseCallback();
        }
    },

    async selectSpecies(speciesId) {
        const tabs = document.querySelectorAll('.fishpedia-tab-btn');
        tabs.forEach((t) => t.classList.toggle('active', t.getAttribute('data-species') === speciesId));

        const speciesList = window.FISH_SPECIES || [];
        const sp = speciesList.find((f) => f.id === speciesId);
        if (!sp) return;

        const isSpecial = Boolean(sp.isSpecial || sp.id === 'oracle');
        const detailCard = document.getElementById('fishpediaDetailCard');
        const nameEl = document.getElementById('fpSpeciesName');
        const rarityEl = document.getElementById('fpRarityBadge');
        const ptsEl = document.getElementById('fpPointsVal');
        const depthEl = document.getElementById('fpDepthVal');
        const specialNoteEl = document.getElementById('fpSpecialBanner');
        const descEl = document.getElementById('fpSciDesc');
        const extractEl = document.getElementById('fpSummaryText');
        const sourceBadge = document.getElementById('fpApiSource');
        const wikiLink = document.getElementById('fpWikiLink');
        const imgEl = document.getElementById('fpPhotoImg');
        const photoPlaceholder = document.getElementById('fpPhotoEmpty');

        if (detailCard) detailCard.classList.toggle('is-special-card', isSpecial);
        if (nameEl) nameEl.textContent = sp.name;
        if (rarityEl) {
            rarityEl.textContent = isSpecial ? 'SPECIAL API FISH' : sp.rarity.toUpperCase();
            rarityEl.className = `fp-rarity-pill ${isSpecial ? 'is-legendary' : ''}`;
        }
        if (ptsEl) ptsEl.textContent = isSpecial ? `${sp.points} pts + 200 API Bonus` : `${sp.points} pts`;
        if (depthEl) depthEl.textContent = `${sp.minDepth}m – ${sp.maxDepth}m`;
        if (specialNoteEl) specialNoteEl.style.display = isSpecial ? 'block' : 'none';

        if (descEl) descEl.textContent = 'Loading marine encyclopedia...';
        if (extractEl) extractEl.textContent = 'Fetching live species biology from Wikipedia REST API...';

        try {
            let apiData = this.cache[speciesId];
            if (!apiData) {
                const res = await fetch(`../backend/api/fish_info.php?species=${encodeURIComponent(speciesId)}`);
                apiData = await res.json();
                if (apiData && apiData.success) {
                    this.cache[speciesId] = apiData;
                }
            }

            if (apiData && apiData.success) {
                if (descEl) descEl.textContent = apiData.description || 'Marine Fish Species';
                if (extractEl) extractEl.textContent = apiData.extract || '';
                if (sourceBadge) {
                    sourceBadge.textContent = apiData.isLive ? 'LIVE WIKIPEDIA API' : 'CACHED ENCYCLOPEDIA';
                    sourceBadge.className = `telemetry-source-pill ${apiData.isLive ? 'is-live' : 'is-cached'}`;
                }
                if (wikiLink) wikiLink.href = apiData.articleUrl || '#';

                if (imgEl && photoPlaceholder) {
                    if (apiData.imageUrl) {
                        imgEl.src = apiData.imageUrl;
                        imgEl.alt = sp.name;
                        imgEl.style.display = 'block';
                        photoPlaceholder.style.display = 'none';
                    } else {
                        imgEl.style.display = 'none';
                        photoPlaceholder.style.display = 'flex';
                    }
                }
            }
        } catch (err) {
            if (extractEl) extractEl.textContent = 'Could not reach external Fishpedia service.';
        }
    }
};

window.FishpediaController = FishpediaController;
