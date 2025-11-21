<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/Session.php';
require_once __DIR__ . '/../includes/Auth.php';
require_once __DIR__ . '/../includes/Database.php';

Session::start();
if (!Session::isLoggedIn() || !Session::isAdmin()) {
    header('Location: ../auth/login.php');
    exit;
}

$userId = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($userId <= 0) {
    $_SESSION['error'] = 'Invalid user ID';
    header('Location: users.php');
    exit;
}

$auth = new Auth();
$user = $auth->getUserById($userId);

if (!$user || $user['role'] !== 'customer') {
    $_SESSION['error'] = 'User not found';
    header('Location: users.php');
    exit;
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $telephone = trim($_POST['telephone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $status = trim($_POST['status'] ?? '');
    
    // Validation
    if (empty($name)) {
        $error = 'Name is required';
    } elseif (strlen($name) < 2) {
        $error = 'Name must be at least 2 characters';
    } elseif (strlen($name) > 100) {
        $error = 'Name must not exceed 100 characters';
    } elseif (empty($telephone)) {
        $error = 'Telephone is required';
    } elseif (!preg_match('/^[0-9+\-\s()]{7,20}$/', $telephone)) {
        $error = 'Invalid telephone format';
    } elseif (empty($address)) {
        $error = 'Address is required';
    } elseif (strlen($address) > 500) {
        $error = 'Address is too long';
    } elseif (!in_array($status, ['active', 'disabled'])) {
        $error = 'Invalid status';
    } else {
        if ($auth->updateProfile($userId, $name, $telephone, $address)) {
            $db = Database::getInstance()->getConnection();
            $stmt = $db->prepare("UPDATE users SET status = ? WHERE id = ?");
            $stmt->bind_param("si", $status, $userId);
            $stmt->execute();
            $stmt->close();
            
            // Log activity
            $logStmt = $db->prepare("INSERT INTO activity_logs (user_id, action, entity_type, entity_id, description, ip_address) VALUES (?, 'Updated user', 'user', ?, ?, ?)");
            $adminId = Session::getUserId();
            $desc = 'Updated user: ' . $name;
            $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
            $logStmt->bind_param("iiss", $adminId, $userId, $desc, $ip);
            $logStmt->execute();
            $logStmt->close();
            
            $_SESSION['success'] = 'User updated successfully!';
            header('Location: users.php');
            exit;
        } else {
            $error = 'Failed to update user';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit User - <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body { background: #f5f7fa; }
        .form-card { 
            background: white; 
            border-radius: 14px; 
            box-shadow: 0 2px 12px rgba(0,0,0,0.06); 
        }
    </style>
</head>
<body>
    <?php include '_nav.php'; ?>

    <div class="container py-4">
        <div class="row justify-content-center">
            <div class="col-lg-6">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2 class="fw-bold mb-1">
                            <i class="bi bi-person-gear text-primary"></i> Edit User
                        </h2>
                        <p class="text-muted mb-0">Update customer information</p>
                    </div>
                    <a href="users.php" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left"></i> Back
                    </a>
                </div>

                <?php if ($message): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="bi bi-check-circle"></i> <?php echo htmlspecialchars($message); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <i class="bi bi-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="form-card p-4">
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label fw-600">Full Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control form-control-lg" required 
                                   value="<?php echo htmlspecialchars($user['name']); ?>"
                                   maxlength="100">
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-600">Email (Read Only)</label>
                            <input type="email" class="form-control form-control-lg" disabled 
                                   value="<?php echo htmlspecialchars($user['email']); ?>">
                            <small class="text-muted">Email cannot be changed</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-600">Telephone <span class="text-danger">*</span></label>
                            <input type="tel" name="telephone" class="form-control form-control-lg" required 
                                   value="<?php echo htmlspecialchars($user['telephone']); ?>"
                                   maxlength="20"
                                   placeholder="e.g., 0771234567">
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-600">Address <span class="text-danger">*</span></label>
                            <textarea name="address" class="form-control form-control-lg" rows="3" required 
                                      maxlength="500"><?php echo htmlspecialchars($user['address']); ?></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-600">Account Status</label>
                            <select name="status" class="form-select form-select-lg" required>
                                <option value="active" <?php echo $user['status'] === 'active' ? 'selected' : ''; ?>>
                                    Active - User can login
                                </option>
                                <option value="disabled" <?php echo $user['status'] === 'disabled' ? 'selected' : ''; ?>>
                                    Disabled - User cannot login
                                </option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-600">Member Since</label>
                            <input type="text" class="form-control form-control-lg" disabled 
                                   value="<?php echo date('F d, Y h:i A', strtotime($user['created_at'])); ?>">
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="bi bi-save"></i> Save Changes
                            </button>
                            <a href="users.php" class="btn btn-outline-secondary">Cancel</a>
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
</body>
</html>
