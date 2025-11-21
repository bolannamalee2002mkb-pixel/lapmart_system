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

// Search and filter
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Pagination
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = 15;
$offset = ($page - 1) * $limit;

// Build query
$where = ["1=1"];
$params = [];
$types = "";

if ($search !== '') {
    $where[] = "(u.name LIKE ? OR u.email LIKE ? OR a.brand LIKE ? OR a.processor LIKE ?)";
    $searchParam = "%$search%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
    $types .= "ssss";
}

$whereClause = implode(" AND ", $where);

// Get total count
$countSql = "SELECT COUNT(*) as total FROM assessments a JOIN users u ON a.user_id = u.id WHERE $whereClause";
$countStmt = $db->prepare($countSql);
if ($types) {
    $countStmt->bind_param($types, ...$params);
}
$countStmt->execute();
$total = $countStmt->get_result()->fetch_assoc()['total'];
$countStmt->close();

$totalPages = max(1, ceil($total / $limit));

// Get assessments
$sql = "SELECT a.*, u.name, u.email FROM assessments a 
        JOIN users u ON a.user_id = u.id 
        WHERE $whereClause 
        ORDER BY a.created_at DESC LIMIT ? OFFSET ?";
$stmt = $db->prepare($sql);
$types .= "ii";
$params[] = $limit;
$params[] = $offset;
if ($types) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$assessments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get stats
$avgSat = $db->query("SELECT AVG(customer_satisfaction) as avg FROM assessments")->fetch_assoc()['avg'] ?? 0;
$avgRec = $db->query("SELECT AVG(recommendation_score) as avg FROM assessments")->fetch_assoc()['avg'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assessments - <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body { background: #f5f7fa; }
        .assessment-card { 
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
                        <i class="bi bi-clipboard-data text-primary"></i> Assessment Records
                    </h2>
                    <p class="text-muted mb-0">View all customer assessments and predictions</p>
                </div>
                <button class="btn btn-success" onclick="exportToCSV()">
                    <i class="bi bi-download"></i> Export CSV
                </button>
            </div>

            <!-- Quick Stats -->
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="stat-mini">
                        <div class="text-primary fs-3"><i class="bi bi-clipboard-check"></i></div>
                        <h4><?php echo $total; ?></h4>
                        <p class="text-muted mb-0">Total Assessments</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-mini">
                        <div class="text-success fs-3"><i class="bi bi-star"></i></div>
                        <h4><?php echo number_format($avgSat, 2); ?>/5</h4>
                        <p class="text-muted mb-0">Avg Satisfaction</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-mini">
                        <div class="text-info fs-3"><i class="bi bi-trophy"></i></div>
                        <h4><?php echo number_format($avgRec, 2); ?>/5</h4>
                        <p class="text-muted mb-0">Avg Recommendation</p>
                    </div>
                </div>
            </div>

            <!-- Search -->
            <div class="filter-card mb-4">
                <form method="get" class="row g-3">
                    <div class="col-md-10">
                        <label class="form-label fw-600">Search</label>
                        <input type="text" name="search" class="form-control" 
                               placeholder="Search by customer name, email, brand, or processor..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-search"></i> Search
                        </button>
                    </div>
                </form>
            </div>

            <!-- Assessments Table -->
            <div class="card assessment-card">
                <div class="card-body p-0">
                    <?php if (empty($assessments)): ?>
                        <div class="text-center py-5">
                            <i class="bi bi-clipboard-x display-1 text-muted"></i>
                            <h4 class="text-muted mt-3">No assessments found</h4>
                            <p class="text-muted">Assessments will appear here once customers complete them</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0" id="assessmentTable">
                                <thead class="bg-dark text-white">
                                    <tr>
                                        <th>ID</th>
                                        <th>Customer</th>
                                        <th>Laptop Details</th>
                                        <th>Usage</th>
                                        <th>Satisfaction</th>
                                        <th>Recommendation</th>
                                        <th>Date</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($assessments as $assessment): ?>
                                        <tr>
                                            <td><strong>#<?php echo $assessment['id']; ?></strong></td>
                                            <td>
                                                <div class="fw-600"><?php echo htmlspecialchars($assessment['name']); ?></div>
                                                <small class="text-muted"><?php echo htmlspecialchars($assessment['email']); ?></small>
                                            </td>
                                            <td>
                                                <div class="fw-600"><?php echo htmlspecialchars($assessment['brand']); ?></div>
                                                <small class="text-muted">
                                                    <?php echo htmlspecialchars($assessment['processor']); ?>
                                                    • <?php echo $assessment['ram_gb']; ?>GB RAM
                                                </small>
                                            </td>
                                            <td><span class="badge bg-secondary"><?php echo htmlspecialchars($assessment['intended_usage']); ?></span></td>
                                            <td>
                                                <div class="progress" style="height: 25px; width: 80px;">
                                                    <div class="progress-bar bg-success" style="width: <?php echo ($assessment['customer_satisfaction']/5)*100; ?>%">
                                                        <?php echo number_format($assessment['customer_satisfaction'], 1); ?>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="progress" style="height: 25px; width: 80px;">
                                                    <div class="progress-bar bg-info" style="width: <?php echo ($assessment['recommendation_score']/5)*100; ?>%">
                                                        <?php echo number_format($assessment['recommendation_score'], 1); ?>
                                                    </div>
                                                </div>
                                            </td>
                                            <td><?php echo date('M d, Y', strtotime($assessment['created_at'])); ?></td>
                                            <td>
                                                <button class="btn btn-sm btn-outline-primary view-details" 
                                                        data-id="<?php echo $assessment['id']; ?>"
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#detailsModal">
                                                    <i class="bi bi-eye"></i> View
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
                            <a class="page-link" href="?page=<?php echo $page-1; ?>&search=<?php echo urlencode($search); ?>">Previous</a>
                        </li>
                        <?php for ($i = 1; $i <= min($totalPages, 10); $i++): ?>
                            <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>"><?php echo $i; ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $page+1; ?>&search=<?php echo urlencode($search); ?>">Next</a>
                        </li>
                    </ul>
                </nav>
            <?php endif; ?>
        </div>
    </div>

    <!-- Details Modal -->
    <div class="modal fade" id="detailsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title"><i class="bi bi-info-circle"></i> Assessment Details</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="modalBody">
                    <div class="text-center py-5">
                        <div class="spinner-border text-primary" role="status"></div>
                        <p class="mt-3">Loading...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <footer class="bg-dark text-white text-center py-4 mt-5">
        <p class="mb-0">&copy; 2025 <?php echo APP_NAME; ?>. All rights reserved.</p>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/admin.js"></script>
    <script>
    // Export to CSV
    function exportToCSV() {
        const table = document.getElementById('assessmentTable');
        let csv = [];
        const rows = table.querySelectorAll('tr');
        
        for (let row of rows) {
            const cols = row.querySelectorAll('td, th');
            const csvRow = [];
            for (let col of cols) {
                if (col.cellIndex !== cols.length - 1) { // Skip action column
                    csvRow.push('"' + col.textContent.replace(/"/g, '""').trim() + '"');
                }
            }
            csv.push(csvRow.join(','));
        }
        
        const csvString = csv.join('\n');
        const blob = new Blob([csvString], { type: 'text/csv' });
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'assessments_' + new Date().toISOString().split('T')[0] + '.csv';
        a.click();
    }

    // View details
    document.querySelectorAll('.view-details').forEach(btn => {
        btn.addEventListener('click', function() {
            const id = this.getAttribute('data-id');
            loadAssessmentDetails(id);
        });
    });
    </script>
</body>
</html>
