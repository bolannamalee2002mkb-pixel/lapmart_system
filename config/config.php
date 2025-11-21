<?php
define('APP_NAME', 'LapMart System');
define('APP_VERSION', '1.0.0');
define('ENVIRONMENT', 'development');

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'lapmart_system');

define('API_URL', 'http://127.0.0.1:5000');
define('API_PREDICT_ENDPOINT', API_URL . '/predict');
define('API_HEALTH_ENDPOINT', API_URL . '/health');

define('UPLOAD_DIR', __DIR__ . '/../assets/uploads/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024);

define('SESSION_TIMEOUT', 1800);
define('PASSWORD_MIN_LENGTH', 6);

error_reporting(E_ALL);
ini_set('display_errors', ENVIRONMENT === 'development' ? 1 : 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/errors.log');

if (!file_exists(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0755, true);
}

if (!file_exists(__DIR__ . '/../logs')) {
    mkdir(__DIR__ . '/../logs', 0755, true);
}
?>
