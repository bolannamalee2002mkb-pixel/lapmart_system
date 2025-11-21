<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/Session.php';
require_once __DIR__ . '/../includes/Database.php';

Session::start();
if (!Session::isLoggedIn() || !Session::isAdmin()) {
    header('Location: ../auth/login.php');
    exit;
}

$db = Database::getInstance()->getConnection();
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id <= 0) {
    $_SESSION['error'] = 'Invalid query ID';
    header('Location: queries.php');
    exit;
}

// Get query details
$stmt = $db->prepare("SELECT q.*, u.name as customer_name, u.email as customer_email, u.telephone,
                       a.name as admin_name
                       FROM queries q 
                       JOIN users u ON q.user_id = u.id 
                       LEFT JOIN users a ON q.replied_by = a.id
                       WHERE q.id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$query = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$query) {
    $_SESSION['error'] = 'Query not found';
    header('Location: queries.php');
    exit;
}

$success = '';
$error = '';

// Handle reply submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reply'])) {
    $reply = trim($_POST['admin_reply'] ?? '');
    $newStatus = trim($_POST['status'] ?? 'answered');
    
    // Validation
    if (empty($reply)) {
        $error = 'Reply message is required';
    } elseif (strlen($reply) < 10) {
        $error = 'Reply must be at least 10 characters';
    } elseif (strlen($reply) > 5000) {
        $error = 'Reply is too long (maximum 5000 characters)';
    } elseif (!in_array($newStatus, ['open', 'in_progress', 'answered', 'closed'])) {
        $error = 'Invalid status selected';
    } else {
        $adminId = Session::getUserId();
        $stmt = $db->prepare("UPDATE queries SET admin_reply = ?, replied_by = ?, replied_at = NOW(), 
                              status = ?, updated_at = NOW() WHERE id = ?");
        $stmt->bind_param("sisi", $reply, $adminId, $newStatus, $id);
        
        if ($stmt->execute()) {
            // Log activity
            $logStmt = $db->prepare("INSERT INTO activity_logs (user_id, action, entity_type, entity_id, description, ip_address) 
                                     VALUES (?, 'Replied to query', 'query', ?, ?, ?)");
            $desc = 'Replied to query: ' . $query['subject'];
            $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
            $logStmt->bind_param("iiss", $adminId, $id, $desc, $ip);
            $logStmt->execute();
            $logStmt->close();
            
            $_SESSION['success'] = 'Reply sent successfully!';
            header('Location: queries.php');
            exit;
        } else {
            $error = 'Failed to send reply. Please try again.';
        }
        $stmt->close();
    }
}

// Handle status update only
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $newStatus = $_POST['status'];
    if (in_array($newStatus, ['open', 'in_progress', 'answered', 'closed'])) {
        $stmt = $db->prepare("UPDATE queries SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $newStatus, $id);
        if ($stmt->execute()) {
            $success = 'Status updated successfully';
            $query['status'] = $newStatus;
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reply to Query - <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body { background: #f5f7fa; }
        .query-detail-card { 
            background: white; 
            border-radius: 14px; 
            box-shadow: 0 2px 12px rgba(0,0,0,0.06); 
        }
        .message-box {
            background: #f8f9fa;
            border-left: 4px solid #0d6efd;
            border-radius: 8px;
            padding: 1.5rem;
        }
        .reply-box {
            background: #e7f3ff;
            border-left: 4px solid #28a745;
            border-radius: 8px;
            padding: 1.5rem;
        }
    </style>
</head>
<body>
    <?php include '_nav.php'; ?>

    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="fw-bold mb-1">
                    <i class="bi bi-chat-dots text-info"></i> Query Details & Reply
                </h2>
                <p class="text-muted mb-0">Query ID: #<?php echo $id; ?></p>
            </div>
            <a href="queries.php" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Back to Queries
            </a>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle"></i> <?php echo htmlspecialchars($success); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <!-- Left: Query Details -->
            <div class="col-lg-4">
                <div class="query-detail-card p-4 mb-4">
                    <h5 class="fw-bold mb-3 pb-2 border-bottom">
                        <i class="bi bi-person text-primary"></i> Customer Information
                    </h5>
                    <div class="mb-3">
                        <label class="text-muted small">Name</label>
                        <div class="fw-600"><?php echo htmlspecialchars($query['customer_name']); ?></div>
                    </div>
                    <div class="mb-3">
                        <label class="text-muted small">Email</label>
                        <div class="fw-600">
                            <a href="mailto:<?php echo htmlspecialchars($query['customer_email']); ?>">
                                <?php echo htmlspecialchars($query['customer_email']); ?>
                            </a>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="text-muted small">Phone</label>
                        <div class="fw-600">
                            <a href="tel:<?php echo htmlspecialchars($query['telephone']); ?>">
                                <?php echo htmlspecialchars($query['telephone']); ?>
                            </a>
                        </div>
                    </div>
                </div>

                <div class="query-detail-card p-4 mb-4">
                    <h5 class="fw-bold mb-3 pb-2 border-bottom">
                        <i class="bi bi-info-circle text-success"></i> Query Details
                    </h5>
                    <div class="mb-3">
                        <label class="text-muted small">Category</label>
                        <div class="fw-600">
                            <span class="badge bg-secondary"><?php echo ucfirst($query['category']); ?></span>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="text-muted small">Priority</label>
                        <div class="fw-600">
                            <?php
                            $priorityColors = ['low' => 'secondary', 'medium' => 'info', 'high' => 'warning', 'urgent' => 'danger'];
                            ?>
                            <span class="badge bg-<?php echo $priorityColors[$query['priority']]; ?>">
                                <?php echo ucfirst($query['priority']); ?>
                            </span>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="text-muted small">Status</label>
                        <div class="fw-600">
                            <?php
                            $statusColors = ['open' => 'warning', 'in_progress' => 'info', 'answered' => 'success', 'closed' => 'secondary'];
                            ?>
                            <span class="badge bg-<?php echo $statusColors[$query['status']]; ?>">
                                <?php echo ucfirst(str_replace('_', ' ', $query['status'])); ?>
                            </span>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="text-muted small">Submitted</label>
                        <div class="fw-600"><?php echo date('M d, Y h:i A', strtotime($query['created_at'])); ?></div>
                    </div>
                </div>

                <!-- Quick Status Update -->
                <div class="query-detail-card p-4">
                    <h6 class="fw-bold mb-3">Quick Status Update</h6>
                    <form method="post">
                        <select name="status" class="form-select mb-2">
                            <option value="open" <?php echo $query['status'] === 'open' ? 'selected' : ''; ?>>Open</option>
                            <option value="in_progress" <?php echo $query['status'] === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                            <option value="answered" <?php echo $query['status'] === 'answered' ? 'selected' : ''; ?>>Answered</option>
                            <option value="closed" <?php echo $query['status'] === 'closed' ? 'selected' : ''; ?>>Closed</option>
                        </select>
                        <button type="submit" name="update_status" class="btn btn-outline-primary btn-sm w-100">
                            <i class="bi bi-arrow-repeat"></i> Update Status
                        </button>
                    </form>
                </div>
            </div>

            <!-- Right: Messages & Reply -->
            <div class="col-lg-8">
                <!-- Customer Message -->
                <div class="query-detail-card p-4 mb-4">
                    <h5 class="fw-bold mb-3">
                        <i class="bi bi-envelope-open text-primary"></i> Customer Query
                    </h5>
                    <h6 class="text-primary mb-3"><?php echo htmlspecialchars($query['subject']); ?></h6>
                    <div class="message-box">
                        <p class="mb-0" style="white-space: pre-wrap;"><?php echo nl2br(htmlspecialchars($query['message'])); ?></p>
                    </div>
                    <div class="text-muted small mt-2">
                        <i class="bi bi-clock"></i> <?php echo date('M d, Y h:i A', strtotime($query['created_at'])); ?>
                    </div>
                </div>

                <!-- Admin Reply (if exists) -->
                <?php if ($query['admin_reply']): ?>
                    <div class="query-detail-card p-4 mb-4">
                        <h5 class="fw-bold mb-3 text-success">
                            <i class="bi bi-check-circle"></i> Your Reply
                        </h5>
                        <div class="reply-box">
                            <p class="mb-0" style="white-space: pre-wrap;"><?php echo nl2br(htmlspecialchars($query['admin_reply'])); ?></p>
                        </div>
                        <div class="text-muted small mt-2">
                            <i class="bi bi-person-badge"></i> Replied by <?php echo htmlspecialchars($query['admin_name'] ?? 'Admin'); ?> on 
                            <?php echo date('M d, Y h:i A', strtotime($query['replied_at'])); ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Reply Form -->
                <div class="query-detail-card p-4">
                    <h5 class="fw-bold mb-3">
                        <i class="bi bi-reply"></i> <?php echo $query['admin_reply'] ? 'Update Reply' : 'Send Reply'; ?>
                    </h5>
                    <form method="post" id="replyForm">
                        <div class="mb-3">
                            <label class="form-label fw-600">Your Reply <span class="text-danger">*</span></label>
                            <textarea name="admin_reply" class="form-control" rows="8" required 
                                      placeholder="Type your reply to the customer here. Be professional and helpful."
                                      minlength="10" maxlength="5000"><?php echo htmlspecialchars($query['admin_reply'] ?? ''); ?></textarea>
                            <small class="text-muted">Minimum 10 characters, maximum 5000 characters. <span id="charCount">0/5000</span></small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-600">Update Status</label>
                            <select name="status" class="form-select">
                                <option value="in_progress">In Progress</option>
                                <option value="answered" selected>Answered</option>
                                <option value="closed">Closed</option>
                            </select>
                            <small class="text-muted">Change query status after sending reply</small>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" name="reply" class="btn btn-primary btn-lg">
                                <i class="bi bi-send"></i> Send Reply
                            </button>
                            <a href="queries.php" class="btn btn-outline-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <footer class="bg-dark text-white text-center py-4 mt-5">
        <p class="mb-0">&copy; 2025 <?php echo APP_NAME; ?>. All rights reserved.</p>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    // Character counter
    const textarea = document.querySelector('textarea[name="admin_reply"]');
    const charCount = document.getElementById('charCount');
    
    textarea.addEventListener('input', function() {
        const length = this.value.length;
        charCount.textContent = length + '/5000';
        
        if (length < 10) {
            charCount.classList.add('text-danger');
            charCount.classList.remove('text-success');
        } else {
            charCount.classList.add('text-success');
            charCount.classList.remove('text-danger');
        }
    });
    
    // Initial count
    textarea.dispatchEvent(new Event('input'));
    
    // Form validation
    document.getElementById('replyForm').addEventListener('submit', function(e) {
        const reply = textarea.value.trim();
        if (reply.length < 10) {
            alert('Reply must be at least 10 characters long');
            e.preventDefault();
            return false;
        }
        if (reply.length > 5000) {
            alert('Reply is too long (maximum 5000 characters)');
            e.preventDefault();
            return false;
        }
    });
    
    setTimeout(() => {
        document.querySelectorAll('.alert').forEach(alert => new bootstrap.Alert(alert).close());
    }, 5000);
    </script>
</body>
</html>
