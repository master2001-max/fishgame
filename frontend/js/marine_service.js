/**
 * Open-Meteo Marine Telemetry Client Service
 * File: frontend/js/marine_service.js
 * 
 * Demonstrates:
 * - Theme C (Interoperability): Async HTTP GET + JSON consumption via our PHP backend proxy.
 * - Theme A (Low Coupling & High Cohesion): Single shared client reused by dashboard.php and game.php.
 */

const MarineService = {
    /**
     * Fetches live marine weather telemetry for a given ocean zone from our PHP proxy.
     * @param {string} zoneId ('reef' | 'bay' | 'fjord' | 'trench')
     * @returns {Promise<object>}
     */
    async fetchCondition(zoneId = 'reef') {
        const res = await fetch(`../backend/api/ocean_weather.php?zone=${encodeURIComponent(zoneId)}`);
        if (!res.ok) {
            throw new Error(`HTTP ${res.status}`);
        }
        const data = await res.json();
        if (!data || !data.success) {
            throw new Error(data?.error || 'Failed to load marine telemetry');
        }
        return data;
    },

    /**
     * Renders live telemetry metrics cleanly into any matching DOM container set.
     * Keeps UI binding declarative and beginner-friendly.
     */
    renderTelemetryWidget(data, elements) {
        if (!data || !elements) return;

        const { zone, telemetry, gameplay, source, isLive } = data;

        if (elements.zoneTitle) elements.zoneTitle.textContent = `${zone.name}`;
        if (elements.zoneRegion) elements.zoneRegion.textContent = zone.region;
        if (elements.waveHeight) elements.waveHeight.textContent = `${telemetry.waveHeight} m`;
        if (elements.seaTemp) elements.seaTemp.textContent = `${telemetry.seaTemp} °C`;
        if (elements.currentVel) elements.currentVel.textContent = `${telemetry.currentVelocity} km/h`;
        if (elements.tideLabel) elements.tideLabel.textContent = gameplay.tideLabel;
        if (elements.advisory) elements.advisory.textContent = gameplay.advisory;
        if (elements.sourceBadge) {
            elements.sourceBadge.textContent = isLive ? 'LIVE API' : 'CACHED';
            elements.sourceBadge.className = `telemetry-source-pill ${isLive ? 'is-live' : 'is-cached'}`;
            elements.sourceBadge.title = source;
        }
        if (elements.bonusPill) {
            elements.bonusPill.textContent = gameplay.bonusPercent > 0
                ? `+${gameplay.bonusPercent}% Tide Bonus`
                : 'Standard Marks';
            elements.bonusPill.className = `tide-bonus-pill tide-${gameplay.tideLevel}`;
        }
    }
};

window.MarineService = MarineService;
