<?php
// ============================================================
// api/logout.php  —  POST  (Authorization: Bearer <token>)
// ============================================================
require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonError('Method not allowed', 405);

$headers = getallheaders();
$auth    = $headers['Authorization'] ?? $headers['authorization'] ?? '';
$token   = trim(str_replace('Bearer', '', $auth));

if (!$token) {
    $body  = getBody();
    $token = $body['token'] ?? '';
}

if ($token) {
    $db = getDB();
    $db->prepare('DELETE FROM sessions WHERE token = ?')->execute([$token]);
}

jsonSuccess([], 'Logged out successfully');