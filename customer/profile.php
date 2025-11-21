<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/Session.php';
require_once __DIR__ . '/../includes/Auth.php';
require_once __DIR__ . '/../includes/Database.php';

Session::start();

if (!Session::isLoggedIn() || !Session::isCustomer()) {
    header('Location: ../auth/login.php');
    exit;
}

$auth = new Auth();
$user = $auth->getUserById(Session::getUserId());
$db = Database::getInstance()->getConnection();

$message = '';
$error = '';

// Handle Profile Picture Upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['profile_picture'])) {
    $uploadDir = __DIR__ . '/../uploads/profiles/';
    
    // Create directory if it doesn't exist
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    $file = $_FILES['profile_picture'];
    $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg', 'image/gif'];
    $maxSize = 5 * 1024 * 1024; // 5MB
    
    if ($file['error'] === UPLOAD_ERR_OK) {
        if (in_array($file['type'], $allowedTypes) && $file['size'] <= $maxSize) {
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'user_' . Session::getUserId() . '_' . time() . '.' . $extension;
            $filepath = $uploadDir . $filename;
            
            if (move_uploaded_file($file['tmp_name'], $filepath)) {
                // Delete old profile picture if exists
                if (!empty($user['profile_image']) && $user['profile_image'] !== 'default.png' && file_exists($uploadDir . $user['profile_image'])) {
                    unlink($uploadDir . $user['profile_image']);
                }
                
                // Update database - FIXED: using profile_image column
                $stmt = $db->prepare("UPDATE users SET profile_image = ? WHERE id = ?");
                
                if ($stmt === false) {
                    $error = 'Database prepare error: ' . $db->error;
                } else {
                    $userId = Session::getUserId(); // Store in variable first
                    $stmt->bind_param("si", $filename, $userId);

                    if ($stmt->execute()) {
                        $user['profile_image'] = $filename;
                        $message = 'Profile picture updated successfully';
                    } else {
                        $error = 'Failed to update profile picture: ' . $stmt->error;
                    }
                    $stmt->close();
                }
            } else {
                $error = 'Failed to upload file';
            }
        } else {
            $error = 'Invalid file type or size. Max 5MB, JPG/PNG/GIF only';
        }
    }
}

// Handle Profile Information Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_FILES['profile_picture'])) {
    $name = trim($_POST['name'] ?? '');
    $telephone = trim($_POST['telephone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    
    if (empty($name) || empty($telephone) || empty($address)) {
        $error = 'All fields are required';
    } else {
        if ($auth->updateProfile(Session::getUserId(), $name, $telephone, $address)) {
            $message = 'Profile updated successfully';
            $user['name'] = $name;
            $user['telephone'] = $telephone;
            $user['address'] = $address;
            Session::set('name', $name);
        } else {
            $error = 'Failed to update profile';
        }
    }
}

// Handle Profile Picture Deletion
if (isset($_GET['delete_picture']) && $_GET['delete_picture'] === '1') {
    $uploadDir = __DIR__ . '/../uploads/profiles/';
    
    if (!empty($user['profile_image']) && $user['profile_image'] !== 'default.png' && file_exists($uploadDir . $user['profile_image'])) {
        unlink($uploadDir . $user['profile_image']);
    }
    
    $stmt = $db->prepare("UPDATE users SET profile_image = 'default.png' WHERE id = ?");
    
    if ($stmt === false) {
        $error = 'Database prepare error: ' . $db->error;
    } else {
        $userId = Session::getUserId(); // Store in variable first
        $stmt->bind_param("i", $userId);

        
        if ($stmt->execute()) {
            $user['profile_image'] = 'default.png';
            $message = 'Profile picture removed successfully';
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
    <title>Profile - <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body {
            background: #f5f7fa;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }
        
        .page-header {
            background: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
        }
        
        .profile-wrapper {
            max-width: 900px;
            margin: 0 auto;
        }
        
        .profile-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.08);
            overflow: hidden;
        }
        
        .profile-header {
            background: #333;
            padding: 3rem 2rem;
            text-align: center;
            color: white;
        }
        
        .profile-picture-wrapper {
            position: relative;
            width: 150px;
            height: 150px;
            margin: 0 auto 1.5rem;
        }
        
        .profile-picture {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 5px solid white;
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
        }
        
        .profile-picture-placeholder {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            background: #f5f7fa;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 5px solid white;
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
            font-size: 4rem;
            color: #6c757d;
        }
        
        .picture-actions {
            position: absolute;
            bottom: 10px;
            right: 10px;
            display: flex;
            gap: 0.5rem;
        }
        
        .picture-btn {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: white;
            border: none;
            box-shadow: 0 2px 8px rgba(0,0,0,0.2);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s;
        }
        
        .picture-btn:hover {
            transform: scale(1.1);
            box-shadow: 0 4px 12px rgba(0,0,0,0.3);
        }
        
        .profile-name {
            font-size: 1.75rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }
        
        .profile-email {
            font-size: 1rem;
            opacity: 0.9;
        }
        
        .profile-body {
            padding: 2.5rem;
        }
        
        .section-title {
            font-size: 1.1rem;
            font-weight: 700;
            color: #333;
            margin-bottom: 1.5rem;
            padding-bottom: 0.75rem;
            border-bottom: 2px solid #e0e0e0;
        }
        
        .form-label {
            font-weight: 600;
            color: #333;
            margin-bottom: 0.5rem;
        }
        
        .form-control {
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            padding: 0.75rem 1rem;
        }
        
        .form-control:focus {
            border-color: #333;
            box-shadow: 0 0 0 0.2rem rgba(0, 0, 0, 0.1);
        }
        
        .form-control:disabled {
            background: #f5f7fa;
            color: #6c757d;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
        }
        
        .info-item {
            background: #f5f7fa;
            padding: 1.25rem;
            border-radius: 8px;
            border-left: 3px solid #333;
        }
        
        .info-label {
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #6c757d;
            margin-bottom: 0.5rem;
            font-weight: 600;
        }
        
        .info-value {
            font-size: 1.1rem;
            font-weight: 600;
            color: #333;
        }
        
        .btn-dark {
            background: #333;
            border-color: #333;
            padding: 0.75rem 2rem;
            font-weight: 600;
        }
        
        .btn-dark:hover {
            background: #212529;
            border-color: #212529;
        }
    </style>
</head>
<body>
    <?php include '_nav.php'; ?>

    <div class="page-header">
        <div class="container">
            <h1 class="fw-bold mb-1"><i class="bi bi-person-circle"></i> My Profile</h1>
            <p class="text-muted mb-0">Manage your account settings and preferences</p>
        </div>
    </div>

    <div class="container pb-5">
        <div class="profile-wrapper">
            <?php if ($message): ?>
                <div class="alert alert-success alert-dismissible fade show mb-4">
                    <i class="bi bi-check-circle-fill me-2"></i><?php echo htmlspecialchars($message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show mb-4">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo htmlspecialchars($error); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="profile-card mb-4">
                <div class="profile-header">
                    <div class="profile-picture-wrapper">
                        <?php if (!empty($user['profile_image']) && $user['profile_image'] !== 'default.png'): ?>
                            <img src="../uploads/profiles/<?php echo htmlspecialchars($user['profile_image']); ?>" 
                                 alt="Profile Picture" class="profile-picture">
                        <?php else: ?>
                            <div class="profile-picture-placeholder">
                                <i class="bi bi-person-circle"></i>
                            </div>
                        <?php endif; ?>
                        
                        <div class="picture-actions">
                            <button type="button" class="picture-btn" data-bs-toggle="modal" data-bs-target="#uploadModal" title="Upload Picture">
                                <i class="bi bi-camera"></i>
                            </button>
                            <?php if (!empty($user['profile_image']) && $user['profile_image'] !== 'default.png'): ?>
                                <a href="?delete_picture=1" class="picture-btn" title="Remove Picture" 
                                   onclick="return confirm('Are you sure you want to remove your profile picture?')">
                                    <i class="bi bi-trash text-danger"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="profile-name"><?php echo htmlspecialchars($user['name']); ?></div>
                    <div class="profile-email"><i class="bi bi-envelope me-2"></i><?php echo htmlspecialchars($user['email']); ?></div>
                </div>

                <div class="profile-body">
                    <h5 class="section-title"><i class="bi bi-pencil-square me-2"></i>Edit Profile Information</h5>
                    
                    <form method="POST">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Full Name</label>
                                <input type="text" name="name" class="form-control" required 
                                       value="<?php echo htmlspecialchars($user['name']); ?>">
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email Address</label>
                                <input type="email" class="form-control" disabled 
                                       value="<?php echo htmlspecialchars($user['email']); ?>">
                                <small class="text-muted">Email cannot be changed</small>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Telephone</label>
                            <input type="tel" name="telephone" class="form-control" required 
                                   value="<?php echo htmlspecialchars($user['telephone']); ?>">
                        </div>

                        <div class="mb-4">
                            <label class="form-label">Address</label>
                            <textarea name="address" class="form-control" rows="3" required><?php echo htmlspecialchars($user['address']); ?></textarea>
                        </div>

                        <button type="submit" class="btn btn-dark w-100">
                            <i class="bi bi-save me-2"></i>Save Changes
                        </button>
                    </form>
                </div>
            </div>

            <div class="profile-card">
                <div class="profile-body">
                    <h5 class="section-title"><i class="bi bi-info-circle me-2"></i>Account Information</h5>
                    
                    <div class="info-grid">
                        <div class="info-item">
                            <div class="info-label"><i class="bi bi-calendar-event me-1"></i>Member Since</div>
                            <div class="info-value"><?php echo date('F d, Y', strtotime($user['created_at'])); ?></div>
                        </div>
                        
                        <div class="info-item">
                            <div class="info-label"><i class="bi bi-shield-check me-1"></i>Account Status</div>
                            <div class="info-value">Active</div>
                        </div>
                        
                        <div class="info-item">
                            <div class="info-label"><i class="bi bi-person-badge me-1"></i>User Type</div>
                            <div class="info-value">Customer</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Upload Modal -->
    <div class="modal fade" id="uploadModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-image me-2"></i>Upload Profile Picture</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Choose Image</label>
                            <input type="file" name="profile_picture" class="form-control" accept="image/*" required>
                            <small class="text-muted">Max 5MB. JPG, PNG, or GIF only.</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-dark">Upload</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <footer class="bg-dark text-white text-center py-4 mt-5">
        <p class="mb-0"><i class="bi bi-laptop"></i> &copy; 2025 <?php echo APP_NAME; ?>. All rights reserved.</p>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
