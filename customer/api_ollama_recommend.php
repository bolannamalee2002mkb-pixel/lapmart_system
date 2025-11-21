<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/Session.php';
require_once __DIR__ . '/../includes/Database.php';
require_once __DIR__ . '/../includes/AssessmentRecommender.php';

Session::start();
header('Content-Type: application/json');

if (!Session::isLoggedIn() || !Session::isCustomer()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$assessmentId = intval($input['assessment_id'] ?? 0);

if ($assessmentId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid ID']);
    exit;
}

try {
    $db = Database::getInstance()->getConnection();
    $userId = Session::getUserId();
    
    $stmt = $db->prepare("SELECT * FROM assessments WHERE id = ? AND user_id = ? LIMIT 1");
    $stmt->bind_param("ii", $assessmentId, $userId);
    $stmt->execute();
    $assessment = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if (!$assessment) {
        echo json_encode(['success' => false, 'message' => 'Assessment not found']);
        exit;
    }
    
    if (!empty($assessment['prediction_result'])) {
        $existing = json_decode($assessment['prediction_result'], true);
        if ($existing && isset($existing['success']) && $existing['success']) {
            echo json_encode($existing);
            exit;
        }
    }
    
    $assessmentData = [
        'customer_age_group' => $assessment['customer_age_group'],
        'occupation' => $assessment['occupation'],
        'monthly_income' => $assessment['monthly_income'],
        'intended_usage' => $assessment['intended_usage'],
        'daily_hours' => $assessment['daily_hours'],
        'important_feature' => $assessment['important_feature'],
        'usage_location' => $assessment['usage_location'],
        'software_applications' => $assessment['software_applications'],
        'customer_experience' => $assessment['customer_experience'],
        'budget_range' => $assessment['budget_range'],
        'performance_needed' => $assessment['performance_needed'],
        'portability_preference' => $assessment['portability_preference'],
        'battery_life_preference' => $assessment['battery_life_preference']
    ];
    
    $mlScores = [
        'satisfaction' => floatval($assessment['customer_satisfaction']),
        'recommendation' => floatval($assessment['recommendation_score'])
    ];
    
    $recommender = new AssessmentRecommender();
    
    if (!$recommender->isAvailable()) {
        echo json_encode(['success' => false, 'message' => 'Ollama unavailable']);
        exit;
    }
    
    $result = $recommender->generateRecommendations($assessmentData, $mlScores);
    
    if ($result['success']) {
        $resultJson = json_encode($result);
        $updateStmt = $db->prepare("UPDATE assessments SET prediction_result = ? WHERE id = ?");
        $updateStmt->bind_param("si", $resultJson, $assessmentId);
        $updateStmt->execute();
        $updateStmt->close();
    }
    
    echo json_encode($result);
    
} catch (Exception $e) {
    error_log('Ollama Error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error occurred']);
}
