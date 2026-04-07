<?php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'lab10');

// Redis Configuration
define('REDIS_HOST', 'localhost');
define('REDIS_PORT', 6379);

// Create database connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die(json_encode(['error' => 'Connection failed: ' . $conn->connect_error]));
}

$conn->set_charset("utf8mb4");

// Redis connection (optional, will be initialized when needed)
$redis = null;

function getRedis() {
    global $redis;
    if ($redis === null) {
        if (!class_exists('Redis')) {
            $redis = false;
            return null;
        }

        try {
            $redis = new Redis();
            $redis->connect(REDIS_HOST, REDIS_PORT);
        } catch (Exception $e) {
            $redis = false;
        }
    }
    return $redis !== false ? $redis : null;
}
?>
