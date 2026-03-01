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

$user = getAuthenticatedUser();
if (!$user) {
    sendResponse("error", "Unauthorized. Please login.", null, 401);
}

$data = getRequestBody();
validateRequired($data, ['amount_ml']);

$user_id    = $user['user_id'];
$amount_ml  = intval($data['amount_ml']);
$drink_type = isset($data['drink_type']) ? trim($data['drink_type']) : 'Water';

if ($amount_ml <= 0 || $amount_ml > 5000) {
    sendResponse("error", "Invalid amount. Must be between 1 and 5000 ml.", null, 400);
}

$database = new Database();
$db       = $database->getConnection();

$stmt = $db->prepare("
    INSERT INTO water_logs (user_id, amount_ml, drink_type) 
    VALUES (?, ?, ?)
");
$stmt->execute([$user_id, $amount_ml, $drink_type]);

$todayStmt = $db->prepare("
    SELECT COALESCE(SUM(amount_ml), 0) as total_today
    FROM water_logs 
    WHERE user_id = ? 
    AND DATE(date_time) = CURDATE()
");
$todayStmt->execute([$user_id]);
$todayTotal = $todayStmt->fetch();

$goalStmt = $db->prepare("
    SELECT daily_goal_ml FROM users WHERE id = ?
");
$goalStmt->execute([$user_id]);
$goalData = $goalStmt->fetch();

$totalToday = intval($todayTotal['total_today']);
$dailyGoal  = intval($goalData['daily_goal_ml']);
$percentage = min(100, round(($totalToday / $dailyGoal) * 100));
$remaining  = max(0, $dailyGoal - $totalToday);

sendResponse("success", "Water intake logged successfully.", [
    "logged" => [
        "amount_ml"  => $amount_ml,
        "drink_type" => $drink_type
    ],
    "progress" => [
        "total_today_ml" => $totalToday,
        "daily_goal_ml"  => $dailyGoal,
        "percentage"     => $percentage,
        "remaining_ml"   => $remaining,
        "goal_reached"   => $totalToday >= $dailyGoal
    ]
], 201);
?>