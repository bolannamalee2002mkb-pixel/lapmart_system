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

// Get session messages
$success = $_SESSION['success'] ?? '';
$error = $_SESSION['error'] ?? '';
unset($_SESSION['success'], $_SESSION['error']);

// Search and filter with validation
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$status_filter = isset($_GET['status']) && in_array($_GET['status'], ['all', 'active', 'inactive', 'out_of_stock']) ? $_GET['status'] : 'all';
$brand_filter = isset($_GET['brand']) ? trim($_GET['brand']) : 'all';

// Pagination with validation
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = 15;
$offset = ($page - 1) * $limit;

// Build query with prepared statements
$where = ["1=1"];
$params = [];
$types = "";

if ($search !== '') {
    $where[] = "(title LIKE ? OR brand LIKE ? OR model LIKE ? OR processor LIKE ?)";
    $searchParam = "%$search%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
    $types .= "ssss";
}

if ($status_filter !== 'all') {
    $where[] = "status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

if ($brand_filter !== 'all') {
    $where[] = "brand = ?";
    $params[] = $brand_filter;
    $types .= "s";
}

$whereClause = implode(" AND ", $where);

// Get total count
$countSql = "SELECT COUNT(*) as total FROM items WHERE $whereClause";
$countStmt = $db->prepare($countSql);
if ($types) {
    $countStmt->bind_param($types, ...$params);
}
$countStmt->execute();
$total = $countStmt->get_result()->fetch_assoc()['total'];
$countStmt->close();

$totalPages = max(1, ceil($total / $limit));

// Get items
$sql = "SELECT * FROM items WHERE $whereClause ORDER BY created_at DESC LIMIT ? OFFSET ?";
$stmt = $db->prepare($sql);
$types .= "ii";
$params[] = $limit;
$params[] = $offset;
if ($types) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get brands for filter
$brands = $db->query("SELECT DISTINCT brand FROM items ORDER BY brand")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Items - <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body { background: #f5f7fa; }
        .item-thumbnail { 
            width: 60px; 
            height: 60px; 
            object-fit: cover; 
            border-radius: 8px; 
            border: 2px solid #e9ecef;
        }
        .item-card { 
            border: none; 
            border-radius: 14px; 
            box-shadow: 0 2px 12px rgba(0,0,0,0.06); 
            transition: all 0.3s; 
        }
        .item-card:hover { 
            box-shadow: 0 4px 20px rgba(0,0,0,0.12); 
        }
        .filter-card { 
            background: #fff; 
            border-radius: 14px; 
            padding: 1.5rem; 
            box-shadow: 0 2px 12px rgba(0,0,0,0.06); 
        }
        .stat-mini {
            background: white;
            border-radius: 12px;
            padding: 1rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            text-align: center;
        }
        .stat-mini h4 { margin: 0.5rem 0; font-size: 1.8rem; font-weight: 800; }
        .stat-mini p { margin: 0; color: #6c757d; font-size: 0.9rem; }
    </style>
</head>
<body>
    <?php include '_nav.php'; ?>

    <div class="container-fluid py-4">
        <div class="container">
            <!-- Header -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="fw-bold mb-1">
                        <i class="bi bi-box-seam text-primary"></i> Item Management
                    </h2>
                    <p class="text-muted mb-0">Manage your laptop inventory</p>
                </div>
                <a href="item_form.php" class="btn btn-primary btn-lg">
                    <i class="bi bi-plus-circle"></i> Add New Item
                </a>
            </div>

            <!-- Session Messages -->
            <?php if ($success): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle"></i> <?php echo htmlspecialchars($success); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Quick Stats -->
            <div class="row g-3 mb-4">
                <div class="col-6 col-md-3">
                    <div class="stat-mini">
                        <div class="text-primary fs-3"><i class="bi bi-box-seam"></i></div>
                        <h4><?php echo $total; ?></h4>
                        <p>Total Items</p>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-mini">
                        <div class="text-success fs-3"><i class="bi bi-check-circle"></i></div>
                        <h4><?php echo $db->query("SELECT COUNT(*) as c FROM items WHERE status='active'")->fetch_assoc()['c']; ?></h4>
                        <p>Active</p>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-mini">
                        <div class="text-danger fs-3"><i class="bi bi-exclamation-triangle"></i></div>
                        <h4><?php echo $db->query("SELECT COUNT(*) as c FROM items WHERE stock_quantity < 5")->fetch_assoc()['c']; ?></h4>
                        <p>Low Stock</p>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-mini">
                        <div class="text-info fs-3"><i class="bi bi-archive"></i></div>
                        <h4><?php echo $db->query("SELECT SUM(stock_quantity) as s FROM items")->fetch_assoc()['s'] ?? 0; ?></h4>
                        <p>Total Units</p>
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div class="filter-card mb-4">
                <form method="get" class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label fw-600">Search</label>
                        <input type="text" name="search" class="form-control" placeholder="Search by title, brand, model..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-600">Status</label>
                        <select name="status" class="form-select">
                            <option value="all">All Status</option>
                            <option value="active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo $status_filter === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                            <option value="out_of_stock" <?php echo $status_filter === 'out_of_stock' ? 'selected' : ''; ?>>Out of Stock</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-600">Brand</label>
                        <select name="brand" class="form-select">
                            <option value="all">All Brands</option>
                            <?php foreach ($brands as $b): ?>
                                <option value="<?php echo htmlspecialchars($b['brand']); ?>" <?php echo $brand_filter === $b['brand'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($b['brand']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-funnel"></i> Filter
                        </button>
                    </div>
                </form>
            </div>

            <!-- Items Table -->
            <div class="card item-card">
                <div class="card-body p-0">
                    <?php if (empty($items)): ?>
                        <div class="text-center py-5">
                            <i class="bi bi-inbox display-1 text-muted"></i>
                            <h4 class="text-muted mt-3">No items found</h4>
                            <p class="text-muted">Try adjusting your filters or add a new item</p>
                            <a href="item_form.php" class="btn btn-primary mt-3">
                                <i class="bi bi-plus-circle"></i> Add Your First Item
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="bg-dark text-white">
                                    <tr>
                                        <th>Image</th>
                                        <th>Item Details</th>
                                        <th>Specifications</th>
                                        <th>Price</th>
                                        <th>Stock</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($items as $item): ?>
                                        <tr>
                                            <td>
                                                <?php if ($item['thumbnail']): ?>
                                                    <img src="../assets/uploads/<?php echo htmlspecialchars($item['thumbnail']); ?>" 
                                                         alt="<?php echo htmlspecialchars($item['title']); ?>" 
                                                         class="item-thumbnail">
                                                <?php else: ?>
                                                    <div class="item-thumbnail bg-light d-flex align-items-center justify-content-center">
                                                        <i class="bi bi-laptop text-muted fs-4"></i>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="fw-bold"><?php echo htmlspecialchars($item['title']); ?></div>
                                                <small class="text-muted">
                                                    <?php echo htmlspecialchars($item['brand']); ?> 
                                                    <?php if ($item['model']): ?>
                                                        - <?php echo htmlspecialchars($item['model']); ?>
                                                    <?php endif; ?>
                                                </small>
                                            </td>
                                            <td>
                                                <small>
                                                    <?php if ($item['processor']): ?>
                                                        <div><?php echo htmlspecialchars($item['processor']); ?></div>
                                                    <?php endif; ?>
                                                    <div class="text-muted">
                                                        <?php echo $item['ram_gb']; ?>GB RAM
                                                        <?php if ($item['storage_size_gb']): ?>
                                                            • <?php echo $item['storage_size_gb']; ?>GB <?php echo $item['storage_type']; ?>
                                                        <?php endif; ?>
                                                    </div>
                                                </small>
                                            </td>
                                            <td>
                                                <strong class="text-primary">LKR <?php echo number_format($item['price_lkr']); ?></strong>
                                            </td>
                                            <td>
                                                <?php
                                                $stockClass = $item['stock_quantity'] > 10 ? 'success' : ($item['stock_quantity'] > 0 ? 'warning' : 'danger');
                                                $stockIcon = $item['stock_quantity'] > 10 ? 'check-circle' : ($item['stock_quantity'] > 0 ? 'exclamation-circle' : 'x-circle');
                                                ?>
                                                <span class="badge bg-<?php echo $stockClass; ?>">
                                                    <i class="bi bi-<?php echo $stockIcon; ?>"></i> <?php echo $item['stock_quantity']; ?> units
                                                </span>
                                            </td>
                                            <td>
                                                <?php
                                                $statusClass = ['active' => 'success', 'inactive' => 'secondary', 'out_of_stock' => 'danger'];
                                                $statusIcon = ['active' => 'check-circle', 'inactive' => 'dash-circle', 'out_of_stock' => 'x-circle'];
                                                ?>
                                                <span class="badge bg-<?php echo $statusClass[$item['status']] ?? 'secondary'; ?>">
                                                    <i class="bi bi-<?php echo $statusIcon[$item['status']] ?? 'circle'; ?>"></i>
                                                    <?php echo ucfirst(str_replace('_', ' ', $item['status'])); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <a href="item_form.php?id=<?php echo $item['id']; ?>" 
                                                   class="btn btn-sm btn-outline-primary" 
                                                   title="Edit">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                <button class="btn btn-sm btn-outline-danger delete-item" 
                                                        data-id="<?php echo $item['id']; ?>" 
                                                        data-title="<?php echo htmlspecialchars($item['title']); ?>"
                                                        title="Delete">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <nav class="mt-4">
                    <ul class="pagination justify-content-center">
                        <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $page-1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status_filter; ?>&brand=<?php echo urlencode($brand_filter); ?>">
                                <i class="bi bi-chevron-left"></i> Previous
                            </a>
                        </li>
                        <?php 
                        $start = max(1, $page - 2);
                        $end = min($totalPages, $page + 2);
                        for ($i = $start; $i <= $end; $i++): 
                        ?>
                            <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status_filter; ?>&brand=<?php echo urlencode($brand_filter); ?>">
                                    <?php echo $i; ?>
                                </a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $page+1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status_filter; ?>&brand=<?php echo urlencode($brand_filter); ?>">
                                Next <i class="bi bi-chevron-right"></i>
                            </a>
                        </li>
                    </ul>
                </nav>
            <?php endif; ?>
        </div>
    </div>

    <footer class="bg-dark text-white text-center py-4 mt-5">
        <p class="mb-0">&copy; 2025 <?php echo APP_NAME; ?>. All rights reserved.</p>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    // Delete item with confirmation
    document.querySelectorAll('.delete-item').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const itemId = this.getAttribute('data-id');
            const itemTitle = this.getAttribute('data-title');
            
            if (confirm(`Are you sure you want to delete "${itemTitle}"?\n\nThis action cannot be undone.`)) {
                // Show loading
                const originalHtml = this.innerHTML;
                this.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
                this.disabled = true;
                
                // Send delete request
                fetch(`api_items.php?action=delete&id=${itemId}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.status === 'success') {
                            window.location.reload();
                        } else {
                            alert('Error: ' + (data.message || 'Failed to delete item'));
                            this.innerHTML = originalHtml;
                            this.disabled = false;
                        }
                    })
                    .catch(error => {
                        alert('Connection error. Please try again.');
                        this.innerHTML = originalHtml;
                        this.disabled = false;
                    });
            }
        });
    });
    
    // Auto-dismiss alerts
    setTimeout(() => {
        document.querySelectorAll('.alert').forEach(alert => {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        });
    }, 5000);
    </script>
</body>
</html>
