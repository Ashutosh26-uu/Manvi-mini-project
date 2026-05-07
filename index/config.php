<?php
// ============================================================
// api/config.php  —  DB config + shared helpers
// ============================================================

// ── Database credentials ────────────────────────────────────
define('DB_HOST', 'localhost');
define('DB_NAME', 'college_complaint_hub');
define('DB_USER', 'root');
define('DB_PASS', 'Ashutosh');
define('DB_CHARSET', 'utf8mb4');

// ── Session token lifetime (seconds) ────────────────────────
define('SESSION_TTL', 3600 * 8); // 8 hours

// ── CORS headers (allow your front-end origin) ──────────────
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json; charset=utf-8');

// Pre-flight OPTIONS request → just exit
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// ── PDO connection (singleton) ───────────────────────────────
function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            jsonError('Database connection failed: ' . $e->getMessage(), 500);
        }
    }
    return $pdo;
}

// ── Response helpers ─────────────────────────────────────────
function jsonSuccess($data = [], string $message = 'Success', int $code = 200): never {
    http_response_code($code);
    echo json_encode(['success' => true, 'message' => $message, 'data' => $data]);
    exit;
}

function jsonError(string $message, int $code = 400): never {
    http_response_code($code);
    echo json_encode(['success' => false, 'message' => $message, 'data' => null]);
    exit;
}

// ── Read JSON body ───────────────────────────────────────────
function getBody(): array {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

// ── Token auth: returns user row or exits with 401 ──────────
function requireAuth(): array {
    $headers = getallheaders();
    $auth    = $headers['Authorization'] ?? $headers['authorization'] ?? '';
    $token   = trim(str_replace('Bearer', '', $auth));

    if (!$token) {
        // Also accept token from JSON body (fallback)
        $body  = getBody();
        $token = $body['token'] ?? '';
    }

    if (!$token) jsonError('Unauthorized: no token', 401);

    $db  = getDB();
    $stmt = $db->prepare(
        'SELECT s.user_id, s.expires_at, u.* 
           FROM sessions s 
           JOIN users u ON u.id = s.user_id 
          WHERE s.token = ? AND s.expires_at > NOW()'
    );
    $stmt->execute([$token]);
    $row = $stmt->fetch();
    if (!$row) jsonError('Unauthorized: invalid or expired token', 401);

    return $row;
}

// ── Generate secure random token ────────────────────────────
function generateToken(int $bytes = 32): string {
    return bin2hex(random_bytes($bytes));
}

// ── Map complaint category → assigned department ─────────────
function categoryToDept(string $cat): string {
    $map = [
        'Academics'        => 'Academics',
        'Hostel'           => "Men's Hostel",
        'Infrastructure'   => 'IT Infrastructure',
        'IT Infrastructure'=> 'IT Infrastructure',
        'Ragging'          => 'Discipline',
        'Cleanliness'      => 'Maintenance',
    ];
    return $map[$cat] ?? 'General';
}

// ── Generate next complaint ID ───────────────────────────────
function nextComplaintId(): string {
    $db   = getDB();
    $stmt = $db->query('SELECT COUNT(*) as cnt FROM complaints');
    $cnt  = (int)$stmt->fetch()['cnt'];
    return 'CMP-' . str_pad($cnt + 1, 3, '0', STR_PAD_LEFT);
}