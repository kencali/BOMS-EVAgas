<?php

require_once __DIR__ . '/../config/database.php';

/** Record access-management events without putting secrets or passwords in the log. */
function recordAccessAudit(int $actorUserId, ?int $targetUserId, string $action, array $details = []): void {
    try {
        $stmt = getDB()->prepare(
            'INSERT INTO access_audit_log (actor_user_id, target_user_id, action, details_json)
             VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$actorUserId, $targetUserId, $action, json_encode($details)]);
    } catch (Throwable $error) {
        // Auditing must not disclose errors to clients or leave an account partially changed.
        error_log('BOMS access audit write failed.');
    }
}
