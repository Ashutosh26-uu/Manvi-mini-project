<?php
// ============================================================
// api/change_password.php  —  POST (auth required)
// Body: { current_password, new_password, confirm_password }
// ============================================================
require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonError('Method not allowed', 405);

$user = requireAuth();
$body = getBody();

$currentPassword = $body['current_password']  ?? '';
$newPassword     = $body['new_password']       ?? '';
$confirmPassword = $body['confirm_password']   ?? '';

if (!$currentPassword || !$newPassword || !$confirmPassword) {
    jsonError('All password fields are required');
}
if ($newPassword !== $confirmPassword) {
    jsonError('New passwords do not match');
}
if (strlen($newPassword) < 4) {
    jsonError('Password must be at least 4 characters');
}

$db = getDB();

// Fetch current hash
$stmt = $db->prepare('SELECT password_hash FROM users WHERE id = ?');
$stmt->execute([$user['id']]);
$row = $stmt->fetch();

if (!$row || !password_verify($currentPassword, $row['password_hash'])) {
    jsonError('Current password is incorrect');
}

$newHash = password_hash($newPassword, PASSWORD_BCRYPT);
$db->prepare('UPDATE users SET password_hash = ?, updated_at = NOW() WHERE id = ?')
   ->execute([$newHash, $user['id']]);

// Invalidate all other sessions for security
$db->prepare('DELETE FROM sessions WHERE user_id = ?')->execute([$user['id']]);

jsonSuccess([], 'Password changed successfully. Please login again.');