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

$stmt = $db->prepare("
    SELECT 
        u.id,
        u.name,
        u.email,
        u.weight,
        u.age,
        u.gender,
        u.daily_goal_ml,
        u.created_at,
        COUNT(DISTINCT DATE(w.date_time)) as active_days,
        COALESCE(SUM(w.amount_ml), 0) as total_logged_ml,
        COALESCE(
            SUM(CASE WHEN DATE(w.date_time) = CURDATE() 
                THEN w.amount_ml ELSE 0 END), 0
        ) as today_ml
    FROM users u
    LEFT JOIN water_logs w ON u.id = w.user_id
    GROUP BY u.id
    ORDER BY u.created_at DESC
");
$stmt->execute();
$users = $stmt->fetchAll();

sendResponse("success", "Users retrieved.", [
    "total_users" => count($users),
    "users"       => $users
]);
?>