<?php
require_once '../../config/database.php';
require_once '../../helpers/response.php';
require_once '../../middleware/auth_middleware.php';

header('Content-Type: application/json');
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
$days    = isset($_GET['days']) ? intval($_GET['days']) : 7;

// Limit to max 30 days
if ($days > 30) $days = 30;

$database = new Database();
$db = $database->getConnection();

// Get user goal
$goalStmt = $db->prepare("SELECT daily_goal_ml FROM users WHERE id = ?");
$goalStmt->execute([$user_id]);
$userData  = $goalStmt->fetch();
$dailyGoal = intval($userData['daily_goal_ml']);

// Get daily totals for past N days
$historyStmt = $db->prepare("
    SELECT 
        DATE(date_time) as date,
        SUM(amount_ml) as total_ml,
        COUNT(*) as log_count
    FROM water_logs
    WHERE user_id = ?
    AND date_time >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
    GROUP BY DATE(date_time)
    ORDER BY date DESC
");
$historyStmt->execute([$user_id, $days]);
$history = $historyStmt->fetchAll();

// Add percentage to each day
$historyWithProgress = array_map(function($day) use ($dailyGoal) {
    $day['daily_goal_ml'] = $dailyGoal;
    $day['percentage']    = min(100, round((intval($day['total_ml']) / $dailyGoal) * 100));
    $day['goal_reached']  = intval($day['total_ml']) >= $dailyGoal;
    return $day;
}, $history);

// Calculate streak
$streakStmt = $db->prepare("
    SELECT COUNT(DISTINCT DATE(date_time)) as active_days
    FROM water_logs
    WHERE user_id = ?
    AND date_time >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
");
$streakStmt->execute([$user_id]);
$streakData = $streakStmt->fetch();

sendResponse("success", "History retrieved successfully.", [
    "days_requested" => $days,
    "daily_goal_ml"  => $dailyGoal,
    "history"        => $historyWithProgress,
    "summary" => [
        "active_days"  => intval($streakData['active_days']),
        "total_entries"=> count($history)
    ]
]);
?>