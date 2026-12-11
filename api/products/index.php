<?php
// ============================================================
// FILE: api/products/index.php
// PURPOSE: Full CRUD for products — one file, four operations.
//          Replaces: products.php, add_product.php,
//                    edit_product.php, delete_product.php
//
// ROUTES (read by HTTP method + optional ?id=):
//   GET    /api/products/index.php              → list all products
//   GET    /api/products/index.php?id=5         → single product
//   POST   /api/products/index.php              → create product
//   PUT    /api/products/index.php?id=5         → update product
//   DELETE /api/products/index.php?id=5         → delete (soft)
//
// ACCESS:
//   GET             → Super Admin + Branch Operator (POS product list)
//   POST/PUT/DELETE → Super Admin only
// ============================================================

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../helpers/auth_check.php';
require_once __DIR__ . '/../helpers/operations_audit.php';

setJsonHeaders();

$method = $_SERVER['REQUEST_METHOD'];

// ── Who is calling? ───────────────────────────────────────
// GET is allowed for both staff roles (Branch Operator POS needs the list).
// All catalog writes are Super Admin-only.
if ($method === 'GET') {
    $user = requireAuth([BOMS_ROLE_SUPER_ADMIN, BOMS_ROLE_BRANCH_OPERATOR]);
} else {
    $user = requireAuth([BOMS_ROLE_SUPER_ADMIN, BOMS_ROLE_BRANCH_OPERATOR]);
}

$db = getDB();
$requestedWriteBranch = static function (array $body) use ($user): int {
    $branchId = isset($body['branch_id']) ? (int)$body['branch_id'] : (int)$user['branch_id'];
    requireBranchAccess($user, $branchId, 'write');
    return $branchId;
};

// ── GET: List products or single product ──────────────────
if ($method === 'GET') {

    // Single product by ID
    if (isset($_GET['id'])) {
        $stmt = $db->prepare("
            SELECT id, product_name, category, with_tank_price, with_tank_price AS price, exchange_price, stock, status, branch_id
            FROM products
            WHERE id = ? AND branch_id = ?
        ");
        $branchId = isset($_GET['branch_id']) ? (int)$_GET['branch_id'] : (int)$user['branch_id'];
        requireBranchAccess($user, $branchId, 'read');
        $stmt->execute([(int)$_GET['id'], $branchId]);
        $product = $stmt->fetch();

        if (!$product) sendError('Product not found.', 404);
        sendSuccess($product);
    }

    // List — optionally filter by branch (admin can request other branch read-only)
    $branchId = isset($_GET['branch_id']) ? (int)$_GET['branch_id'] : $user['branch_id'];
    requireBranchAccess($user, $branchId, 'read');

    // Optional filters
    $statusFilter   = $_GET['status']   ?? 'Active'; // default: only Active
    $searchKeyword  = $_GET['search']   ?? '';

    $params = [$branchId];
    $where  = ['branch_id = ?'];

    if ($statusFilter !== 'all') {
        $where[]  = 'status = ?';
        $params[] = $statusFilter;
    }

    if ($searchKeyword !== '') {
        $where[]  = 'product_name LIKE ?';
        $params[] = "%$searchKeyword%";
    }

    $whereSQL = implode(' AND ', $where);

    $stmt = $db->prepare("
        SELECT id, product_name, category, with_tank_price, with_tank_price AS price, exchange_price, stock, status, branch_id
        FROM products
        WHERE $whereSQL
        ORDER BY product_name ASC
    ");
    $stmt->execute($params);
    $products = $stmt->fetchAll();

    sendSuccess([
        'products' => $products,
        'count'    => count($products),
        'branch_id'=> $branchId,
    ]);
}

// ── POST: Create new product ──────────────────────────────
if ($method === 'POST') {
    $body = json_decode(file_get_contents('php://input'), true);
    $writeBranchId = $requestedWriteBranch($body);

    $name     = trim($body['product_name'] ?? '');
    $category = trim($body['category']     ?? 'General');
    $withTankPrice = (float)($body['with_tank_price'] ?? $body['price'] ?? 0);
    $exchangePrice = isset($body['exchange_price']) && $body['exchange_price'] !== ''
        ? (float)$body['exchange_price'] : null;
    $stock    = (int)  ($body['stock']     ?? 0);
    $isCylinder = strcasecmp($category, 'LPG Cylinder') === 0;

    // Validate
    if (empty($name))    sendError('Product name is required.');
    if ($withTankPrice <= 0) sendError('With-tank or standard price must be greater than zero.');
    // Keep older one-price product forms functional while requiring the new
    // two-price model only for LPG cylinders.
    if ($isCylinder && $exchangePrice === null) $exchangePrice = $withTankPrice;
    if ($isCylinder && $exchangePrice <= 0) {
        sendError('Cylinder products require a valid exchange price.');
    }
    if (!$isCylinder) $exchangePrice = null;
    if ($stock  < 0)     sendError('Stock cannot be negative.');

    // Check for duplicate name in same branch
    $check = $db->prepare("SELECT id FROM products WHERE product_name = ? AND branch_id = ?");
    $check->execute([$name, $writeBranchId]);
    if ($check->fetch()) sendError("A product named \"$name\" already exists in this branch.");

    $stmt = $db->prepare("
        INSERT INTO products (product_name, category, with_tank_price, exchange_price, stock, status, branch_id)
        VALUES (?, ?, ?, ?, ?, 'Active', ?)
    ");
    $stmt->execute([$name, $category, $withTankPrice, $exchangePrice, $stock, $writeBranchId]);
    $newId = (int)$db->lastInsertId();
    recordOperationsActivity($db, (int)$user['user_id'], $writeBranchId, 'Products', 'created', 'product', $newId, ['product_name' => $name, 'with_tank_price' => $withTankPrice, 'exchange_price' => $exchangePrice, 'opening_stock' => $stock]);

    sendSuccess([
        'id'           => $newId,
        'product_name' => $name,
        'category'     => $category,
        'with_tank_price' => $withTankPrice,
        'exchange_price' => $exchangePrice,
        'stock'        => $stock,
        'status'       => 'Active',
        'branch_id'    => $writeBranchId,
    ], 201); // 201 = Created
}

// ── PUT: Update existing product ──────────────────────────
if ($method === 'PUT') {
    $id   = (int)($_GET['id'] ?? 0);
    $body = json_decode(file_get_contents('php://input'), true);
    $writeBranchId = $requestedWriteBranch($body);

    if (!$id) sendError('Product ID is required.');

    // Confirm it belongs to this admin's branch
    $check = $db->prepare("SELECT id, with_tank_price, exchange_price, status FROM products WHERE id = ? AND branch_id = ?");
    $check->execute([$id, $writeBranchId]);
    $before = $check->fetch();
    if (!$before) sendError('Product not found or not in your branch.', 404);

    $name     = trim($body['product_name'] ?? '');
    $category = trim($body['category']     ?? 'General');
    $withTankPrice = (float)($body['with_tank_price'] ?? $body['price'] ?? 0);
    $exchangePrice = isset($body['exchange_price']) && $body['exchange_price'] !== ''
        ? (float)$body['exchange_price'] : null;
    $stock    = (int)  ($body['stock']     ?? 0);
    $status   = in_array($body['status'] ?? '', ['Active','Inactive'])
                    ? $body['status'] : 'Active';

    if (empty($name)) sendError('Product name is required.');
    if ($withTankPrice <= 0) sendError('With-tank or standard price must be greater than zero.');
    $isCylinder = strcasecmp($category, 'LPG Cylinder') === 0;
    if ($isCylinder && $exchangePrice === null) $exchangePrice = $withTankPrice;
    if ($isCylinder && $exchangePrice <= 0) {
        sendError('Cylinder products require a valid exchange price.');
    }
    if (!$isCylinder) $exchangePrice = null;
    if ($stock  < 0)  sendError('Stock cannot be negative.');

    $stmt = $db->prepare("
        UPDATE products
        SET product_name = ?, category = ?, with_tank_price = ?, exchange_price = ?, stock = ?, status = ?
        WHERE id = ? AND branch_id = ?
    ");
    $stmt->execute([$name, $category, $withTankPrice, $exchangePrice, $stock, $status, $id, $writeBranchId]);
    recordOperationsActivity($db, (int)$user['user_id'], $writeBranchId, 'Products', 'updated', 'product', $id, ['with_tank_price_before' => (float)$before['with_tank_price'], 'with_tank_price_after' => $withTankPrice, 'exchange_price_before' => $before['exchange_price'] === null ? null : (float)$before['exchange_price'], 'exchange_price_after' => $exchangePrice, 'status_before' => $before['status'], 'status_after' => $status]);

    sendSuccess(['updated' => true, 'id' => $id]);
}

// ── DELETE: Soft-delete (sets status = Inactive) ─────────
// Soft-delete means the row stays in the DB so old orders/records
// that reference this product don't break.
if ($method === 'DELETE') {
    $id = (int)($_GET['id'] ?? 0);
    $body = json_decode(file_get_contents('php://input'), true);
    $writeBranchId = $requestedWriteBranch($body);
    if (!$id) sendError('Product ID is required.');

    $check = $db->prepare("SELECT id, product_name FROM products WHERE id = ? AND branch_id = ?");
    $check->execute([$id, $writeBranchId]);
    $before = $check->fetch();
    if (!$before) sendError('Product not found or not in your branch.', 404);

    $stmt = $db->prepare("UPDATE products SET status = 'Inactive' WHERE id = ?");
    $stmt->execute([$id]);
    recordOperationsActivity($db, (int)$user['user_id'], $writeBranchId, 'Products', 'deactivated', 'product', $id, ['product_name' => $before['product_name']]);

    sendSuccess(['deleted' => true, 'id' => $id]);
}

sendError('Method not allowed.', 405);
