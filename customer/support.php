<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/Session.php';
require_once __DIR__ . '/../includes/Database.php';

Session::start();

if (!Session::isLoggedIn() || !Session::isCustomer()) {
    header('Location: ../auth/login.php');
    exit;
}

$db = Database::getInstance()->getConnection();
$userId = Session::getUserId();

$success = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');
    $category = trim($_POST['category'] ?? 'general');
    $priority = trim($_POST['priority'] ?? 'medium');
    
    if (strlen($subject) < 5) {
        $error = 'Subject must be at least 5 characters';
    } elseif (strlen($message) < 10) {
        $error = 'Message must be at least 10 characters';
    } else {
        $stmt = $db->prepare("INSERT INTO queries (user_id, subject, message, category, priority, status) 
                              VALUES (?, ?, ?, ?, ?, 'open')");
        $stmt->bind_param("issss", $userId, $subject, $message, $category, $priority);
        
        if ($stmt->execute()) {
            $success = 'Your query has been submitted successfully! We will respond soon.';
            // Clear form
            $_POST = [];
        } else {
            $error = 'Failed to submit query. Please try again.';
        }
        $stmt->close();
    }
}

// Get user's previous queries
$stmt = $db->prepare("SELECT * FROM queries WHERE user_id = ? ORDER BY created_at DESC LIMIT 10");
$stmt->bind_param("i", $userId);
$stmt->execute();
$myQueries = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Support - <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .support-card { 
            background: white; 
            border-radius: 12px; 
            box-shadow: 0 2px 12px rgba(0,0,0,0.08); 
        }
        .query-item {
            border-bottom: 1px solid #f0f0f0;
            padding: 1rem;
            transition: background 0.2s;
        }
        .query-item:hover {
            background: #f8f9fa;
        }
    </style>
</head>
<body style="background: #f5f7fa;">
    <?php include '_nav.php'; ?>

    <div class="container py-5">
        <div class="row justify-content-center mb-5">
            <div class="col-lg-8">
                <div class="text-center mb-4">
                    <h1 class="fw-bold"><i class="bi bi-headset text-primary"></i> Customer Support</h1>
                    <p class="text-muted">Have a question? We're here to help!</p>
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

                <div class="support-card p-4">
                    <h4 class="fw-bold mb-4">Submit a Query</h4>
                    <form method="post">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-600">Category <span class="text-danger">*</span></label>
                                <select name="category" class="form-select" required>
                                    <option value="general">General Inquiry</option>
                                    <option value="technical">Technical Support</option>
                                    <option value="billing">Billing</option>
                                    <option value="complaint">Complaint</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-600">Priority</label>
                                <select name="priority" class="form-select">
                                    <option value="low">Low</option>
                                    <option value="medium" selected>Medium</option>
                                    <option value="high">High</option>
                                    <option value="urgent">Urgent</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-600">Subject <span class="text-danger">*</span></label>
                                <input type="text" name="subject" class="form-control" required 
                                       placeholder="Brief description of your issue" 
                                       value="<?php echo htmlspecialchars($_POST['subject'] ?? ''); ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-600">Message <span class="text-danger">*</span></label>
                                <textarea name="message" class="form-control" rows="6" required 
                                          placeholder="Provide detailed information about your query..."><?php echo htmlspecialchars($_POST['message'] ?? ''); ?></textarea>
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary btn-lg px-5">
                                    <i class="bi bi-send"></i> Submit Query
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- My Queries -->
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="support-card p-4">
                    <h4 class="fw-bold mb-4"><i class="bi bi-clock-history"></i> My Recent Queries</h4>
                    
                    <?php if (empty($myQueries)): ?>
                        <div class="text-center py-5 text-muted">
                            <i class="bi bi-inbox display-4 d-block mb-3"></i>
                            <p>You haven't submitted any queries yet</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($myQueries as $q): ?>
                            <?php
                            $statusColors = ['open' => 'warning', 'in_progress' => 'info', 'answered' => 'success', 'closed' => 'secondary'];
                            $priorityColors = ['low' => 'secondary', 'medium' => 'info', 'high' => 'warning', 'urgent' => 'danger'];
                            ?>
                            <div class="query-item">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div class="flex-grow-1">
                                        <h6 class="fw-bold mb-2"><?php echo htmlspecialchars($q['subject']); ?></h6>
                                        <p class="text-muted mb-2"><?php echo htmlspecialchars(substr($q['message'], 0, 100)); ?>...</p>
                                        <small class="text-muted">
                                            <i class="bi bi-clock"></i> <?php echo date('M d, Y h:i A', strtotime($q['created_at'])); ?>
                                        </small>
                                    </div>
                                    <div class="text-end ms-3">
                                        <span class="badge bg-<?php echo $statusColors[$q['status']]; ?> mb-1">
                                            <?php echo ucfirst(str_replace('_', ' ', $q['status'])); ?>
                                        </span>
                                        <br>
                                        <span class="badge bg-<?php echo $priorityColors[$q['priority']]; ?>">
                                            <?php echo ucfirst($q['priority']); ?>
                                        </span>
                                    </div>
                                </div>
                                
                                <?php if ($q['admin_reply']): ?>
                                    <div class="mt-3 p-3 bg-light rounded">
                                        <strong class="text-success d-block mb-2">
                                            <i class="bi bi-reply"></i> Admin Reply:
                                        </strong>
                                        <p class="mb-0"><?php echo nl2br(htmlspecialchars($q['admin_reply'])); ?></p>
                                        <small class="text-muted">
                                            Replied on <?php echo date('M d, Y h:i A', strtotime($q['replied_at'])); ?>
                                        </small>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <footer class="bg-dark text-white text-center py-4 mt-5">
        <p class="mb-0">&copy; 2025 <?php echo APP_NAME; ?>. All rights reserved.</p>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
