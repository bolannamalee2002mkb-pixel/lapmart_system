<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/Session.php';
require_once __DIR__ . '/../includes/Database.php';

Session::start();

header('Content-Type: application/json');

if (!Session::isLoggedIn() || !Session::isAdmin()) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$db = Database::getInstance()->getConnection();
$action = $_GET['action'] ?? '';

// Get Query Details
if ($action === 'get') {
    $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    
    if ($id <= 0) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Invalid query ID']);
        exit;
    }
    
    $stmt = $db->prepare("SELECT q.*, u.name as customer_name, u.email as customer_email 
                          FROM queries q JOIN users u ON q.user_id = u.id WHERE q.id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $query = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if (!$query) {
        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => 'Query not found']);
        exit;
    }
    
    echo json_encode(['status' => 'success', 'data' => $query]);
    exit;
}

// Update Query Status
if ($action === 'update_status') {
    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    $status = isset($_POST['status']) ? trim($_POST['status']) : '';
    
    $validStatuses = ['open', 'in_progress', 'answered', 'closed'];
    
    if ($id <= 0 || !in_array($status, $validStatuses)) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Invalid parameters']);
        exit;
    }
    
    $stmt = $db->prepare("UPDATE queries SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $status, $id);
    
    if ($stmt->execute()) {
        $stmt->close();
        echo json_encode(['status' => 'success', 'message' => 'Status updated successfully']);
    } else {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Failed to update status']);
    }
    exit;
}

// Update Priority
if ($action === 'update_priority') {
    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    $priority = isset($_POST['priority']) ? trim($_POST['priority']) : '';
    
    $validPriorities = ['low', 'medium', 'high', 'urgent'];
    
    if ($id <= 0 || !in_array($priority, $validPriorities)) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Invalid parameters']);
        exit;
    }
    
    $stmt = $db->prepare("UPDATE queries SET priority = ? WHERE id = ?");
    $stmt->bind_param("si", $priority, $id);
    
    if ($stmt->execute()) {
        $stmt->close();
        echo json_encode(['status' => 'success', 'message' => 'Priority updated successfully']);
    } else {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Failed to update priority']);
    }
    exit;
}

// Delete Query
if ($action === 'delete') {
    $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    
    if ($id <= 0) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Invalid query ID']);
        exit;
    }
    
    $stmt = $db->prepare("DELETE FROM queries WHERE id = ?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        $stmt->close();
        echo json_encode(['status' => 'success', 'message' => 'Query deleted successfully']);
    } else {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Failed to delete query']);
    }
    exit;
}

http_response_code(400);
echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
