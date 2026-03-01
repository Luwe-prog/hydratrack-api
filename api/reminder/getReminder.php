<?php
require_once '../../config/database.php';
require_once '../../helpers/response.php';
require_once '../../middleware/auth_middleware.php';

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    sendResponse("error", "Method not allowed.", null, 405);
}

$user = getAuthenticatedUser();
if (!$user) {
    sendResponse("error", "Unauthorized. Please login.", null, 401);
}

$user_id = $user['user_id'];

$database = new Database();
$db = $database->getConnection();

$stmt = $db->prepare("SELECT * FROM reminders WHERE user_id = ?");
$stmt->execute([$user_id]);

if ($stmt->rowCount() === 0) {
    sendResponse("success", "No reminder set.", [
        "reminder" => null
    ]);
}

$reminder = $stmt->fetch();

sendResponse("success", "Reminder retrieved.", [
    "reminder" => $reminder
]);
?>
```



