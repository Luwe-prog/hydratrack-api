<?php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../../config/database.php';
require_once '../../helpers/response.php';
require_once '../../middleware/auth_middleware.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse("error", "Method not allowed.", null, 405);
}

$data = getRequestBody();
validateRequired($data, ['email', 'password']);

$email    = trim(strtolower($data['email']));
$password = $data['password'];

$database = new Database();
$db       = $database->getConnection();

$stmt = $db->prepare("SELECT * FROM admins WHERE email = ?");
$stmt->execute([$email]);

if ($stmt->rowCount() === 0) {
    sendResponse("error", "Invalid email or password.", null, 401);
}

$admin = $stmt->fetch();

if (!password_verify($password, $admin['password'])) {
    sendResponse("error", "Invalid email or password.", null, 401);
}

$token = generateToken($admin['id'], $admin['email']);

sendResponse("success", "Admin login successful.", [
    "admin" => [
        "id"    => $admin['id'],
        "name"  => $admin['name'],
        "email" => $admin['email'],
    ],
    "token" => $token
]);
?>