<?php
// ============================================================
// api/complaints.php
//
// GET    → list complaints (filtered by role)
// POST   → create new complaint          (student)
// PUT    → update status/remarks         (admin/warden/superadmin)
//          OR edit title/desc/category   (student — own complaints)
// DELETE → delete complaint              (student — own | superadmin — any)
// ============================================================
require_once __DIR__ . '/config.php';

$method = $_SERVER['REQUEST_METHOD'];
$user   = requireAuth();
$db     = getDB();

// ── Auto-delete resolved complaints older than 30 days ───────
$db->exec(
    "DELETE FROM complaints WHERE status = 'Resolved' AND updated_at < DATE_SUB(NOW(), INTERVAL 30 DAY)"
);

switch ($method) {

    // ──────────────────────────────────────────────────────────
    case 'GET':
        $complaints = [];

        if ($user['role'] === 'student') {
            $stmt = $db->prepare('SELECT * FROM complaints WHERE student_id = ? ORDER BY created_at DESC');
            $stmt->execute([$user['id']]);
        } elseif (in_array($user['role'], ['admin', 'warden'], true)) {
            $stmt = $db->prepare('SELECT * FROM complaints WHERE assigned_dept = ? ORDER BY created_at DESC');
            $stmt->execute([$user['department']]);
        } else {
            // superadmin — all
            $stmt = $db->query('SELECT * FROM complaints ORDER BY created_at DESC');
        }

        $complaints = $stmt->fetchAll();

        // Normalise field names to match frontend expectations
        $out = array_map('normComplaint', $complaints);
        jsonSuccess($out, 'Complaints fetched');
        break;

    // ──────────────────────────────────────────────────────────
    case 'POST':
        if ($user['role'] !== 'student') jsonError('Only students can submit complaints', 403);

        $body        = getBody();
        $category    = trim($body['category']    ?? '');
        $title       = trim($body['title']       ?? '');
        $description = trim($body['description'] ?? '');

        $validCats = ['Academics','Hostel','Infrastructure','Ragging','Cleanliness','IT Infrastructure'];
        if (!in_array($category, $validCats, true)) jsonError('Invalid category');
        if (!$title)       jsonError('Title is required');
        if (!$description) jsonError('Description is required');

        $id           = nextComplaintId();
        $assignedDept = categoryToDept($category);

        $stmt = $db->prepare(
            'INSERT INTO complaints (id, student_id, student_name, category, title, description, status, assigned_dept, remarks)
             VALUES (?, ?, ?, ?, ?, ?, \'Pending\', ?, \'\')'
        );
        $stmt->execute([$id, $user['id'], $user['name'], $category, $title, $description, $assignedDept]);

        // Return the new complaint
        $new = $db->query("SELECT * FROM complaints WHERE id = " . $db->quote($id))->fetch();
        jsonSuccess(normComplaint($new), 'Complaint submitted successfully', 201);
        break;

    // ──────────────────────────────────────────────────────────
    case 'PUT':
        $body        = getBody();
        $complaintId = trim($body['id'] ?? '');
        if (!$complaintId) jsonError('Complaint ID is required');

        // Fetch existing complaint
        $stmt = $db->prepare('SELECT * FROM complaints WHERE id = ?');
        $stmt->execute([$complaintId]);
        $complaint = $stmt->fetch();
        if (!$complaint) jsonError('Complaint not found', 404);

        if ($user['role'] === 'student') {
            // Student can only edit their own, and only title/desc/category
            if ($complaint['student_id'] !== $user['id']) jsonError('Access denied', 403);

            $category    = trim($body['category']    ?? $complaint['category']);
            $title       = trim($body['title']       ?? $complaint['title']);
            $description = trim($body['description'] ?? $complaint['description']);

            if (!$title || !$description) jsonError('Title and description are required');

            $stmt = $db->prepare(
                'UPDATE complaints SET category = ?, title = ?, description = ?, assigned_dept = ?, updated_at = NOW()
                  WHERE id = ?'
            );
            $stmt->execute([$category, $title, $description, categoryToDept($category), $complaintId]);

        } elseif (in_array($user['role'], ['admin', 'warden'], true)) {
            // Admin/Warden can only update complaints in their department
            if ($complaint['assigned_dept'] !== $user['department']) jsonError('Access denied', 403);

            $validStatuses = ['Pending','In-Progress','Resolved','Rejected'];
            $status  = trim($body['status']  ?? $complaint['status']);
            $remarks = trim($body['remarks'] ?? $complaint['remarks']);

            if (!in_array($status, $validStatuses, true)) jsonError('Invalid status');

            $stmt = $db->prepare(
                'UPDATE complaints SET status = ?, remarks = ?, updated_at = NOW() WHERE id = ?'
            );
            $stmt->execute([$status, $remarks, $complaintId]);

        } elseif ($user['role'] === 'superadmin') {
            // Superadmin can update anything
            $validStatuses = ['Pending','In-Progress','Resolved','Rejected'];
            $status      = isset($body['status'])   ? trim($body['status'])   : $complaint['status'];
            $remarks     = isset($body['remarks'])  ? trim($body['remarks'])  : $complaint['remarks'];
            $category    = isset($body['category']) ? trim($body['category']) : $complaint['category'];
            $title       = isset($body['title'])    ? trim($body['title'])    : $complaint['title'];
            $description = isset($body['description']) ? trim($body['description']) : $complaint['description'];

            if (!in_array($status, $validStatuses, true)) jsonError('Invalid status');

            $stmt = $db->prepare(
                'UPDATE complaints SET status = ?, remarks = ?, category = ?, title = ?, description = ?, updated_at = NOW() WHERE id = ?'
            );
            $stmt->execute([$status, $remarks, $category, $title, $description, $complaintId]);
        } else {
            jsonError('Forbidden', 403);
        }

        $updated = $db->query("SELECT * FROM complaints WHERE id = " . $db->quote($complaintId))->fetch();
        jsonSuccess(normComplaint($updated), 'Complaint updated successfully');
        break;

    // ──────────────────────────────────────────────────────────
    case 'DELETE':
        $body        = getBody();
        $complaintId = trim($body['id'] ?? $_GET['id'] ?? '');
        if (!$complaintId) jsonError('Complaint ID is required');

        $stmt = $db->prepare('SELECT * FROM complaints WHERE id = ?');
        $stmt->execute([$complaintId]);
        $complaint = $stmt->fetch();
        if (!$complaint) jsonError('Complaint not found', 404);

        // Permission check
        if ($user['role'] === 'student' && $complaint['student_id'] !== $user['id']) {
            jsonError('Access denied', 403);
        }
        if (in_array($user['role'], ['admin', 'warden'], true)) {
            jsonError('Admins/Wardens cannot delete complaints. Change status to Rejected instead.', 403);
        }

        $db->prepare('DELETE FROM complaints WHERE id = ?')->execute([$complaintId]);
        jsonSuccess([], 'Complaint deleted successfully');
        break;

    default:
        jsonError('Method not allowed', 405);
}

// ── Normalise DB row → frontend-expected keys ────────────────
function normComplaint(array $c): array {
    return [
        'id'           => $c['id'],
        'studentId'    => $c['student_id'],
        'studentName'  => $c['student_name'],
        'category'     => $c['category'],
        'title'        => $c['title'],
        'description'  => $c['description'],
        'status'       => $c['status'],
        'fileUrl'      => $c['file_url'] ?? '',
        'assignedDept' => $c['assigned_dept'],
        'remarks'      => $c['remarks'] ?? '',
        'createdAt'    => $c['created_at'],
        'updatedAt'    => $c['updated_at'],
    ];
}