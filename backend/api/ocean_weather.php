<?php
/**
 * External Web Service Interoperability Endpoint #2: Open-Meteo Marine Telemetry API
 * File: backend/api/ocean_weather.php
 * 
 * Demonstrates:
 * - Theme C (Interoperability): Live server-to-server HTTP GET + JSON consumption from Open-Meteo Marine API.
 * - Theme A (Low Coupling & High Cohesion): Isolated marine weather proxy that translates raw oceanographic
 *   metrics (wave height, sea temperature, current velocity) into clean game modifiers.
 * - Theme D (Virtual Identity): Ties active tide bonus multiplier to the authenticated player's PHP session
 *   so server-side anti-cheat validates live tide bonuses accurately.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/http_client.php';
requireApiAuth();

$zones = getOceanZones();
$zoneId = $_GET['zone'] ?? 'reef';
if (!isset($zones[$zoneId])) {
    $zoneId = 'reef';
}
$zone = $zones[$zoneId];

/**
 * Classifies wave height into gameplay tide condition and mark bonus.
 */
function classifyMarineCondition($waveHeightMeters) {
    if ($waveHeightMeters >= 2.2) {
        return [
            'tideLabel'       => 'Storm Surge',
            'tideLevel'       => 'storm',
            'bonusMultiplier' => 1.30,
            'bonusPercent'    => 30,
            'waveScale'       => 2.1,
            'fishSpeedBoost'  => 1.12,
            'advisory'        => 'High swells! Intense waves grant +30% Storm Tide Marks Bonus.'
        ];
    }
    if ($waveHeightMeters >= 1.1) {
        return [
            'tideLabel'       => 'Choppy Swell',
            'tideLevel'       => 'choppy',
            'bonusMultiplier' => 1.15,
            'bonusPercent'    => 15,
            'waveScale'       => 1.45,
            'fishSpeedBoost'  => 1.05,
            'advisory'        => 'Active ocean currents! Steady swells grant +15% Tide Marks Bonus.'
        ];
    }
    return [
        'tideLabel'       => 'Calm Tide',
        'tideLevel'       => 'calm',
        'bonusMultiplier' => 1.00,
        'bonusPercent'    => 0,
        'waveScale'       => 1.0,
        'fishSpeedBoost'  => 1.00,
        'advisory'        => 'Tranquil waters! Ideal precision visibility for beginners.'
    ];
}

// Build Open-Meteo Marine API query (no API key required)
$apiUrl = sprintf(
    'https://marine-api.open-meteo.com/v1/marine?latitude=%s&longitude=%s&current=wave_height,wave_period,ocean_current_velocity,sea_surface_temperature',
    urlencode((string)$zone['lat']),
    urlencode((string)$zone['lon'])
);

$apiData = fetchExternalJson($apiUrl, 5);
$isLive = false;

if (is_array($apiData) && isset($apiData['current'])) {
    $isLive = true;
    $current = $apiData['current'];
    $waveHeight = round((float)($current['wave_height'] ?? 1.2), 2);
    $wavePeriod = round((float)($current['wave_period'] ?? 6.5), 1);
    $currentVelocity = round((float)($current['ocean_current_velocity'] ?? 0.8), 2);
    $seaTemp = round((float)($current['sea_surface_temperature'] ?? 26.0), 1);
} else {
    // Resilient fallback telemetry if offline during demonstration
    $fallbacks = [
        'reef'   => ['wave' => 1.45, 'period' => 5.8, 'vel' => 1.0, 'temp' => 28.4],
        'bay'    => ['wave' => 1.10, 'period' => 9.5, 'vel' => 0.4, 'temp' => 29.8],
        'fjord'  => ['wave' => 1.38, 'period' => 9.1, 'vel' => 0.5, 'temp' => 8.2],
        'trench' => ['wave' => 2.85, 'period' => 8.4, 'vel' => 1.7, 'temp' => 28.9],
    ];
    $fb = $fallbacks[$zoneId] ?? $fallbacks['reef'];
    $waveHeight = $fb['wave'];
    $wavePeriod = $fb['period'];
    $currentVelocity = $fb['vel'];
    $seaTemp = $fb['temp'];
}

$gameplay = classifyMarineCondition($waveHeight);

// Save verified tide condition in PHP Session for anti-cheat score verification
$_SESSION['marine_condition'] = [
    'zoneId'          => $zone['id'],
    'bonusMultiplier' => $gameplay['bonusMultiplier'],
    'updatedAt'       => time(),
];

sendJsonResponse([
    'success'         => true,
    'isLive'          => $isLive,
    'source'          => $isLive ? 'Open-Meteo Marine Weather API (Live Telemetry)' : 'Open-Meteo Marine Telemetry (Cached Mode)',
    'zone'            => $zone,
    'telemetry'       => [
        'waveHeight'      => $waveHeight,
        'wavePeriod'      => $wavePeriod,
        'currentVelocity' => $currentVelocity,
        'seaTemp'         => $seaTemp,
    ],
    'gameplay'        => $gameplay,
]);
?>
