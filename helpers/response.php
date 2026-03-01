<?php
function sendResponse($status, $message, $data = null, $httpCode = 200) {
    http_response_code($httpCode);
    echo json_encode([
        "status"  => $status,
        "message" => $message,
        "data"    => $data
    ]);
    exit();
}

function getRequestBody() {
    return json_decode(file_get_contents("php://input"), true);
}

function validateRequired($data, $fields) {
    foreach ($fields as $field) {
        if (empty($data[$field])) {
            sendResponse("error", "Field '$field' is required.", null, 400);
        }
    }
}
?>