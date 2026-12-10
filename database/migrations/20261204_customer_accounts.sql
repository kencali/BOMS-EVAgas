-- Optional customer accounts for the public BOMS delivery portal.
-- This is deliberately separate from internal users: customers never receive
-- staff roles, branch-management access, or an internal BOMS login.
CREATE TABLE IF NOT EXISTS customer_accounts (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    full_name VARCHAR(100) NOT NULL,
    mobile_number VARCHAR(20) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    status ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
    token_version INT UNSIGNED NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_customer_accounts_mobile (mobile_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
