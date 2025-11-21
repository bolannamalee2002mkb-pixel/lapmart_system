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

// Fetch KPIs
$stats = [
    'total_customers' => $db->query("SELECT COUNT(*) as c FROM users WHERE role='customer'")->fetch_assoc()['c'],
    'total_assessments' => $db->query("SELECT COUNT(*) as c FROM assessments")->fetch_assoc()['c'],
    'total_items' => $db->query("SELECT COUNT(*) as c FROM items")->fetch_assoc()['c'],
    'active_items' => $db->query("SELECT COUNT(*) as c FROM items WHERE status='active'")->fetch_assoc()['c'],
    'open_queries' => $db->query("SELECT COUNT(*) as c FROM queries WHERE status='open'")->fetch_assoc()['c'],
    'total_stock' => $db->query("SELECT SUM(stock_quantity) as s FROM items")->fetch_assoc()['s'] ?? 0,
    'avg_satisfaction' => $db->query("SELECT AVG(customer_satisfaction) as a FROM assessments")->fetch_assoc()['a'] ?? 0,
    'monthly_assessments' => $db->query("SELECT COUNT(*) as c FROM assessments WHERE MONTH(created_at) = MONTH(CURRENT_DATE())")->fetch_assoc()['c']
];

// Recent activities
$recent_items = $db->query("SELECT id, title, brand, price_lkr, stock_quantity, created_at FROM items ORDER BY created_at DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);
$recent_queries = $db->query("SELECT q.id, q.subject, q.status, q.priority, u.name, q.created_at FROM queries q JOIN users u ON q.user_id = u.id ORDER BY q.created_at DESC LIMIT 6")->fetch_all(MYSQLI_ASSOC);
$recent_users = $db->query("SELECT id, name, email, created_at FROM users WHERE role='customer' ORDER BY created_at DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);
$low_stock = $db->query("SELECT id, title, brand, stock_quantity FROM items WHERE stock_quantity < 5 AND status='active' ORDER BY stock_quantity ASC LIMIT 5")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --success-gradient: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            --warning-gradient: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            --info-gradient: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        }
        body { background: #f5f7fa; }
        .stat-card {
            border: none;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            overflow: hidden;
            position: relative;
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 40px rgba(0,0,0,0.12);
        }
        .stat-card .card-body {
            position: relative;
            z-index: 2;
        }
        .stat-icon {
            position: absolute;
            right: 20px;
            top: 20px;
            font-size: 3.5rem;
            opacity: 0.15;
            z-index: 1;
        }
        .stat-value {
            font-size: 2.2rem;
            font-weight: 800;
            margin: 10px 0;
        }
        .stat-label {
            color: rgba(255,255,255,0.9);
            font-size: 0.95rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 600;
        }
        .gradient-primary { background: var(--primary-gradient); color: white; }
        .gradient-success { background: var(--success-gradient); color: white; }
        .gradient-warning { background: var(--warning-gradient); color: white; }
        .gradient-info { background: var(--info-gradient); color: white; }
        
        .activity-card {
            border: none;
            border-radius: 14px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.06);
            height: 100%;
        }
        .activity-card .card-header {
            background: white;
            border-bottom: 2px solid #f0f0f0;
            padding: 1.2rem 1.5rem;
            font-weight: 700;
            font-size: 1.1rem;
        }
        .activity-item {
            padding: 1rem;
            border-bottom: 1px solid #f5f5f5;
            transition: background 0.2s;
        }
        .activity-item:hover {
            background: #f8f9fa;
        }
        .activity-item:last-child {
            border-bottom: none;
        }
        .badge-priority {
            padding: 0.35rem 0.75rem;
            font-size: 0.75rem;
            font-weight: 600;
            border-radius: 20px;
        }
        .quick-action-btn {
            border-radius: 12px;
            padding: 1.5rem;
            font-weight: 600;
            border: 2px solid #e0e0e0;
            transition: all 0.3s;
        }
        .quick-action-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.1);
            border-color: #667eea;
        }
        .navbar { box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold" href="dashboard.php">
                <i class="bi bi-laptop me-2"></i><?php echo APP_NAME; ?> Admin
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="items.php"><i class="bi bi-box-seam"></i> Items</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="users.php"><i class="bi bi-people"></i> Users</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="assessments.php"><i class="bi bi-clipboard-data"></i> Assessments</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link position-relative" href="queries.php">
                            <i class="bi bi-chat-dots"></i> Queries
                            <?php if ($stats['open_queries'] > 0): ?>
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                    <?php echo $stats['open_queries']; ?>
                                </span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../auth/logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container-fluid py-4">
        <div class="container">
            <!-- Header -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="fw-bold mb-1">Welcome Back, Admin</h2>
                    <p class="text-muted mb-0">Here's what's happening with your store today</p>
                </div>
                <div class="text-muted">
                    <i class="bi bi-calendar3"></i> <?php echo date('F d, Y'); ?>
                </div>
            </div>

            <!-- KPI Cards -->
            <div class="row g-3 mb-4">
                <div class="col-12 col-sm-6 col-lg-3">
                    <div class="stat-card gradient-primary">
                        <div class="card-body">
                            <i class="bi bi-people-fill stat-icon"></i>
                            <div class="stat-label">Total Customers</div>
                            <div class="stat-value"><?php echo number_format($stats['total_customers']); ?></div>
                            <small class="opacity-75">Registered users</small>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-lg-3">
                    <div class="stat-card gradient-success">
                        <div class="card-body">
                            <i class="bi bi-box-seam-fill stat-icon"></i>
                            <div class="stat-label">Total Items</div>
                            <div class="stat-value"><?php echo number_format($stats['total_items']); ?></div>
                            <small class="opacity-75"><?php echo $stats['active_items']; ?> active</small>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-lg-3">
                    <div class="stat-card gradient-warning">
                        <div class="card-body">
                            <i class="bi bi-clipboard-check-fill stat-icon"></i>
                            <div class="stat-label">Assessments</div>
                            <div class="stat-value"><?php echo number_format($stats['total_assessments']); ?></div>
                            <small class="opacity-75"><?php echo $stats['monthly_assessments']; ?> this month</small>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-lg-3">
                    <div class="stat-card gradient-info">
                        <div class="card-body">
                            <i class="bi bi-chat-dots-fill stat-icon"></i>
                            <div class="stat-label">Open Queries</div>
                            <div class="stat-value"><?php echo number_format($stats['open_queries']); ?></div>
                            <small class="opacity-75">Need attention</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Secondary Stats -->
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="card activity-card">
                        <div class="card-body text-center">
                            <h6 class="text-muted mb-2">Total Stock</h6>
                            <h2 class="fw-bold text-primary mb-0"><?php echo number_format($stats['total_stock']); ?></h2>
                            <small class="text-muted">Units available</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card activity-card">
                        <div class="card-body text-center">
                            <h6 class="text-muted mb-2">Avg Satisfaction</h6>
                            <h2 class="fw-bold text-success mb-0"><?php echo number_format($stats['avg_satisfaction'], 2); ?>/5</h2>
                            <small class="text-muted">Customer rating</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card activity-card">
                        <div class="card-body text-center">
                            <h6 class="text-muted mb-2">Low Stock Alert</h6>
                            <h2 class="fw-bold text-danger mb-0"><?php echo count($low_stock); ?></h2>
                            <small class="text-muted">Items need restock</small>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-4">
                <!-- Recent Items -->
                <div class="col-lg-6">
                    <div class="activity-card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <span><i class="bi bi-box-seam text-primary"></i> Recent Items</span>
                            <a href="items.php" class="btn btn-sm btn-outline-primary">View All</a>
                        </div>
                        <div class="card-body p-0">
                            <?php if (empty($recent_items)): ?>
                                <div class="text-center py-5 text-muted">
                                    <i class="bi bi-inbox display-4 d-block mb-2"></i>
                                    No items yet
                                </div>
                            <?php else: ?>
                                <?php foreach ($recent_items as $item): ?>
                                    <div class="activity-item">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <div class="fw-600"><?php echo htmlspecialchars($item['title']); ?></div>
                                                <small class="text-muted"><?php echo htmlspecialchars($item['brand']); ?> • LKR <?php echo number_format($item['price_lkr']); ?></small>
                                            </div>
                                            <div class="text-end">
                                                <span class="badge bg-<?php echo $item['stock_quantity'] > 10 ? 'success' : ($item['stock_quantity'] > 0 ? 'warning' : 'danger'); ?>">
                                                    Stock: <?php echo $item['stock_quantity']; ?>
                                                </span>
                                                <br><small class="text-muted"><?php echo date('M d', strtotime($item['created_at'])); ?></small>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Recent Queries -->
                <div class="col-lg-6">
                    <div class="activity-card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <span><i class="bi bi-chat-dots text-info"></i> Recent Queries</span>
                            <a href="queries.php" class="btn btn-sm btn-outline-info">View All</a>
                        </div>
                        <div class="card-body p-0">
                            <?php if (empty($recent_queries)): ?>
                                <div class="text-center py-5 text-muted">
                                    <i class="bi bi-chat-square-text display-4 d-block mb-2"></i>
                                    No queries yet
                                </div>
                            <?php else: ?>
                                <?php foreach ($recent_queries as $query): ?>
                                    <div class="activity-item">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div class="flex-grow-1">
                                                <div class="fw-600"><?php echo htmlspecialchars($query['subject']); ?></div>
                                                <small class="text-muted"><?php echo htmlspecialchars($query['name']); ?> • <?php echo date('M d, h:i A', strtotime($query['created_at'])); ?></small>
                                            </div>
                                            <div>
                                                <?php
                                                $statusColors = ['open' => 'warning', 'in_progress' => 'info', 'answered' => 'success', 'closed' => 'secondary'];
                                                $priorityColors = ['low' => 'secondary', 'medium' => 'info', 'high' => 'warning', 'urgent' => 'danger'];
                                                ?>
                                                <span class="badge bg-<?php echo $statusColors[$query['status']]; ?> me-1"><?php echo ucfirst($query['status']); ?></span>
                                                <span class="badge bg-<?php echo $priorityColors[$query['priority']]; ?>"><?php echo ucfirst($query['priority']); ?></span>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Low Stock Alert -->
                <?php if (!empty($low_stock)): ?>
                <div class="col-lg-6">
                    <div class="activity-card">
                        <div class="card-header bg-danger text-white">
                            <i class="bi bi-exclamation-triangle-fill"></i> Low Stock Alert
                        </div>
                        <div class="card-body p-0">
                            <?php foreach ($low_stock as $item): ?>
                                <div class="activity-item">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <div class="fw-600"><?php echo htmlspecialchars($item['title']); ?></div>
                                            <small class="text-muted"><?php echo htmlspecialchars($item['brand']); ?></small>
                                        </div>
                                        <span class="badge bg-danger">Only <?php echo $item['stock_quantity']; ?> left</span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Quick Actions -->
                <div class="col-lg-6">
                    <div class="activity-card">
                        <div class="card-header">
                            <i class="bi bi-lightning-charge text-warning"></i> Quick Actions
                        </div>
                        <div class="card-body">
                            <div class="row g-2">
                                <div class="col-6">
                                    <a href="item_form.php" class="btn quick-action-btn w-100">
                                        <i class="bi bi-plus-circle d-block fs-3 mb-2"></i>
                                        Add New Item
                                    </a>
                                </div>
                                <div class="col-6">
                                    <a href="queries.php?status=open" class="btn quick-action-btn w-100">
                                        <i class="bi bi-reply d-block fs-3 mb-2"></i>
                                        Reply Queries
                                    </a>
                                </div>
                                <div class="col-6">
                                    <a href="users.php" class="btn quick-action-btn w-100">
                                        <i class="bi bi-person-plus d-block fs-3 mb-2"></i>
                                        Manage Users
                                    </a>
                                </div>
                                <div class="col-6">
                                    <a href="assessments.php" class="btn quick-action-btn w-100">
                                        <i class="bi bi-bar-chart d-block fs-3 mb-2"></i>
                                        View Reports
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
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
