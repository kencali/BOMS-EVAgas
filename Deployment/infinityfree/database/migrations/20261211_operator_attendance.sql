-- Branch Operator on-site attendance. Browser-provided coordinates are
-- verified server-side against the assigned branch location before recording.
CREATE TABLE IF NOT EXISTS operator_attendance (
  id INT NOT NULL AUTO_INCREMENT,
  operator_user_id INT NOT NULL,
  branch_id TINYINT NOT NULL,
  attendance_date DATE NOT NULL,
  checked_in_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  latitude DECIMAL(10,7) NOT NULL,
  longitude DECIMAL(10,7) NOT NULL,
  accuracy_meters DECIMAL(8,2) NULL,
  distance_meters DECIMAL(8,2) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_operator_attendance_day (operator_user_id, attendance_date),
  KEY idx_operator_attendance_branch_date (branch_id, attendance_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
