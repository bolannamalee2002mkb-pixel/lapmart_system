<?php
// Get current page for active nav highlighting
$currentPage = basename($_SERVER['PHP_SELF']);

// Get database connection for query badge
if (!isset($db)) {
    require_once __DIR__ . '/../includes/Database.php';
    $db = Database::getInstance()->getConnection();
}

// Get open queries count
$openQueriesResult = $db->query("SELECT COUNT(*) as c FROM queries WHERE status='open'");
$openQueries = $openQueriesResult ? $openQueriesResult->fetch_assoc()['c'] : 0;
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top shadow">
    <div class="container-fluid">
        <a class="navbar-brand fw-bold" href="dashboard.php">
            <i class="bi bi-laptop me-2"></i><?php echo APP_NAME; ?> <span class="badge bg-danger">ADMIN</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <a class="nav-link <?php echo $currentPage === 'dashboard.php' ? 'active' : ''; ?>" href="dashboard.php">
                        <i class="bi bi-speedometer2"></i> Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo in_array($currentPage, ['items.php', 'item_form.php']) ? 'active' : ''; ?>" href="items.php">
                        <i class="bi bi-box-seam"></i> Items
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo in_array($currentPage, ['users.php', 'user_edit.php']) ? 'active' : ''; ?>" href="users.php">
                        <i class="bi bi-people"></i> Users
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $currentPage === 'assessments.php' ? 'active' : ''; ?>" href="assessments.php">
                        <i class="bi bi-clipboard-data"></i> Assessments
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo in_array($currentPage, ['queries.php', 'query_reply.php']) ? 'active' : ''; ?> position-relative" href="queries.php">
                        <i class="bi bi-chat-dots"></i> Queries
                        <?php if ($openQueries > 0): ?>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.65rem;">
                                <?php echo $openQueries; ?>
                                <span class="visually-hidden">unread messages</span>
                            </span>
                        <?php endif; ?>
                    </a>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                        <i class="bi bi-person-circle"></i> Admin
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><h6 class="dropdown-header">Logged in as Admin</h6></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="../auth/logout.php">
                            <i class="bi bi-box-arrow-right"></i> Logout
                        </a></li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>
