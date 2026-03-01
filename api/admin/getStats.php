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

$user = getAuthenticatedUser();
if (!$user) {
    sendResponse("error", "Unauthorized.", null, 401);
}

$database = new Database();
$db       = $database->getConnection();

// Total users
$usersStmt = $db->prepare("SELECT COUNT(*) as total FROM users");
$usersStmt->execute();
$totalUsers = $usersStmt->fetch()['total'];

// Active today
$activeStmt = $db->prepare("
    SELECT COUNT(DISTINCT user_id) as active
    FROM water_logs
    WHERE DATE(date_time) = CURDATE()
");
$activeStmt->execute();
$activeToday = $activeStmt->fetch()['active'];

// Total water logged today
$todayStmt = $db->prepare("
    SELECT COALESCE(SUM(amount_ml), 0) as total
    FROM water_logs
    WHERE DATE(date_time) = CURDATE()
");
$todayStmt->execute();
$todayTotal = $todayStmt->fetch()['total'];

// Last 7 days water data
$weekStmt = $db->prepare("
    SELECT 
        DATE(date_time) as date,
        SUM(amount_ml)  as total_ml,
        COUNT(DISTINCT user_id) as active_users
    FROM water_logs
    WHERE date_time >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    GROUP BY DATE(date_time)
    ORDER BY date ASC
");
$weekStmt->execute();
$weekData = $weekStmt->fetchAll();

// Drink type breakdown
$drinkStmt = $db->prepare("
    SELECT 
        drink_type,
        SUM(amount_ml) as total_ml,
        COUNT(*)       as count
    FROM water_logs
    GROUP BY drink_type
    ORDER BY total_ml DESC
");
$drinkStmt->execute();
$drinkBreakdown = $drinkStmt->fetchAll();

// New users per day last 7 days
$newUsersStmt = $db->prepare("
    SELECT 
        DATE(created_at) as date,
        COUNT(*) as new_users
    FROM users
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    GROUP BY DATE(created_at)
    ORDER BY date ASC
");
$newUsersStmt->execute();
$newUsers = $newUsersStmt->fetchAll();

sendResponse("success", "Stats retrieved.", [
    "overview" => [
        "total_users"    => intval($totalUsers),
        "active_today"   => intval($activeToday),
        "today_total_ml" => intval($todayTotal),
    ],
    "weekly_water" => $weekData,
    "drink_types"  => $drinkBreakdown,
    "new_users"    => $newUsers,
]);
?>