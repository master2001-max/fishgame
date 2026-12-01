<?php
/**
 * Hunter Profile & Security Update Action
 * File: backend/actions/update_profile.php
 * 
 * Demonstrates:
 * - Theme D (Virtual Identity): Updating hunter display name & password securely.
 * - Theme A (Low Coupling & High Cohesion): Dedicated controller using PDO transactions & bcrypt.
 */

require_once __DIR__ . '/../config/database.php';
requireApiAuth();

$userId = (int)$_SESSION['user_id'];
$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
$action = $input['action'] ?? '';

try {
    $pdo = getDBConnection();

    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $userId]);
    $user = $stmt->fetch();

    if (!$user) {
        sendJsonResponse(['success' => false, 'error' => 'Hunter account not found.'], 404);
    }

    // ========================================================
    // ACTION 1: UPDATE HUNTER DISPLAY NAME
    // ========================================================
    if ($action === 'update_name') {
        $newName = trim($input['name'] ?? '');

        if (strlen($newName) < 2 || strlen($newName) > 32) {
            sendJsonResponse(['success' => false, 'error' => 'Hunter name must be between 2 and 32 characters.'], 400);
        }

        if (strtolower($newName) === strtolower($user['name']) && $newName === $user['name']) {
            sendJsonResponse(['success' => true, 'message' => 'Hunter name is already up to date.', 'name' => $newName]);
        }

        // Ensure uniqueness across other hunters
        $dupStmt = $pdo->prepare("SELECT id FROM users WHERE LOWER(name) = LOWER(:name) AND id != :id LIMIT 1");
        $dupStmt->execute([':name' => $newName, ':id' => $userId]);
        if ($dupStmt->fetch()) {
            sendJsonResponse(['success' => false, 'error' => 'That hunter name is already taken by another player.'], 409);
        }

        // Update both users and leaderboard scores tables atomically
        $pdo->beginTransaction();
        $pdo->prepare("UPDATE users SET name = :name WHERE id = :id")->execute([':name' => $newName, ':id' => $userId]);
        $pdo->prepare("UPDATE scores SET name = :name WHERE user_id = :id")->execute([':name' => $newName, ':id' => $userId]);
        $pdo->commit();

        $_SESSION['user_name'] = $newName;

        sendJsonResponse([
            'success' => true,
            'message' => 'Hunter name updated successfully!',
            'name'    => $newName,
        ]);
    }

    // ========================================================
    // ACTION 2: CHANGE ACCOUNT PASSWORD
    // ========================================================
    if ($action === 'update_password') {
        $currentPassword = $input['currentPassword'] ?? '';
        $newPassword     = $input['newPassword'] ?? '';
        $confirmPassword = $input['confirmPassword'] ?? '';

        if (empty($currentPassword) || empty($newPassword)) {
            sendJsonResponse(['success' => false, 'error' => 'Please fill in all password fields.'], 400);
        }

        if (!password_verify($currentPassword, $user['password'])) {
            sendJsonResponse(['success' => false, 'error' => 'Current password is incorrect.'], 401);
        }

        if (strlen($newPassword) < 6) {
            sendJsonResponse(['success' => false, 'error' => 'New password must be at least 6 characters long.'], 400);
        }

        if ($newPassword !== $confirmPassword) {
            sendJsonResponse(['success' => false, 'error' => 'New password and confirmation do not match.'], 400);
        }

        $hashed = password_hash($newPassword, PASSWORD_BCRYPT);
        $pdo->prepare("UPDATE users SET password = :pass WHERE id = :id")->execute([
            ':pass' => $hashed,
            ':id'   => $userId,
        ]);

        sendJsonResponse([
            'success' => true,
            'message' => 'Password changed securely!',
        ]);
    }

    sendJsonResponse(['success' => false, 'error' => 'Invalid profile action requested.'], 400);
} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    sendJsonResponse(['success' => false, 'error' => 'Server error: ' . $e->getMessage()], 500);
}
?>
