<?php
// Optional public customer accounts. They are separate from internal users and
// can only return requests matching the signed-in customer's verified phone.
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../helpers/jwt.php';
require_once __DIR__ . '/../helpers/login_rate_limit.php';

setJsonHeaders();
$db = getDB();
$method = $_SERVER['REQUEST_METHOD'];

function customerAccountError(string $message, int $code = 400): never { sendError($message, $code); }
function customerAccountBody(): array {
    $body = json_decode(file_get_contents('php://input'), true);
    if (!is_array($body)) customerAccountError('Invalid request data.');
    return $body;
}
function customerMobile(string $value): string {
    $digits = preg_replace('/\D+/', '', $value);
    if (str_starts_with($digits, '63') && strlen($digits) === 12) $digits = '0' . substr($digits, 2);
    return $digits;
}
function customerAccountFromToken(PDO $db): array {
    $token = getTokenFromHeader();
    $claims = $token ? verifyToken($token) : null;
    if (!$claims || ($claims['role'] ?? '') !== 'customer') customerAccountError('Please log in to view your requests.', 401);
    $stmt = $db->prepare('SELECT id, full_name, mobile_number, status, token_version FROM customer_accounts WHERE id = ? LIMIT 1');
    $stmt->execute([(int)$claims['user_id']]);
    $account = $stmt->fetch();
    if (!$account || $account['status'] !== 'Active' || (int)$account['token_version'] !== (int)($claims['token_version'] ?? -1)) {
        customerAccountError('Your account is no longer active. Please log in again.', 401);
    }
    return $account;
}
function customerAccountResponse(array $account): array {
    return ['token' => generateToken((int)$account['id'], 'customer', 0, (int)$account['token_version']), 'customer' => ['id' => (int)$account['id'], 'full_name' => $account['full_name'], 'mobile_number' => $account['mobile_number']]];
}
function customerAccountsSchemaReady(PDO $db): bool {
    return (bool)$db->query("SHOW TABLES LIKE 'customer_accounts'")->fetch();
}

if (!customerAccountsSchemaReady($db)) {
    customerAccountError('Customer accounts are unavailable until the customer-account migration is applied.', 503);
}

if ($method === 'POST' && ($_GET['action'] ?? '') === 'register') {
    $body = customerAccountBody();
    $name = trim((string)($body['full_name'] ?? ''));
    $mobile = customerMobile(trim((string)($body['mobile_number'] ?? '')));
    $password = (string)($body['password'] ?? '');
    $acceptedTerms = ($body['accept_terms'] ?? false) === true;
    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) customerAccountError('Enter your full name.');
    if (!preg_match('/^09\d{9}$/', $mobile)) customerAccountError('Enter a valid Philippine mobile number.');
    if (strlen($password) < 10 || strlen($password) > 128) customerAccountError('Use a password with at least 10 characters.');
    if (!$acceptedTerms) customerAccountError('Please accept the Terms of Service and Privacy Policy.');
    $exists = $db->prepare('SELECT id FROM customer_accounts WHERE mobile_number = ? LIMIT 1');
    $exists->execute([$mobile]);
    if ($exists->fetch()) customerAccountError('An account already exists for this mobile number. Log in instead.', 409);
    $insert = $db->prepare('INSERT INTO customer_accounts (full_name, mobile_number, password_hash) VALUES (?, ?, ?)');
    $insert->execute([$name, $mobile, password_hash($password, PASSWORD_DEFAULT)]);
    $account = ['id' => (int)$db->lastInsertId(), 'full_name' => $name, 'mobile_number' => $mobile, 'token_version' => 0];
    sendSuccess(customerAccountResponse($account), 201);
}

if ($method === 'POST' && ($_GET['action'] ?? '') === 'login') {
    $body = customerAccountBody();
    $mobile = customerMobile(trim((string)($body['mobile_number'] ?? '')));
    $password = (string)($body['password'] ?? '');
    if (!preg_match('/^09\d{9}$/', $mobile) || $password === '') customerAccountError('Invalid mobile number or password.', 401);
    rejectIfLoginThrottled($db, 'customer:' . $mobile);
    $stmt = $db->prepare('SELECT id, full_name, mobile_number, password_hash, status, token_version FROM customer_accounts WHERE mobile_number = ? LIMIT 1');
    $stmt->execute([$mobile]); $account = $stmt->fetch();
    if (!$account || $account['status'] !== 'Active' || !password_verify($password, $account['password_hash'])) {
        recordFailedLogin($db, 'customer:' . $mobile);
        customerAccountError('Invalid mobile number or password.', 401);
    }
    clearFailedLogins($db, 'customer:' . $mobile);
    sendSuccess(customerAccountResponse($account));
}

if ($method === 'GET' && ($_GET['action'] ?? '') === 'me') {
    $account = customerAccountFromToken($db);
    sendSuccess(['customer' => ['id' => (int)$account['id'], 'full_name' => $account['full_name'], 'mobile_number' => $account['mobile_number']]]);
}

if ($method === 'GET' && ($_GET['action'] ?? '') === 'requests') {
    $account = customerAccountFromToken($db);
    $phone = $account['mobile_number'];
    $stmt = $db->prepare("SELECT d.customer_reference, d.request_status, d.delivery_status, d.quantity, d.created_at, p.product_name FROM deliveries d JOIN products p ON p.id = d.product_id WHERE REPLACE(REPLACE(REPLACE(REPLACE(d.customer_phone, ' ', ''), '-', ''), '(', ''), ')', '') LIKE ? ORDER BY d.created_at DESC LIMIT 50");
    $stmt->execute(['%' . substr($phone, -10)]);
    sendSuccess(['requests' => $stmt->fetchAll()]);
}

if ($method === 'POST' && ($_GET['action'] ?? '') === 'logout') {
    $account = customerAccountFromToken($db);
    $stmt = $db->prepare('UPDATE customer_accounts SET token_version = token_version + 1 WHERE id = ?');
    $stmt->execute([(int)$account['id']]);
    sendSuccess(['logged_out' => true]);
}

customerAccountError('Method not allowed.', 405);
