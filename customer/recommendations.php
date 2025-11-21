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

$stmt = $db->prepare(
    "SELECT id, occupation, intended_usage, budget_range, brand, processor, 
            ram_gb, storage_size_gb, screen_size_inches, customer_satisfaction, 
            recommendation_score, created_at FROM assessments 
     WHERE user_id = ? ORDER BY created_at DESC LIMIT 10"
);
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();
$assessments = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recommendations - <?php echo APP_NAME; ?></title>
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
        
        .recommendation-card {
            background: white;
            border-radius: 12px;
            padding: 1.75rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            transition: all 0.3s ease;
            border: 1px solid #e0e0e0;
            height: 100%;
        }
        
        .recommendation-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.1);
        }
        
        .card-header-clean {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-bottom: 1rem;
            margin-bottom: 1.5rem;
            border-bottom: 2px solid #e0e0e0;
        }
        
        .brand-name {
            font-size: 1.5rem;
            font-weight: 800;
            color: #333;
            margin: 0;
        }
        
        .date-badge {
            font-size: 0.75rem;
            color: #6c757d;
            background: #f5f7fa;
            padding: 0.4rem 0.8rem;
            border-radius: 6px;
            font-weight: 600;
        }
        
        .spec-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        
        .spec-item {
            background: #f5f7fa;
            padding: 1rem;
            border-radius: 8px;
            border-left: 3px solid #333;
        }
        
        .spec-label {
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #6c757d;
            margin-bottom: 0.4rem;
            font-weight: 600;
        }
        
        .spec-value {
            font-size: 1rem;
            font-weight: 700;
            color: #333;
        }
        
        .score-section {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
            padding-top: 1.5rem;
            border-top: 1px solid #e0e0e0;
        }
        
        .score-box {
            text-align: center;
            padding: 1rem;
            background: #fafafa;
            border-radius: 8px;
        }
        
        .score-label-small {
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #6c757d;
            margin-bottom: 0.5rem;
            font-weight: 600;
        }
        
        .score-number {
            font-size: 1.75rem;
            font-weight: 800;
            color: #333;
        }
        
        .score-bar {
            height: 4px;
            background: #e0e0e0;
            border-radius: 2px;
            overflow: hidden;
            margin-top: 0.5rem;
        }
        
        .score-bar-fill {
            height: 100%;
            background: #333;
            border-radius: 2px;
        }
        
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        }
        
        .empty-icon {
            font-size: 4rem;
            color: #e0e0e0;
            margin-bottom: 1.5rem;
        }
    </style>
</head>
<body>
    <?php include '_nav.php'; ?>

    <div class="page-header">
        <div class="container">
            <h1 class="fw-bold mb-1"><i class="bi bi-star text-dark"></i> My Recommendations</h1>
            <p class="text-muted mb-0">View your personalized laptop assessments and ML predictions</p>
        </div>
    </div>

    <div class="container pb-5">
        <?php if (empty($assessments)): ?>
            <div class="empty-state">
                <div class="empty-icon"><i class="bi bi-inbox"></i></div>
                <h3 class="fw-bold mb-2">No Recommendations Yet</h3>
                <p class="text-muted mb-4">Take your first assessment to get ML-powered laptop recommendations</p>
                <a href="assessment.php" class="btn btn-dark btn-lg px-5">
                    <i class="bi bi-plus-circle"></i> Start Assessment
                </a>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($assessments as $assessment): ?>
                    <?php
                    // Fix: Convert scores from 0-5 scale to percentage (divide by 5, multiply by 100)
                    $satisfactionPercent = ($assessment['customer_satisfaction'] / 5) * 100;
                    $recommendationPercent = ($assessment['recommendation_score'] / 5) * 100;
                    ?>
                    <div class="col-lg-6">
                        <div class="recommendation-card">
                            <div class="card-header-clean">
                                <h3 class="brand-name">
                                    <i class="bi bi-laptop"></i> <?php echo htmlspecialchars($assessment['brand']); ?>
                                </h3>
                                <span class="date-badge">
                                    <i class="bi bi-calendar3"></i> <?php echo date('M d, Y', strtotime($assessment['created_at'])); ?>
                                </span>
                            </div>

                            <div class="spec-grid">
                                <div class="spec-item">
                                    <div class="spec-label"><i class="bi bi-cpu"></i> Processor</div>
                                    <div class="spec-value"><?php echo htmlspecialchars($assessment['processor']); ?></div>
                                </div>
                                
                                <div class="spec-item">
                                    <div class="spec-label"><i class="bi bi-memory"></i> RAM</div>
                                    <div class="spec-value"><?php echo $assessment['ram_gb'] ? $assessment['ram_gb'] . ' GB' : 'N/A'; ?></div>
                                </div>
                                
                                <div class="spec-item">
                                    <div class="spec-label"><i class="bi bi-device-hdd"></i> Storage</div>
                                    <div class="spec-value"><?php echo $assessment['storage_size_gb'] ? $assessment['storage_size_gb'] . ' GB' : 'N/A'; ?></div>
                                </div>
                                
                                <div class="spec-item">
                                    <div class="spec-label"><i class="bi bi-display"></i> Screen Size</div>
                                    <div class="spec-value"><?php echo $assessment['screen_size_inches'] ? $assessment['screen_size_inches'] . '"' : 'N/A'; ?></div>
                                </div>
                                
                                <div class="spec-item">
                                    <div class="spec-label"><i class="bi bi-app"></i> Usage Type</div>
                                    <div class="spec-value"><?php echo htmlspecialchars($assessment['intended_usage'] ?: 'N/A'); ?></div>
                                </div>
                                
                                <div class="spec-item">
                                    <div class="spec-label"><i class="bi bi-cash"></i> Budget Range</div>
                                    <div class="spec-value"><?php echo htmlspecialchars($assessment['budget_range'] ?: 'N/A'); ?></div>
                                </div>
                            </div>

                            <div class="score-section">
                                <div class="score-box">
                                    <div class="score-label-small"><i class="bi bi-emoji-smile"></i> Satisfaction</div>
                                    <div class="score-number"><?php echo round($satisfactionPercent, 1); ?>%</div>
                                    <div class="score-bar">
                                        <div class="score-bar-fill" style="width: <?php echo $satisfactionPercent; ?>%"></div>
                                    </div>
                                </div>
                                
                                <div class="score-box">
                                    <div class="score-label-small"><i class="bi bi-trophy"></i> Recommendation</div>
                                    <div class="score-number"><?php echo round($recommendationPercent, 1); ?>%</div>
                                    <div class="score-bar">
                                        <div class="score-bar-fill" style="width: <?php echo $recommendationPercent; ?>%"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <footer class="bg-dark text-white text-center py-4 mt-5">
        <p class="mb-0">
            <i class="bi bi-laptop"></i> &copy; 2025 <?php echo APP_NAME; ?>. All rights reserved.
        </p>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
