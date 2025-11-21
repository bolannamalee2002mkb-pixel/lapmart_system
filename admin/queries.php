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

// Filters with validation
$status_filter = isset($_GET['status']) && in_array($_GET['status'], ['all', 'open', 'in_progress', 'answered', 'closed']) ? $_GET['status'] : 'all';
$priority_filter = isset($_GET['priority']) && in_array($_GET['priority'], ['all', 'low', 'medium', 'high', 'urgent']) ? $_GET['priority'] : 'all';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Pagination
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = 15;
$offset = ($page - 1) * $limit;

// Build query
$where = ["1=1"];
$params = [];
$types = "";

if ($status_filter !== 'all') {
    $where[] = "q.status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

if ($priority_filter !== 'all') {
    $where[] = "q.priority = ?";
    $params[] = $priority_filter;
    $types .= "s";
}

if ($search !== '') {
    $where[] = "(q.subject LIKE ? OR q.message LIKE ? OR u.name LIKE ? OR u.email LIKE ?)";
    $searchParam = "%$search%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
    $types .= "ssss";
}

$whereClause = implode(" AND ", $where);

// Get total count
$countSql = "SELECT COUNT(*) as total FROM queries q JOIN users u ON q.user_id = u.id WHERE $whereClause";
$countStmt = $db->prepare($countSql);
if ($types) {
    $countStmt->bind_param($types, ...$params);
}
$countStmt->execute();
$total = $countStmt->get_result()->fetch_assoc()['total'];
$countStmt->close();

$totalPages = max(1, ceil($total / $limit));

// Get queries
$sql = "SELECT q.*, u.name as customer_name, u.email as customer_email, 
        a.name as admin_name
        FROM queries q 
        JOIN users u ON q.user_id = u.id 
        LEFT JOIN users a ON q.replied_by = a.id 
        WHERE $whereClause 
        ORDER BY 
            CASE q.status WHEN 'open' THEN 1 WHEN 'in_progress' THEN 2 WHEN 'answered' THEN 3 ELSE 4 END,
            CASE q.priority WHEN 'urgent' THEN 1 WHEN 'high' THEN 2 WHEN 'medium' THEN 3 ELSE 4 END,
            q.created_at DESC 
        LIMIT ? OFFSET ?";
$stmt = $db->prepare($sql);
$types .= "ii";
$params[] = $limit;
$params[] = $offset;
$stmt->bind_param($types, ...$params);
$stmt->execute();
$queries = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get stats
$stats = [
    'open' => $db->query("SELECT COUNT(*) as c FROM queries WHERE status='open'")->fetch_assoc()['c'],
    'in_progress' => $db->query("SELECT COUNT(*) as c FROM queries WHERE status='in_progress'")->fetch_assoc()['c'],
    'answered' => $db->query("SELECT COUNT(*) as c FROM queries WHERE status='answered'")->fetch_assoc()['c'],
    'urgent' => $db->query("SELECT COUNT(*) as c FROM queries WHERE priority='urgent' AND status!='closed'")->fetch_assoc()['c']
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Queries - <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body { background: #f5f7fa; }
        .query-card { 
            border: none; 
            border-radius: 12px; 
            box-shadow: 0 2px 8px rgba(0,0,0,0.06); 
            transition: all 0.3s; 
            cursor: pointer;
            background: white;
            margin-bottom: 1rem;
        }
        .query-card:hover { 
            box-shadow: 0 4px 16px rgba(0,0,0,0.12); 
            transform: translateY(-2px);
        }
        .stat-mini {
            background: white;
            border-radius: 12px;
            padding: 1rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            text-align: center;
        }
        .stat-mini h4 { margin: 0.5rem 0; font-size: 1.8rem; font-weight: 800; }
        .filter-card { 
            background: #fff; 
            border-radius: 14px; 
            padding: 1.5rem; 
            box-shadow: 0 2px 12px rgba(0,0,0,0.06); 
        }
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
                        <i class="bi bi-chat-dots text-info"></i> Customer Queries
                    </h2>
                    <p class="text-muted mb-0">Manage customer support tickets</p>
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

            <!-- Stats Row -->
            <div class="row g-3 mb-4">
                <div class="col-6 col-md-3">
                    <div class="stat-mini">
                        <div class="text-warning fs-3"><i class="bi bi-exclamation-circle"></i></div>
                        <h4><?php echo $stats['open']; ?></h4>
                        <p class="text-muted mb-0">Open</p>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-mini">
                        <div class="text-info fs-3"><i class="bi bi-hourglass-split"></i></div>
                        <h4><?php echo $stats['in_progress']; ?></h4>
                        <p class="text-muted mb-0">In Progress</p>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-mini">
                        <div class="text-success fs-3"><i class="bi bi-check-circle"></i></div>
                        <h4><?php echo $stats['answered']; ?></h4>
                        <p class="text-muted mb-0">Answered</p>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-mini">
                        <div class="text-danger fs-3"><i class="bi bi-fire"></i></div>
                        <h4><?php echo $stats['urgent']; ?></h4>
                        <p class="text-muted mb-0">Urgent</p>
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div class="filter-card mb-4">
                <form method="get" class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label fw-600">Search</label>
                        <input type="text" name="search" class="form-control" placeholder="Search queries..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-600">Status</label>
                        <select name="status" class="form-select">
                            <option value="all">All Status</option>
                            <option value="open" <?php echo $status_filter === 'open' ? 'selected' : ''; ?>>Open</option>
                            <option value="in_progress" <?php echo $status_filter === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                            <option value="answered" <?php echo $status_filter === 'answered' ? 'selected' : ''; ?>>Answered</option>
                            <option value="closed" <?php echo $status_filter === 'closed' ? 'selected' : ''; ?>>Closed</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-600">Priority</label>
                        <select name="priority" class="form-select">
                            <option value="all">All Priority</option>
                            <option value="urgent" <?php echo $priority_filter === 'urgent' ? 'selected' : ''; ?>>Urgent</option>
                            <option value="high" <?php echo $priority_filter === 'high' ? 'selected' : ''; ?>>High</option>
                            <option value="medium" <?php echo $priority_filter === 'medium' ? 'selected' : ''; ?>>Medium</option>
                            <option value="low" <?php echo $priority_filter === 'low' ? 'selected' : ''; ?>>Low</option>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-funnel"></i> Filter
                        </button>
                    </div>
                </form>
            </div>

            <!-- Queries List -->
            <?php if (empty($queries)): ?>
                <div class="text-center py-5">
                    <i class="bi bi-inbox display-1 text-muted"></i>
                    <h4 class="text-muted mt-3">No queries found</h4>
                    <p class="text-muted">Try adjusting your filters</p>
                </div>
            <?php else: ?>
                <?php foreach ($queries as $query): ?>
                    <?php
                    $statusColors = ['open' => 'warning', 'in_progress' => 'info', 'answered' => 'success', 'closed' => 'secondary'];
                    $priorityColors = ['low' => 'secondary', 'medium' => 'info', 'high' => 'warning', 'urgent' => 'danger'];
                    ?>
                    <div class="query-card p-3" onclick="window.location.href='query_reply.php?id=<?php echo $query['id']; ?>'">
                        <div class="row align-items-center">
                            <div class="col-md-7">
                                <div class="d-flex align-items-start mb-2">
                                    <div class="flex-grow-1">
                                        <h6 class="fw-bold mb-1">
                                            <?php if ($query['priority'] === 'urgent'): ?>
                                                <i class="bi bi-fire text-danger"></i>
                                            <?php endif; ?>
                                            <?php echo htmlspecialchars($query['subject']); ?>
                                        </h6>
                                        <p class="text-muted mb-2 small" style="display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                                            <?php echo htmlspecialchars(substr($query['message'], 0, 150)); ?>...
                                        </p>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-3 small">
                                    <span>
                                        <i class="bi bi-person text-muted"></i>
                                        <strong><?php echo htmlspecialchars($query['customer_name']); ?></strong>
                                    </span>
                                    <span class="text-muted">|</span>
                                    <span>
                                        <i class="bi bi-envelope text-muted"></i>
                                        <span class="text-muted"><?php echo htmlspecialchars($query['customer_email']); ?></span>
                                    </span>
                                </div>
                            </div>
                            <div class="col-md-3 text-center my-2">
                                <div class="mb-2">
                                    <span class="badge bg-<?php echo $statusColors[$query['status']]; ?> me-1">
                                        <?php echo ucfirst(str_replace('_', ' ', $query['status'])); ?>
                                    </span>
                                    <span class="badge bg-<?php echo $priorityColors[$query['priority']]; ?>">
                                        <?php echo ucfirst($query['priority']); ?>
                                    </span>
                                </div>
                                <small class="text-muted">
                                    <i class="bi bi-clock"></i>
                                    <?php echo date('M d, Y h:i A', strtotime($query['created_at'])); ?>
                                </small>
                            </div>
                            <div class="col-md-2 text-end">
                                <a href="query_reply.php?id=<?php echo $query['id']; ?>" 
                                   class="btn btn-<?php echo $query['admin_reply'] ? 'outline-success' : 'primary'; ?>" 
                                   onclick="event.stopPropagation();">
                                    <i class="bi bi-<?php echo $query['admin_reply'] ? 'eye' : 'reply'; ?>"></i> 
                                    <?php echo $query['admin_reply'] ? 'View' : 'Reply'; ?>
                                </a>
                            </div>
                        </div>
                        
                        <?php if ($query['admin_reply']): ?>
                            <div class="mt-3 p-2 bg-light rounded">
                                <small class="text-success fw-bold">
                                    <i class="bi bi-check-circle"></i> Replied by <?php echo htmlspecialchars($query['admin_name'] ?? 'Admin'); ?>
                                </small>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>

                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                    <nav class="mt-4">
                        <ul class="pagination justify-content-center">
                            <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $page-1; ?>&status=<?php echo $status_filter; ?>&priority=<?php echo $priority_filter; ?>&search=<?php echo urlencode($search); ?>">
                                    <i class="bi bi-chevron-left"></i> Previous
                                </a>
                            </li>
                            <?php 
                            $start = max(1, $page - 2);
                            $end = min($totalPages, $page + 2);
                            for ($i = $start; $i <= $end; $i++): 
                            ?>
                                <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $i; ?>&status=<?php echo $status_filter; ?>&priority=<?php echo $priority_filter; ?>&search=<?php echo urlencode($search); ?>">
                                        <?php echo $i; ?>
                                    </a>
                                </li>
                            <?php endfor; ?>
                            <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $page+1; ?>&status=<?php echo $status_filter; ?>&priority=<?php echo $priority_filter; ?>&search=<?php echo urlencode($search); ?>">
                                    Next <i class="bi bi-chevron-right"></i>
                                </a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <footer class="bg-dark text-white text-center py-4 mt-5">
        <p class="mb-0">&copy; 2025 <?php echo APP_NAME; ?>. All rights reserved.</p>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    setTimeout(() => {
        document.querySelectorAll('.alert').forEach(alert => new bootstrap.Alert(alert).close());
    }, 5000);
    </script>
</body>
</html>
