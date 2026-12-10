<?php
// Super Admin user and temporary-branch-assignment management.
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../helpers/auth_check.php';
require_once __DIR__ . '/../helpers/access_audit.php';
require_once __DIR__ . '/../helpers/operations_audit.php';

setJsonHeaders();
$user = requireAuth(BOMS_ROLE_SUPER_ADMIN);
$db = getDB();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

function usersBody(): array { return json_decode(file_get_contents('php://input'), true) ?: []; }
function validBranch(PDO $db, int $branchId): bool {
    // Prefer registered active branches. The legacy fallback preserves account
    // management until the Super Admin operations migration is applied.
    if (operationsTableExists($db, 'branches')) {
        $stmt = $db->prepare("SELECT 1 FROM branches WHERE id = ? AND status = 'Active'");
        $stmt->execute([$branchId]);
        return (bool)$stmt->fetchColumn();
    }
    return in_array($branchId, [1, 2], true);
}
function validRole(string $role): bool { return in_array($role, [BOMS_ROLE_SUPER_ADMIN, BOMS_ROLE_BRANCH_OPERATOR], true); }
function knownRole(string $role): bool { return in_array($role, [BOMS_ROLE_SUPER_ADMIN, BOMS_ROLE_BRANCH_OPERATOR, 'admin', 'employee', 'deliverer'], true); }

if ($method === 'GET' && $action === 'assignments') {
    $stmt = $db->query("SELECT a.id, a.operator_user_id, a.destination_branch_id, a.starts_at, a.ends_at,
                               a.reason, a.assignment_status, a.created_at, a.revoked_at,
                               u.full_name AS operator_name, c.full_name AS created_by_name,
                               r.full_name AS revoked_by_name
                        FROM temporary_branch_assignments a
                        JOIN users u ON u.id = a.operator_user_id
                        JOIN users c ON c.id = a.created_by
                        LEFT JOIN users r ON r.id = a.revoked_by
                        ORDER BY a.starts_at DESC, a.id DESC");
    sendSuccess(['assignments' => $stmt->fetchAll()]);
}

if ($method === 'GET') {
    $stmt = $db->query("SELECT id, username, role, branch_id, full_name, status, created_at
                        FROM users
                        ORDER BY FIELD(role, 'super_admin', 'branch_operator', 'admin', 'employee', 'deliverer'), full_name");
    sendSuccess(['users' => $stmt->fetchAll()]);
}

if ($method === 'POST' && $action === 'assignment') {
    $body = usersBody();
    $operatorId = (int)($body['operator_user_id'] ?? 0);
    $branchId = (int)($body['destination_branch_id'] ?? 0);
    $startsAt = trim((string)($body['starts_at'] ?? ''));
    $endsAt = trim((string)($body['ends_at'] ?? ''));
    $reason = trim((string)($body['reason'] ?? ''));
    if (!$operatorId || !validBranch($db, $branchId) || $reason === '' || strlen($reason) > 500) sendError('Provide an operator, destination branch, valid period, and reason.');
    try {
        $start = new DateTimeImmutable($startsAt);
        $end = new DateTimeImmutable($endsAt);
    } catch (Throwable $error) {
        sendError('Use valid start and end date-times.');
    }
    if ($end <= $start) sendError('The assignment end must be after its start.');
    $operator = $db->prepare("SELECT id, branch_id FROM users WHERE id = ? AND role = 'branch_operator' AND status = 'Active'");
    $operator->execute([$operatorId]);
    $operatorRow = $operator->fetch();
    if (!$operatorRow) sendError('Active Branch Operator not found.', 404);
    if ((int)$operatorRow['branch_id'] === $branchId) sendError('Use the primary branch for normal access; a temporary assignment must target the other branch.');
    $overlap = $db->prepare("SELECT 1 FROM temporary_branch_assignments WHERE operator_user_id = ? AND destination_branch_id = ? AND assignment_status = 'Active' AND starts_at < ? AND ends_at > ? LIMIT 1");
    $overlap->execute([$operatorId, $branchId, $end->format('Y-m-d H:i:s'), $start->format('Y-m-d H:i:s')]);
    if ($overlap->fetch()) sendError('This overlaps an existing active assignment for the operator.', 409);
    $stmt = $db->prepare('INSERT INTO temporary_branch_assignments (operator_user_id, destination_branch_id, starts_at, ends_at, reason, created_by) VALUES (?, ?, ?, ?, ?, ?)');
    $stmt->execute([$operatorId, $branchId, $start->format('Y-m-d H:i:s'), $end->format('Y-m-d H:i:s'), $reason, $user['user_id']]);
    $id = (int)$db->lastInsertId();
    recordAccessAudit((int)$user['user_id'], $operatorId, 'temporary_branch_assignment_created', ['assignment_id' => $id, 'destination_branch_id' => $branchId]);
    sendSuccess(['created' => true, 'id' => $id], 201);
}

if ($method === 'PUT' && $action === 'assignment') {
    $assignmentId = (int)($_GET['id'] ?? 0);
    if (!$assignmentId) sendError('Assignment ID is required.');
    $body = usersBody();
    if (($body['assignment_status'] ?? '') !== 'Revoked') sendError('Only revocation is supported for an existing assignment.');
    $stmt = $db->prepare("UPDATE temporary_branch_assignments SET assignment_status = 'Revoked', revoked_by = ?, revoked_at = NOW() WHERE id = ? AND assignment_status = 'Active'");
    $stmt->execute([$user['user_id'], $assignmentId]);
    if ($stmt->rowCount() !== 1) sendError('Active assignment not found.', 404);
    recordAccessAudit((int)$user['user_id'], null, 'temporary_branch_assignment_revoked', ['assignment_id' => $assignmentId]);
    sendSuccess(['revoked' => true, 'id' => $assignmentId]);
}

if ($method === 'POST') {
    $body = usersBody();
    $username = trim((string)($body['username'] ?? ''));
    $fullName = trim((string)($body['full_name'] ?? ''));
    $password = (string)($body['password'] ?? '');
    $role = (string)($body['role'] ?? '');
    $branchId = (int)($body['branch_id'] ?? 0);
    if (!preg_match('/^[A-Za-z0-9_.-]{3,60}$/', $username) || $fullName === '' || strlen($fullName) > 100 || strlen($password) < 12 || !validRole($role) || !validBranch($db, $branchId)) {
        sendError('Provide a valid username, name, role, branch, and a password of at least 12 characters.');
    }
    if ($role === BOMS_ROLE_SUPER_ADMIN) $branchId = 1; // branch is only a compatibility/default view value.
    $stmt = $db->prepare('INSERT INTO users (username, password, role, branch_id, full_name, status, token_version) VALUES (?, ?, ?, ?, ?, \'Active\', 0)');
    try {
        $stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT), $role, $branchId, $fullName]);
    } catch (PDOException $error) {
        sendError('That username is already in use.', 409);
    }
    $id = (int)$db->lastInsertId();
    recordAccessAudit((int)$user['user_id'], $id, 'user_created', ['role' => $role, 'branch_id' => $branchId]);
    sendSuccess(['created' => true, 'id' => $id], 201);
}

if ($method === 'PUT') {
    $targetId = (int)($_GET['id'] ?? 0);
    $body = usersBody();
    if (!$targetId) sendError('User ID is required.');
    $target = $db->prepare('SELECT id, role, branch_id, status FROM users WHERE id = ?');
    $target->execute([$targetId]);
    $targetRow = $target->fetch();
    if (!$targetRow) sendError('User not found.', 404);
    $role = (string)($body['role'] ?? $targetRow['role']);
    $branchId = (int)($body['branch_id'] ?? $targetRow['branch_id']);
    $status = (string)($body['status'] ?? $targetRow['status']);
    $fullName = trim((string)($body['full_name'] ?? ''));
    if (!knownRole($role) || !validBranch($db, $branchId) || !in_array($status, ['Active', 'Inactive'], true) || $fullName === '' || strlen($fullName) > 100) sendError('Invalid user details.');
    if (in_array($role, ['admin', 'employee', 'deliverer'], true) && $status !== 'Inactive') sendError('Legacy accounts may only remain inactive. Create a new Branch Operator or Super Admin account instead.');
    if ($targetId === (int)$user['user_id'] && ($status !== 'Active' || $role !== BOMS_ROLE_SUPER_ADMIN)) sendError('You cannot remove your own Super Admin access.');
    if ($role === BOMS_ROLE_SUPER_ADMIN) $branchId = 1;
    $password = (string)($body['password'] ?? '');
    if ($password !== '' && strlen($password) < 12) sendError('Replacement passwords must be at least 12 characters.');
    $sql = 'UPDATE users SET full_name = ?, role = ?, branch_id = ?, status = ?, token_version = token_version + 1' . ($password !== '' ? ', password = ?' : '') . ' WHERE id = ?';
    $params = [$fullName, $role, $branchId, $status];
    if ($password !== '') $params[] = password_hash($password, PASSWORD_DEFAULT);
    $params[] = $targetId;
    $db->prepare($sql)->execute($params);
    recordAccessAudit((int)$user['user_id'], $targetId, 'user_updated', ['role' => $role, 'branch_id' => $branchId, 'status' => $status, 'password_reset' => $password !== '']);
    sendSuccess(['updated' => true, 'id' => $targetId]);
}

sendError('Method not allowed.', 405);
