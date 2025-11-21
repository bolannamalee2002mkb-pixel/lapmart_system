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

// Delete Item
if ($action === 'delete') {
    $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    
    if ($id <= 0) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Invalid item ID']);
        exit;
    }
    
    // Get item details before deletion
    $stmt = $db->prepare("SELECT title, thumbnail FROM items WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $item = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if (!$item) {
        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => 'Item not found']);
        exit;
    }
    
    // Delete item
    $stmt = $db->prepare("DELETE FROM items WHERE id = ?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        // Delete thumbnail file if exists
        if ($item['thumbnail'] && file_exists(__DIR__ . '/../assets/uploads/' . $item['thumbnail'])) {
            unlink(__DIR__ . '/../assets/uploads/' . $item['thumbnail']);
        }
        
        // Log activity
        $logStmt = $db->prepare("INSERT INTO activity_logs (user_id, action, entity_type, entity_id, description, ip_address) 
                                 VALUES (?, 'Deleted item', 'item', ?, ?, ?)");
        $userId = Session::getUserId();
        $desc = 'Deleted item: ' . $item['title'];
        $ip = $_SERVER['REMOTE_ADDR'];
        $logStmt->bind_param("iiss", $userId, $id, $desc, $ip);
        $logStmt->execute();
        $logStmt->close();
        
        $stmt->close();
        echo json_encode(['status' => 'success', 'message' => 'Item deleted successfully']);
        exit;
    } else {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Failed to delete item']);
        exit;
    }
}

// Get Item Details
if ($action === 'get') {
    $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    
    if ($id <= 0) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Invalid item ID']);
        exit;
    }
    
    $stmt = $db->prepare("SELECT * FROM items WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $item = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if (!$item) {
        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => 'Item not found']);
        exit;
    }
    
    echo json_encode(['status' => 'success', 'data' => $item]);
    exit;
}

// Update Stock Quantity
if ($action === 'update_stock') {
    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    $quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 0;
    
    if ($id <= 0) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Invalid item ID']);
        exit;
    }
    
    if ($quantity < 0) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Invalid quantity']);
        exit;
    }
    
    $stmt = $db->prepare("UPDATE items SET stock_quantity = ? WHERE id = ?");
    $stmt->bind_param("ii", $quantity, $id);
    
    if ($stmt->execute()) {
        $stmt->close();
        echo json_encode(['status' => 'success', 'message' => 'Stock updated successfully']);
    } else {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Failed to update stock']);
    }
    exit;
}

// Toggle Status
if ($action === 'toggle_status') {
    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    
    if ($id <= 0) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Invalid item ID']);
        exit;
    }
    
    $stmt = $db->prepare("UPDATE items SET status = IF(status = 'active', 'inactive', 'active') WHERE id = ?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        $stmt->close();
        echo json_encode(['status' => 'success', 'message' => 'Status toggled successfully']);
    } else {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Failed to toggle status']);
    }
    exit;
}

http_response_code(400);
echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
