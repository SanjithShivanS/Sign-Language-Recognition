<?php
// Configuration file for Sign Language Converter

// Database configuration (if you want to use MySQL instead of file storage)
define('DB_HOST', 'localhost');
define('DB_NAME', 'sign_language_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// API Configuration
define('SIGN_LANG_API_KEY', 'your_api_key_here');
define('ASL_DICTIONARY_API_URL', 'https://asl-dictionary-api.herokuapp.com');
define('CUSTOM_API_URL', 'https://sign-language-api.com/v2');

// Application settings
define('MAX_HISTORY_RECORDS', 1000);
define('DEFAULT_CONFIDENCE_THRESHOLD', 0.5);
define('UPLOAD_MAX_SIZE', '10M');

// File paths
define('DATA_DIR', __DIR__ . '/data/');
define('HISTORY_FILE', DATA_DIR . 'history.json');
define('SETTINGS_FILE', DATA_DIR . 'settings.json');

// Create data directory if it doesn't exist
if (!file_exists(DATA_DIR)) {
    mkdir(DATA_DIR, 0777, true);
}

// Error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// CORS headers for API requests
function setCORSHeaders() {
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');
    
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        exit(0);
    }
}

// JSON response helper
function jsonResponse($data, $status = 200) {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

// Error response helper
function errorResponse($message, $status = 400) {
    jsonResponse(['error' => $message, 'success' => false], $status);
}

// Success response helper
function successResponse($data, $message = null) {
    $response = ['success' => true, 'data' => $data];
    if ($message) {
        $response['message'] = $message;
    }
    jsonResponse($response);
}
?>