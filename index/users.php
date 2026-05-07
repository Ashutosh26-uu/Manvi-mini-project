<?php
// ============================================================
// api/users.php
//
// GET    → list all users (superadmin only)
// PUT    → update own profile  { name, email, phone }
// POST   → add new admin/warden (superadmin only)
// DELETE → delete user (superadmin only)
// ============================================================
require_once __DIR__ . '/config.php';

$method = $_SERVER['REQUEST_METHOD'];
$user   = requireAuth();
$db     = getDB();

switch ($method) {

    // ──────────────────────────────────────────────────────────
    case 'GET':
        if ($user['role'] !== 'superadmin') jsonError('Access denied', 403);

        $stmt  = $db->query('SELECT id, name, role, email, phone, branch, year, dept, department, is_verified, created_at FROM users ORDER BY role, name');
        $users = $stmt->fetchAll();
        jsonSuccess($users, 'Users fetched');
        break;

    // ──────────────────────────────────────────────────────────
    case 'PUT':
        $body  = getBody();
        $name  = trim($body['name']  ?? '');
        $email = strtolower(trim($body['email'] ?? ''));
        $phone = trim($body['phone'] ?? '');

        if (!$name || !$email || !$phone) jsonError('Name, email and phone are required');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) jsonError('Invalid email format');

        // Check email uniqueness (exclude own record)
        $stmt = $db->prepare('SELECT id FROM users WHERE email = ? AND id != ?');
        $stmt->execute([$email, $user['id']]);
        if ($stmt->fetch()) jsonError('Email already used by another account');

        $db->prepare('UPDATE users SET name = ?, email = ?, phone = ?, updated_at = NOW() WHERE id = ?')
           ->execute([$name, $email, $phone, $user['id']]);

        jsonSuccess(['id' => $user['id'], 'name' => $name, 'email' => $email, 'phone' => $phone], 'Profile updated');
        break;

    // ──────────────────────────────────────────────────────────
    case 'POST':
        // Superadmin adds new admin/warden directly
        if ($user['role'] !== 'superadmin') jsonError('Access denied', 403);

        $body       = getBody();
        $newId      = trim($body['id']         ?? '');
        $newName    = trim($body['name']       ?? '');
        $newDept    = trim($body['department'] ?? '');
        $newRole    = trim($body['role']       ?? '');
        $newEmail   = strtolower(trim($body['email'] ?? $newId . '@college.edu'));
        $newPhone   = trim($body['phone']      ?? '');

        $validRoles = ['admin', 'warden'];
        if (!in_array($newRole, $validRoles, true)) jsonError('Role must be admin or warden');
        if (!$newId)   jsonError('User ID is required');
        if (!$newName) jsonError('Full name is required');
        if (!$newDept) jsonError('Department is required');

        // Check uniqueness
        $stmt = $db->prepare('SELECT id FROM users WHERE id = ? OR email = ?');
        $stmt->execute([$newId, $newEmail]);
        if ($stmt->fetch()) jsonError('User ID or email already exists');

        $defaultPass = $newRole === 'admin' ? 'admin123' : 'demo123';
        $hash        = password_hash($defaultPass, PASSWORD_BCRYPT);

        $db->prepare(
            'INSERT INTO users (id, name, role, email, phone, password_hash, department, is_verified)
             VALUES (?, ?, ?, ?, ?, ?, ?, 1)'
        )->execute([$newId, $newName, $newRole, $newEmail, $newPhone, $hash, $newDept]);

        jsonSuccess(
            ['id' => $newId, 'name' => $newName, 'role' => $newRole, 'department' => $newDept, 'default_password' => $defaultPass],
            ucfirst($newRole) . " '$newName' added. Default password: $defaultPass",
            201
        );
        break;

    // ──────────────────────────────────────────────────────────
    case 'DELETE':
        if ($user['role'] !== 'superadmin') jsonError('Access denied', 403);

        $body   = getBody();
        $delId  = trim($body['id'] ?? $_GET['id'] ?? '');
        if (!$delId) jsonError('User ID is required');
        if ($delId === $user['id']) jsonError('Cannot delete yourself');

        $stmt = $db->prepare('SELECT id FROM users WHERE id = ?');
        $stmt->execute([$delId]);
        if (!$stmt->fetch()) jsonError('User not found', 404);

        $db->prepare('DELETE FROM users WHERE id = ?')->execute([$delId]);
        jsonSuccess([], 'User deleted successfully');
        break;

    default:
        jsonError('Method not allowed', 405);
}