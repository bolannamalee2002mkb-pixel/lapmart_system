<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/Session.php';
require_once __DIR__ . '/../includes/Database.php';
require_once __DIR__ . '/../includes/OllamaAI.php';

Session::start();
header('Content-Type: application/json');

if (!Session::isLoggedIn() || !Session::isCustomer()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Authentication required']);
    exit;
}

$db = Database::getInstance()->getConnection();
$userId = Session::getUserId();

$input = json_decode(file_get_contents('php://input'), true);
$userMessage = trim($input['message'] ?? '');

if (empty($userMessage)) {
    echo json_encode(['success' => false, 'message' => 'Message cannot be empty']);
    exit;
}

if (strlen($userMessage) > 500) {
    echo json_encode(['success' => false, 'message' => 'Message too long. Maximum 500 characters.']);
    exit;
}

try {
    $ai = new OllamaAI();
    
    if (!$ai->isAvailable()) {
        echo json_encode([
            'success' => false,
            'message' => 'AI service is currently unavailable. Please ensure Ollama is running.'
        ]);
        exit;
    }
    
    $stmt = $db->prepare("
        SELECT message, response 
        FROM chat_history 
        WHERE user_id = ? 
        ORDER BY created_at DESC 
        LIMIT 3
    ");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $history = array_reverse($stmt->get_result()->fetch_all(MYSQLI_ASSOC));
    $stmt->close();
    
    $result = $ai->chat($userMessage, $history);
    
    $matchedProductsJson = json_encode($result['matched_products']);
    $stmt = $db->prepare("
        INSERT INTO chat_history (user_id, message, response, matched_products) 
        VALUES (?, ?, ?, ?)
    ");
    $stmt->bind_param("isss", $userId, $userMessage, $result['response'], $matchedProductsJson);
    $stmt->execute();
    $stmt->close();
    
    echo json_encode([
        'success' => true,
        'response' => $result['response']
    ]);
    
} catch (Exception $e) {
    error_log('Chat API Error: ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred processing your request. Please try again.'
    ]);
}
