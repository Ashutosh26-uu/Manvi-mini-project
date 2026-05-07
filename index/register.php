<?php
// ============================================================
// api/register.php  —  POST
// Body (student):
//   { role, name, phone, email, password, uuid, branch, year }
// Body (admin/warden/superadmin):
//   { role, name, phone, email, password, admin_id, department }
// ============================================================
require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonError('Method not allowed', 405);

$body = getBody();

// ── Common fields ────────────────────────────────────────────
$role     = trim($body['role']     ?? '');
$name     = trim($body['name']     ?? '');
$phone    = trim($body['phone']    ?? '');
$email    = strtolower(trim($body['email']    ?? ''));
$password = $body['password'] ?? '';

// ── Validate common ──────────────────────────────────────────
$validRoles = ['student', 'admin', 'warden', 'superadmin'];
if (!in_array($role, $validRoles, true))  jsonError('Invalid role');
if (!$name)                               jsonError('Full name is required');
if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) jsonError('Valid email is required');
if (!$phone)                              jsonError('Phone number is required');
if (strlen($password) < 4)               jsonError('Password must be at least 4 characters');

$db = getDB();

// ── Role-specific fields & user ID ──────────────────────────
$userId     = '';
$branch     = null;
$year       = null;
$dept       = null;
$department = null;

if ($role === 'student') {
    $userId = trim($body['uuid']   ?? '');
    $branch = trim($body['branch'] ?? '');
    $year   = trim($body['year']   ?? '');
    $dept   = 'CSE'; // default; students can update via profile

    if (!$userId) jsonError('University ID is required');
    if (!$branch) jsonError('Branch is required');
    if (!$year)   jsonError('Year is required');
} else {
    $userId     = trim($body['admin_id']   ?? '');
    $department = trim($body['department'] ?? '');

    if (!$userId)     jsonError('Admin/Warden ID is required');
    if (!$department) jsonError('Department is required');
}

// ── Check uniqueness ─────────────────────────────────────────
$stmt = $db->prepare('SELECT id FROM users WHERE id = ? OR email = ?');
$stmt->execute([$userId, $email]);
if ($stmt->fetch()) {
    jsonError('User ID or Email already exists');
}

// ── Hash password ────────────────────────────────────────────
$hash = password_hash($password, PASSWORD_BCRYPT);

// ── Insert user ──────────────────────────────────────────────
$stmt = $db->prepare(
    'INSERT INTO users (id, name, role, email, phone, password_hash, branch, year, dept, department, is_verified)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)'
);
$stmt->execute([$userId, $name, $role, $email, $phone, $hash, $branch, $year, $dept, $department]);

jsonSuccess(
    ['user_id' => $userId, 'role' => $role],
    ucfirst($role) . ' registered successfully! Please login.',
    201
);