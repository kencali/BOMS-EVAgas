-- Synchronize the two active Branch Operator accounts with their payroll
-- people records. Run once after confirming the two operator accounts.
-- It does not modify historical payroll rows or unrelated employees.

UPDATE employees e
JOIN users u ON u.branch_id = e.branch_id AND u.full_name = e.full_name
SET e.position = 'Branch Operator', e.daily_rate = 450.00, e.status = 'Active'
WHERE u.role = 'branch_operator'
  AND u.status = 'Active'
  AND u.branch_id IN (1, 2);

INSERT INTO employees (branch_id, full_name, position, phone, address, hire_date, daily_rate, status)
SELECT u.branch_id, u.full_name, 'Branch Operator', '', '', CURDATE(), 450.00, 'Active'
FROM users u
WHERE u.role = 'branch_operator'
  AND u.status = 'Active'
  AND u.branch_id IN (1, 2)
  AND NOT EXISTS (
    SELECT 1 FROM employees e
    WHERE e.branch_id = u.branch_id AND e.full_name = u.full_name
  );
