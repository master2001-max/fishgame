<?php
/**
 * Update Hunter Settings Action
 * File: backend/actions/update_settings.php
 * 
 * Merges and saves audio preferences, active difficulty, lure rig, and expedition zone.
 */

require_once __DIR__ . '/../config/database.php';
requireApiAuth();

$userId = (int)$_SESSION['user_id'];
$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

$validDiffs  = ['Easy', 'Normal', 'Hard'];
$validLures  = ['steel', 'biolum', 'solar'];
$validZones  = array_keys(getOceanZones());

try {
    $pdo = getDBConnection();

    // Load current settings so partial updates (e.g., only changing zone or difficulty) preserve other preferences
    $fetchStmt = $pdo->prepare("SELECT settings, difficulty FROM users WHERE id = :id LIMIT 1");
    $fetchStmt->execute([':id' => $userId]);
    $row = $fetchStmt->fetch();

    $existing = $row && $row['settings'] ? json_decode($row['settings'], true) : getDefaultSettings();
    if (!is_array($existing)) {
        $existing = getDefaultSettings();
    }

    $difficulty = isset($input['difficulty']) && in_array($input['difficulty'], $validDiffs)
        ? $input['difficulty']
        : ($existing['difficulty'] ?? ($row['difficulty'] ?? 'Easy'));

    $lureStyle = isset($input['lureStyle']) && in_array($input['lureStyle'], $validLures)
        ? $input['lureStyle']
        : ($existing['lureStyle'] ?? 'biolum');

    $zone = isset($input['zone']) && in_array($input['zone'], $validZones)
        ? $input['zone']
        : ($existing['zone'] ?? 'reef');

    $music = array_key_exists('music', $input)
        ? filter_var($input['music'], FILTER_VALIDATE_BOOLEAN)
        : (bool)($existing['music'] ?? true);

    $sfx = array_key_exists('sfx', $input)
        ? filter_var($input['sfx'], FILTER_VALIDATE_BOOLEAN)
        : (bool)($existing['sfx'] ?? true);

    $settings = [
        'music'      => $music,
        'sfx'        => $sfx,
        'difficulty' => $difficulty,
        'lureStyle'  => $lureStyle,
        'zone'       => $zone,
    ];

    $stmt = $pdo->prepare("UPDATE users SET settings = :settings, difficulty = :difficulty WHERE id = :id");
    $stmt->execute([
        ':settings'   => json_encode($settings),
        ':difficulty' => $difficulty,
        ':id'         => $userId,
    ]);

    sendJsonResponse(['success' => true, 'settings' => $settings]);
} catch (Exception $e) {
    sendJsonResponse(['success' => false, 'error' => $e->getMessage()], 500);
}
?>
