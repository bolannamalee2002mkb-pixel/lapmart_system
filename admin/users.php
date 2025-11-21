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

// Search and filter
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$status_filter = isset($_GET['status']) && in_array($_GET['status'], ['all', 'active', 'disabled']) ? $_GET['status'] : 'all';

// Pagination
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = 15;
$offset = ($page - 1) * $limit;

// Build query
$where = ["role='customer'"];
$params = [];
$types = "";

if ($search !== '') {
    $where[] = "(name LIKE ? OR email LIKE ? OR telephone LIKE ?)";
    $searchParam = "%$search%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
    $types .= "sss";
}

if ($status_filter !== 'all') {
    $where[] = "status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

$whereClause = implode(" AND ", $where);

// Get total count
$countSql = "SELECT COUNT(*) as total FROM users WHERE $whereClause";
$countStmt = $db->prepare($countSql);
if ($types) {
    $countStmt->bind_param($types, ...$params);
}
$countStmt->execute();
$total = $countStmt->get_result()->fetch_assoc()['total'];
$countStmt->close();

$totalPages = max(1, ceil($total / $limit));

// Get users
$sql = "SELECT id, name, email, telephone, status, created_at FROM users 
        WHERE $whereClause ORDER BY created_at DESC LIMIT ? OFFSET ?";
$stmt = $db->prepare($sql);
$types .= "ii";
$params[] = $limit;
$params[] = $offset;
if ($types) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$users = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get user stats
$statsActive = $db->query("SELECT COUNT(*) as c FROM users WHERE role='customer' AND status='active'")->fetch_assoc()['c'];
$statsDisabled = $db->query("SELECT COUNT(*) as c FROM users WHERE role='customer' AND status='disabled'")->fetch_assoc()['c'];
$statsTotal = $db->query("SELECT COUNT(*) as c FROM users WHERE role='customer'")->fetch_assoc()['c'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body { background: #f5f7fa; }
        .user-card { 
            border: none; 
            border-radius: 14px; 
            box-shadow: 0 2px 12px rgba(0,0,0,0.06); 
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
                        <i class="bi bi-people text-primary"></i> User Management
                    </h2>
                    <p class="text-muted mb-0">Manage customer accounts</p>
                </div>
            </div>

            <!-- Messages -->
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

            <!-- Quick Stats -->
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="stat-mini">
                        <div class="text-primary fs-3"><i class="bi bi-people"></i></div>
                        <h4><?php echo $statsTotal; ?></h4>
                        <p class="text-muted mb-0">Total Customers</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-mini">
                        <div class="text-success fs-3"><i class="bi bi-person-check"></i></div>
                        <h4><?php echo $statsActive; ?></h4>
                        <p class="text-muted mb-0">Active Users</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-mini">
                        <div class="text-danger fs-3"><i class="bi bi-person-x"></i></div>
                        <h4><?php echo $statsDisabled; ?></h4>
                        <p class="text-muted mb-0">Disabled Users</p>
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div class="filter-card mb-4">
                <form method="get" class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label fw-600">Search</label>
                        <input type="text" name="search" class="form-control" placeholder="Search by name, email, or phone..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-600">Status</label>
                        <select name="status" class="form-select">
                            <option value="all">All Status</option>
                            <option value="active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="disabled" <?php echo $status_filter === 'disabled' ? 'selected' : ''; ?>>Disabled</option>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-funnel"></i> Filter
                        </button>
                    </div>
                </form>
            </div>

            <!-- Users Table -->
            <div class="card user-card">
                <div class="card-body p-0">
                    <?php if (empty($users)): ?>
                        <div class="text-center py-5">
                            <i class="bi bi-people display-1 text-muted"></i>
                            <h4 class="text-muted mt-3">No users found</h4>
                            <p class="text-muted">Try adjusting your filters</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="bg-dark text-white">
                                    <tr>
                                        <th>ID</th>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th>Telephone</th>
                                        <th>Status</th>
                                        <th>Registered</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($users as $user): ?>
                                        <tr>
                                            <td><strong>#<?php echo $user['id']; ?></strong></td>
                                            <td>
                                                <div class="fw-600"><?php echo htmlspecialchars($user['name']); ?></div>
                                            </td>
                                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                                            <td><?php echo htmlspecialchars($user['telephone']); ?></td>
                                            <td>
                                                <span class="badge bg-<?php echo $user['status'] === 'active' ? 'success' : 'danger'; ?>">
                                                    <i class="bi bi-<?php echo $user['status'] === 'active' ? 'check-circle' : 'x-circle'; ?>"></i>
                                                    <?php echo ucfirst($user['status']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                            <td>
                                                <a href="user_edit.php?id=<?php echo $user['id']; ?>" 
                                                   class="btn btn-sm btn-outline-primary" title="Edit">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                <button class="btn btn-sm btn-outline-danger delete-user" 
                                                        data-id="<?php echo $user['id']; ?>" 
                                                        data-name="<?php echo htmlspecialchars($user['name']); ?>"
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
                            <a class="page-link" href="?page=<?php echo $page-1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status_filter; ?>">Previous</a>
                        </li>
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status_filter; ?>"><?php echo $i; ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $page+1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status_filter; ?>">Next</a>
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
    document.querySelectorAll('.delete-user').forEach(btn => {
        btn.addEventListener('click', function() {
            const userId = this.getAttribute('data-id');
            const userName = this.getAttribute('data-name');
            
            if (confirm(`Delete user "${userName}"?\n\nThis will also delete all their assessments and queries.`)) {
                window.location.href = `api_admin.php?action=delete_user&id=${userId}`;
            }
        });
    });
    
    setTimeout(() => {
        document.querySelectorAll('.alert').forEach(alert => new bootstrap.Alert(alert).close());
    }, 5000);
    </script>
</body>
</html>
