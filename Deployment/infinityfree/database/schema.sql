/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;/*!40101 SET NAMES utf8mb4 */;/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;/*!40103 SET TIME_ZONE='+00:00' */;/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;/*!40101 SET @saved_cs_client     = @@character_set_client */;/*!40101 SET character_set_client = utf8 */;CREATE TABLE `branch_locations` (  `branch_id` tinyint(4) NOT NULL,  `location_name` varchar(120) NOT NULL,  `latitude` decimal(10,7) NOT NULL,  `longitude` decimal(10,7) NOT NULL,  PRIMARY KEY (`branch_id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;/*!40101 SET character_set_client = @saved_cs_client */;/*!40101 SET @saved_cs_client     = @@character_set_client */;/*!40101 SET character_set_client = utf8 */;CREATE TABLE `customer_request_throttle` (  `attempt_key` char(64) NOT NULL,  `attempt_count` tinyint(3) unsigned NOT NULL DEFAULT 0,  `window_started_at` datetime NOT NULL,  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),  PRIMARY KEY (`attempt_key`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;/*!40101 SET character_set_client = @saved_cs_client */;/*!40101 SET @saved_cs_client     = @@character_set_client */;/*!40101 SET character_set_client = utf8 */;CREATE TABLE `deliveries` (  `id` int(11) NOT NULL AUTO_INCREMENT,  `branch_id` tinyint(4) NOT NULL DEFAULT 1,  `customer_name` varchar(100) NOT NULL,  `customer_phone` varchar(20) NOT NULL DEFAULT '',  `customer_reference` varchar(40) DEFAULT NULL,  `request_source` enum('Internal','Customer') NOT NULL DEFAULT 'Internal',  `request_status` enum('Approved','Pending Review','Rejected') NOT NULL DEFAULT 'Approved',  `customer_request_token` char(36) DEFAULT NULL,  `customer_address` text NOT NULL,  `latitude` decimal(10,7) DEFAULT NULL,  `longitude` decimal(10,7) DEFAULT NULL,  `submitted_latitude` decimal(10,7) DEFAULT NULL,  `submitted_longitude` decimal(10,7) DEFAULT NULL,  `location_confirmed` tinyint(1) NOT NULL DEFAULT 0,  `product_id` int(11) NOT NULL,  `quantity` int(11) NOT NULL DEFAULT 1,  `requested_price_type` varchar(20) DEFAULT NULL,  `requested_unit_price` decimal(10,2) DEFAULT NULL,  `delivery_status` enum('Pending','On the way','Delivered','Cancelled','Voided') NOT NULL DEFAULT 'Pending',  `assigned_to` int(11) DEFAULT NULL,  `notes` text DEFAULT NULL,  `created_by` int(11) DEFAULT NULL,  `created_at` datetime NOT NULL DEFAULT current_timestamp(),  `delivered_at` datetime DEFAULT NULL,  `sale_confirmed` tinyint(1) NOT NULL DEFAULT 0,  PRIMARY KEY (`id`),  UNIQUE KEY `uq_delivery_customer_reference` (`customer_reference`),  UNIQUE KEY `uq_delivery_customer_request_token` (`customer_request_token`),  KEY `idx_branch_status` (`branch_id`,`delivery_status`),  KEY `idx_assigned` (`assigned_to`),  KEY `product_id` (`product_id`),  KEY `created_by` (`created_by`),  KEY `idx_delivery_customer_review` (`branch_id`,`request_status`,`delivery_status`),  CONSTRAINT `deliveries_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),  CONSTRAINT `deliveries_ibfk_2` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL,  CONSTRAINT `deliveries_ibfk_3` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;/*!40101 SET character_set_client = @saved_cs_client */;/*!40101 SET @saved_cs_client     = @@character_set_client */;/*!40101 SET character_set_client = utf8 */;CREATE TABLE `delivery_route_stops` (  `route_id` int(11) NOT NULL,  `delivery_id` int(11) NOT NULL,  `stop_sequence` int(11) NOT NULL,  PRIMARY KEY (`route_id`,`delivery_id`),  UNIQUE KEY `uq_route_stop_sequence` (`route_id`,`stop_sequence`),  KEY `delivery_id` (`delivery_id`),  CONSTRAINT `delivery_route_stops_ibfk_1` FOREIGN KEY (`route_id`) REFERENCES `delivery_routes` (`id`) ON DELETE CASCADE,  CONSTRAINT `delivery_route_stops_ibfk_2` FOREIGN KEY (`delivery_id`) REFERENCES `deliveries` (`id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;/*!40101 SET character_set_client = @saved_cs_client */;/*!40101 SET @saved_cs_client     = @@character_set_client */;/*!40101 SET character_set_client = utf8 */;CREATE TABLE `delivery_routes` (  `id` int(11) NOT NULL AUTO_INCREMENT,  `branch_id` tinyint(4) NOT NULL,  `rider_id` int(11) NOT NULL,  `created_by` int(11) NOT NULL,  `total_distance_m` int(11) NOT NULL DEFAULT 0,  `total_duration_s` int(11) NOT NULL DEFAULT 0,  `geometry_json` longtext DEFAULT NULL,  `route_status` enum('Planned','Archived') NOT NULL DEFAULT 'Planned',  `created_at` datetime NOT NULL DEFAULT current_timestamp(),  PRIMARY KEY (`id`),  KEY `idx_route_rider_status` (`rider_id`,`route_status`),  KEY `created_by` (`created_by`),  CONSTRAINT `delivery_routes_ibfk_1` FOREIGN KEY (`rider_id`) REFERENCES `users` (`id`),  CONSTRAINT `delivery_routes_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;/*!40101 SET character_set_client = @saved_cs_client */;/*!40101 SET @saved_cs_client     = @@character_set_client */;/*!40101 SET character_set_client = utf8 */;CREATE TABLE `employees` (  `id` int(11) NOT NULL AUTO_INCREMENT,  `branch_id` tinyint(4) NOT NULL DEFAULT 1,  `full_name` varchar(100) NOT NULL,  `position` varchar(80) NOT NULL DEFAULT 'Staff',  `phone` varchar(20) NOT NULL DEFAULT '',  `address` text NOT NULL DEFAULT '',  `hire_date` date NOT NULL,  `daily_rate` decimal(8,2) NOT NULL DEFAULT 0.00,  `status` enum('Active','Inactive') NOT NULL DEFAULT 'Active',  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),  PRIMARY KEY (`id`),  KEY `idx_branch_status` (`branch_id`,`status`)) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;/*!40101 SET character_set_client = @saved_cs_client */;/*!40101 SET @saved_cs_client     = @@character_set_client */;/*!40101 SET character_set_client = utf8 */;CREATE TABLE `expenses` (  `id` int(11) NOT NULL AUTO_INCREMENT,  `branch_id` tinyint(4) NOT NULL DEFAULT 1,  `category` varchar(60) NOT NULL DEFAULT 'Other',  `description` text NOT NULL,  `amount` decimal(10,2) NOT NULL DEFAULT 0.00,  `expense_date` date NOT NULL,  `created_by` int(11) DEFAULT NULL,  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),  PRIMARY KEY (`id`),  KEY `idx_branch_date` (`branch_id`,`expense_date`),  KEY `created_by` (`created_by`),  CONSTRAINT `expenses_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;/*!40101 SET character_set_client = @saved_cs_client */;/*!40101 SET @saved_cs_client     = @@character_set_client */;/*!40101 SET character_set_client = utf8 */;CREATE TABLE `login_throttle` (  `attempt_key` char(64) NOT NULL,  `attempt_count` tinyint(3) unsigned NOT NULL DEFAULT 0,  `first_attempt_at` datetime NOT NULL,  `locked_until` datetime DEFAULT NULL,  `updated_at` datetime NOT NULL,  PRIMARY KEY (`attempt_key`),  KEY `idx_login_throttle_updated_at` (`updated_at`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;/*!40101 SET character_set_client = @saved_cs_client */;/*!40101 SET @saved_cs_client     = @@character_set_client */;/*!40101 SET character_set_client = utf8 */;CREATE TABLE `payroll` (  `id` int(11) NOT NULL AUTO_INCREMENT,  `branch_id` tinyint(4) NOT NULL DEFAULT 1,  `employee_id` int(11) NOT NULL,  `period_start` date NOT NULL,  `period_end` date NOT NULL,  `days_worked` decimal(4,1) NOT NULL DEFAULT 0.0,  `daily_rate` decimal(8,2) NOT NULL DEFAULT 0.00,  `gross_pay` decimal(10,2) NOT NULL DEFAULT 0.00,  `deductions` decimal(10,2) NOT NULL DEFAULT 0.00,  `net_pay` decimal(10,2) NOT NULL DEFAULT 0.00,  `status` enum('Draft','Released') NOT NULL DEFAULT 'Draft',  `created_by` int(11) DEFAULT NULL,  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),  PRIMARY KEY (`id`),  KEY `idx_branch_period` (`branch_id`,`period_start`),  KEY `idx_employee_period` (`employee_id`,`period_start`),  KEY `created_by` (`created_by`),  CONSTRAINT `payroll_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`),  CONSTRAINT `payroll_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;/*!40101 SET character_set_client = @saved_cs_client */;/*!40101 SET @saved_cs_client     = @@character_set_client */;/*!40101 SET character_set_client = utf8 */;CREATE TABLE `products` (  `id` int(11) NOT NULL AUTO_INCREMENT,  `branch_id` tinyint(4) NOT NULL DEFAULT 1,  `product_name` varchar(120) NOT NULL,  `category` varchar(60) NOT NULL DEFAULT 'LPG Cylinder',  `with_tank_price` decimal(10,2) NOT NULL DEFAULT 0.00,  `exchange_price` decimal(10,2) DEFAULT NULL,  `stock` int(11) NOT NULL DEFAULT 0,  `status` enum('Active','Inactive') NOT NULL DEFAULT 'Active',  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),  PRIMARY KEY (`id`),  KEY `idx_branch_status` (`branch_id`,`status`)) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;/*!40101 SET character_set_client = @saved_cs_client */;/*!40101 SET @saved_cs_client     = @@character_set_client */;/*!40101 SET character_set_client = utf8 */;CREATE TABLE `sale_items` (  `id` int(11) NOT NULL AUTO_INCREMENT,  `sale_id` int(11) NOT NULL,  `product_id` int(11) NOT NULL,  `quantity` int(11) NOT NULL DEFAULT 1,  `unit_price` decimal(10,2) NOT NULL,  `subtotal` decimal(10,2) NOT NULL,  PRIMARY KEY (`id`),  KEY `sale_id` (`sale_id`),  KEY `product_id` (`product_id`),  CONSTRAINT `sale_items_ibfk_1` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE CASCADE,  CONSTRAINT `sale_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)) ENGINE=InnoDB AUTO_INCREMENT=27 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;/*!40101 SET character_set_client = @saved_cs_client */;/*!40101 SET @saved_cs_client     = @@character_set_client */;/*!40101 SET character_set_client = utf8 */;CREATE TABLE `sales` (  `id` int(11) NOT NULL AUTO_INCREMENT,  `reference_no` varchar(30) DEFAULT NULL,  `branch_id` tinyint(4) NOT NULL DEFAULT 1,  `total_amount` decimal(10,2) NOT NULL DEFAULT 0.00,  `amount_tendered` decimal(10,2) NOT NULL DEFAULT 0.00,  `change_amount` decimal(10,2) NOT NULL DEFAULT 0.00,  `sale_type` enum('walk-in','delivery','exchange') NOT NULL DEFAULT 'walk-in',  `delivery_id` int(11) DEFAULT NULL,  `created_by` int(11) DEFAULT NULL,  `sale_date` datetime NOT NULL DEFAULT current_timestamp(),  PRIMARY KEY (`id`),  UNIQUE KEY `uq_reference_no` (`reference_no`),  UNIQUE KEY `uq_sales_delivery_id` (`delivery_id`),  KEY `idx_branch_date` (`branch_id`,`sale_date`),  KEY `created_by` (`created_by`),  CONSTRAINT `sales_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL) ENGINE=InnoDB AUTO_INCREMENT=26 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;/*!40101 SET character_set_client = @saved_cs_client */;/*!40101 SET @saved_cs_client     = @@character_set_client */;/*!40101 SET character_set_client = utf8 */;CREATE TABLE `schema_migrations` (  `version` varchar(191) NOT NULL,  `checksum` char(64) NOT NULL,  `applied_at` timestamp NOT NULL DEFAULT current_timestamp(),  PRIMARY KEY (`version`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;/*!40101 SET character_set_client = @saved_cs_client */;/*!40101 SET @saved_cs_client     = @@character_set_client */;/*!40101 SET character_set_client = utf8 */;CREATE TABLE `users` (  `id` int(11) NOT NULL AUTO_INCREMENT,  `username` varchar(60) NOT NULL,  `password` varchar(255) NOT NULL,  `role` enum('admin','employee','deliverer','super_admin','branch_operator') NOT NULL DEFAULT 'employee',  `branch_id` tinyint(4) NOT NULL DEFAULT 1,  `full_name` varchar(100) NOT NULL,  `status` enum('Active','Inactive') NOT NULL DEFAULT 'Active',  `token_version` int(10) unsigned NOT NULL DEFAULT 0,  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),  PRIMARY KEY (`id`),  UNIQUE KEY `username` (`username`)) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;/*!40101 SET character_set_client = @saved_cs_client */;/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;
-- -------------------------------------------------------------------------

-- Current schema extensions for the Super Admin and Branch Operator roles.

CREATE TABLE branches (
  id TINYINT NOT NULL, branch_name VARCHAR(120) NOT NULL, address VARCHAR(255) NULL,
  phone VARCHAR(30) NULL, status ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE temporary_branch_assignments (
  id INT NOT NULL AUTO_INCREMENT, operator_user_id INT NOT NULL, destination_branch_id TINYINT NOT NULL,
  starts_at DATETIME NOT NULL, ends_at DATETIME NOT NULL, reason VARCHAR(500) NOT NULL,
  assignment_status ENUM('Active','Revoked') NOT NULL DEFAULT 'Active', created_by INT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  revoked_by INT NULL, revoked_at DATETIME NULL, PRIMARY KEY (id),
  KEY idx_tba_operator_window (operator_user_id, assignment_status, starts_at, ends_at),
  KEY idx_tba_destination_window (destination_branch_id, assignment_status, starts_at, ends_at),
  CONSTRAINT fk_tba_operator FOREIGN KEY (operator_user_id) REFERENCES users(id),
  CONSTRAINT fk_tba_created_by FOREIGN KEY (created_by) REFERENCES users(id),
  CONSTRAINT fk_tba_revoked_by FOREIGN KEY (revoked_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE access_audit_log (
  id BIGINT NOT NULL AUTO_INCREMENT, actor_user_id INT NULL, target_user_id INT NULL,
  action VARCHAR(80) NOT NULL, details_json TEXT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id), KEY idx_access_audit_actor_created (actor_user_id, created_at),
  KEY idx_access_audit_target_created (target_user_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE inventory_movements (
  id BIGINT NOT NULL AUTO_INCREMENT, branch_id TINYINT NOT NULL, product_id INT NOT NULL,
  movement_type ENUM('Adjustment','Transfer Out','Transfer In') NOT NULL, quantity_change INT NOT NULL,
  quantity_before INT NOT NULL, quantity_after INT NOT NULL, reference_type VARCHAR(40) NULL,
  reference_id INT NULL, reason VARCHAR(500) NULL, created_by INT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (id),
  KEY idx_inventory_movement_branch_date (branch_id, created_at),
  KEY idx_inventory_movement_product_date (product_id, created_at),
  CONSTRAINT fk_inventory_movement_product FOREIGN KEY (product_id) REFERENCES products(id),
  CONSTRAINT fk_inventory_movement_user FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE stock_transfers (
  id INT NOT NULL AUTO_INCREMENT, source_branch_id TINYINT NOT NULL, destination_branch_id TINYINT NOT NULL,
  transfer_status ENUM('Pending','Approved','In Transit','Received','Rejected','Cancelled') NOT NULL DEFAULT 'Pending',
  reason VARCHAR(500) NOT NULL, initiated_by INT NOT NULL, approved_by INT NULL, dispatched_by INT NULL,
  received_by INT NULL, rejected_by INT NULL, cancelled_by INT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, approved_at DATETIME NULL,
  dispatched_at DATETIME NULL, received_at DATETIME NULL, rejected_at DATETIME NULL, cancelled_at DATETIME NULL,
  PRIMARY KEY (id), KEY idx_transfer_status (transfer_status, created_at),
  KEY idx_transfer_source (source_branch_id, created_at), KEY idx_transfer_destination (destination_branch_id, created_at),
  CONSTRAINT fk_transfer_initiator FOREIGN KEY (initiated_by) REFERENCES users(id),
  CONSTRAINT fk_transfer_approver FOREIGN KEY (approved_by) REFERENCES users(id),
  CONSTRAINT fk_transfer_dispatcher FOREIGN KEY (dispatched_by) REFERENCES users(id),
  CONSTRAINT fk_transfer_receiver FOREIGN KEY (received_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE stock_transfer_items (
  id INT NOT NULL AUTO_INCREMENT, transfer_id INT NOT NULL, source_product_id INT NOT NULL,
  destination_product_id INT NOT NULL, quantity_requested INT NOT NULL, quantity_received INT NULL,
  PRIMARY KEY (id), KEY idx_transfer_item_transfer (transfer_id),
  CONSTRAINT fk_transfer_item_transfer FOREIGN KEY (transfer_id) REFERENCES stock_transfers(id),
  CONSTRAINT fk_transfer_item_source FOREIGN KEY (source_product_id) REFERENCES products(id),
  CONSTRAINT fk_transfer_item_destination FOREIGN KEY (destination_product_id) REFERENCES products(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE activity_logs (
  id BIGINT NOT NULL AUTO_INCREMENT, actor_user_id INT NULL, branch_id TINYINT NULL,
  module_name VARCHAR(50) NOT NULL, action_name VARCHAR(100) NOT NULL, record_type VARCHAR(50) NULL,
  record_id INT NULL, details_json TEXT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id), KEY idx_activity_created (created_at), KEY idx_activity_branch_created (branch_id, created_at),
  KEY idx_activity_actor_created (actor_user_id, created_at), KEY idx_activity_module_created (module_name, created_at),
  CONSTRAINT fk_activity_actor FOREIGN KEY (actor_user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE customer_accounts (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT, full_name VARCHAR(100) NOT NULL, mobile_number VARCHAR(20) NOT NULL,
  password_hash VARCHAR(255) NOT NULL, status ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
  token_version INT UNSIGNED NOT NULL DEFAULT 0, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id), UNIQUE KEY uq_customer_accounts_mobile (mobile_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE operator_attendance (
  id INT NOT NULL AUTO_INCREMENT, operator_user_id INT NOT NULL, branch_id TINYINT NOT NULL,
  attendance_date DATE NOT NULL, checked_in_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  latitude DECIMAL(10,7) NOT NULL, longitude DECIMAL(10,7) NOT NULL, accuracy_meters DECIMAL(8,2) NULL,
  distance_meters DECIMAL(8,2) NOT NULL, PRIMARY KEY (id),
  UNIQUE KEY uq_operator_attendance_day (operator_user_id, attendance_date),
  KEY idx_operator_attendance_branch_date (branch_id, attendance_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Entirely fictional records for deployment smoke testing only.

INSERT INTO branches (id, branch_name, address, status) VALUES
  (1, 'Branch A - Malilipot', 'Loyola Street, Malilipot, Albay', 'Active'),
  (2, 'Branch B - San Jose', 'San Jose, Malilipot, Albay', 'Active');
INSERT INTO users (id, username, password, role, branch_id, full_name, status, token_version) VALUES
  (1, 'demo.superadmin', '$2y$10$jH4vf5al.yfJsG7rlTEr3uKWdaytWlessu6Y5w45zdkxGuaCyfmly', 'super_admin', 1, 'Demo Super Admin', 'Active', 0),
  (2, 'demo.operator.a', '$2y$10$RAWWIX3s/n3jK8.8yDu9PeJcfY1s0UF4u.5C8eqJJC7TdiUiMfCia', 'branch_operator', 1, 'Demo Operator A', 'Active', 0),
  (3, 'demo.operator.b', '$2y$10$A4GQaJq4iuAyJB4iticNI.WBZKycjgDyD3I9EfCGZJ9k73c5p7r8a', 'branch_operator', 2, 'Demo Operator B', 'Active', 0);
INSERT INTO employees (id, branch_id, full_name, position, phone, address, hire_date, daily_rate, status) VALUES
  (1, 1, 'Demo Operator A', 'Branch Operator', '', '', '2026-01-01', 450.00, 'Active'),
  (2, 2, 'Demo Operator B', 'Branch Operator', '', '', '2026-01-01', 450.00, 'Active');
INSERT INTO products (id, branch_id, product_name, category, with_tank_price, exchange_price, stock, status) VALUES
  (1, 1, '11kg TownGaz', 'LPG Cylinder', 3200.00, 1260.00, 20, 'Active'),
  (2, 1, '50kg TownGaz', 'LPG Cylinder', 10050.00, 5300.00, 8, 'Active'),
  (3, 1, '2.7kg SuperKalan', 'LPG Cylinder', 1000.00, 370.00, 12, 'Active'),
  (4, 1, 'LPG Regulator', 'Accessories', 500.00, NULL, 6, 'Active'),
  (5, 2, '11kg TownGaz', 'LPG Cylinder', 3200.00, 1260.00, 15, 'Active'),
  (6, 2, '50kg TownGaz', 'LPG Cylinder', 10050.00, 5300.00, 5, 'Active'),
  (7, 2, '2.7kg SuperKalan', 'LPG Cylinder', 1000.00, 370.00, 9, 'Active'),
  (8, 2, 'LPG Regulator', 'Accessories', 500.00, NULL, 4, 'Active');
INSERT INTO branch_locations (branch_id, location_name, latitude, longitude) VALUES
  (1, 'E.V.A. Gas Trading Malilipot Branch', 13.3199218, 123.7398304),
  (2, 'E.V.A. Gas Trading San Jose Branch', 13.2955535, 123.7565205);
INSERT INTO deliveries (id, branch_id, customer_name, customer_phone, customer_reference, request_source, request_status, customer_request_token, customer_address, latitude, longitude, submitted_latitude, submitted_longitude, location_confirmed, product_id, quantity, requested_price_type, requested_unit_price, delivery_status, assigned_to, notes, created_by, created_at, delivered_at, sale_confirmed) VALUES
  (1, 1, 'Demo Pending Customer A', '09170000101', NULL, 'Internal', 'Approved', NULL, 'Malilipot Public Market, Albay', 13.3197000, 123.7394000, NULL, NULL, 1, 1, 1, 'exchange', 1260.00, 'Pending', 2, 'Fictional demo delivery.', 1, '2026-12-10 09:00:00', NULL, 0),
  (2, 1, 'Demo Pending Customer B', '09170000103', NULL, 'Internal', 'Approved', NULL, 'Loyola Street, Malilipot, Albay', 13.3204000, 123.7405000, NULL, NULL, 1, 3, 2, 'exchange', 370.00, 'On the way', 2, 'Fictional demo route stop.', 1, '2026-12-10 10:00:00', NULL, 0),
  (3, 1, 'Demo Portal Customer', '09170000102', 'REQ-DEMO-0001', 'Customer', 'Pending Review', '00000000-0000-4000-8000-000000000003', 'San Francisco, Malilipot, Albay', NULL, NULL, 13.3179000, 123.7416000, 0, 1, 1, 'with_tank', 3200.00, 'Pending', NULL, 'Fictional customer request for review.', NULL, '2026-12-10 11:00:00', NULL, 0),
  (4, 1, 'Demo Delivered Customer', '09170000104', NULL, 'Internal', 'Approved', NULL, 'Malilipot, Albay', 13.3184000, 123.7421000, NULL, NULL, 1, 1, 1, 'with_tank', 3200.00, 'Delivered', 2, 'Fictional completed delivery.', 2, '2026-12-09 12:00:00', '2026-12-09 13:00:00', 1);
INSERT INTO sales (id, reference_no, branch_id, total_amount, amount_tendered, change_amount, sale_type, delivery_id, created_by, sale_date) VALUES
  (1, 'DEMO-WALKIN-A-001', 1, 1260.00, 1300.00, 40.00, 'exchange', NULL, 2, '2026-12-10 08:30:00'),
  (2, 'DEMO-DELIVERY-A-001', 1, 3200.00, 3200.00, 0.00, 'delivery', 4, 2, '2026-12-09 13:00:00');
INSERT INTO sale_items (id, sale_id, product_id, quantity, unit_price, subtotal) VALUES
  (1, 1, 1, 1, 1260.00, 1260.00), (2, 2, 1, 1, 3200.00, 3200.00);
INSERT INTO expenses (id, branch_id, category, description, amount, expense_date, created_by) VALUES
  (1, 1, 'Transport', 'Demo delivery fuel expense', 350.00, '2026-12-10', 2),
  (2, 2, 'Supplies', 'Demo branch supplies', 120.00, '2026-12-10', 3);
INSERT INTO payroll (id, branch_id, employee_id, period_start, period_end, days_worked, daily_rate, gross_pay, deductions, net_pay, status, created_by) VALUES
  (1, 1, 1, '2026-12-10', '2026-12-10', 1.0, 450.00, 450.00, 0.00, 450.00, 'Draft', 2);
INSERT INTO delivery_routes (id, branch_id, rider_id, created_by, total_distance_m, total_duration_s, geometry_json, route_status, created_at) VALUES
  (1, 1, 2, 1, 1500, 420, '{"type":"LineString","coordinates":[[123.7398304,13.3199218],[123.7394000,13.3197000],[123.7405000,13.3204000]]}', 'Planned', '2026-12-10 09:00:00');
INSERT INTO delivery_route_stops (route_id, delivery_id, stop_sequence) VALUES (1, 1, 1), (1, 2, 2);
INSERT INTO schema_migrations (version, checksum) VALUES
  ('20261108120000_customer_delivery_requests', '76bd481b9c8a2228d252c2cc68ae43b424242b2ceaa8eb55f4b9d186d7360965'),
  ('20261130_batch1_role_restructuring', 'fdbcd55a08f7f2b76b205a5eb2a8dc2550c0f271547c7831bcafb107443f6b81'),
  ('20261201_super_admin_operations', '6fb847f13feecff619c8ad4ce489027b8e82b129bf0c7a8df1c89d983b66af27'),
  ('20261204_customer_accounts', 'eefde777c21f2fed925b1151be03eee6ae857d0187dff31c5540d4c6c1b1a13b'),
  ('20261209_customer_product_pricing', 'cce3078b3ae1317b28e0393ba1c13e3b3cdefb35c0771299e1bb01152f7c805c'),
  ('20261211_branch_operator_payroll_rate', '01794da8c27e08aa7cc4b954a67cc5c14af3d599084d55c7e58f7d3c0fe981f2'),
  ('20261211_explicit_product_price_columns', '8ba886397422e414938fd902ebf2e07e4d616a70e3c1a43dfd4e166a75f35362'),
  ('20261211_operator_attendance', '2a3f70a47b47a7d72db4c8e781b68b8938754291dec13c12fa0fb605b41ae462');

