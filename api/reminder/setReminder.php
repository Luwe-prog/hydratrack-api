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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse("error", "Method not allowed.", null, 405);
}

$user = getAuthenticatedUser();
if (!$user) {
    sendResponse("error", "Unauthorized. Please login.", null, 401);
}

$data = getRequestBody();
validateRequired($data, ['interval_minutes', 'start_time', 'end_time']);

$user_id          = $user['user_id'];
$interval_minutes = intval($data['interval_minutes']);
$start_time       = $data['start_time'];
$end_time         = $data['end_time'];
$status           = isset($data['status']) ? $data['status'] : 'active';

if ($interval_minutes < 15 || $interval_minutes > 480) {
    sendResponse("error", "Interval must be between 15 and 480 minutes.", null, 400);
}

$database = new Database();
$db = $database->getConnection();

// Check if reminder already exists for user
$checkStmt = $db->prepare("SELECT id FROM reminders WHERE user_id = ?");
$checkStmt->execute([$user_id]);

if ($checkStmt->rowCount() > 0) {
    // Update existing reminder
    $stmt = $db->prepare("
        UPDATE reminders 
        SET interval_minutes = ?, start_time = ?, end_time = ?, status = ?
        WHERE user_id = ?
    ");
    $stmt->execute([$interval_minutes, $start_time, $end_time, $status, $user_id]);
    $message = "Reminder updated successfully.";
} else {
    // Insert new reminder
    $stmt = $db->prepare("
        INSERT INTO reminders (user_id, interval_minutes, start_time, end_time, status)
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->execute([$user_id, $interval_minutes, $start_time, $end_time, $status]);
    $message = "Reminder created successfully.";
}

sendResponse("success", $message, [
    "reminder" => [
        "user_id"          => $user_id,
        "interval_minutes" => $interval_minutes,
        "start_time"       => $start_time,
        "end_time"         => $end_time,
        "status"           => $status
    ]
]);
?>