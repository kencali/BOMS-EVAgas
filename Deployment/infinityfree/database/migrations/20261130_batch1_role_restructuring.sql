-- BATCH 1: role restructuring and temporary branch assignments.
-- BACK UP THE DATABASE BEFORE RUNNING THIS FILE.
-- This migration is additive: it preserves existing users, passwords, records,
-- and legacy role values. Do not deactivate legacy accounts until replacement
-- Super Admin and Branch Operator accounts have been created and tested.

ALTER TABLE users
    MODIFY role ENUM('admin','employee','deliverer','super_admin','branch_operator')
    NOT NULL DEFAULT 'employee';

CREATE TABLE IF NOT EXISTS temporary_branch_assignments (
    id INT NOT NULL AUTO_INCREMENT,
    operator_user_id INT NOT NULL,
    destination_branch_id TINYINT NOT NULL,
    starts_at DATETIME NOT NULL,
    ends_at DATETIME NOT NULL,
    reason VARCHAR(500) NOT NULL,
    assignment_status ENUM('Active','Revoked') NOT NULL DEFAULT 'Active',
    created_by INT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    revoked_by INT NULL,
    revoked_at DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_tba_operator_window (operator_user_id, assignment_status, starts_at, ends_at),
    KEY idx_tba_destination_window (destination_branch_id, assignment_status, starts_at, ends_at),
    CONSTRAINT fk_tba_operator FOREIGN KEY (operator_user_id) REFERENCES users(id),
    CONSTRAINT fk_tba_created_by FOREIGN KEY (created_by) REFERENCES users(id),
    CONSTRAINT fk_tba_revoked_by FOREIGN KEY (revoked_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS access_audit_log (
    id BIGINT NOT NULL AUTO_INCREMENT,
    actor_user_id INT NULL,
    target_user_id INT NULL,
    action VARCHAR(80) NOT NULL,
    details_json TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_access_audit_actor_created (actor_user_id, created_at),
    KEY idx_access_audit_target_created (target_user_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- After creating and testing replacement accounts through the Super Admin Users
-- page, deactivate legacy accounts one at a time. This invalidates their tokens
-- while preserving the accounts and historical created_by/assigned_to links:
-- UPDATE users SET status = 'Inactive', token_version = token_version + 1 WHERE id = <legacy_user_id>;
