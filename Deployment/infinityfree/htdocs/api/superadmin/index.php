<?php
// Consolidated Super Admin operations API. All figures are sourced from existing
// transaction tables; no financial values are calculated or stored in the browser.
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../helpers/auth_check.php';
require_once __DIR__ . '/../helpers/operations_audit.php';

setJsonHeaders();
$user = requireAuth(BOMS_ROLE_SUPER_ADMIN);
$db = getDB();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? 'dashboard';

function superAdminBody(): array { return json_decode(file_get_contents('php://input'), true) ?: []; }
function requireOperationsSchema(PDO $db): void {
    foreach (['branches', 'stock_transfers', 'stock_transfer_items', 'inventory_movements', 'activity_logs'] as $table) {
        if (!operationsTableExists($db, $table)) sendError('Super Admin operations setup is incomplete. Apply database/migrations/20261201_super_admin_operations.sql after taking a backup.', 503);
    }
}
function filterRange(): array {
    $preset = $_GET['period'] ?? 'month';
    if ($preset !== 'custom' && isset($_GET['date_from'], $_GET['date_to'])) $preset = 'custom';
    $today = new DateTimeImmutable('today');
    if ($preset === 'today') { $from = $today; $to = $today; }
    elseif ($preset === 'week') { $from = $today->modify('monday this week'); $to = $today->modify('sunday this week'); }
    elseif ($preset === 'custom') {
        try { $from = new DateTimeImmutable((string)($_GET['date_from'] ?? '')); $to = new DateTimeImmutable((string)($_GET['date_to'] ?? '')); }
        catch (Throwable $e) { sendError('Use valid custom start and end dates.'); }
        if ($to < $from) sendError('The end date must not be earlier than the start date.');
    } else { $from = $today->modify('first day of this month'); $to = $today->modify('last day of this month'); }
    return [$from->format('Y-m-d'), $to->format('Y-m-d')];
}
function selectedBranch(): ?int {
    $raw = $_GET['branch_id'] ?? 'all';
    if ($raw === 'all' || $raw === '') return null;
    $id = filter_var($raw, FILTER_VALIDATE_INT);
    if (!$id || $id < 1) sendError('Use a valid branch filter.');
    return $id;
}
function branchExists(PDO $db, int $branchId): bool {
    $stmt = $db->prepare('SELECT 1 FROM branches WHERE id = ? AND status = \'Active\'');
    $stmt->execute([$branchId]);
    return (bool)$stmt->fetchColumn();
}
function inSql(?int $branchId, string $column, array &$params): string {
    if ($branchId === null) return '';
    $params[] = $branchId;
    return " AND {$column} = ?";
}

if ($method === 'GET' && $action === 'dashboard') {
    requireOperationsSchema($db);
    [$from, $to] = filterRange(); $branchId = selectedBranch(); $next = (new DateTimeImmutable($to))->modify('+1 day')->format('Y-m-d');
    $params = [$from, $next]; $where = inSql($branchId, 'branch_id', $params);
    $stmt = $db->prepare("SELECT COALESCE(SUM(total_amount), 0) FROM sales WHERE sale_date >= ? AND sale_date < ?{$where}"); $stmt->execute($params); $revenue = (float)$stmt->fetchColumn();
    $params = [$from, $to]; $where = inSql($branchId, 'branch_id', $params);
    $stmt = $db->prepare("SELECT COALESCE(SUM(amount), 0) FROM expenses WHERE expense_date >= ? AND expense_date <= ?{$where}"); $stmt->execute($params); $expenses = (float)$stmt->fetchColumn();
    $params = []; $where = inSql($branchId, 'branch_id', $params);
    $stmt = $db->prepare("SELECT COUNT(*), COALESCE(SUM(stock), 0), SUM(CASE WHEN stock <= 5 THEN 1 ELSE 0 END) FROM products WHERE status = 'Active'{$where}"); $stmt->execute($params); $stockSummary = $stmt->fetch(PDO::FETCH_NUM);
    $params = [$from, $to]; $where = inSql($branchId, 'branch_id', $params);
    $stmt = $db->prepare("SELECT delivery_status, COUNT(*) AS total FROM deliveries WHERE DATE(created_at) >= ? AND DATE(created_at) <= ?{$where} GROUP BY delivery_status"); $stmt->execute($params); $deliveryRows = $stmt->fetchAll();
    $deliveryCounts = ['Pending' => 0, 'On the way' => 0, 'Delivered' => 0, 'Cancelled' => 0]; foreach ($deliveryRows as $row) $deliveryCounts[$row['delivery_status']] = (int)$row['total'];
    $params = [$from, $to]; $where = inSql($branchId, 'd.branch_id', $params);
    $stmt = $db->prepare("SELECT COUNT(*) FROM deliveries d WHERE DATE(d.created_at) >= ? AND DATE(d.created_at) <= ?{$where}"); $stmt->execute($params); $orders = (int)$stmt->fetchColumn();
    // Aggregate each related table independently. Joining sales, products, and
    // operators directly multiplies rows and inflates financial totals.
    $stmt = $db->prepare("SELECT b.id, b.branch_name, b.status,
        COALESCE((SELECT SUM(s.total_amount) FROM sales s WHERE s.branch_id=b.id AND s.sale_date >= ? AND s.sale_date < ?), 0) AS revenue,
        (SELECT COUNT(*) FROM sales s WHERE s.branch_id=b.id AND s.sale_date >= ? AND s.sale_date < ?) AS sales_count,
        COALESCE((SELECT SUM(p.stock) FROM products p WHERE p.branch_id=b.id AND p.status='Active'), 0) AS stock_units,
        (SELECT COUNT(*) FROM products p WHERE p.branch_id=b.id AND p.status='Active' AND p.stock <= 5) AS low_stock,
        (SELECT COUNT(*) FROM users u WHERE u.branch_id=b.id AND u.role='branch_operator' AND u.status='Active') AS operators
        FROM branches b" . ($branchId ? ' WHERE b.id = ?' : '') . ' ORDER BY b.id');
    $branchParams = [$from, $next, $from, $next]; if ($branchId) $branchParams[] = $branchId; $stmt->execute($branchParams); $branches = $stmt->fetchAll();
    $params = []; $where = inSql($branchId, 'p.branch_id', $params);
    $stmt = $db->prepare("SELECT p.id, p.branch_id, p.product_name, p.stock, b.branch_name FROM products p JOIN branches b ON b.id=p.branch_id WHERE p.status='Active' AND p.stock <= 5{$where} ORDER BY p.stock, p.product_name LIMIT 20"); $stmt->execute($params); $lowStock = $stmt->fetchAll();
    sendSuccess(['filters' => ['date_from' => $from, 'date_to' => $to, 'branch_id' => $branchId], 'metrics' => ['revenue' => $revenue, 'expenses' => $expenses, 'operating_result' => $revenue - $expenses, 'product_count' => (int)$stockSummary[0], 'stock_units' => (int)$stockSummary[1], 'low_stock_count' => (int)$stockSummary[2], 'customer_orders' => $orders, 'deliveries' => $deliveryCounts], 'branches' => $branches, 'low_stock' => $lowStock, 'financial_note' => 'Operating result is recorded sales revenue minus recorded expenses for the selected period; it is not gross profit.']);
}

if ($method === 'GET' && $action === 'branches') {
    requireOperationsSchema($db);
    $stmt = $db->query("SELECT b.*, l.location_name, l.latitude, l.longitude, COUNT(DISTINCT u.id) AS operator_count FROM branches b LEFT JOIN branch_locations l ON l.branch_id=b.id LEFT JOIN users u ON u.branch_id=b.id AND u.role='branch_operator' AND u.status='Active' GROUP BY b.id ORDER BY b.id");
    sendSuccess(['branches' => $stmt->fetchAll()]);
}

if ($method === 'POST' && $action === 'branch') {
    requireOperationsSchema($db); $body = superAdminBody(); $id = (int)($body['id'] ?? 0); $name = trim((string)($body['branch_name'] ?? '')); $address = trim((string)($body['address'] ?? '')); $phone = trim((string)($body['phone'] ?? '')); $locationName = trim((string)($body['location_name'] ?? '')); $latitude = filter_var($body['latitude'] ?? null, FILTER_VALIDATE_FLOAT); $longitude = filter_var($body['longitude'] ?? null, FILTER_VALIDATE_FLOAT);
    if ($id < 1 || $id > 255 || $name === '' || strlen($name) > 120 || strlen($address) > 255 || strlen($phone) > 30 || $locationName === '' || $latitude === false || $longitude === false || $latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) sendError('Provide a valid branch ID, contact details, location name, and map coordinates.');
    $db->beginTransaction(); try { $stmt = $db->prepare("INSERT INTO branches (id, branch_name, address, phone, status) VALUES (?, ?, ?, ?, 'Active')"); $stmt->execute([$id, $name, $address ?: null, $phone ?: null]); $location = $db->prepare('INSERT INTO branch_locations (branch_id, location_name, latitude, longitude) VALUES (?, ?, ?, ?)'); $location->execute([$id, $locationName, $latitude, $longitude]); $db->commit(); } catch (PDOException $e) { if ($db->inTransaction()) $db->rollBack(); sendError('That branch ID or location already exists.', 409); }
    recordOperationsActivity($db, (int)$user['user_id'], $id, 'Branches', 'created', 'branch', $id, ['branch_name' => $name]); sendSuccess(['created' => true, 'id' => $id], 201);
}

if ($method === 'PUT' && $action === 'branch') {
    requireOperationsSchema($db); $id = (int)($_GET['id'] ?? 0); $body = superAdminBody(); $name = trim((string)($body['branch_name'] ?? '')); $address = trim((string)($body['address'] ?? '')); $phone = trim((string)($body['phone'] ?? '')); $status = $body['status'] ?? 'Active'; $locationName = trim((string)($body['location_name'] ?? '')); $latitude = filter_var($body['latitude'] ?? null, FILTER_VALIDATE_FLOAT); $longitude = filter_var($body['longitude'] ?? null, FILTER_VALIDATE_FLOAT);
    if (!$id || $name === '' || !in_array($status, ['Active','Inactive'], true) || $locationName === '' || $latitude === false || $longitude === false || $latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) sendError('Provide valid branch, status, and map location details.');
    $db->beginTransaction(); try { $stmt = $db->prepare('UPDATE branches SET branch_name=?, address=?, phone=?, status=? WHERE id=?'); $stmt->execute([$name, $address ?: null, $phone ?: null, $status, $id]); $location = $db->prepare('INSERT INTO branch_locations (branch_id, location_name, latitude, longitude) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE location_name=VALUES(location_name), latitude=VALUES(latitude), longitude=VALUES(longitude)'); $location->execute([$id, $locationName, $latitude, $longitude]); $db->commit(); } catch (Throwable $error) { if ($db->inTransaction()) $db->rollBack(); throw $error; }
    recordOperationsActivity($db, (int)$user['user_id'], $id, 'Branches', 'updated', 'branch', $id, ['status' => $status]); sendSuccess(['updated' => true]);
}

if ($method === 'GET' && $action === 'inventory') {
    requireOperationsSchema($db); $branchId = selectedBranch(); $params = []; $where = inSql($branchId, 'p.branch_id', $params);
    $stmt = $db->prepare("SELECT p.id, p.branch_id, b.branch_name, p.product_name, p.category, p.with_tank_price, p.exchange_price, CASE WHEN LOWER(p.category) = 'accessories' THEN p.with_tank_price WHEN p.exchange_price IS NOT NULL AND p.exchange_price > 0 THEN p.exchange_price ELSE p.with_tank_price END AS default_price, p.stock, p.status FROM products p JOIN branches b ON b.id=p.branch_id WHERE 1=1{$where} ORDER BY b.id,p.product_name"); $stmt->execute($params); $products = $stmt->fetchAll();
    $params = []; $where = inSql($branchId, 'm.branch_id', $params);
    $stmt = $db->prepare("SELECT m.*, p.product_name, b.branch_name, u.full_name AS actor_name FROM inventory_movements m JOIN products p ON p.id=m.product_id JOIN branches b ON b.id=m.branch_id LEFT JOIN users u ON u.id=m.created_by WHERE 1=1{$where} ORDER BY m.created_at DESC LIMIT 100"); $stmt->execute($params);
    sendSuccess(['products' => $products, 'movements' => $stmt->fetchAll()]);
}

if ($method === 'GET' && $action === 'payroll_expenses') {
    $branchId = selectedBranch(); [$from, $to] = filterRange();
    $params = []; $userWhere = inSql($branchId, 'u.branch_id', $params);
    $operators = $db->prepare("SELECT u.id, u.full_name, u.username, u.branch_id, b.branch_name, u.status, COALESCE(e.daily_rate, 450.00) AS daily_rate FROM users u JOIN branches b ON b.id=u.branch_id LEFT JOIN employees e ON e.branch_id=u.branch_id AND e.full_name=u.full_name WHERE u.role='branch_operator'{$userWhere} ORDER BY b.id,u.full_name"); $operators->execute($params);
    $params = [$from, $to]; $payrollWhere = inSql($branchId, 'p.branch_id', $params);
    $payroll = $db->prepare("SELECT p.id,p.branch_id,b.branch_name,e.full_name AS operator_name,e.position,p.period_start,p.period_end,p.days_worked,p.daily_rate,p.gross_pay,p.deductions,p.net_pay,p.status,p.created_at FROM payroll p JOIN employees e ON e.id=p.employee_id JOIN branches b ON b.id=p.branch_id WHERE p.period_end >= ? AND p.period_start <= ?{$payrollWhere} ORDER BY p.created_at DESC,p.id DESC LIMIT 200"); $payroll->execute($params);
    $params = [$from, $to]; $expenseWhere = inSql($branchId, 'e.branch_id', $params);
    $expenses = $db->prepare("SELECT e.id,e.branch_id,b.branch_name,e.category,e.description,e.amount,e.expense_date,e.created_at,u.full_name AS recorded_by FROM expenses e JOIN branches b ON b.id=e.branch_id LEFT JOIN users u ON u.id=e.created_by WHERE e.expense_date >= ? AND e.expense_date <= ?{$expenseWhere} ORDER BY e.expense_date DESC,e.id DESC LIMIT 200"); $expenses->execute($params);
    $payrollRows = $payroll->fetchAll(); $expenseRows = $expenses->fetchAll();
    sendSuccess(['operators' => $operators->fetchAll(), 'payroll' => $payrollRows, 'expenses' => $expenseRows, 'totals' => ['payroll_net' => (float)array_sum(array_column($payrollRows, 'net_pay')), 'deductions' => (float)array_sum(array_column($payrollRows, 'deductions')), 'expenses' => (float)array_sum(array_column($expenseRows, 'amount'))], 'filters' => ['branch_id' => $branchId, 'date_from' => $from, 'date_to' => $to]]);
}

if ($method === 'GET' && $action === 'activity') {
    requireOperationsSchema($db); $branchId = selectedBranch(); [$from,$to] = filterRange(); $params = [$from, $to]; $where = ' WHERE DATE(a.created_at) >= ? AND DATE(a.created_at) <= ?'; if ($branchId) { $where .= ' AND a.branch_id = ?'; $params[] = $branchId; } if (!empty($_GET['module'])) { $where .= ' AND a.module_name = ?'; $params[] = substr((string)$_GET['module'],0,50); }
    $stmt = $db->prepare("SELECT a.*, u.full_name AS actor_name, b.branch_name FROM activity_logs a LEFT JOIN users u ON u.id=a.actor_user_id LEFT JOIN branches b ON b.id=a.branch_id {$where} ORDER BY a.created_at DESC LIMIT 200"); $stmt->execute($params); sendSuccess(['logs' => $stmt->fetchAll()]);
}

if ($method === 'GET' && $action === 'transfers') {
    requireOperationsSchema($db); $stmt = $db->query("SELECT t.*, s.branch_name AS source_branch_name, d.branch_name AS destination_branch_name, i.full_name AS initiated_by_name, a.full_name AS approved_by_name FROM stock_transfers t JOIN branches s ON s.id=t.source_branch_id JOIN branches d ON d.id=t.destination_branch_id JOIN users i ON i.id=t.initiated_by LEFT JOIN users a ON a.id=t.approved_by ORDER BY t.created_at DESC, t.id DESC"); $transfers = $stmt->fetchAll();
    $items = $db->query("SELECT ti.*, sp.product_name AS source_product_name, dp.product_name AS destination_product_name FROM stock_transfer_items ti JOIN products sp ON sp.id=ti.source_product_id JOIN products dp ON dp.id=ti.destination_product_id ORDER BY ti.id")->fetchAll(); $byTransfer=[]; foreach($items as $item) $byTransfer[$item['transfer_id']][]=$item; foreach($transfers as &$transfer) $transfer['items']=$byTransfer[$transfer['id']]??[]; unset($transfer); sendSuccess(['transfers'=>$transfers]);
}

if ($method === 'POST' && $action === 'transfer') {
    requireOperationsSchema($db); $body=superAdminBody(); $source=(int)($body['source_branch_id']??0); $destination=(int)($body['destination_branch_id']??0); $reason=trim((string)($body['reason']??'')); $items=$body['items']??[];
    if (!$source || !$destination || $source===$destination || !$reason || strlen($reason)>500 || !is_array($items) || !count($items)) sendError('Provide different source and destination branches, a reason, and at least one product.'); if (!branchExists($db,$source)||!branchExists($db,$destination)) sendError('One of the selected branches is not active.');
    $db->beginTransaction(); try { $stmt=$db->prepare('INSERT INTO stock_transfers (source_branch_id,destination_branch_id,reason,initiated_by) VALUES (?,?,?,?)'); $stmt->execute([$source,$destination,$reason,$user['user_id']]); $transferId=(int)$db->lastInsertId(); $insert=$db->prepare('INSERT INTO stock_transfer_items (transfer_id,source_product_id,destination_product_id,quantity_requested) VALUES (?,?,?,?)');
        foreach($items as $item){$sourceProduct=(int)($item['source_product_id']??0);$qty=(int)($item['quantity']??0);if(!$sourceProduct||$qty<1) throw new RuntimeException('Each transfer item needs a source product and a positive quantity.');$find=$db->prepare("SELECT id,product_name,category FROM products WHERE id=? AND branch_id=? AND status='Active'");$find->execute([$sourceProduct,$source]);$product=$find->fetch();if(!$product)throw new RuntimeException('A selected source product is no longer available.');$match=$db->prepare("SELECT id FROM products WHERE branch_id=? AND product_name=? AND category=? AND status='Active' LIMIT 1");$match->execute([$destination,$product['product_name'],$product['category']]);$destProduct=(int)$match->fetchColumn();if(!$destProduct)throw new RuntimeException('Destination branch needs an active matching product before a transfer can be created.');$insert->execute([$transferId,$sourceProduct,$destProduct,$qty]);}
        recordOperationsActivity($db,(int)$user['user_id'],$source,'Stock transfers','created','stock_transfer',$transferId,['destination_branch_id'=>$destination]);$db->commit();sendSuccess(['created'=>true,'id'=>$transferId],201);
    } catch(Throwable $e){if($db->inTransaction())$db->rollBack();sendError($e->getMessage());}
}

if ($method === 'PUT' && $action === 'transfer') {
    requireOperationsSchema($db); $id=(int)($_GET['id']??0); $body=superAdminBody(); $transition=$body['transition']??''; if(!$id||!in_array($transition,['approve','reject','cancel','dispatch','receive'],true))sendError('Provide a valid transfer action.');
    $db->beginTransaction(); try {$find=$db->prepare('SELECT * FROM stock_transfers WHERE id=? FOR UPDATE');$find->execute([$id]);$transfer=$find->fetch();if(!$transfer)throw new RuntimeException('Transfer not found.');$map=['approve'=>['Pending','Approved','approved_by','approved_at'],'reject'=>['Pending','Rejected','rejected_by','rejected_at'],'cancel'=>['Pending','Cancelled','cancelled_by','cancelled_at'],'dispatch'=>['Approved','In Transit','dispatched_by','dispatched_at'],'receive'=>['In Transit','Received','received_by','received_at']];[$from,$to,$actor,$at]=$map[$transition];if($transfer['transfer_status']!==$from)throw new RuntimeException("Only {$from} transfers can be {$to}.");$items=$db->prepare('SELECT * FROM stock_transfer_items WHERE transfer_id=? FOR UPDATE');$items->execute([$id]);$transferItems=$items->fetchAll();
        if($transition==='dispatch'){foreach($transferItems as $item){$p=$db->prepare('SELECT id,stock FROM products WHERE id=? AND branch_id=? FOR UPDATE');$p->execute([$item['source_product_id'],$transfer['source_branch_id']]);$product=$p->fetch();if(!$product||(int)$product['stock']<(int)$item['quantity_requested'])throw new RuntimeException('Source branch has insufficient stock for this transfer.');$after=(int)$product['stock']-(int)$item['quantity_requested'];$db->prepare('UPDATE products SET stock=? WHERE id=?')->execute([$after,$product['id']]);recordInventoryMovement($db,(int)$transfer['source_branch_id'],(int)$product['id'],'Transfer Out',(int)$product['stock'],$after,'stock_transfer',$id,$transfer['reason'],(int)$user['user_id']);}}
        if($transition==='receive'){foreach($transferItems as $item){$p=$db->prepare('SELECT id,stock FROM products WHERE id=? AND branch_id=? FOR UPDATE');$p->execute([$item['destination_product_id'],$transfer['destination_branch_id']]);$product=$p->fetch();if(!$product)throw new RuntimeException('Destination product is no longer available.');$received=(int)$item['quantity_requested'];$after=(int)$product['stock']+$received;$db->prepare('UPDATE products SET stock=? WHERE id=?')->execute([$after,$product['id']]);$db->prepare('UPDATE stock_transfer_items SET quantity_received=? WHERE id=?')->execute([$received,$item['id']]);recordInventoryMovement($db,(int)$transfer['destination_branch_id'],(int)$product['id'],'Transfer In',(int)$product['stock'],$after,'stock_transfer',$id,$transfer['reason'],(int)$user['user_id']);}}
        $db->prepare("UPDATE stock_transfers SET transfer_status=?, {$actor}=?, {$at}=NOW() WHERE id=?")->execute([$to,$user['user_id'],$id]);recordOperationsActivity($db,(int)$user['user_id'],(int)$transfer['source_branch_id'],'Stock transfers',$transition,'stock_transfer',$id,['status'=>$to,'destination_branch_id'=>(int)$transfer['destination_branch_id']]);$db->commit();sendSuccess(['updated'=>true,'status'=>$to]);
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();sendError($e->getMessage());}
}

sendError('Method not allowed.',405);
