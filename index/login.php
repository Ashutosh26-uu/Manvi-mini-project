<?php
// ============================================================
// api/login.php  —  POST  { login_id, password, role }
// login_id = university ID  OR  email
// Returns: { token, user }
// ============================================================
require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonError('Method not allowed', 405);

$body     = getBody();
$loginId  = strtolower(trim($body['login_id'] ?? ''));
$password = $body['password'] ?? '';
$role     = trim($body['role'] ?? '');

if (!$loginId || !$password) jsonError('Login ID and password are required');
if (!$role)                  jsonError('Role is required');

$db = getDB();

// ── Find user by ID or email ─────────────────────────────────
$stmt = $db->prepare(
    'SELECT * FROM users WHERE (LOWER(id) = ? OR LOWER(email) = ?) AND is_verified = 1'
);
$stmt->execute([$loginId, $loginId]);
$user = $stmt->fetch();

if (!$user) {
    jsonError('User not found. Please register first.');
}

// ── Role mismatch check ──────────────────────────────────────
if ($user['role'] !== $role) {
    jsonError('Role does not match. Please select the correct role.');
}

// ── Password verify ──────────────────────────────────────────
if (!password_verify($password, $user['password_hash'])) {
    jsonError('Invalid password');
}

// ── Create session token ─────────────────────────────────────
$token   = generateToken(32);
$expires = date('Y-m-d H:i:s', time() + SESSION_TTL);

// Clean old sessions for this user first
$db->prepare('DELETE FROM sessions WHERE user_id = ?')->execute([$user['id']]);

$db->prepare(
    'INSERT INTO sessions (token, user_id, expires_at) VALUES (?, ?, ?)'
)->execute([$token, $user['id'], $expires]);

// ── Build safe user object (no password hash) ────────────────
$safeUser = [
    'id'         => $user['id'],
    'name'       => $user['name'],
    'role'       => $user['role'],
    'email'      => $user['email'],
    'phone'      => $user['phone'],
    'branch'     => $user['branch'],
    'year'       => $user['year'],
    'dept'       => $user['dept'],
    'department' => $user['department'],
];

jsonSuccess([
    'token'      => $token,
    'expires_at' => $expires,
    'user'       => $safeUser,
], 'Login successful');