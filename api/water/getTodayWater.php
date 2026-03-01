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

// Verify token
$user = getAuthenticatedUser();
if (!$user) {
    sendResponse("error", "Unauthorized. Please login.", null, 401);
}

$user_id = $user['user_id'];

$database = new Database();
$db = $database->getConnection();

// Get today's logs
$logsStmt = $db->prepare("
    SELECT 
        id,
        amount_ml,
        drink_type,
        date_time
    FROM water_logs 
    WHERE user_id = ? 
    AND DATE(date_time) = CURDATE()
    ORDER BY date_time DESC
");
$logsStmt->execute([$user_id]);
$logs = $logsStmt->fetchAll();

// Get today's total
$totalStmt = $db->prepare("
    SELECT COALESCE(SUM(amount_ml), 0) as total_today
    FROM water_logs 
    WHERE user_id = ? 
    AND DATE(date_time) = CURDATE()
");
$totalStmt->execute([$user_id]);
$totalData = $totalStmt->fetch();

// Get user goal
$goalStmt = $db->prepare("
    SELECT daily_goal_ml, name FROM users WHERE id = ?
");
$goalStmt->execute([$user_id]);
$userData = $goalStmt->fetch();

$totalToday = intval($totalData['total_today']);
$dailyGoal  = intval($userData['daily_goal_ml']);
$percentage = min(100, round(($totalToday / $dailyGoal) * 100));
$remaining  = max(0, $dailyGoal - $totalToday);

// Count drink type breakdown
$breakdownStmt = $db->prepare("
    SELECT 
        drink_type,
        SUM(amount_ml) as total_ml,
        COUNT(*) as count
    FROM water_logs
    WHERE user_id = ?
    AND DATE(date_time) = CURDATE()
    GROUP BY drink_type
");
$breakdownStmt->execute([$user_id]);
$breakdown = $breakdownStmt->fetchAll();

sendResponse("success", "Today's hydration data retrieved.", [
    "user_name"      => $userData['name'],
    "date"           => date('Y-m-d'),
    "logs"           => $logs,
    "breakdown"      => $breakdown,
    "progress" => [
        "total_today_ml" => $totalToday,
        "daily_goal_ml"  => $dailyGoal,
        "percentage"     => $percentage,
        "remaining_ml"   => $remaining,
        "goal_reached"   => $totalToday >= $dailyGoal
    ]
]);
?>