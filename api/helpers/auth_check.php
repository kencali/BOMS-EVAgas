<?php
// ============================================================
// FILE: api/helpers/auth_check.php
// PURPOSE: The "security guard" for every protected API file.
//
// HOW TO USE: Put this at the top of any API file that needs login:
//   $user = requireAuth();              ← any logged-in user
//   $user = requireAuth('admin');       ← admin only
//   $user = requireAuth('employee');    ← employee only
//   $user = requireAuth('deliverer');   ← deliverer only
//   $user = requireAuth(['admin','employee']); ← multiple roles
//
// If the token is missing/invalid/wrong role → sends 401 and stops.
// If valid → returns the user data from the token.
// ============================================================

require_once __DIR__ . '/../helpers/jwt.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../config/database.php';

const BOMS_ROLE_SUPER_ADMIN = 'super_admin';
const BOMS_ROLE_BRANCH_OPERATOR = 'branch_operator';

function requireAuth(string|array $roles = []): array {
    $token = getTokenFromHeader();

    if (!$token) {
        sendError('No token provided. Please login.', 401);
    }

    $user = verifyToken($token);

    if (!$user) {
        sendError('Invalid or expired token. Please login again.', 401);
    }

    // JWTs are signed, but their claims can become stale after an account is disabled,
    // reassigned to a branch, or has its role changed. Re-check the current server record.
    $db = getDB();
    $accountStmt = $db->prepare(
        "SELECT id, role, branch_id, status, token_version
         FROM users WHERE id = ? LIMIT 1"
    );
    $accountStmt->execute([(int)$user['user_id']]);
    $account = $accountStmt->fetch();
    if (!$account || $account['status'] !== 'Active'
        || $account['role'] !== $user['role']
        || (int)$account['branch_id'] !== (int)$user['branch_id']
        || (int)$account['token_version'] !== (int)($user['token_version'] ?? -1)) {
        sendError('Account is no longer authorized. Please login again.', 401);
    }

    // If roles are specified, check if user has the right role
    if (!empty($roles)) {
        $allowed = is_array($roles) ? $roles : [$roles];
        if (!in_array($user['role'], $allowed)) {
            sendError('Access denied. You do not have permission for this action.', 403);
        }
    }

    return $user;
}

// ============================================================
// BRANCH ACCESS HELPER
//
// Rule: Each branch can fully manage their own data.
//       They can VIEW (read-only) the other branch's reports.
//
// Usage:
//   requireBranchAccess($user, $requestedBranchId, 'write');
//   requireBranchAccess($user, $requestedBranchId, 'read');
// ============================================================

function userHasActiveTemporaryBranchAssignment(PDO $db, int $userId, int $branchId): bool {
    $stmt = $db->prepare(
        "SELECT 1
         FROM temporary_branch_assignments
         WHERE operator_user_id = ?
           AND destination_branch_id = ?
           AND assignment_status = 'Active'
           AND starts_at <= NOW()
           AND ends_at > NOW()
         LIMIT 1"
    );
    $stmt->execute([$userId, $branchId]);
    return (bool)$stmt->fetchColumn();
}

function userCanAccessBranch(array $user, int $requestedBranch): bool {
    if ($requestedBranch <= 0) {
        return false;
    }
    if ($user['role'] === BOMS_ROLE_SUPER_ADMIN) {
        return true;
    }
    if ((int)$user['branch_id'] === $requestedBranch) {
        return true;
    }
    if ($user['role'] !== BOMS_ROLE_BRANCH_OPERATOR) {
        return false;
    }
    return userHasActiveTemporaryBranchAssignment(getDB(), (int)$user['user_id'], $requestedBranch);
}

function requireBranchAccess(array $user, int $requestedBranch, string $mode = 'read'): void {
    if ($requestedBranch <= 0) {
        sendError('Invalid branch.', 400);
    }
    if (!in_array($mode, ['read', 'write'], true)) {
        sendError('Invalid branch access mode.', 500);
    }
    if (!userCanAccessBranch($user, $requestedBranch)) {
        sendError('You do not have access to this branch.', 403);
    }
}

/** Resolve a request branch only after enforcing server-side authorization. */
function authorizedRequestBranch(array $user, ?int $requestedBranch = null, string $mode = 'read'): int {
    $branchId = $requestedBranch ?? (int)$user['branch_id'];
    requireBranchAccess($user, $branchId, $mode);
    return $branchId;
}
