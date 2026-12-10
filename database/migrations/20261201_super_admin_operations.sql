-- Super Admin operations foundation. Back up the database before applying.
-- This migration preserves every existing business record and does not alter
-- sales, delivery, payroll, or user history.

CREATE TABLE IF NOT EXISTS branches (
    id TINYINT NOT NULL,
    branch_name VARCHAR(120) NOT NULL,
    address VARCHAR(255) NULL,
    phone VARCHAR(30) NULL,
    status ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Discover the already-used branch IDs without changing their relationships.
INSERT IGNORE INTO branches (id, branch_name)
SELECT branch_id, CONCAT('Branch ', branch_id)
FROM (SELECT DISTINCT branch_id FROM users UNION SELECT DISTINCT branch_id FROM products) AS existing_branches;

CREATE TABLE IF NOT EXISTS inventory_movements (
    id BIGINT NOT NULL AUTO_INCREMENT,
    branch_id TINYINT NOT NULL,
    product_id INT NOT NULL,
    movement_type ENUM('Adjustment','Transfer Out','Transfer In') NOT NULL,
    quantity_change INT NOT NULL,
    quantity_before INT NOT NULL,
    quantity_after INT NOT NULL,
    reference_type VARCHAR(40) NULL,
    reference_id INT NULL,
    reason VARCHAR(500) NULL,
    created_by INT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_inventory_movement_branch_date (branch_id, created_at),
    KEY idx_inventory_movement_product_date (product_id, created_at),
    CONSTRAINT fk_inventory_movement_product FOREIGN KEY (product_id) REFERENCES products(id),
    CONSTRAINT fk_inventory_movement_user FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS stock_transfers (
    id INT NOT NULL AUTO_INCREMENT,
    source_branch_id TINYINT NOT NULL,
    destination_branch_id TINYINT NOT NULL,
    transfer_status ENUM('Pending','Approved','In Transit','Received','Rejected','Cancelled') NOT NULL DEFAULT 'Pending',
    reason VARCHAR(500) NOT NULL,
    initiated_by INT NOT NULL,
    approved_by INT NULL,
    dispatched_by INT NULL,
    received_by INT NULL,
    rejected_by INT NULL,
    cancelled_by INT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    approved_at DATETIME NULL,
    dispatched_at DATETIME NULL,
    received_at DATETIME NULL,
    rejected_at DATETIME NULL,
    cancelled_at DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_transfer_status (transfer_status, created_at),
    KEY idx_transfer_source (source_branch_id, created_at),
    KEY idx_transfer_destination (destination_branch_id, created_at),
    CONSTRAINT fk_transfer_initiator FOREIGN KEY (initiated_by) REFERENCES users(id),
    CONSTRAINT fk_transfer_approver FOREIGN KEY (approved_by) REFERENCES users(id),
    CONSTRAINT fk_transfer_dispatcher FOREIGN KEY (dispatched_by) REFERENCES users(id),
    CONSTRAINT fk_transfer_receiver FOREIGN KEY (received_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS stock_transfer_items (
    id INT NOT NULL AUTO_INCREMENT,
    transfer_id INT NOT NULL,
    source_product_id INT NOT NULL,
    destination_product_id INT NOT NULL,
    quantity_requested INT NOT NULL,
    quantity_received INT NULL,
    PRIMARY KEY (id),
    KEY idx_transfer_item_transfer (transfer_id),
    CONSTRAINT fk_transfer_item_transfer FOREIGN KEY (transfer_id) REFERENCES stock_transfers(id),
    CONSTRAINT fk_transfer_item_source FOREIGN KEY (source_product_id) REFERENCES products(id),
    CONSTRAINT fk_transfer_item_destination FOREIGN KEY (destination_product_id) REFERENCES products(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS activity_logs (
    id BIGINT NOT NULL AUTO_INCREMENT,
    actor_user_id INT NULL,
    branch_id TINYINT NULL,
    module_name VARCHAR(50) NOT NULL,
    action_name VARCHAR(100) NOT NULL,
    record_type VARCHAR(50) NULL,
    record_id INT NULL,
    details_json TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_activity_created (created_at),
    KEY idx_activity_branch_created (branch_id, created_at),
    KEY idx_activity_actor_created (actor_user_id, created_at),
    KEY idx_activity_module_created (module_name, created_at),
    CONSTRAINT fk_activity_actor FOREIGN KEY (actor_user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
