<?php
/**
 * Database Configuration & Session Security
 * File: backend/config/database.php
 * 
 * Demonstrates:
 * - Low Coupling: Database persistence isolated from UI presentation.
 * - PDO (PHP Data Objects) with Prepared Statements.
 * - Virtual Identity: PHP Session management.
 */

// Start session if not already active and headers not sent
if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    session_start();
}

// XAMPP Default MySQL Credentials
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'fish_catcher');
define('DB_USER', 'root');
define('DB_PASS', '');

/**
 * Returns a singleton PDO connection.
 * @return PDO
 */
function getDBConnection() {
    static $pdo = null;

    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            http_response_code(500);
            die(json_encode([
                'success' => false,
                'error'   => 'Database connection failed: ' . $e->getMessage()
            ]));
        }
    }

    return $pdo;
}

/**
 * Checks if a player is currently authenticated.
 * @return bool
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Enforces authentication on protected frontend pages.
 */
function requireAuth() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

/**
 * Enforces authentication on JSON API endpoints.
 */
function requireApiAuth() {
    if (!isLoggedIn()) {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'error'   => 'Unauthorized: Please sign in to perform this action.'
        ]);
        exit;
    }
}

/**
 * Returns default level progression map.
 * @return array
 */
function getDefaultProgress() {
    return [
        'Easy'   => ['currentLevel' => 1, 'completed' => []],
        'Normal' => ['currentLevel' => 1, 'completed' => []],
        'Hard'   => ['currentLevel' => 1, 'completed' => []]
    ];
}

/**
 * Returns default game settings.
 * @return array
 */
function getDefaultSettings() {
    return [
        'music'      => true,
        'sfx'        => true,
        'difficulty' => 'Easy',
        'lureStyle'  => 'biolum',
        'zone'       => 'reef',
    ];
}

/**
 * Returns supported expedition fishing zones for Open-Meteo Marine API.
 * Centralizing this avoids duplicating coordinates across pages and proxies.
 * @return array
 */
function getOceanZones() {
    return [
        'reef' => [
            'id'    => 'reef',
            'name'  => 'Great Barrier Reef',
            'region'=> 'Coral Sea, Australia',
            'lat'   => -18.2871,
            'lon'   => 147.6992,
            'theme' => 'tropical',
            'desc'  => 'Warm sunlit coral shallows teeming with reef fish.',
        ],
        'bay' => [
            'id'    => 'bay',
            'name'  => 'Emerald Bay',
            'region'=> 'Indian Ocean, Sri Lanka',
            'lat'   => 6.0329,
            'lon'   => 80.2168,
            'theme' => 'emerald',
            'desc'  => 'Vibrant equatorial currents with steady swells.',
        ],
        'fjord' => [
            'id'    => 'fjord',
            'name'  => 'Lofoten Fjord',
            'region'=> 'Norwegian Sea, Arctic',
            'lat'   => 68.2342,
            'lon'   => 14.5683,
            'theme' => 'arctic',
            'desc'  => 'Crisp icy depths illuminated by northern twilight.',
        ],
        'trench' => [
            'id'    => 'trench',
            'name'  => 'Challenger Trench',
            'region'=> 'Western Pacific Abyss',
            'lat'   => 11.3733,
            'lon'   => 142.5917,
            'theme' => 'abyss',
            'desc'  => 'High-wave storm zone with maximum tide mark bonuses.',
        ],
    ];
}

/**
 * Returns hunter rank title and next-rank threshold based on score.
 * @param int $score
 * @return array
 */
function getHunterRankInfo($score) {
    $tiers = [
        ['min' => 0,    'next' => 600,  'title' => 'Deckhand'],
        ['min' => 600,  'next' => 1400, 'title' => 'Wave Tracker'],
        ['min' => 1400, 'next' => 2200, 'title' => 'Reef Master'],
        ['min' => 2200, 'next' => 3000, 'title' => 'Abyss Stalker'],
        ['min' => 3000, 'next' => null, 'title' => 'Tide Sovereign'],
    ];

    $current = $tiers[0];
    foreach ($tiers as $tier) {
        if ($score >= $tier['min']) {
            $current = $tier;
        }
    }

    $percent = 100;
    if ($current['next'] !== null) {
        $span = $current['next'] - $current['min'];
        $percent = min(100, max(0, (int)round((($score - $current['min']) / $span) * 100)));
    }

    return [
        'title'   => $current['title'],
        'min'     => $current['min'],
        'next'    => $current['next'],
        'percent' => $percent,
    ];
}

/**
 * Returns hunter rank title based on score.
 * @param int $score
 * @return string
 */
function getHunterRankTitle($score) {
    $info = getHunterRankInfo($score);
    return $info['title'];
}

/**
 * Outputs a JSON response and exits.
 * @param array $data
 * @param int $statusCode
 */
function sendJsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}
?>