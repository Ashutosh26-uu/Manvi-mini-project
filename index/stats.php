<?php
// ============================================================
// api/stats.php  —  GET (auth required)
// Returns complaint statistics based on role
// ============================================================
require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') jsonError('Method not allowed', 405);

$user = requireAuth();
$db   = getDB();

if ($user['role'] === 'student') {
    $stmt = $db->prepare(
        "SELECT
            COUNT(*) AS total,
            SUM(status='Pending') AS pending,
            SUM(status='In-Progress') AS in_progress,
            SUM(status='Resolved') AS resolved,
            SUM(status='Rejected') AS rejected
         FROM complaints WHERE student_id = ?"
    );
    $stmt->execute([$user['id']]);
} elseif (in_array($user['role'], ['admin', 'warden'], true)) {
    $stmt = $db->prepare(
        "SELECT
            COUNT(*) AS total,
            SUM(status='Pending') AS pending,
            SUM(status='In-Progress') AS in_progress,
            SUM(status='Resolved') AS resolved,
            SUM(status='Rejected') AS rejected
         FROM complaints WHERE assigned_dept = ?"
    );
    $stmt->execute([$user['department']]);
} else {
    // superadmin — all
    $stmt = $db->query(
        "SELECT
            COUNT(*) AS total,
            SUM(status='Pending') AS pending,
            SUM(status='In-Progress') AS in_progress,
            SUM(status='Resolved') AS resolved,
            SUM(status='Rejected') AS rejected
         FROM complaints"
    );
}

$row = $stmt->fetch();

$total    = (int)($row['total']       ?? 0);
$resolved = (int)($row['resolved']    ?? 0);

jsonSuccess([
    'total'           => $total,
    'pending'         => (int)($row['pending']     ?? 0),
    'in_progress'     => (int)($row['in_progress'] ?? 0),
    'resolved'        => $resolved,
    'rejected'        => (int)($row['rejected']    ?? 0),
    'resolution_rate' => $total > 0 ? round(($resolved / $total) * 100) : 0,
], 'Statistics fetched');