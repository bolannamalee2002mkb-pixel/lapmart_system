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
$isEdit = $id > 0;

// Default values
$item = [
    'title' => '', 'slug' => '', 'brand' => '', 'model' => '', 'processor' => '',
    'ram_gb' => 0, 'storage_type' => '', 'storage_size_gb' => 0, 'graphics_card' => '',
    'screen_size_inches' => '', 'operating_system' => '', 'price_lkr' => 0,
    'stock_quantity' => 0, 'status' => 'active', 'thumbnail' => '', 'description' => ''
];

// Load existing item
if ($isEdit) {
    $stmt = $db->prepare("SELECT * FROM items WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    if ($result) {
        $item = $result;
    } else {
        $_SESSION['error'] = 'Item not found';
        header('Location: items.php');
        exit;
    }
    $stmt->close();
}

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize inputs
    $title = trim($_POST['title'] ?? '');
    $brand = trim($_POST['brand'] ?? '');
    $model = trim($_POST['model'] ?? '');
    $processor = trim($_POST['processor'] ?? '');
    $ram_gb = intval($_POST['ram_gb'] ?? 0);
    $storage_type = trim($_POST['storage_type'] ?? '');
    $storage_size_gb = intval($_POST['storage_size_gb'] ?? 0);
    $graphics_card = trim($_POST['graphics_card'] ?? '');
    $screen_size = !empty($_POST['screen_size_inches']) ? floatval($_POST['screen_size_inches']) : null;
    $os = trim($_POST['operating_system'] ?? '');
    $price_lkr = intval($_POST['price_lkr'] ?? 0);
    $stock_quantity = intval($_POST['stock_quantity'] ?? 0);
    $status = in_array($_POST['status'] ?? 'active', ['active', 'inactive', 'out_of_stock']) ? $_POST['status'] : 'active';
    $description = trim($_POST['description'] ?? '');
    
    // Generate slug
    $slug = strtolower(preg_replace('/[^a-z0-9]+/', '-', trim($title)));
    $slug = trim($slug, '-');
    
    // Validation
    if (strlen($title) < 3) {
        $errors[] = 'Title must be at least 3 characters';
    } elseif (strlen($title) > 200) {
        $errors[] = 'Title must not exceed 200 characters';
    }
    
    if (empty($brand)) {
        $errors[] = 'Brand is required';
    } elseif (strlen($brand) > 80) {
        $errors[] = 'Brand must not exceed 80 characters';
    }
    
    if ($price_lkr <= 0) {
        $errors[] = 'Price must be greater than 0';
    } elseif ($price_lkr > 10000000) {
        $errors[] = 'Price seems unrealistic';
    }
    
    if ($stock_quantity < 0) {
        $errors[] = 'Stock cannot be negative';
    } elseif ($stock_quantity > 10000) {
        $errors[] = 'Stock quantity seems unrealistic';
    }
    
    if ($ram_gb < 0 || $ram_gb > 256) {
        $errors[] = 'RAM must be between 0 and 256 GB';
    }
    
    if ($storage_size_gb < 0 || $storage_size_gb > 10000) {
        $errors[] = 'Storage size must be between 0 and 10000 GB';
    }
    
    if ($screen_size !== null && ($screen_size < 10 || $screen_size > 25)) {
        $errors[] = 'Screen size must be between 10 and 25 inches';
    }
    
    // Check slug uniqueness
    if (!$isEdit || $slug !== $item['slug']) {
        $stmt = $db->prepare("SELECT id FROM items WHERE slug = ? AND id != ?");
        $checkId = $isEdit ? $id : 0;
        $stmt->bind_param("si", $slug, $checkId);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $errors[] = 'An item with similar title already exists';
        }
        $stmt->close();
    }
    
    // Handle thumbnail upload
    $thumbnailName = $item['thumbnail'];
    $uploadError = false;
    
    if (!empty($_FILES['thumbnail']['name']) && $_FILES['thumbnail']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['thumbnail']['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'File upload error occurred';
            $uploadError = true;
        } else {
            $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
            $filename = $_FILES['thumbnail']['name'];
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            
            if (!in_array($ext, $allowed)) {
                $errors[] = 'Image must be JPG, JPEG, PNG, WEBP, or GIF';
                $uploadError = true;
            } elseif ($_FILES['thumbnail']['size'] > 5 * 1024 * 1024) {
                $errors[] = 'Image size must not exceed 5MB';
                $uploadError = true;
            } elseif ($_FILES['thumbnail']['size'] == 0) {
                $errors[] = 'Uploaded file is empty';
                $uploadError = true;
            } else {
                $thumbnailName = 'item_' . time() . '_' . mt_rand(100000, 999999) . '.' . $ext;
                $uploadPath = __DIR__ . '/../assets/uploads/' . $thumbnailName;
                
                $uploadDir = __DIR__ . '/../assets/uploads/';
                if (!is_dir($uploadDir)) {
                    if (!mkdir($uploadDir, 0755, true)) {
                        $errors[] = 'Failed to create upload directory';
                        $uploadError = true;
                    }
                }
                
                if (!$uploadError) {
                    if (!move_uploaded_file($_FILES['thumbnail']['tmp_name'], $uploadPath)) {
                        $errors[] = 'Failed to upload image. Check directory permissions.';
                        $uploadError = true;
                    } else {
                        if ($isEdit && !empty($item['thumbnail']) && $item['thumbnail'] !== $thumbnailName) {
                            $oldPath = __DIR__ . '/../assets/uploads/' . $item['thumbnail'];
                            if (file_exists($oldPath)) {
                                @unlink($oldPath);
                            }
                        }
                    }
                }
            }
        }
    }
    
    if (empty($errors)) {
        try {
            if ($isEdit) {
                $sql = "UPDATE items SET 
                        title=?, slug=?, brand=?, model=?, processor=?, ram_gb=?, 
                        storage_type=?, storage_size_gb=?, graphics_card=?, screen_size_inches=?, 
                        operating_system=?, price_lkr=?, stock_quantity=?, status=?, thumbnail=?, description=? 
                        WHERE id=?";
                $stmt = $db->prepare($sql);
                
                // FIXED: 17 type specifiers for 17 variables
                // s=string, i=integer, d=double
                $stmt->bind_param(
                    "ssssisssdssiisssi", // 17 characters for 17 variables
                    $title, $slug, $brand, $model, $processor, $ram_gb,
                    $storage_type, $storage_size_gb, $graphics_card, $screen_size, 
                    $os, $price_lkr, $stock_quantity, $status, $thumbnailName, 
                    $description, $id
                );
            } else {
                $sql = "INSERT INTO items (
                        title, slug, brand, model, processor, ram_gb, storage_type, 
                        storage_size_gb, graphics_card, screen_size_inches, operating_system, 
                        price_lkr, stock_quantity, status, thumbnail, description, created_by
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                $stmt = $db->prepare($sql);
                $adminId = Session::getUserId();
                
                // FIXED: 17 type specifiers for 17 variables
                $stmt->bind_param(
                    "ssssisssdssiisssi", // 17 characters for 17 variables
                    $title, $slug, $brand, $model, $processor, $ram_gb,
                    $storage_type, $storage_size_gb, $graphics_card, $screen_size, 
                    $os, $price_lkr, $stock_quantity, $status, $thumbnailName, 
                    $description, $adminId
                );
            }
            
            if ($stmt->execute()) {
                if (!$isEdit) {
                    $id = $stmt->insert_id;
                }
                
                // Log activity
                $action = $isEdit ? 'Updated item' : 'Created item';
                $logStmt = $db->prepare("INSERT INTO activity_logs (user_id, action, entity_type, entity_id, description, ip_address) VALUES (?, ?, 'item', ?, ?, ?)");
                $userId = Session::getUserId();
                $desc = $action . ': ' . $title;
                $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
                $logStmt->bind_param("isiss", $userId, $action, $id, $desc, $ip);
                $logStmt->execute();
                $logStmt->close();
                
                $_SESSION['success'] = $isEdit ? 'Item updated successfully!' : 'Item created successfully!';
                header('Location: items.php');
                exit;
            } else {
                $errors[] = 'Database error: ' . $stmt->error;
            }
            $stmt->close();
        } catch (Exception $e) {
            $errors[] = 'System error: ' . $e->getMessage();
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $isEdit ? 'Edit' : 'Add'; ?> Item - <?php echo APP_NAME; ?></title>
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
        .preview-img { 
            width: 200px; 
            height: 200px; 
            object-fit: cover; 
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        .stat-card {
            border: none;
            border-radius: 14px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.06);
            transition: all 0.3s;
        }
        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 4px 16px rgba(0,0,0,0.12);
        }
    </style>
</head>
<body>
    <?php include '_nav.php'; ?>

    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="fw-bold mb-1">
                    <i class="bi bi-<?php echo $isEdit ? 'pencil-square' : 'plus-circle'; ?> text-primary"></i>
                    <?php echo $isEdit ? 'Edit Item' : 'Add New Item'; ?>
                </h2>
                <p class="text-muted mb-0">
                    <?php echo $isEdit ? 'Update item details below' : 'Fill in the details to add a new item'; ?>
                </p>
            </div>
            <a href="items.php" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Back to Items
            </a>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <h6 class="alert-heading"><i class="bi bi-exclamation-triangle"></i> Please fix the following errors:</h6>
                <ul class="mb-0">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data" id="itemForm">
            <div class="row g-4">
                <!-- Left Column -->
                <div class="col-lg-8">
                    <!-- Basic Information -->
                    <div class="form-card p-4 mb-4">
                        <h5 class="fw-bold mb-3 pb-2 border-bottom">
                            <i class="bi bi-info-circle text-primary"></i> Basic Information
                        </h5>
                        
                        <div class="mb-3">
                            <label class="form-label fw-600">Item Title <span class="text-danger">*</span></label>
                            <input type="text" name="title" class="form-control form-control-lg" required 
                                   value="<?php echo htmlspecialchars($item['title']); ?>" 
                                   placeholder="e.g., Dell XPS 15 9520"
                                   maxlength="200">
                            <small class="text-muted">Be specific and descriptive</small>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-600">Brand <span class="text-danger">*</span></label>
                                <input type="text" name="brand" class="form-control" required 
                                       value="<?php echo htmlspecialchars($item['brand']); ?>" 
                                       placeholder="e.g., Dell"
                                       maxlength="80">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-600">Model</label>
                                <input type="text" name="model" class="form-control" 
                                       value="<?php echo htmlspecialchars($item['model']); ?>" 
                                       placeholder="e.g., XPS 15 9520"
                                       maxlength="120">
                            </div>
                        </div>

                        <div class="mt-3">
                            <label class="form-label fw-600">Description</label>
                            <textarea name="description" class="form-control" rows="4" 
                                      placeholder="Detailed description of the laptop features and benefits..."><?php echo htmlspecialchars($item['description']); ?></textarea>
                            <small class="text-muted">Highlight key features and benefits</small>
                        </div>
                    </div>

                    <!-- Technical Specifications -->
                    <div class="form-card p-4">
                        <h5 class="fw-bold mb-3 pb-2 border-bottom">
                            <i class="bi bi-cpu text-success"></i> Technical Specifications
                        </h5>
                        
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-600">Processor</label>
                                <input type="text" name="processor" class="form-control" 
                                       value="<?php echo htmlspecialchars($item['processor']); ?>" 
                                       placeholder="e.g., Intel Core i7-12700H"
                                       maxlength="120">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-600">RAM (GB)</label>
                                <input type="number" name="ram_gb" class="form-control" min="0" max="256" step="1"
                                       value="<?php echo $item['ram_gb']; ?>" 
                                       placeholder="e.g., 16">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-600">Storage Type</label>
                                <select name="storage_type" class="form-select">
                                    <option value="">Not Specified</option>
                                    <option value="SSD" <?php echo $item['storage_type'] === 'SSD' ? 'selected' : ''; ?>>SSD</option>
                                    <option value="HDD" <?php echo $item['storage_type'] === 'HDD' ? 'selected' : ''; ?>>HDD</option>
                                    <option value="Hybrid" <?php echo $item['storage_type'] === 'Hybrid' ? 'selected' : ''; ?>>Hybrid (SSD + HDD)</option>
                                    <option value="eMMC" <?php echo $item['storage_type'] === 'eMMC' ? 'selected' : ''; ?>>eMMC</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-600">Storage Size (GB)</label>
                                <input type="number" name="storage_size_gb" class="form-control" min="0" max="10000" step="1"
                                       value="<?php echo $item['storage_size_gb']; ?>" 
                                       placeholder="e.g., 512">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-600">Graphics Card</label>
                                <input type="text" name="graphics_card" class="form-control" 
                                       value="<?php echo htmlspecialchars($item['graphics_card']); ?>" 
                                       placeholder="e.g., NVIDIA RTX 3050"
                                       maxlength="120">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-600">Screen Size (inches)</label>
                                <input type="number" step="0.1" min="10" max="25" name="screen_size_inches" class="form-control" 
                                       value="<?php echo $item['screen_size_inches']; ?>" 
                                       placeholder="e.g., 15.6">
                            </div>
                            <div class="col-md-12">
                                <label class="form-label fw-600">Operating System</label>
                                <input type="text" name="operating_system" class="form-control" 
                                       value="<?php echo htmlspecialchars($item['operating_system']); ?>" 
                                       placeholder="e.g., Windows 11 Pro"
                                       maxlength="60">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Column -->
                <div class="col-lg-4">
                    <!-- Pricing & Inventory -->
                    <div class="form-card p-4 mb-4">
                        <h5 class="fw-bold mb-3 pb-2 border-bottom">
                            <i class="bi bi-cash-stack text-warning"></i> Pricing & Inventory
                        </h5>
                        
                        <div class="mb-3">
                            <label class="form-label fw-600">Price (LKR) <span class="text-danger">*</span></label>
                            <div class="input-group input-group-lg">
                                <span class="input-group-text">LKR</span>
                                <input type="number" name="price_lkr" class="form-control" min="1" max="10000000" required 
                                       value="<?php echo $item['price_lkr']; ?>" 
                                       placeholder="0">
                            </div>
                            <small class="text-muted">Enter price in Sri Lankan Rupees</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-600">Stock Quantity <span class="text-danger">*</span></label>
                            <input type="number" name="stock_quantity" class="form-control form-control-lg" min="0" max="10000" required 
                                   value="<?php echo $item['stock_quantity']; ?>" 
                                   placeholder="0">
                            <small class="text-muted">Available units in stock</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-600">Status</label>
                            <select name="status" class="form-select form-select-lg">
                                <option value="active" <?php echo $item['status'] === 'active' ? 'selected' : ''; ?>>Active (Visible)</option>
                                <option value="inactive" <?php echo $item['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive (Hidden)</option>
                                <option value="out_of_stock" <?php echo $item['status'] === 'out_of_stock' ? 'selected' : ''; ?>>Out of Stock</option>
                            </select>
                        </div>
                    </div>

                    <!-- Item Image -->
                    <div class="form-card p-4 mb-4">
                        <h5 class="fw-bold mb-3 pb-2 border-bottom">
                            <i class="bi bi-image text-info"></i> Item Image
                        </h5>
                        
                        <?php if ($item['thumbnail']): ?>
                            <div class="text-center mb-3">
                                <img src="../assets/uploads/<?php echo htmlspecialchars($item['thumbnail']); ?>" 
                                     alt="Current" class="preview-img" id="currentImage">
                                <p class="small text-muted mt-2">Current image</p>
                            </div>
                        <?php endif; ?>

                        <div class="mb-3">
                            <label class="form-label fw-600"><?php echo $item['thumbnail'] ? 'Change Image' : 'Upload Image'; ?></label>
                            <input type="file" name="thumbnail" class="form-control" accept="image/jpeg,image/jpg,image/png,image/webp,image/gif" id="imageInput">
                            <small class="text-muted d-block mt-1">Supported: JPG, PNG, WEBP, GIF (Max: 5MB)</small>
                        </div>

                        <div id="imagePreview" class="text-center mt-3" style="display:none;">
                            <p class="small text-muted">New image preview:</p>
                            <img src="" alt="Preview" class="preview-img" id="previewImg">
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="stat-card p-4">
                        <button type="submit" class="btn btn-primary btn-lg w-100 mb-2">
                            <i class="bi bi-save"></i> <?php echo $isEdit ? 'Update Item' : 'Create Item'; ?>
                        </button>
                        <a href="items.php" class="btn btn-outline-secondary w-100">
                            <i class="bi bi-x-circle"></i> Cancel
                        </a>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <footer class="bg-dark text-white text-center py-4 mt-5">
        <p class="mb-0">&copy; 2025 <?php echo APP_NAME; ?>. All rights reserved.</p>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    // Image preview functionality
    document.getElementById('imageInput').addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            if (file.size > 5 * 1024 * 1024) {
                alert('File size must not exceed 5MB');
                this.value = '';
                return;
            }
            
            const validTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp', 'image/gif'];
            if (!validTypes.includes(file.type)) {
                alert('Please select a valid image file (JPG, PNG, WEBP, or GIF)');
                this.value = '';
                return;
            }
            
            const reader = new FileReader();
            reader.onload = function(event) {
                document.getElementById('previewImg').src = event.target.result;
                document.getElementById('imagePreview').style.display = 'block';
            };
            reader.readAsDataURL(file);
        }
    });
    
    // Form validation
    document.getElementById('itemForm').addEventListener('submit', function(e) {
        const price = parseInt(document.querySelector('input[name="price_lkr"]').value);
        const stock = parseInt(document.querySelector('input[name="stock_quantity"]').value);
        
        if (price <= 0) {
            alert('Please enter a valid price');
            e.preventDefault();
            return false;
        }
        
        if (stock < 0) {
            alert('Stock cannot be negative');
            e.preventDefault();
            return false;
        }
        
        return true;
    });
    </script>
</body>
</html>