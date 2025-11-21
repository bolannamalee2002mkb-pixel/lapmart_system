<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/Session.php';
require_once __DIR__ . '/../includes/Database.php';

Session::start();

if (!Session::isLoggedIn() || !Session::isAdmin()) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

header('Content-Type: application/json');

$action = isset($_GET['action']) ? sanitize($_GET['action']) : '';

$db = Database::getInstance()->getConnection();

if ($action === 'delete_user') {
    $userId = isset($_GET['id']) ? intval($_GET['id']) : 0;
    
    if ($userId <= 0) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Invalid user ID']);
        exit;
    }
    
    $stmt = $db->prepare("SELECT role FROM users WHERE id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if (!$user || $user['role'] !== 'customer') {
        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => 'User not found']);
        exit;
    }
    
    $stmt = $db->prepare("DELETE FROM users WHERE id = ? AND role = 'customer'");
    $stmt->bind_param("i", $userId);
    
    if ($stmt->execute()) {
        $stmt->close();
        http_response_code(200);
        echo json_encode(['status' => 'success', 'message' => 'User deleted successfully']);
        header('Location: users.php');
    } else {
        $stmt->close();
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Failed to delete user']);
    }
    exit;
}

if ($action === 'get_assessment') {
    $assessmentId = isset($_GET['id']) ? intval($_GET['id']) : 0;
    
    if ($assessmentId <= 0) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Invalid assessment ID']);
        exit;
    }
    
    $stmt = $db->prepare(
        "SELECT a.*, u.name, u.email FROM assessments a 
         JOIN users u ON a.user_id = u.id 
         WHERE a.id = ?"
    );
    $stmt->bind_param("i", $assessmentId);
    $stmt->execute();
    $assessment = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if (!$assessment) {
        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => 'Assessment not found']);
        exit;
    }
    
    http_response_code(200);
    echo json_encode([
        'status' => 'success',
        'data' => $assessment
    ]);
    exit;
}

http_response_code(400);
echo json_encode(['status' => 'error', 'message' => 'Invalid action']);

function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}
?>
