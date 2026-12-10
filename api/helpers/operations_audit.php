<?php

require_once __DIR__ . '/../config/database.php';

function operationsTableExists(PDO $db, string $table): bool {
    static $known = [];
    if (!array_key_exists($table, $known)) {
        // MariaDB does not allow a bound parameter in SHOW TABLES LIKE.
        // Query information_schema instead so this remains safe and portable.
        $statement = $db->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?');
        $statement->execute([$table]);
        $known[$table] = (int)$statement->fetchColumn() > 0;
    }
    return $known[$table];
}

function recordOperationsActivity(PDO $db, ?int $actorId, ?int $branchId, string $module, string $action, ?string $recordType = null, ?int $recordId = null, array $details = []): void {
    if (!operationsTableExists($db, 'activity_logs')) return;
    $statement = $db->prepare('INSERT INTO activity_logs (actor_user_id, branch_id, module_name, action_name, record_type, record_id, details_json) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $statement->execute([$actorId, $branchId, $module, $action, $recordType, $recordId, $details ? json_encode($details) : null]);
}

function recordInventoryMovement(PDO $db, int $branchId, int $productId, string $type, int $before, int $after, ?string $referenceType, ?int $referenceId, ?string $reason, ?int $actorId): void {
    if (!operationsTableExists($db, 'inventory_movements')) return;
    $statement = $db->prepare('INSERT INTO inventory_movements (branch_id, product_id, movement_type, quantity_change, quantity_before, quantity_after, reference_type, reference_id, reason, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $statement->execute([$branchId, $productId, $type, $after - $before, $before, $after, $referenceType, $referenceId, $reason, $actorId]);
}
