<?php
function generateToken($user_id, $email) {
    $payload = base64_encode(json_encode([
        "user_id" => $user_id,
        "email"   => $email,
        "exp"     => time() + (60 * 60 * 24 * 7)
    ]));
    $signature = hash_hmac('sha256', $payload, 'hydratrack_secret_key_2024');
    return $payload . '.' . $signature;
}

function verifyToken($token) {
    if (!$token) return false;

    $parts = explode('.', $token);
    if (count($parts) !== 2) return false;

    $payload   = $parts[0];
    $signature = $parts[1];

    $expectedSignature = hash_hmac('sha256', $payload, 'hydratrack_secret_key_2024');

    if (!hash_equals($expectedSignature, $signature)) return false;

    $data = json_decode(base64_decode($payload), true);

    if ($data['exp'] < time()) return false;

    return $data;
}

function getAuthenticatedUser() {
    // Method 1: getallheaders()
    $token = null;

    if (function_exists('getallheaders')) {
        $headers = getallheaders();
        foreach ($headers as $key => $value) {
            if (strtolower($key) === 'authorization') {
                $token = $value;
                break;
            }
        }
    }

    // Method 2: $_SERVER fallback (works in XAMPP Windows)
    if (!$token) {
        if (!empty($_SERVER['HTTP_AUTHORIZATION'])) {
            $token = $_SERVER['HTTP_AUTHORIZATION'];
        } elseif (!empty($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
            $token = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
        }
    }

    if (!$token || stripos($token, 'Bearer ') !== 0) {
        return false;
    }

    $token = substr($token, 7);
    return verifyToken($token);
}
?>