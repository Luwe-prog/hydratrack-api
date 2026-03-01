<?php
require_once '../../config/database.php';
require_once '../../helpers/response.php';
require_once '../../middleware/auth_middleware.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse("error", "Method not allowed.", null, 405);
}

$data = getRequestBody();

validateRequired($data, ['name', 'email', 'password', 'weight', 'age', 'gender']);

$name     = trim($data['name']);
$email    = trim(strtolower($data['email']));
$password = $data['password'];
$weight   = floatval($data['weight']);
$age      = intval($data['age']);
$gender   = $data['gender'];

// Validate email format
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    sendResponse("error", "Invalid email format.", null, 400);
}

// Validate password length
if (strlen($password) < 6) {
    sendResponse("error", "Password must be at least 6 characters.", null, 400);
}

// Calculate daily water goal based on weight
// Standard formula: weight(kg) × 35ml
$daily_goal_ml = intval($weight * 35);

$database = new Database();
$db = $database->getConnection();

// Check if email already exists
$checkStmt = $db->prepare("SELECT id FROM users WHERE email = ?");
$checkStmt->execute([$email]);

if ($checkStmt->rowCount() > 0) {
    sendResponse("error", "Email already registered.", null, 409);
}

// Hash password
$hashedPassword = password_hash($password, PASSWORD_BCRYPT);

// Insert new user
$stmt = $db->prepare("
    INSERT INTO users (name, email, password, weight, age, gender, daily_goal_ml) 
    VALUES (?, ?, ?, ?, ?, ?, ?)
");

$stmt->execute([
    $name, 
    $email, 
    $hashedPassword, 
    $weight, 
    $age, 
    $gender, 
    $daily_goal_ml
]);

$userId = $db->lastInsertId();
$token  = generateToken($userId, $email);

sendResponse("success", "Registration successful.", [
    "user" => [
        "id"            => $userId,
        "name"          => $name,
        "email"         => $email,
        "weight"        => $weight,
        "age"           => $age,
        "gender"        => $gender,
        "daily_goal_ml" => $daily_goal_ml
    ],
    "token" => $token
], 201);
?>