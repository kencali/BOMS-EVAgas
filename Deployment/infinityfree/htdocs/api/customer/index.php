<?php
// Public customer delivery requests. This endpoint intentionally has no JWT
// requirement, but it exposes only orderable products and tightly validated
// request/status data.
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../helpers/location.php';
require_once __DIR__ . '/../helpers/customer_requests.php';

setJsonHeaders();
$db = getDB();
$method = $_SERVER['REQUEST_METHOD'];
$defaultBranchId = (int)(bomsEnvValue('BOMS_CUSTOMER_BRANCH_ID') ?? '1');

function customerError(string $message, int $code = 400): never { sendError($message, $code); }
function customerJsonRequest(): array {
    $contentType = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
    $length = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
    if ($contentType !== 'application/json') customerError('Unsupported request format.', 415);
    if ($length < 1 || $length > 8192) customerError('Request is too large or incomplete.', 413);
    $body = json_decode(file_get_contents('php://input'), true);
    if (!is_array($body)) customerError('Invalid request data.');
    return $body;
}
function customerReference(PDO $db): string {
    for ($try = 0; $try < 8; $try++) {
        $reference = 'REQ-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $check = $db->prepare('SELECT id FROM deliveries WHERE customer_reference = ?');
        $check->execute([$reference]);
        if (!$check->fetch()) return $reference;
    }
    throw new RuntimeException('Could not generate a request reference. Please try again.');
}
function validCustomerPhone(string $phone): bool {
    $digits = preg_replace('/\D+/', '', $phone);
    return (bool)preg_match('/^(?:0?9\d{9}|639\d{9})$/', $digits);
}
function customerBranches(PDO $db): array {
    $stmt = $db->query("SELECT b.id, b.branch_name, b.address, b.phone, l.location_name, l.latitude, l.longitude
        FROM branches b
        INNER JOIN branch_locations l ON l.branch_id = b.id
        WHERE b.status = 'Active'
        ORDER BY b.id");
    $branches = $stmt->fetchAll();
    foreach ($branches as &$branch) $branch['service_area'] = bomsBranchServiceAreaLabel((int)$branch['id']);
    unset($branch);
    return $branches;
}
function customerBranch(PDO $db, int $branchId): array {
    $stmt = $db->prepare("SELECT b.id, b.branch_name, b.address, b.phone, l.location_name, l.latitude, l.longitude
        FROM branches b
        INNER JOIN branch_locations l ON l.branch_id = b.id
        WHERE b.id = ? AND b.status = 'Active'
        LIMIT 1");
    $stmt->execute([$branchId]);
    $branch = $stmt->fetch();
    if (!$branch) customerError('The selected branch is not available for customer requests.', 422);
    return $branch;
}
function customerSelectedBranchId(int $fallback): int {
    $value = filter_var($_GET['branch_id'] ?? $fallback, FILTER_VALIDATE_INT);
    return $value !== false && $value > 0 ? (int)$value : $fallback;
}
function customerFormattedLocationAddress(array $place): string {
    $address = $place['address'] ?? [];
    $street = trim(implode(' ', array_filter([$address['house_number'] ?? '', $address['road'] ?? ''])));
    $parts = array_filter([
        $street,
        $address['neighbourhood'] ?? '',
        $address['suburb'] ?? '',
        $address['village'] ?? '',
        $address['barangay'] ?? '',
        $address['town'] ?? ($address['city'] ?? ($address['municipality'] ?? '')),
        $address['province'] ?? '',
    ], fn($part) => trim((string)$part) !== '');
    $unique = [];
    foreach ($parts as $part) {
        $key = mb_strtolower(trim((string)$part));
        if (!isset($unique[$key])) $unique[$key] = trim((string)$part);
    }
    return implode(', ', $unique) ?: trim((string)($place['display_name'] ?? ''));
}

if ($method === 'GET' && ($_GET['action'] ?? '') === 'branches') {
    $branches = customerBranches($db);
    if (!$branches) customerError('No customer delivery branches are currently available.', 503);
    $hasDefault = (bool)array_filter($branches, fn($branch) => (int)$branch['id'] === $defaultBranchId);
    sendSuccess(['branches' => $branches, 'default_branch_id' => $hasDefault ? $defaultBranchId : (int)$branches[0]['id']]);
}

if ($method === 'GET' && ($_GET['action'] ?? '') === 'products') {
    // Active catalog items remain visible even when their current stock is zero;
    // `orderable` prevents the browser from submitting an unavailable product.
    $branchId = customerSelectedBranchId($defaultBranchId);
    customerBranch($db, $branchId);
    $products = $db->prepare("SELECT id, product_name, category, with_tank_price, exchange_price, stock, (stock > 0) AS orderable FROM products WHERE branch_id = ? AND status = 'Active' ORDER BY product_name ASC");
    $products->execute([$branchId]);
    sendSuccess(['products' => $products->fetchAll()]);
}

if ($method === 'GET' && ($_GET['action'] ?? '') === 'location_search') {
    $query = trim((string)($_GET['q'] ?? ''));
    if (mb_strlen($query) < 3 || mb_strlen($query) > 160) customerError('Enter at least three characters to search for a location.');
    $branchId = customerSelectedBranchId($defaultBranchId);
    customerBranch($db, $branchId);
    try {
        customerPublicRateLimit($db, 'location-search', 20, 900);
        $places = bomsGeocodeRequest('/search?format=jsonv2&addressdetails=1&limit=5&countrycodes=ph&q=' . rawurlencode($query . ', Albay, Philippines'));
        $places = array_values(array_filter($places, fn($place) => bomsIsBranchServiceLocation($place, $branchId)));
        sendSuccess(['locations' => array_map(fn($place) => [
            'label' => $place['display_name'],
            'latitude' => (float)$place['lat'],
            'longitude' => (float)$place['lon'],
        ], $places)]);
    } catch (CustomerRateLimitException $error) {
        customerError($error->getMessage(), 429);
    } catch (RuntimeException $error) {
        customerError($error->getMessage(), 503);
    }
}

if ($method === 'GET' && ($_GET['action'] ?? '') === 'location_reverse') {
    $latitude = filter_var($_GET['latitude'] ?? null, FILTER_VALIDATE_FLOAT);
    $longitude = filter_var($_GET['longitude'] ?? null, FILTER_VALIDATE_FLOAT);
    $branchId = customerSelectedBranchId($defaultBranchId);
    if ($latitude === false || $longitude === false) customerError('A valid map location is required.');
    customerBranch($db, $branchId);
    try {
        customerPublicRateLimit($db, 'location-reverse', 30, 900);
        $place = bomsValidateBranchServiceCoordinates((float)$latitude, (float)$longitude, $branchId);
        $address = customerFormattedLocationAddress($place);
        if ($address === '') customerError('No address could be found for this map location.', 404);
        sendSuccess(['address' => $address]);
    } catch (CustomerRateLimitException $error) {
        customerError($error->getMessage(), 429);
    } catch (RuntimeException $error) {
        customerError($error->getMessage(), str_contains($error->getMessage(), 'unavailable') ? 503 : 400);
    }
}

if ($method === 'GET' && ($_GET['action'] ?? '') === 'status') {
    if (!customerRequestSchemaReady($db)) customerError('Customer requests are not available until the CUST-001 migration is applied.', 503);
    try { customerPublicRateLimit($db, 'status-lookup', 20, 900); }
    catch (CustomerRateLimitException $error) { customerError($error->getMessage(), 429); }
    $reference = strtoupper(trim((string)($_GET['reference'] ?? '')));
    $phone = trim((string)($_GET['phone'] ?? ''));
    if (!preg_match('/^REQ-\d{8}-[A-F0-9]{6}$/', $reference) || !validCustomerPhone($phone)) customerError('Enter your request reference and the contact number used for the request.');
    $stmt = $db->prepare("SELECT d.customer_reference, d.request_status, d.delivery_status, d.quantity, d.created_at, p.product_name FROM deliveries d JOIN products p ON p.id=d.product_id WHERE d.customer_reference = ? AND REPLACE(REPLACE(REPLACE(REPLACE(d.customer_phone, ' ', ''), '-', ''), '(', ''), ')', '') LIKE ? LIMIT 1");
    $digits = preg_replace('/\D+/', '', $phone);
    $stmt->execute([$reference, '%' . substr($digits, -10)]);
    $request = $stmt->fetch();
    if (!$request) customerError('Request not found. Check the reference and contact number.', 404);
    sendSuccess(['reference' => $request['customer_reference'], 'request_status' => $request['request_status'], 'delivery_status' => $request['delivery_status'], 'product_name' => $request['product_name'], 'quantity' => (int)$request['quantity'], 'submitted_at' => $request['created_at']]);
}

if ($method !== 'POST') customerError('Method not allowed.', 405);
if (!customerRequestSchemaReady($db)) customerError('Customer requests are not available until the CUST-001 migration is applied.', 503);

$body = customerJsonRequest();
$name = trim((string)($body['customer_name'] ?? ''));
$phone = trim((string)($body['customer_phone'] ?? ''));
$address = trim((string)($body['customer_address'] ?? ''));
$notes = trim((string)($body['notes'] ?? ''));
$productId = (int)($body['product_id'] ?? 0);
$priceOption = trim((string)($body['price_option'] ?? ''));
$branchId = filter_var($body['branch_id'] ?? null, FILTER_VALIDATE_INT);
$quantity = (int)($body['quantity'] ?? 0);
$latitude = filter_var($body['latitude'] ?? null, FILTER_VALIDATE_FLOAT);
$longitude = filter_var($body['longitude'] ?? null, FILTER_VALIDATE_FLOAT);
$token = trim((string)($body['request_token'] ?? ''));
$honeypot = trim((string)($body['website'] ?? ''));

if ($honeypot !== '') customerError('Unable to submit this request.', 400);
if (mb_strlen($name) < 2 || mb_strlen($name) > 100) customerError('Enter a valid customer name.');
if (!validCustomerPhone($phone)) customerError('Enter a valid Philippine mobile number.');
if (mb_strlen($address) < 5 || mb_strlen($address) > 1000) customerError('Enter a complete delivery address.');
if ($productId <= 0 || $quantity < 1 || $quantity > 50) customerError('Select a product and a quantity from 1 to 50.');
if ($branchId === false || $branchId === null || $branchId < 1) customerError('Choose the branch that will handle this request.');
if ($latitude === false || $longitude === false) customerError('Choose a delivery location on the map.');
if (!preg_match('/^[a-f0-9-]{36}$/i', $token)) customerError('Invalid request token. Refresh the page and try again.');

try {
    customerRequestRateLimit($db);
    customerBranch($db, (int)$branchId);
    bomsValidateBranchServiceCoordinates((float)$latitude, (float)$longitude, (int)$branchId);
    $db->beginTransaction();
    $duplicate = $db->prepare('SELECT customer_reference FROM deliveries WHERE customer_request_token = ? FOR UPDATE');
    $duplicate->execute([$token]);
    if ($existing = $duplicate->fetch()) {
        $db->commit();
        sendSuccess(['reference' => $existing['customer_reference'], 'duplicate' => true]);
    }

    $product = $db->prepare("SELECT id, product_name, category, with_tank_price, exchange_price FROM products WHERE id = ? AND branch_id = ? AND status = 'Active' AND stock >= ? FOR UPDATE");
    $product->execute([$productId, $branchId, $quantity]);
    $product = $product->fetch();
    if (!$product) throw new RuntimeException('The selected product is unavailable in the requested quantity.');

    $hasExchangePrice = $product['exchange_price'] !== null && (float)$product['exchange_price'] > 0;
    if ($hasExchangePrice) {
        if (!in_array($priceOption, ['exchange', 'with_tank'], true)) {
            throw new RuntimeException('Select whether you need an exchange or a cylinder with tank.');
        }
        $selectedUnitPrice = $priceOption === 'exchange' ? (float)$product['exchange_price'] : (float)$product['with_tank_price'];
    } else {
        if ($priceOption !== 'standard') throw new RuntimeException('Select the listed price option for this product.');
        $selectedUnitPrice = (float)$product['with_tank_price'];
    }

    $reference = customerReference($db);
    $insert = $db->prepare("INSERT INTO deliveries (branch_id, customer_name, customer_phone, customer_reference, request_source, request_status, customer_request_token, customer_address, latitude, longitude, submitted_latitude, submitted_longitude, location_confirmed, product_id, quantity, requested_price_type, requested_unit_price, delivery_status, assigned_to, notes, created_by, created_at) VALUES (?, ?, ?, ?, 'Customer', 'Pending Review', ?, ?, ?, ?, ?, ?, 0, ?, ?, ?, ?, 'Pending', NULL, ?, NULL, NOW())");
    $insert->execute([$branchId, $name, $phone, $reference, $token, $address, $latitude, $longitude, $latitude, $longitude, $productId, $quantity, $priceOption, $selectedUnitPrice, $notes ?: null]);
    $deliveryId = (int)$db->lastInsertId();
    $db->commit();
    sendSuccess(['reference' => $reference, 'delivery_id' => $deliveryId, 'request_status' => 'Pending Review'], 201);
} catch (CustomerRateLimitException $error) {
    if ($db->inTransaction()) $db->rollBack();
    customerError($error->getMessage(), 429);
} catch (RuntimeException $error) {
    if ($db->inTransaction()) $db->rollBack();
    customerError($error->getMessage(), str_contains($error->getMessage(), 'unavailable') ? 503 : 400);
} catch (Throwable $error) {
    if ($db->inTransaction()) $db->rollBack();
    error_log('BOMS customer delivery request failed.');
    customerError('Your request could not be saved. Please try again later.', 500);
}
