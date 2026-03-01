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

validateRequired($data, ['email', 'password']);

$email    = trim(strtolower($data['email']));
$password = $data['password'];

$database = new Database();
$db = $database->getConnection();

$stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
$stmt->execute([$email]);

if ($stmt->rowCount() === 0) {
    sendResponse("error", "Invalid email or password.", null, 401);
}

$user = $stmt->fetch();

if (!password_verify($password, $user['password'])) {
    sendResponse("error", "Invalid email or password.", null, 401);
}

$token = generateToken($user['id'], $user['email']);

sendResponse("success", "Login successful.", [
    "user" => [
        "id"            => $user['id'],
        "name"          => $user['name'],
        "email"         => $user['email'],
        "weight"        => $user['weight'],
        "age"           => $user['age'],
        "gender"        => $user['gender'],
        "daily_goal_ml" => $user['daily_goal_ml']
    ],
    "token" => $token
]);
?>
```

