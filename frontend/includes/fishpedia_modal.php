<?php
/**
 * Reusable Fishpedia Modal (Species Catalog + Live Wikipedia API Details)
 * File: frontend/includes/fishpedia_modal.php
 * 
 * Demonstrates:
 * - Theme A (Low Coupling & High Cohesion): Shared partial used by dashboard.php and game.php.
 * - Theme C (Interoperability): Displays live fish biology & photos from backend/api/fish_info.php.
 */
?>
<div id="fishpediaModal" class="modal-overlay">
    <div class="modal-card fishpedia-modal-card animate-modal-enter">
        <div class="top-glow-line"></div>

        <header class="fishpedia-header">
            <div>
                <p class="auth-badge">Ocean Field Guide</p>
                <h2 class="fishpedia-title">Fishpedia · Species &amp; Details</h2>
            </div>
            <button type="button" id="closeFishpediaBtn" class="btn-ocean-secondary hud-icon-btn">
                <span>Close</span>
            </button>
        </header>

        <div class="fishpedia-layout">
            <!-- Left Species List -->
            <div id="fishpediaTabs" class="fishpedia-tabs"></div>

            <!-- Right Selected Fish Details + Live API Panel -->
            <div id="fishpediaDetailCard" class="fishpedia-detail-card">
                <div class="fishpedia-detail-top">
                    <div>
                        <span id="fpRarityBadge" class="fp-rarity-pill">COMMON</span>
                        <h3 id="fpSpeciesName" class="fp-species-name">Striped Clownfish</h3>
                        <p id="fpSciDesc" class="fp-sci-desc">Marine species</p>
                    </div>
                    <span id="fpApiSource" class="telemetry-source-pill is-live">LIVE WIKIPEDIA API</span>
                </div>

                <div id="fpSpecialBanner" class="fp-special-banner">
                    ★ <strong>SPECIAL FISH ALERT:</strong> Look for its glowing golden aura in the water! Catching this fish opens Dr. Marc Conrad's live puzzle for <strong>+200 Bonus Marks</strong>!
                </div>

                <div class="fp-body-grid">
                    <div class="fp-photo-frame">
                        <img id="fpPhotoImg" src="" alt="Fish species photo" class="fp-photo-img">
                        <div id="fpPhotoEmpty" class="fp-photo-empty">No Photo</div>
                    </div>

                    <div class="fp-stats-col">
                        <div class="fp-stat-row">
                            <span class="fp-stat-label">Game Marks</span>
                            <span id="fpPointsVal" class="fp-stat-val font-mono">40 pts</span>
                        </div>
                        <div class="fp-stat-row">
                            <span class="fp-stat-label">Swimming Depth</span>
                            <span id="fpDepthVal" class="fp-stat-val font-mono">95m – 195m</span>
                        </div>
                    </div>
                </div>

                <p id="fpSummaryText" class="fp-summary-text">
                    Select any fish from the list to load real marine facts from Wikipedia REST API.
                </p>

                <div class="fp-footer-row">
                    <a id="fpWikiLink" href="#" target="_blank" rel="noopener noreferrer" class="auth-link">
                        Read Full Article on Wikipedia ↗
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
